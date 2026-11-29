<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Services\WaReminderService;
use Illuminate\Http\Request;

/** Webhook provider: signature diverifikasi di adapter (X-Signature = HMAC-SHA256 payload mentah). */
class WebhookController extends Controller
{
    public function payment(Request $request, PaymentService $payments)
    {
        $payment = $payments->handleWebhook($request->getContent(), $request->header('X-Signature'));

        return response()->json(['ok' => true, 'matched' => (bool) $payment, 'status' => $payment?->status]);
    }

    public function whatsapp(Request $request, WaReminderService $wa)
    {
        $handled = $wa->handleWebhook($request->getContent(), $request->header('X-Signature'));

        return response()->json(['ok' => true, 'handled' => $handled]);
    }
}
