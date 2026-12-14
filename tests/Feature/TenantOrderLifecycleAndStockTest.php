<?php

namespace Tests\Feature;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Tenant;
use App\Models\TenantBalance;
use App\Models\TenantOrder;
use App\Models\User;
use App\Models\UserTenantRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantOrderLifecycleAndStockTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Tenant, 1: User, 2: Product, 3: TenantOrder} */
    private function createOrderFixture(int $initialStock = 10, int $orderQty = 3, int $netAmount = 170000): array
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);

        TenantBalance::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            ['available_amount' => 0, 'held_amount' => 0]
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

        $customer = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $category = ProductCategory::factory()->create(['tenant_id' => $tenant->id]);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'type' => 'good',
            'base_price' => 60000,
            'stock_qty' => $initialStock,
        ]);

        $tenantOrder = new TenantOrder;
        $tenantOrder->forceFill([
            'public_id' => (string) Str::uuid(),
            'order_number' => 'ORD-'.strtoupper(Str::random(8)),
            'tenant_id' => $tenant->id,
            'user_id' => $customer->id,
            'checkout_key' => 'chk-'.Str::uuid()->toString(),
            'status' => 'new_order',
            'commission_rate_snapshot' => '0.1000',
            'subtotal_amount' => 180000,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'service_fee_amount' => 0,
            'commission_amount' => 10000,
            'net_amount' => $netAmount,
            'grand_total_amount' => 180000,
            'shipping_address' => 'Jl. Raya Banyuwangi No. 12',
            'placed_at' => now(),
        ])->save();

        $item = new OrderItem;
        $item->forceFill([
            'tenant_id' => $tenant->id,
            'tenant_order_id' => $tenantOrder->id,
            'product_id' => $product->id,
            'name_snapshot' => $product->name,
            'type_snapshot' => 'good',
            'unit_price_snapshot' => 60000,
            'quantity' => $orderQty,
            'line_total' => 60000 * $orderQty,
        ])->save();

        return [$tenant, $operator, $product, $tenantOrder];
    }

    public function test_tenant_order_status_deducts_stock_idempotently_and_restocks_on_cancel(): void
    {
        [$tenant, $operator, $product, $tenantOrder] = $this->createOrderFixture(initialStock: 10, orderQty: 3);

        $this->actingAs($operator);

        // 1. Transisi ke processing -> stok terpotong 3 (10 -> 7) + tercatat 1 movement sale
        $this->patch(route('tenant.orders.update-status', [
            'tenant' => $tenant->slug,
            'order' => $tenantOrder->id,
        ]), ['status' => 'processing'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('processing', $tenantOrder->fresh()?->status);
        $this->assertSame(7, (int) $product->fresh()?->stock_qty);
        $this->assertSame(1, DB::table('product_stock_movements')
            ->where('tenant_id', $tenant->id)
            ->where('type', 'sale')
            ->count());

        // 2. Transisi lanjutan ke in_transit -> stok TIDAK terpotong ulang (idempoten)
        $this->patch(route('tenant.orders.update-status', [
            'tenant' => $tenant->slug,
            'order' => $tenantOrder->id,
        ]), ['status' => 'in_transit'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('in_transit', $tenantOrder->fresh()?->status);
        $this->assertSame(7, (int) $product->fresh()?->stock_qty);

        // 3. Pembatalan pesanan -> stok dikembalikan otomatis (7 -> 10) + tercatat movement restock
        $this->patch(route('tenant.orders.update-status', [
            'tenant' => $tenant->slug,
            'order' => $tenantOrder->id,
        ]), ['status' => 'cancelled'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $tenantOrder->fresh()?->status);
        $this->assertSame(10, (int) $product->fresh()?->stock_qty);
        $this->assertDatabaseHas('product_stock_movements', [
            'tenant_id' => $tenant->id,
            'product_id' => $product->id,
            'type' => 'restock',
            'quantity_delta' => 3,
        ]);

        // 4. Pesanan yang sudah dibatalkan tidak dapat diubah statusnya lagi
        $this->patch(route('tenant.orders.update-status', [
            'tenant' => $tenant->slug,
            'order' => $tenantOrder->id,
        ]), ['status' => 'completed'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('cancelled', $tenantOrder->fresh()?->status);
    }

    public function test_completing_order_credits_balance_only_when_not_already_settled_and_enforces_isolation(): void
    {
        // Kasus A: Belum pernah di-settle di ledger -> completion mencairkan net_amount
        [$tenantA, $operatorA, , $orderUnsettled] = $this->createOrderFixture(netAmount: 170000);

        $this->actingAs($operatorA)
            ->patch(route('tenant.orders.update-status', [
                'tenant' => $tenantA->slug,
                'order' => $orderUnsettled->id,
            ]), ['status' => 'completed'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenantA->id,
            'available_amount' => 170000,
        ]);

        // Kasus B: Sudah pernah di-settle melalui ledger sale_credit -> TIDAK boleh double-credit
        [$tenantB, $operatorB, , $orderSettled] = $this->createOrderFixture(netAmount: 250000);

        DB::table('tenant_balances')
            ->where('tenant_id', $tenantB->id)
            ->update(['available_amount' => 250000]);

        DB::table('ledger_entries')->insert([
            'tenant_id' => $tenantB->id,
            'tenant_order_id' => $orderSettled->id,
            'payment_id' => null,
            'withdrawal_id' => null,
            'idempotency_key' => 'test-settled-'.$orderSettled->id,
            'type' => 'sale_credit',
            'available_delta' => 250000,
            'held_delta' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($operatorB)
            ->patch(route('tenant.orders.update-status', [
                'tenant' => $tenantB->slug,
                'order' => $orderSettled->id,
            ]), ['status' => 'completed'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenantB->id,
            'available_amount' => 250000,
        ]);

        // Kasus C: Operator tenant A tidak boleh mengubah pesanan milik tenant B (403)
        $this->actingAs($operatorA)
            ->patch(route('tenant.orders.update-status', [
                'tenant' => $tenantB->slug,
                'order' => $orderSettled->id,
            ]), ['status' => 'processing'])
            ->assertForbidden();
    }
}
