<?php

namespace App\Adapters\Payment;

use App\Exceptions\KopdesException;

/**
 * Dipakai saat PAYMENT_PROVIDER bukan "mock" tetapi provider nyata belum dipasang.
 * Ganti dengan implementasi PaymentAdapter asli (Midtrans/Xendit/dll) dan ubah binding di AppServiceProvider.
 */
class NullPaymentAdapter implements PaymentAdapter
{
    private function fail(): never
    {
        throw new KopdesException('INTEGRATION_NOT_CONNECTED', 'Provider QRIS belum terhubung.', [], 503);
    }

    public function createCharge(int $amount, string $orderRef, string $idempotencyKey): array
    {
        $this->fail();
    }

    public function getChargeStatus(string $chargeId): string
    {
        $this->fail();
    }

    public function cancelCharge(string $chargeId): string
    {
        $this->fail();
    }

    public function refundCharge(string $chargeId, int $amount, string $idempotencyKey): array
    {
        $this->fail();
    }

    public function getRefundStatus(string $refundId): string
    {
        $this->fail();
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        $this->fail();
    }
}
