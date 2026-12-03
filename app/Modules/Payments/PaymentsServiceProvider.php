<?php

namespace App\Modules\Payments;

use App\Modules\ModuleServiceProvider;
use App\Modules\Payments\Console\ReprocessFailedSettlements;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Gateways\FakeQrisGateway;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/**
 * Modul: Payments (alias `payments`).
 * Tanggung jawab: Kontrak PaymentGateway, adapter, webhook, settlement, split ledger, outbox (Modul 10-11).
 */
final class PaymentsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn (): FakeQrisGateway => new FakeQrisGateway(
            unavailable: (bool) config('services.qris.fake_unavailable'),
        ));
    }

    public function boot(): void
    {
        parent::boot();

        // Webhook provider tidak mengirim token CSRF; keaslian dijamin signature HMAC atas raw body.
        PreventRequestForgery::except('webhooks/*');

        // UC-10 alur 3a: proses ulang settlement yang gagal.
        if ($this->app->runningInConsole()) {
            $this->commands([ReprocessFailedSettlements::class]);
        }
    }

    protected function moduleAlias(): string
    {
        return 'payments';
    }
}
