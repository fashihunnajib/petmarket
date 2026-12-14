<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantBalance;
use App\Models\User;
use App\Models\UserTenantRole;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WithdrawalAndPayoutWebhookTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Tenant, 1: User, 2: User} */
    private function createActorsWithBalance(int $availableAmount): array
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);

        TenantBalance::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            ['available_amount' => $availableAmount, 'held_amount' => 0]
        );

        $operator = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        UserTenantRole::create([
            'user_id' => $operator->id,
            'tenant_id' => $tenant->id,
            'role' => 'operator',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        return [$tenant, $operator, $admin];
    }

    private function createVerifiedBankAccount(Tenant $tenant, User $operator): int
    {
        $this->actingAs($operator)
            ->post(route('tenant.bank-accounts.store', ['tenant' => $tenant->slug]), [
                'bank_code' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Owner Demo Shop',
                'is_primary' => true,
            ])
            ->assertRedirect(route('tenant.withdrawals.index', ['tenant' => $tenant->slug]));

        $bankId = DB::table('tenant_bank_accounts')
            ->where('tenant_id', $tenant->id)
            ->value('id');

        $this->assertNotNull($bankId);

        return (int) $bankId;
    }

    public function test_tenant_withdrawal_lifecycle_approve_and_idempotent_payout_webhook(): void
    {
        config([
            'services.payout.driver' => 'sandbox',
            'services.payout.webhook_token' => 'test-payout-secret',
        ]);

        [$tenant, $operator, $admin] = $this->createActorsWithBalance(500000);
        $bankAccountId = $this->createVerifiedBankAccount($tenant, $operator);

        // 1. Tenant mengajukan penarikan Rp200.000 -> saldo pindah dari available ke held + ledger hold
        $this->actingAs($operator)
            ->post(route('tenant.withdrawals.store', ['tenant' => $tenant->slug]), [
                'bank_account_id' => $bankAccountId,
                'amount' => 200000,
            ])
            ->assertRedirect(route('tenant.withdrawals.index', ['tenant' => $tenant->slug]))
            ->assertSessionHas('success');

        /** @var Withdrawal $withdrawal */
        $withdrawal = Withdrawal::query()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->assertSame('pending', $withdrawal->status);
        $this->assertSame(200000, (int) $withdrawal->amount);
        $this->assertSame($tenant->id, (int) $withdrawal->active_tenant_lock);
        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 300000,
            'held_amount' => 200000,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'tenant_id' => $tenant->id,
            'withdrawal_id' => $withdrawal->id,
            'type' => 'hold',
            'available_delta' => -200000,
            'held_delta' => 200000,
        ]);

        // 2. Pengajuan kedua saat masih ada penarikan aktif harus ditolak
        $this->actingAs($operator)
            ->post(route('tenant.withdrawals.store', ['tenant' => $tenant->slug]), [
                'bank_account_id' => $bankAccountId,
                'amount' => 100000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 3. Admin menyetujui penarikan -> status berubah menjadi processing
        $this->actingAs($admin)
            ->post(route('admin.withdrawals.approve', ['withdrawal' => $withdrawal->id]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $withdrawal->refresh();
        $this->assertSame('processing', $withdrawal->status);
        $this->assertSame($admin->id, (int) $withdrawal->reviewed_by);

        // 4. Webhook dengan token salah ditolak (401)
        $payload = [
            'event' => 'disbursement.updated',
            'external_id' => (string) $withdrawal->idempotency_key,
            'status' => 'COMPLETED',
            'amount' => 200000,
        ];

        $this->withHeader('X-Callback-Token', 'wrong-token')
            ->postJson(route('api.webhooks.payout'), $payload)
            ->assertUnauthorized();

        // 5. Webhook valid menyelesaikan pencairan -> status paid, held berkurang ke 0, lock dilepas
        $this->withHeader('X-Callback-Token', 'test-payout-secret')
            ->postJson(route('api.webhooks.payout'), $payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('result.status', 'paid');

        $withdrawal->refresh();
        $this->assertSame('paid', $withdrawal->status);
        $this->assertNull($withdrawal->active_tenant_lock);
        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 300000,
            'held_amount' => 0,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'tenant_id' => $tenant->id,
            'withdrawal_id' => $withdrawal->id,
            'type' => 'withdrawal_debit',
            'available_delta' => 0,
            'held_delta' => -200000,
        ]);

        // 6. Replay webhook identik bersifat idempoten dan tidak mendebit ganda
        $this->withHeader('X-Callback-Token', 'test-payout-secret')
            ->postJson(route('api.webhooks.payout'), $payload)
            ->assertOk()
            ->assertJsonPath('result.status', 'already_processed');

        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 300000,
            'held_amount' => 0,
        ]);
    }

    public function test_admin_reject_withdrawal_releases_held_balance_and_records_release_ledger(): void
    {
        [$tenant, $operator, $admin] = $this->createActorsWithBalance(400000);
        $bankAccountId = $this->createVerifiedBankAccount($tenant, $operator);

        $this->actingAs($operator)
            ->post(route('tenant.withdrawals.store', ['tenant' => $tenant->slug]), [
                'bank_account_id' => $bankAccountId,
                'amount' => 150000,
            ])
            ->assertRedirect();

        /** @var Withdrawal $withdrawal */
        $withdrawal = Withdrawal::query()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.withdrawals.reject', ['withdrawal' => $withdrawal->id]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $withdrawal->refresh();
        $this->assertSame('rejected', $withdrawal->status);
        $this->assertNull($withdrawal->active_tenant_lock);

        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 400000,
            'held_amount' => 0,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'tenant_id' => $tenant->id,
            'withdrawal_id' => $withdrawal->id,
            'type' => 'release',
            'available_delta' => 150000,
            'held_delta' => -150000,
        ]);
    }

    public function test_withdrawal_rejects_amount_below_minimum_or_exceeding_available_balance(): void
    {
        [$tenant, $operator] = $this->createActorsWithBalance(100000);
        $bankAccountId = $this->createVerifiedBankAccount($tenant, $operator);

        $this->actingAs($operator);

        // Di bawah batas minimal Rp50.000
        $this->post(route('tenant.withdrawals.store', ['tenant' => $tenant->slug]), [
            'bank_account_id' => $bankAccountId,
            'amount' => 25000,
        ])->assertSessionHasErrors(['amount']);

        // Melebihi saldo tersedia Rp100.000
        $this->post(route('tenant.withdrawals.store', ['tenant' => $tenant->slug]), [
            'bank_account_id' => $bankAccountId,
            'amount' => 250000,
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 100000,
            'held_amount' => 0,
        ]);
    }
}
