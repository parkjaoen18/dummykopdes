<?php

namespace App\Adapters\WhatsApp;

/**
 * Kontrak adapter WhatsApp (design.md 12.5).
 * Status ternormalisasi: QUEUED, SENT_TO_PROVIDER, DELIVERED, FAILED, OPTED_OUT
 */
interface WhatsAppAdapter
{
    /** @return array{message_id:?string, status:string, error_code:?string} */
    public function sendTemplate(string $phone, string $templateCode, array $variables, string $idempotencyKey): array;

    public function getMessageStatus(string $messageId): string;

    /** @return array{phone:string, event:string} event terverifikasi (mis. event=opt_out) */
    public function verifyWebhook(string $payload, ?string $signature): array;
}
