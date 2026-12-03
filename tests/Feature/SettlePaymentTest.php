<?php

namespace Tests\Feature;

use App\Models\CommissionScheme;
use App\Models\CustomerSession;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantBalance;
use App\Models\TenantOrder;
use App\Models\User;
use App\Models\UserTenantRole;
use App\Modules\Ordering\Data\CheckoutDetails;
use App\Modules\Ordering\Services\CartService;
use App\Modules\Ordering\Services\CheckoutService;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\SettlePayment;
use App\Support\Tokens\OpaqueToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Tests\TestCase;

class SettlePaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
        config(['queue.default' => 'sync']);
    }

    /**
     * @return array{0: Tenant, 1: Payment}
     */
    private function paidPayment(int $price = 20000, int $qty = 2, float $commission = 0.15): array
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);
        CommissionScheme::factory()->create([
            'tenant_id' => $tenant->id,
            'commission_rate' => $commission,
            'valid_from' => now()->subMonth(),
            'valid_to' => null,
        ]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'base_price' => $price,
            'stock_qty' => 50,
            'is_available' => true,
        ]);

        $session = new CustomerSession;
        $session->forceFill([
            'tenant_id' => $tenant->id,
            'session_token_hash' => OpaqueToken::issue(32)['hash'],
            'status' => 'active',
            'expires_at' => now()->addHours(4),
        ])->save();

        app(CartService::class)->add($session, $product->id, $qty);
        $order = app(CheckoutService::class)->checkout(
            $session,
            (string) Str::uuid(),
            null,
            new CheckoutDetails(CheckoutDetails::DELIVERY, 'Andi', '628123456789', 'Jl. Melati No. 1'),
        )->order;

        $payment = app(PaymentService::class)->initiate($order);
        app(PaymentService::class)->confirmSandbox($payment); // menandai lunas + settlement

        return [$tenant, $payment->fresh() ?? $payment];
    }

    public function test_sandbox_confirmation_settles_to_available_balance(): void
    {
        // subtotal 40000, komisi 6000, net 34000
        [$tenant] = $this->paidPayment(20000, 2, 0.15);

        $this->assertSame(34000, (int) TenantBalance::query()->find($tenant->id)?->available_amount);
        $this->assertSame(1, DB::table('ledger_entries')->where('tenant_id', $tenant->id)->where('type', 'sale_credit')->count());
        $this->assertSame(1, DB::table('ledger_entries')->where('tenant_id', $tenant->id)->where('type', 'commission_debit')->count());
        $this->assertNotNull(DB::table('outbox_events')->where('event_type', 'PaymentVerified')->value('published_at'));
    }

    public function test_settlement_is_idempotent(): void
    {
        [$tenant, $payment] = $this->paidPayment(20000, 2, 0.15);

        // Panggil settle lagi secara langsung: tak menggandakan saldo/ledger.
        app(SettlePayment::class)->settle($payment);

        $this->assertSame(34000, (int) TenantBalance::query()->find($tenant->id)?->available_amount);
        $this->assertSame(1, DB::table('ledger_entries')->where('tenant_id', $tenant->id)->where('type', 'sale_credit')->count());
    }

    public function test_reversal_debits_balance_and_marks_refunded(): void
    {
        [$tenant, $payment] = $this->paidPayment(20000, 2, 0.15);
        $this->assertSame(34000, (int) TenantBalance::query()->find($tenant->id)?->available_amount);

        app(SettlePayment::class)->reverse($payment);

        $this->assertSame(0, (int) TenantBalance::query()->find($tenant->id)?->available_amount);
        $this->assertSame(-34000, (int) DB::table('ledger_entries')->where('tenant_id', $tenant->id)->where('type', 'reversal')->value('available_delta'));
        $this->assertSame('refunded', $payment->fresh()?->status);
    }

    public function test_completing_settled_tenant_order_does_not_double_credit_balance(): void
    {
        [$tenant, $payment] = $this->paidPayment(20000, 2, 0.15);
        $this->assertSame(34000, (int) TenantBalance::query()->find($tenant->id)?->available_amount);

        $operator = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        UserTenantRole::create([
            'user_id' => $operator->id,
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);

        $tenantOrder = TenantOrder::query()
            ->withoutGlobalScope('tenant')
            ->where('order_id', $payment->order_id)
            ->firstOrFail();

        $this->actingAs($operator)
            ->patch(route('tenant.orders.update-status', ['tenant' => $tenant->slug, 'order' => $tenantOrder]), [
                'status' => 'completed',
            ])
            ->assertRedirect();

        $this->assertSame('completed', $tenantOrder->fresh()?->status);
        $this->assertSame(34000, (int) TenantBalance::query()->find($tenant->id)?->available_amount);
    }
}
