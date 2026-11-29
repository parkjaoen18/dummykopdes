<?php

namespace App\Adapters\Payment;

use Carbon\CarbonInterface;

/**
 * Kontrak adapter pembayaran QRIS (design.md 12.4).
 * Status ternormalisasi: PENDING, SUCCEEDED, FAILED, EXPIRED, UNKNOWN
 * Refund: REFUND_PENDING, REFUND_SUCCEEDED, REFUND_FAILED
 */
interface PaymentAdapter
{
    /** @return array{charge_id:string, qr_payload:string, expires_at:CarbonInterface, status:string} */
    public function createCharge(int $amount, string $orderRef, string $idempotencyKey): array;

    public function getChargeStatus(string $chargeId): string;

    public function cancelCharge(string $chargeId): string;

    /** @return array{refund_id:string, status:string} */
    public function refundCharge(string $chargeId, int $amount, string $idempotencyKey): array;

    public function getRefundStatus(string $refundId): string;

    /** @return array{charge_id:string, status:string} event terverifikasi; lempar KopdesException bila signature salah. */
    public function verifyWebhook(string $payload, ?string $signature): array;
}
