<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Services\ProcessPaymentWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint webhook QRIS (publik, tanpa auth, di-gate signature). Memakai RAW BODY untuk
 * verifikasi HMAC — jangan pakai payload hasil parse untuk signature.
 */
final class QrisWebhookController extends Controller
{
    public function __invoke(Request $request, ProcessPaymentWebhook $processor): JsonResponse
    {
        $rawSignature = $request->header('X-Qris-Signature');
        $signature = is_string($rawSignature) ? $rawSignature : null;

        $result = $processor->handle(
            rawBody: $request->getContent(),
            signature: $signature,
        );

        return response()->json(['status' => $result['status']], $result['code']);
    }
}
