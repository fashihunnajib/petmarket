<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Models\UserTenantRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantLocationSettingsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Tenant, 1: User} */
    private function createActiveTenantWithOperator(): array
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

        return [$tenant, $user];
    }

    public function test_tenant_operator_can_view_and_update_store_coordinates_and_delivery_radius(): void
    {
        [$tenant, $operator] = $this->createActiveTenantWithOperator();

        $this->actingAs($operator);

        $this->get(route('tenant.location.index', ['tenant' => $tenant->slug]))
            ->assertOk();

        $response = $this->put(route('tenant.location.update', ['tenant' => $tenant->slug]), [
            'latitude' => -8.2192,
            'longitude' => 114.3691,
            'max_delivery_radius_km' => 25,
        ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $tenant->refresh();
        $this->assertEqualsWithDelta(-8.2192, (float) $tenant->latitude, 0.0001);
        $this->assertEqualsWithDelta(114.3691, (float) $tenant->longitude, 0.0001);
        $this->assertEqualsWithDelta(25.0, (float) $tenant->max_delivery_radius_km, 0.01);
    }

    public function test_tenant_location_update_validates_radius_bounds_and_blocks_cross_tenant_operator(): void
    {
        [$tenantA, $operatorA] = $this->createActiveTenantWithOperator();
        [, $operatorB] = $this->createActiveTenantWithOperator();

        // Validasi batas radius (min 1 km, maks 100 km)
        $this->actingAs($operatorA);

        $this->put(route('tenant.location.update', ['tenant' => $tenantA->slug]), [
            'latitude' => -8.2192,
            'longitude' => 114.3691,
            'max_delivery_radius_km' => 0,
        ])->assertSessionHasErrors(['max_delivery_radius_km']);

        $this->put(route('tenant.location.update', ['tenant' => $tenantA->slug]), [
            'latitude' => -8.2192,
            'longitude' => 114.3691,
            'max_delivery_radius_km' => 150,
        ])->assertSessionHasErrors(['max_delivery_radius_km']);

        // Operator tenant lain ditolak (403)
        $this->actingAs($operatorB)
            ->put(route('tenant.location.update', ['tenant' => $tenantA->slug]), [
                'latitude' => -7.0,
                'longitude' => 110.0,
                'max_delivery_radius_km' => 10,
            ])
            ->assertForbidden();
    }
}
