<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Modules\Admin\Services\AuditLogger;
use App\Support\Settings\PlatformSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    public function __construct(
        private PlatformSettings $platformSettings,
        private AuditLogger $audit,
    ) {}

    public function index(): View
    {
        $settings = $this->platformSettings->all();

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'service_fee_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_delivery_radius_km' => ['required', 'numeric', 'min:0'],
        ]);

        $before = $this->platformSettings->all();

        DB::transaction(function () use ($validated, $before): void {
            foreach ($validated as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $value]
                );
            }

            $commissionDecimal = number_format((float) $validated['platform_commission_rate'] / 100, 4, '.', '');
            $taxDecimal = number_format((float) $validated['tax_rate'] / 100, 4, '.', '');
            $serviceFeeDecimal = number_format((float) $validated['service_fee_rate'] / 100, 4, '.', '');

            if (Schema::hasTable('tenants')) {
                Tenant::query()->update([
                    'tax_rate' => $taxDecimal,
                    'service_fee_rate' => $serviceFeeDecimal,
                ]);
            }

            if (Schema::hasTable('commission_schemes')) {
                $now = now();
                $closedAt = $now->copy()->subSecond();

                DB::table('commission_schemes')
                    ->where(static function ($query) use ($now): void {
                        $query->whereNull('valid_to')
                            ->orWhere('valid_to', '>', $now);
                    })
                    ->update([
                        'valid_to' => $closedAt,
                        'updated_at' => $now,
                    ]);

                $tenantIds = Tenant::query()->pluck('id');
                foreach ($tenantIds as $tenantId) {
                    DB::table('commission_schemes')->insert([
                        'tenant_id' => $tenantId,
                        'commission_rate' => $commissionDecimal,
                        'valid_from' => $now,
                        'valid_to' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $this->audit->record(
                entity: 'setting',
                entityId: 'platform',
                action: 'updated',
                before: $before,
                after: [
                    'platform_commission_rate' => (float) $validated['platform_commission_rate'],
                    'tax_rate' => (float) $validated['tax_rate'],
                    'service_fee_rate' => (float) $validated['service_fee_rate'],
                    'max_delivery_radius_km' => (float) $validated['max_delivery_radius_km'],
                ],
            );
        });

        return redirect()
            ->back()
            ->with('status', 'Pengaturan platform dan tarif transaksi berhasil diperbarui dan diterapkan ke pesanan baru.');
    }
}
