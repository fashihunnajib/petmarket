<?php

use App\Http\Controllers\TenantRegistrationController;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Rute Beli Langsung (Checkout Satuan via CartService)

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/buka-toko', [TenantRegistrationController::class, 'create'])->name('buka-toko');
    Route::post('/buka-toko', [TenantRegistrationController::class, 'store'])->name('buka-toko.store');

    Route::get('/dashboard', function () {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('home');
        }

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        // Cari tenant milik user dari tabel user_tenant_roles yang tidak terhapus
        $tenantId = DB::table('user_tenant_roles')
            ->join('tenants', 'tenants.id', '=', 'user_tenant_roles.tenant_id')
            ->where('user_tenant_roles.user_id', $user->id)
            ->whereNull('tenants.deleted_at')
            ->value('tenants.id');

        if ($tenantId) {
            /** @var Tenant|null $tenant */
            $tenant = Tenant::find($tenantId);

            if ($tenant) {
                if ($tenant->status !== 'active') {
                    return redirect()->route('buka-toko');
                }

                return redirect()->route('tenant.dashboard', [
                    'tenant' => $tenant->slug ?? $tenant->id,
                ]);
            }
        }

        // Customer biasa langsung diarahkan ke halaman utama katalog belanja
        return redirect()->route('home');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
