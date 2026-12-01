<?php

namespace Tests\Feature;

use App\Models\CommissionScheme;
use App\Models\CustomerSession;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Models\User;
use App\Models\UserTenantRole;
use App\Modules\Ordering\Data\CheckoutDetails;
use App\Modules\Ordering\Services\CartService;
use App\Modules\Ordering\Services\CheckoutService;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Data\PaymentChargeRequest;
use App\Modules\Payments\Data\QrisCharge;
use App\Modules\Payments\Gateways\FakeQrisGateway;
use App\Modules\Payments\Services\PaymentService;
use App\Support\Settings\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformSettingsOrderIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    public function test_default_platform_settings_are_applied_to_cart_checkout_and_commission_fallback(): void
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'base_price' => 100000,
            'stock_qty' => 10,
            'is_available' => true,
        ]);

        $customer = User::factory()->create(['role' => null, 'status' => 'active']);
        $session = new CustomerSession;
        $session->forceFill([
            'user_id' => $customer->id,
            'tenant_id' => $tenant->id,
            'session_token_hash' => hash('sha256', 'default-settings-sess'),
            'status' => 'active',
            'expires_at' => now()->addHours(4),
        ])->save();

        app(CartService::class)->add($session, $product->id, 1);
        $cartView = app(CartService::class)->view($session);

        // Default PlatformSettings: Pajak 11%, Biaya layanan 1%, Komisi 5%
        $this->assertSame(100000, $cartView->subtotal);
        $this->assertSame(11000, $cartView->taxAmount);
        $this->assertSame(1000, $cartView->serviceFeeAmount);
        $this->assertSame(112000, $cartView->grandTotal());

        $result = app(CheckoutService::class)->checkout(
            $session,
            (string) Str::uuid(),
            null,
            new CheckoutDetails(CheckoutDetails::DELIVERY, 'Budi', '628123456789', 'Jl. Melati 1'),
        );

        $order = $result->order;
        $tenantOrder = TenantOrder::query()->withoutGlobalScope('tenant')->where('order_id', $order->id)->sole();

        $this->assertSame(11000, $order->tax_amount);
        $this->assertSame(1000, $order->service_fee_amount);
        $this->assertSame(112000, $order->grand_total_amount);
        $this->assertSame('0.0500', (string) $tenantOrder->commission_rate_snapshot);
        $this->assertSame(5000, $tenantOrder->commission_amount);
        $this->assertSame(95000, $tenantOrder->net_amount);
    }

    public function test_admin_settings_update_propagates_to_cart_checkout_qris_and_tenant_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create([
            'slug' => 'toko-uji',
            'status' => 'active',
        ]);

        $tenantOperator = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        UserTenantRole::create([
            'user_id' => $tenantOperator->id,
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);

        // Skema lama dari seeder/historis: 15%
        $oldScheme = CommissionScheme::factory()->create([
            'tenant_id' => $tenant->id,
            'commission_rate' => 0.1500,
            'valid_from' => now()->subMonth(),
            'valid_to' => null,
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'base_price' => 100000,
            'stock_qty' => 10,
            'is_available' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'platform_commission_rate' => '8',
                'tax_rate' => '12',
                'service_fee_rate' => '2.5',
                'max_delivery_radius_km' => '20',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertNotNull($oldScheme->fresh()?->valid_to);
        $this->assertTrue(
            CommissionScheme::query()
                ->withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->whereNull('valid_to')
                ->where('commission_rate', '0.0800')
                ->exists()
        );

        $customer = User::factory()->create(['role' => null, 'status' => 'active']);
        $session = new CustomerSession;
        $session->forceFill([
            'user_id' => $customer->id,
            'tenant_id' => $tenant->id,
            'session_token_hash' => hash('sha256', 'updated-settings-sess'),
            'status' => 'active',
            'expires_at' => now()->addHours(4),
        ])->save();

        app(CartService::class)->add($session, $product->id, 1);

        $cartView = app(CartService::class)->view($session);
        $this->assertSame(12000, $cartView->taxAmount);
        $this->assertSame(2500, $cartView->serviceFeeAmount);
        $this->assertSame(114500, $cartView->grandTotal());

        Livewire::actingAs($customer)
            ->test('ordering::cart', ['marketSlug' => $tenant->slug])
            ->assertSee('Pajak (12%)')
            ->assertSee('Biaya layanan (2,5%)')
            ->assertSee('114.500');

        Livewire::actingAs($customer)
            ->test('ordering::checkout', ['shopSlug' => $tenant->slug])
            ->assertSee('Pajak (12%)')
            ->assertSee('Rp12.000')
            ->assertSee('Biaya layanan (2,5%)')
            ->assertSee('Rp2.500')
            ->assertSee('Rp114.500');

        $result = app(CheckoutService::class)->checkout(
            $session,
            (string) Str::uuid(),
            null,
            new CheckoutDetails(CheckoutDetails::DELIVERY, 'Siti', '628123456788', 'Jl. Mawar 2'),
        );

        $order = $result->order;
        $tenantOrder = TenantOrder::query()->withoutGlobalScope('tenant')->where('order_id', $order->id)->sole();

        $this->assertSame(12000, $order->tax_amount);
        $this->assertSame(2500, $order->service_fee_amount);
        $this->assertSame(114500, $order->grand_total_amount);
        $this->assertSame('0.0800', (string) $tenantOrder->commission_rate_snapshot);
        $this->assertSame(8000, $tenantOrder->commission_amount);
        $this->assertSame(92000, $tenantOrder->net_amount);

        // Pastikan QRIS split membawa rincian yang sama
        $spy = new class implements PaymentGateway
        {
            /** @var list<PaymentChargeRequest> */
            public array $requests = [];

            public function createQrisCharge(PaymentChargeRequest $request): QrisCharge
            {
                $this->requests[] = $request;

                return (new FakeQrisGateway)->createQrisCharge($request);
            }

            public function name(): string
            {
                return 'spy';
            }

            public function isSandbox(): bool
            {
                return true;
            }
        };
        $this->app->instance(PaymentGateway::class, $spy);

        $payment = app(PaymentService::class)->initiate($order);
        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertSame(114500, $payment->amount);
        $this->assertCount(1, $spy->requests);
        $this->assertSame([
            [
                'tenant_id' => $tenant->id,
                'gross' => 114500,
                'commission' => 8000,
                'net' => 92000,
            ],
        ], $spy->requests[0]->splits);

        // Panel pengaturan toko menampilkan tarif terbaru dari Admin
        $this->actingAs($tenantOperator)
            ->get(route('tenant.settings.index', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('12%')
            ->assertSee('2,5%')
            ->assertSee('8%');
    }

    public function test_changing_platform_settings_does_not_alter_existing_orders(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::factory()->create(['status' => 'active']);
        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'base_price' => 100000,
            'stock_qty' => 20,
            'is_available' => true,
        ]);

        // Periode 1: Komisi 8%, Pajak 12%, Biaya layanan 2%
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'platform_commission_rate' => '8',
            'tax_rate' => '12',
            'service_fee_rate' => '2',
            'max_delivery_radius_km' => '10',
        ]);

        $customer = User::factory()->create(['role' => null, 'status' => 'active']);
        $session = new CustomerSession;
        $session->forceFill([
            'user_id' => $customer->id,
            'tenant_id' => $tenant->id,
            'session_token_hash' => hash('sha256', 'immutability-sess'),
            'status' => 'active',
            'expires_at' => now()->addHours(4),
        ])->save();

        app(CartService::class)->add($session, $product->id, 1);
        $order1 = app(CheckoutService::class)->checkout(
            $session,
            (string) Str::uuid(),
            null,
            new CheckoutDetails(CheckoutDetails::DELIVERY, 'Adi', '628123456701', 'Jl. Kenanga 1'),
        )->order;

        // Periode 2: Admin ubah menjadi Komisi 15%, Pajak 5%, Biaya layanan 1%
        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'platform_commission_rate' => '15',
            'tax_rate' => '5',
            'service_fee_rate' => '1',
            'max_delivery_radius_km' => '10',
        ]);

        app(CartService::class)->add($session, $product->id, 1);
        $order2 = app(CheckoutService::class)->checkout(
            $session,
            (string) Str::uuid(),
            null,
            new CheckoutDetails(CheckoutDetails::DELIVERY, 'Adi', '628123456701', 'Jl. Kenanga 1'),
        )->order;

        $to1 = TenantOrder::query()->withoutGlobalScope('tenant')->where('order_id', $order1->id)->sole();
        $to2 = TenantOrder::query()->withoutGlobalScope('tenant')->where('order_id', $order2->id)->sole();

        // Order #1 tetap snapshot lama
        $this->assertSame(12000, $order1->fresh()?->tax_amount);
        $this->assertSame(2000, $order1->fresh()?->service_fee_amount);
        $this->assertSame(114000, $order1->fresh()?->grand_total_amount);
        $this->assertSame('0.0800', (string) $to1->commission_rate_snapshot);
        $this->assertSame(8000, $to1->commission_amount);
        $this->assertSame(92000, $to1->net_amount);

        // Order #2 memakai tarif baru
        $this->assertSame(5000, $order2->tax_amount);
        $this->assertSame(1000, $order2->service_fee_amount);
        $this->assertSame(106000, $order2->grand_total_amount);
        $this->assertSame('0.1500', (string) $to2->commission_rate_snapshot);
        $this->assertSame(15000, $to2->commission_amount);
        $this->assertSame(85000, $to2->net_amount);
    }

    public function test_new_tenant_created_by_admin_inherits_platform_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('admin.settings.update'), [
            'platform_commission_rate' => '7',
            'tax_rate' => '10',
            'service_fee_rate' => '1.5',
            'max_delivery_radius_km' => '25',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tenants.store'), [
                'name' => 'PetShop Baru',
                'code' => 'PSB01',
                'slug' => 'petshop-baru',
                'latitude' => '-8.2192',
                'longitude' => '114.3692',
                'status' => 'active',
                'owner_mode' => 'new',
                'owner_name' => 'Owner Baru',
                'owner_email' => 'ownerbaru@petmarket.test',
                'owner_password' => 'password123',
            ])
            ->assertRedirect(route('admin.tenants.index'));

        $tenant = Tenant::query()->where('code', 'PSB01')->firstOrFail();

        $this->assertSame('0.1000', (string) $tenant->tax_rate);
        $this->assertSame('0.0150', (string) $tenant->service_fee_rate);
        $this->assertSame('25.00', (string) $tenant->max_delivery_radius_km);

        $scheme = CommissionScheme::query()
            ->withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereNull('valid_to')
            ->sole();

        $this->assertSame('0.0700', (string) $scheme->commission_rate);
        $this->assertSame(0.07, app(PlatformSettings::class)->commissionRate());
    }
}
