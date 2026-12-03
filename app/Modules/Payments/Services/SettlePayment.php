<?php

namespace App\Modules\Payments\Services;

use App\Models\Payment;
use App\Models\TenantOrder;
use App\Modules\Admin\Services\AuditLogger;
use App\Modules\Payments\Events\PaymentVerified;
use App\Modules\Payments\Jobs\PublishOutboxEvent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * Settlement & reversal berbasis ledger APPEND-ONLY. Satu pembayaran dipecah per tenant
 * (split allocation): sale_credit (+subtotal) dan commission_debit (-komisi) -> net ke saldo
 * available tenant. Saldo adalah materialisasi dari akumulasi delta ledger.
 *
 *  - Idempoten: idempotency_key ledger UNIQUE (insertOrIgnore); replay tak menggandakan efek.
 *  - Koreksi memakai entri reversal (bukan edit historis). CHECK non-negatif menjaga saldo.
 *  - Uang = integer Rupiah. Pajak, biaya layanan, ongkir & komisi masuk alokasi platform.
 *  - UC-10: rincian pemecahan disimpan di payment_allocations; total alokasi = nominal payment
 *    (selisih Rp0) — bila tidak, transaksi di-rollback.
 *  - Baris outbox ditulis pada transaksi yang sama; event & job hanya berjalan setelah commit.
 */
class SettlePayment
{
    public function __construct(private AuditLogger $audit) {}

    public function settle(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $tenantOrders = TenantOrder::query()
                ->withoutGlobalScope('tenant')
                ->where('order_id', $lockedPayment->order_id)
                ->orderBy('tenant_id')
                ->get();

            $settled = false;
            foreach ($tenantOrders as $tenantOrder) {
                $inserted = $this->ledger(
                    $lockedPayment,
                    $tenantOrder,
                    'sale_credit',
                    (int) $tenantOrder->subtotal_amount,
                    'sale',
                );
                if (! $inserted) {
                    continue; // sudah disettle sebelumnya (idempoten)
                }

                $settled = true;
                $this->ledger(
                    $lockedPayment,
                    $tenantOrder,
                    'commission_debit',
                    -((int) $tenantOrder->commission_amount),
                    'commission',
                );
                $this->creditAvailable((int) $tenantOrder->tenant_id, (int) $tenantOrder->net_amount);
                $this->audit->record('ledger', $tenantOrder->id, 'settlement', null, [
                    'payment_id' => $lockedPayment->id,
                    'net' => (int) $tenantOrder->net_amount,
                ], (int) $tenantOrder->tenant_id);
            }

            if ($settled) {
                $this->allocate($lockedPayment, $tenantOrders);
                $eventKey = $this->recordOutbox($lockedPayment, $tenantOrders);

                event(new PaymentVerified($lockedPayment));
                PublishOutboxEvent::dispatch($eventKey)->afterCommit();
            }
        });
    }

    /**
     * UC-10 langkah 4 & 6 + alur 1a: kredit pengelola platform (komisi + pajak + biaya layanan
     * + ongkos kirim + selisih pembulatan) dan rincian pemecahan. Invarian: Σ alokasi = nominal.
     *
     * @param  Collection<int, TenantOrder>  $tenantOrders
     */
    private function allocate(Payment $payment, Collection $tenantOrders): void
    {
        $commission = (int) $tenantOrders->sum('commission_amount');
        $tax = (int) $tenantOrders->sum('tax_amount');
        $fee = (int) $tenantOrders->sum('service_fee_amount');
        $shipping = (int) $tenantOrders->sum('shipping_cost');
        $tenantNet = (int) $tenantOrders->sum('net_amount');
        $rounding = (int) $payment->amount - $tenantNet - $commission - $tax - $fee - $shipping;

        foreach ($tenantOrders as $tenantOrder) {
            $this->allocation($payment, 'tenant:'.$tenantOrder->tenant_id, [
                'tenant_id' => $tenantOrder->tenant_id,
                'tenant_order_id' => $tenantOrder->id,
                'recipient' => 'tenant',
                'subtotal_amount' => $tenantOrder->subtotal_amount,
                'commission_rate_snapshot' => $tenantOrder->commission_rate_snapshot,
                'commission_amount' => $tenantOrder->commission_amount,
                'shipping_amount' => $tenantOrder->shipping_cost,
                'amount' => $tenantOrder->net_amount,
            ]);
        }

        $this->allocation($payment, 'platform', [
            'recipient' => 'platform',
            'commission_amount' => $commission,
            'tax_amount' => $tax,
            'service_fee_amount' => $fee,
            'shipping_amount' => $shipping,
            'rounding_amount' => $rounding,
            'amount' => $commission + $tax + $fee + $shipping + $rounding,
        ]);

        foreach ([
            'commission_credit' => $commission,
            'tax_credit' => $tax,
            'service_fee_credit' => $fee,
            'shipping_credit' => $shipping,
            'rounding_credit' => $rounding,
        ] as $type => $amount) {
            if ($amount !== 0) {
                $this->platformLedger($payment, $type, $amount);
            }
        }

        if ($rounding !== 0) {
            Log::info('Selisih pembulatan settlement dialokasikan ke pengelola platform.', [
                'payment_id' => $payment->id,
                'rounding' => $rounding,
            ]);
        }

        $allocated = (int) DB::table('payment_allocations')
            ->where('payment_id', $payment->id)
            ->sum('amount');

        if ($allocated !== (int) $payment->amount) {
            throw new LogicException("Alokasi {$allocated} ≠ nominal {$payment->amount} (payment {$payment->id}).");
        }
    }

    /**
     * @param  Collection<int, TenantOrder>  $tenantOrders
     */
    private function recordOutbox(Payment $payment, Collection $tenantOrders): string
    {
        $eventKey = 'payment.verified:'.$payment->id;

        DB::table('outbox_events')->insertOrIgnore([
            'tenant_id' => null,
            'event_key' => $eventKey,
            'aggregate_type' => 'payment',
            'aggregate_id' => (string) $payment->id,
            'event_type' => 'PaymentVerified',
            'payload' => json_encode([
                'payment_id' => $payment->id,
                'order_id' => $payment->order_id,
                'payment_reference' => $payment->payment_reference,
                'amount' => (int) $payment->amount,
                'tenant_order_ids' => $tenantOrders->pluck('id')->all(),
            ], JSON_THROW_ON_ERROR),
            'published_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $eventKey;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function allocation(Payment $payment, string $recipientKey, array $values): void
    {
        DB::table('payment_allocations')->insertOrIgnore([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'recipient_key' => $recipientKey,
            'created_at' => now(),
            'updated_at' => now(),
        ] + $values);
    }

    private function platformLedger(Payment $payment, string $type, int $amount, string $prefix = 'settle'): void
    {
        DB::table('platform_ledger_entries')->insertOrIgnore([
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'idempotency_key' => $prefix.':platform:'.$payment->id.':'.$type,
            'type' => $prefix === 'settle' ? $type : 'reversal',
            'amount' => $amount,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Membalik settlement sebuah pembayaran (mis. refund) memakai entri reversal. CHECK saldo
     * menolak bila dana sudah tak mencukupi (mis. telah ditarik) — gagal-tertutup.
     */
    public function reverse(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $tenantOrders = TenantOrder::query()
                ->withoutGlobalScope('tenant')
                ->where('order_id', $lockedPayment->order_id)
                ->orderBy('tenant_id')
                ->get();

            foreach ($tenantOrders as $tenantOrder) {
                $inserted = $this->ledger(
                    $lockedPayment,
                    $tenantOrder,
                    'reversal',
                    -((int) $tenantOrder->net_amount),
                    'reverse',
                );
                if (! $inserted) {
                    continue;
                }

                $this->creditAvailable((int) $tenantOrder->tenant_id, -((int) $tenantOrder->net_amount));
                $this->audit->record('ledger', $tenantOrder->id, 'reversal', null, [
                    'payment_id' => $lockedPayment->id,
                    'net' => -((int) $tenantOrder->net_amount),
                ], (int) $tenantOrder->tenant_id);
            }

            // Kredit pengelola platform ikut dibalik (entri reversal, bukan hapus).
            $platform = DB::table('platform_ledger_entries')
                ->where('payment_id', $lockedPayment->id)
                ->where('type', '!=', 'reversal')
                ->get(['type', 'amount']);

            foreach ($platform as $entry) {
                $this->platformLedger($lockedPayment, (string) $entry->type, -((int) $entry->amount), 'reverse');
            }

            $lockedPayment->forceFill(['status' => 'refunded'])->save();
        });
    }

    /**
     * Menyisipkan satu entri ledger idempoten (memakai tenant_order_id sesuai skema PetMarket).
     * Mengembalikan true jika benar-benar tersisip.
     */
    private function ledger(Payment $payment, TenantOrder $tenantOrder, string $type, int $availableDelta, string $suffix): bool
    {
        $affected = DB::table('ledger_entries')->insertOrIgnore([
            'tenant_id' => $tenantOrder->tenant_id,
            'tenant_order_id' => $tenantOrder->id,
            'payment_id' => $payment->id,
            'withdrawal_id' => null,
            'idempotency_key' => 'settle:'.$payment->id.':'.$tenantOrder->id.':'.$suffix,
            'type' => $type,
            'available_delta' => $availableDelta,
            'held_delta' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $affected > 0;
    }

    private function creditAvailable(int $tenantId, int $availableDelta): void
    {
        DB::table('tenant_balances')->insertOrIgnore([
            'tenant_id' => $tenantId,
            'available_amount' => 0,
            'held_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = DB::table('tenant_balances')->where('tenant_id', $tenantId);
        if ($availableDelta >= 0) {
            $row->increment('available_amount', $availableDelta, ['updated_at' => now()]);
        } else {
            $row->decrement('available_amount', -$availableDelta, ['updated_at' => now()]);
        }
    }
}
