<?php

namespace App\Support\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;

/**
 * Sumber kebenaran tunggal untuk tarif transaksi & parameter platform
 * yang dikonfigurasi Admin pada tabel `settings`.
 */
final class PlatformSettings
{
    public const DEFAULT_COMMISSION_RATE_PERCENT = 5.00;

    public const DEFAULT_TAX_RATE_PERCENT = 11.00;

    public const DEFAULT_SERVICE_FEE_RATE_PERCENT = 1.00;

    public const DEFAULT_MAX_DELIVERY_RADIUS_KM = 10.0;

    /**
     * @return array{platform_commission_rate: float, tax_rate: float, service_fee_rate: float, max_delivery_radius_km: float}
     */
    public function all(): array
    {
        $stored = Schema::hasTable('settings')
            ? Setting::query()->pluck('value', 'key')->all()
            : [];

        return [
            'platform_commission_rate' => $this->floatValue(
                $stored['platform_commission_rate'] ?? null,
                self::DEFAULT_COMMISSION_RATE_PERCENT,
            ),
            'tax_rate' => $this->floatValue(
                $stored['tax_rate'] ?? null,
                self::DEFAULT_TAX_RATE_PERCENT,
            ),
            'service_fee_rate' => $this->floatValue(
                $stored['service_fee_rate'] ?? null,
                self::DEFAULT_SERVICE_FEE_RATE_PERCENT,
            ),
            'max_delivery_radius_km' => $this->floatValue(
                $stored['max_delivery_radius_km'] ?? null,
                self::DEFAULT_MAX_DELIVERY_RADIUS_KM,
            ),
        ];
    }

    public function commissionRatePercent(): float
    {
        return $this->all()['platform_commission_rate'];
    }

    public function commissionRate(): float
    {
        return round($this->commissionRatePercent() / 100, 4);
    }

    public function taxRatePercent(): float
    {
        return $this->all()['tax_rate'];
    }

    public function taxRate(): float
    {
        return round($this->taxRatePercent() / 100, 4);
    }

    public function serviceFeeRatePercent(): float
    {
        return $this->all()['service_fee_rate'];
    }

    public function serviceFeeRate(): float
    {
        return round($this->serviceFeeRatePercent() / 100, 4);
    }

    public function maxDeliveryRadiusKm(): float
    {
        return $this->all()['max_delivery_radius_km'];
    }

    public function calculateTax(int $subtotal): int
    {
        return (int) round($subtotal * $this->taxRate());
    }

    public function calculateServiceFee(int $subtotal): int
    {
        return (int) round($subtotal * $this->serviceFeeRate());
    }

    public function calculateCommission(int $subtotal, ?float $overrideRate = null): int
    {
        return (int) round($subtotal * ($overrideRate ?? $this->commissionRate()));
    }

    public function formatPercent(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, ',', '.'), '0'), ',').'%';
    }

    private function floatValue(mixed $value, float $default): float
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return $default;
        }

        return max(0.0, (float) $value);
    }
}
