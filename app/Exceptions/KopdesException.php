<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error bisnis terstruktur. Kode & pesan default ada di config/kopdes.php (errors).
 * Dirender oleh bootstrap/app.php: JSON {code,message,details,request_id} atau redirect back + flash.
 */
class KopdesException extends RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        ?string $message = null,
        public readonly array $details = [],
        public readonly int $status = 422,
    ) {
        parent::__construct($message ?? (string) config("kopdes.errors.$errorCode", $errorCode));
    }
}
