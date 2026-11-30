<?php

namespace Tests\Feature;

use App\Models\CustomerSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Modules\Ordering\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Livewire\Livewire;
use Tests\TestCase;

class GuestCartCheckoutRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb();
    }

    private function createActiveShopWithProduct(): array
    {
        $tenant = Tenant::factory()->create([
            'name' => 'PetShop Utama',
            'slug' => 'petshop-utama',
            'status' => 'active',
        ]);

        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Whiskas Ocean Fish 1kg',
            'base_price' => 45000,
            'stock_qty' => 10,
            'is_available' => true,
        ]);

        return [$tenant, $product];
    }

    public function test_guest_can_browse_shop_catalog_and_sees_login_links_for_shopping(): void
    {
        [$tenant, $product] = $this->createActiveShopWithProduct();

        $loginWithRedirect = route('login', ['redirect' => '/toko/'.$tenant->slug]);

        $this->get(route('customer.home', ['shop' => $tenant->slug]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($loginWithRedirect, false)
            ->assertDontSee('action="'.route('customer.checkout.direct').'"', false);
    }

    public function test_guest_cannot_access_checkout_page_or_direct_checkout(): void
    {
        [$tenant, $product] = $this->createActiveShopWithProduct();

        $this->get(route('customer.checkout', ['shop' => $tenant->slug]))
            ->assertRedirect(route('login'));

        $this->post(route('customer.checkout.direct'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('login'));

        $this->assertSame(0, CustomerSession::query()->count());
        $this->assertSame(0, Order::query()->count());
    }

    public function test_guest_cannot_trigger_cart_livewire_actions(): void
    {
        [$tenant, $product] = $this->createActiveShopWithProduct();
        $expectedLogin = route('login', ['redirect' => '/toko/'.$tenant->slug]);

        Livewire::test('ordering::cart', ['marketSlug' => $tenant->slug])
            ->call('add', $product->id)
            ->assertRedirect($expectedLogin)
            ->assertSessionHas('auth_notice');

        Livewire::test('ordering::cart', ['marketSlug' => $tenant->slug])
            ->call('proceedCheckout')
            ->assertRedirect($expectedLogin)
            ->assertSessionHas('auth_notice');

        Livewire::test('ordering::cart', ['marketSlug' => $tenant->slug])
            ->call('checkoutSingle', 'fake-line-key')
            ->assertRedirect($expectedLogin)
            ->assertSessionHas('auth_notice');

        $this->assertSame(0, CustomerSession::query()->count());
        $this->assertSame([], Redis::keys('cart:*'));
    }

    public function test_guest_cannot_mount_or_confirm_checkout_livewire(): void
    {
        [$tenant, $product] = $this->createActiveShopWithProduct();
        $expectedLogin = route('login', ['redirect' => '/toko/'.$tenant->slug]);

        Livewire::test('ordering::checkout', ['shopSlug' => $tenant->slug])
            ->assertRedirect($expectedLogin)
            ->assertSessionHas('auth_notice');

        // Simulasikan pengguna sempat membuka checkout lalu sesi login berakhir sebelum confirm()
        $customer = User::factory()->create(['role' => null, 'status' => 'active']);
        $session = new CustomerSession;
        $session->forceFill([
            'user_id' => $customer->id,
            'session_token_hash' => hash('sha256', 'logout-mid-checkout'),
            'status' => 'active',
            'expires_at' => now()->addHours(4),
        ])->save();

        app(CartService::class)->add($session, $product->id, 1);

        $component = Livewire::actingAs($customer)
            ->test('ordering::checkout', ['shopSlug' => $tenant->slug])
            ->assertOk();

        auth()->logout();

        $component->call('confirm')
            ->assertRedirect($expectedLogin)
            ->assertSessionHas('auth_notice');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_customer_returns_to_shop_after_login_and_can_add_to_cart_and_checkout(): void
    {
        [$tenant, $product] = $this->createActiveShopWithProduct();

        $customer = User::factory()->create([
            'role' => null,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $loginResponse = $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'password',
            'redirect' => '/toko/'.$tenant->slug,
        ]);

        $loginResponse->assertRedirect(route('customer.home', ['shop' => $tenant->slug]));
        $this->assertAuthenticatedAs($customer);

        $directResponse = $this->actingAs($customer)
            ->post(route('customer.checkout.direct'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ]);

        $directResponse->assertRedirect(route('customer.checkout', ['shop' => $tenant->slug]));

        $session = CustomerSession::query()->where('user_id', $customer->id)->sole();
        $this->assertSame(1, Redis::exists('cart:'.$session->id));

        $this->actingAs($customer)
            ->get(route('customer.checkout', ['shop' => $tenant->slug]))
            ->assertOk()
            ->assertSeeLivewire('ordering::checkout');
    }

    public function test_customer_redirected_from_checkout_returns_to_intended_checkout_after_login(): void
    {
        [$tenant] = $this->createActiveShopWithProduct();

        $customer = User::factory()->create([
            'role' => null,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $checkoutUrl = route('customer.checkout', ['shop' => $tenant->slug]);

        $this->get($checkoutUrl)
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect($checkoutUrl);
    }
}
