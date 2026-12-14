<?php

namespace Tests\Feature;

use App\Mail\TenantApprovedMail;
use App\Mail\TenantRegisteredMail;
use App\Mail\TenantSuspendedMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TenantOnboardingAndAdminVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_register_tenant_as_pending_and_receives_registration_email(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user);

        $response = $this->post(route('buka-toko.store'), [
            'name' => 'Banyuwangi Pet Center',
            'slug' => 'banyuwangi-pet-center',
            'latitude' => -8.2192,
            'longitude' => 114.3691,
            'max_delivery_radius_km' => 20,
        ]);

        $response->assertRedirect(route('buka-toko'))
            ->assertSessionHas('success');

        /** @var Tenant $tenant */
        $tenant = Tenant::query()->where('slug', 'banyuwangi-pet-center')->firstOrFail();

        $this->assertSame('pending', $tenant->status);
        $this->assertDatabaseHas('tenant_balances', [
            'tenant_id' => $tenant->id,
            'available_amount' => 0,
            'held_amount' => 0,
        ]);
        $this->assertDatabaseHas('user_tenant_roles', [
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'tenant',
        ]);

        Mail::assertSent(TenantRegisteredMail::class, fn (TenantRegisteredMail $mail): bool => $mail->hasTo($user->email));

        // Pengguna yang sudah punya toko tidak boleh mendaftar toko kedua
        $duplicate = $this->post(route('buka-toko.store'), [
            'name' => 'Toko Kedua',
            'slug' => 'toko-kedua',
        ]);

        $duplicate->assertRedirect(route('buka-toko'))
            ->assertSessionHas('error');

        // Selama status masih pending, akses /dashboard diarahkan kembali ke /buka-toko
        $this->get(route('dashboard'))
            ->assertRedirect(route('buka-toko'));
    }

    public function test_admin_can_approve_and_suspend_tenant_with_email_notifications(): void
    {
        Mail::fake();

        $owner = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($owner)->post(route('buka-toko.store'), [
            'name' => 'Meow Mart',
            'slug' => 'meow-mart',
            'latitude' => -8.2100,
            'longitude' => 114.3600,
            'max_delivery_radius_km' => 15,
        ])->assertRedirect(route('buka-toko'));

        /** @var Tenant $tenant */
        $tenant = Tenant::query()->where('slug', 'meow-mart')->firstOrFail();

        // Non-admin tidak boleh mengubah status tenant
        $this->actingAs($owner)
            ->post(route('admin.tenants.status', ['tenant' => $tenant->id]), ['status' => 'active'])
            ->assertForbidden();

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // Admin menyetujui tenant -> status active + TenantApprovedMail terkirim
        $this->actingAs($admin)
            ->post(route('admin.tenants.status', ['tenant' => $tenant->id]), ['status' => 'active'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'status' => 'active',
        ]);

        Mail::assertSent(TenantApprovedMail::class, fn (TenantApprovedMail $mail): bool => $mail->hasTo($owner->email));

        // Setelah aktif, pemilik toko diarahkan ke dashboard tenant saat membuka /dashboard
        $this->actingAs($owner->fresh() ?? $owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('tenant.dashboard', ['tenant' => $tenant->slug]));

        // Admin menangguhkan tenant -> status suspended + TenantSuspendedMail terkirim
        $this->actingAs($admin)
            ->post(route('admin.tenants.status', ['tenant' => $tenant->id]), ['status' => 'suspended'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'status' => 'suspended',
        ]);

        Mail::assertSent(TenantSuspendedMail::class, fn (TenantSuspendedMail $mail): bool => $mail->hasTo($owner->email));
    }
}
