<?php

namespace App\Adapters\WhatsApp;

use App\Exceptions\KopdesException;
use Illuminate\Support\Facades\Cache;

/**
 * Mock WA. Mode kirim: Cache 'mockwa:mode' = sent | failed | delivered.
 * Pesan terkirim dicatat di Cache 'mockwa:outbox' (array) agar bisa diperiksa di test.
 */
class MockWhatsAppAdapter implements WhatsAppAdapter
{
    public function sendTemplate(string $phone, string $templateCode, array $variables, string $idempotencyKey): array
    {
        $mode = Cache::get('mockwa:mode', 'sent');
        if ($mode === 'failed') {
            return ['message_id' => null, 'status' => 'FAILED', 'error_code' => 'MOCK_FAILED'];
        }

        $id = 'MOCKWA-'.substr(md5($idempotencyKey), 0, 12);
        $outbox = Cache::get('mockwa:outbox', []);
        $outbox[] = ['phone' => $phone, 'template' => $templateCode, 'variables' => $variables, 'message_id' => $id];
        Cache::forever('mockwa:outbox', $outbox);

        return [
            'message_id' => $id,
            'status' => $mode === 'delivered' ? 'DELIVERED' : 'SENT_TO_PROVIDER',
            'error_code' => null,
        ];
    }

    public function getMessageStatus(string $messageId): string
    {
        return 'SENT_TO_PROVIDER';
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        $expected = hash_hmac('sha256', $payload, (string) config('kopdes.webhook_secret'));
        if (! $signature || ! hash_equals($expected, $signature)) {
            throw new KopdesException('FORBIDDEN', 'Signature webhook tidak valid.', [], 401);
        }
        $data = json_decode($payload, true) ?: [];

        return ['phone' => (string) ($data['phone'] ?? ''), 'event' => (string) ($data['event'] ?? '')];
    }
}
