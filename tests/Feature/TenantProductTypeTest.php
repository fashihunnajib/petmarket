<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserTenantRole;
use App\Modules\Catalog\Services\PublicCatalogQuery;
use Database\Seeders\DemoShopSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantProductTypeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Tenant, 1: User, 2: ProductCategory} */
    private function createTenantOperator(): array
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);
        $user = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        UserTenantRole::create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'operator',
        ]);

        $category = ProductCategory::factory()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Pakan & Aksesori',
            'is_active' => true,
        ]);

        return [$tenant, $user, $category];
    }

    public function test_tenant_can_store_and_filter_good_product_matching_database_enum(): void
    {
        [$tenant, $user, $category] = $this->createTenantOperator();

        $this->actingAs($user);

        $createResponse = $this->postJson(route('tenant.products.store', ['tenant' => $tenant->slug]), [
            'name' => 'Royal Canin Kitten 2kg',
            'type' => 'good',
            'category_id' => $category->id,
            'base_price' => 275000,
            'stock_qty' => 20,
            'description' => 'Pakan kering anak kucing.',
            'is_available' => true,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('product.type', 'good');

        $this->assertDatabaseHas('products', [
            'tenant_id' => $tenant->id,
            'name' => 'Royal Canin Kitten 2kg',
            'type' => 'good',
        ]);

        // Filter di portal tenant ?type=good mengembalikan produk barang tersebut
        $indexResponse = $this->getJson(route('tenant.products.index', [
            'tenant' => $tenant->slug,
            'type' => 'good',
        ]));

        $indexResponse->assertOk();
        $this->assertCount(1, $indexResponse->json('products'));
        $this->assertSame('good', $indexResponse->json('products.0.type'));

        // Produk juga ditemukan oleh katalog publik saat filter type=good
        $publicResults = app(PublicCatalogQuery::class)->browse(type: 'good');
        $this->assertSame(1, $publicResults->total());
        $this->assertSame('Royal Canin Kitten 2kg', $publicResults->items()[0]->name);
    }

    public function test_tenant_can_update_product_type_to_good_and_invalid_goods_is_rejected(): void
    {
        [$tenant, $user, $category] = $this->createTenantOperator();

        $product = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'type' => 'animal',
        ]);

        $this->actingAs($user);

        $invalidResponse = $this->postJson(route('tenant.products.store', ['tenant' => $tenant->slug]), [
            'name' => 'Produk Typo',
            'type' => 'goods',
            'category_id' => $category->id,
            'base_price' => 50000,
            'stock_qty' => 5,
        ]);

        $invalidResponse->assertUnprocessable()
            ->assertJsonValidationErrors(['type']);

        $updateResponse = $this->patchJson(route('tenant.products.update', [
            'tenant' => $tenant->slug,
            'product' => $product->id,
        ]), [
            'type' => 'good',
        ]);

        $updateResponse->assertOk();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'type' => 'good',
        ]);
    }

    public function test_demo_shop_seeder_assigns_explicit_animal_and_good_types(): void
    {
        $this->seed(DemoShopSeeder::class);

        $this->assertDatabaseHas('products', [
            'name' => 'Kucing Persia Medium',
            'type' => 'animal',
        ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Royal Canin Cat Adult 2kg',
            'type' => 'good',
        ]);

        $this->assertDatabaseHas('products', [
            'name' => 'Pasir Kucing Gumpal Wangi 10L',
            'type' => 'good',
        ]);
    }

    public function test_tenant_product_blade_views_render_good_type_values(): void
    {
        [$tenant, $user, $category] = $this->createTenantOperator();

        $goodProduct = Product::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $category->id,
            'type' => 'good',
            'name' => 'Kandang Besi L',
        ]);

        $this->actingAs($user);

        $this->get(route('tenant.products.index', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee('Barang (1)')
            ->assertSee('type=good', false)
            ->assertDontSee('type=goods', false);

        $this->get(route('tenant.products.create', ['tenant' => $tenant->slug]))
            ->assertOk()
            ->assertSee("setJenisProduk('good')", false)
            ->assertDontSee("setJenisProduk('goods')", false);

        $this->get(route('tenant.products.edit', ['tenant' => $tenant->slug, 'product' => $goodProduct->id]))
            ->assertOk()
            ->assertSee('value="good"', false)
            ->assertDontSee('value="goods"', false);
    }
}
