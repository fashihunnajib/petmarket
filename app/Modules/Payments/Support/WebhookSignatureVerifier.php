<?php

namespace App\Modules\Payments\Support;

/**
 * Verifikasi signature webhook: HMAC-SHA256 atas RAW BODY memakai secret bersama, dibandingkan
 * dengan hash_equals (konstan-waktu). Fail-closed: tanpa secret atau signature -> ditolak.
 */
final class WebhookSignatureVerifier
{
    public function verify(string $rawBody, ?string $signature): bool
    {
        $rawSecret = config('services.qris.webhook_secret', '');
        $secret = is_string($rawSecret) ? $rawSecret : '';
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signature);
    }

    public function sign(string $rawBody): string
    {
        $rawSecret = config('services.qris.webhook_secret', '');
        $secret = is_string($rawSecret) ? $rawSecret : '';

        return hash_hmac('sha256', $rawBody, $secret);
    }
}
