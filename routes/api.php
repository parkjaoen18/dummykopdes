<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Webhook provider eksternal: tanpa session user, wajib signature (X-Signature = HMAC-SHA256 payload).
// Prefix /api/v1 diatur di bootstrap/app.php.
Route::middleware('throttle:120,1')->group(function () {
    Route::post('/webhooks/payment', [WebhookController::class, 'payment'])->name('webhook.payment');
    Route::post('/webhooks/whatsapp', [WebhookController::class, 'whatsapp'])->name('webhook.whatsapp');
});
