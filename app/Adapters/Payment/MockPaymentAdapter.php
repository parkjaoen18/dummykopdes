<?php

namespace App\Adapters\Payment;

use App\Exceptions\KopdesException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Mock/sandbox QRIS. Status disimpan di cache dan bisa disimulasikan lewat setStatus()
 * (tombol "Simulasi" di UI saat PAYMENT_PROVIDER=mock, atau langsung di test).
 * Mode refund: Cache 'mockpay:refund_mode' = success | failed | pending.
 */
class MockPaymentAdapter implements PaymentAdapter
{
    private function key(string $id): string
    {
        return 'mockpay:'.$id;
    }

    public function createCharge(int $amount, string $orderRef, string $idempotencyKey): array
    {
        // Idempotent: key yang sama menghasilkan charge yang sama.
        $existing = Cache::get('mockpay:idem:'.$idempotencyKey);
        if ($existing) {
            $state = Cache::get($this->key($existing));

            return [
                'charge_id' => $existing,
                'qr_payload' => $state['qr_payload'],
                'expires_at' => \Illuminate\Support\Carbon::parse($state['expires_at']),
                'status' => $this->getChargeStatus($existing),
            ];
        }

        $id = 'MOCK-'.Str::upper(Str::random(12));
        $expires = now()->addMinutes((int) config('kopdes.qris_expiry_minutes', 15));
        $payload = "MOCKQRIS|{$id}|{$amount}|{$orderRef}";
        Cache::forever($this->key($id), [
            'status' => 'PENDING',
            'amount' => $amount,
            'qr_payload' => $payload,
            'expires_at' => $expires->toIso8601String(),
        ]);
        Cache::forever('mockpay:idem:'.$idempotencyKey, $id);

        return ['charge_id' => $id, 'qr_payload' => $payload, 'expires_at' => $expires, 'status' => 'PENDING'];
    }

    /** Simulasi perubahan status dari sisi provider: PENDING|SUCCEEDED|FAILED|EXPIRED|UNKNOWN */
    public function setStatus(string $chargeId, string $status): void
    {
        $state = Cache::get($this->key($chargeId));
        if (! $state) {
            throw new KopdesException('NOT_FOUND', 'Charge mock tidak ditemukan.', [], 404);
        }
        $state['status'] = $status;
        Cache::forever($this->key($chargeId), $state);
    }

    public function getChargeStatus(string $chargeId): string
    {
        $state = Cache::get($this->key($chargeId));
        if (! $state) {
            return 'UNKNOWN';
        }
        if ($state['status'] === 'PENDING' && now()->greaterThan(\Illuminate\Support\Carbon::parse($state['expires_at']))) {
            return 'EXPIRED';
        }

        return $state['status'];
    }

    public function cancelCharge(string $chargeId): string
    {
        $state = Cache::get($this->key($chargeId));
        if ($state && $state['status'] === 'PENDING') {
            $this->setStatus($chargeId, 'EXPIRED');
        }

        return $this->getChargeStatus($chargeId);
    }

    public function refundCharge(string $chargeId, int $amount, string $idempotencyKey): array
    {
        $refundId = 'MOCKREF-'.substr(md5($idempotencyKey), 0, 10);
        $mode = Cache::get('mockpay:refund_mode', 'success');
        $status = match ($mode) {
            'failed' => 'REFUND_FAILED',
            'pending' => 'REFUND_PENDING',
            default => 'REFUND_SUCCEEDED',
        };
        Cache::forever('mockpay:refund:'.$refundId, $status);

        return ['refund_id' => $refundId, 'status' => $status];
    }

    public function getRefundStatus(string $refundId): string
    {
        return (string) Cache::get('mockpay:refund:'.$refundId, 'REFUND_FAILED');
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        $expected = hash_hmac('sha256', $payload, (string) config('kopdes.webhook_secret'));
        if (! $signature || ! hash_equals($expected, $signature)) {
            throw new KopdesException('FORBIDDEN', 'Signature webhook tidak valid.', [], 401);
        }
        $data = json_decode($payload, true) ?: [];

        return [
            'charge_id' => (string) ($data['charge_id'] ?? ''),
            'status' => (string) ($data['status'] ?? 'UNKNOWN'),
        ];
    }
}
