<?php

namespace App\Adapters\WhatsApp;

use App\Exceptions\KopdesException;

/** Dipakai saat WA_PROVIDER bukan "mock" dan provider nyata belum dipasang. */
class NullWhatsAppAdapter implements WhatsAppAdapter
{
    public function sendTemplate(string $phone, string $templateCode, array $variables, string $idempotencyKey): array
    {
        return ['message_id' => null, 'status' => 'FAILED', 'error_code' => 'INTEGRATION_NOT_CONNECTED'];
    }

    public function getMessageStatus(string $messageId): string
    {
        return 'FAILED';
    }

    public function verifyWebhook(string $payload, ?string $signature): array
    {
        throw new KopdesException('INTEGRATION_NOT_CONNECTED', null, [], 503);
    }
}
