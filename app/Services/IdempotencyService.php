<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\IdempotencyRecord;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Throwable;

/**
 * Idempotency (design.md 12.3). Key yang sama -> hasil operasi yang sama, tanpa efek dobel.
 * Operasi yang GAGAL tidak disimpan sehingga boleh dicoba ulang dengan key yang sama.
 */
class IdempotencyService
{
    /** Ambil key dari header Idempotency-Key atau input idempotency_key; wajib ada. */
    public static function keyFrom(Request $request): string
    {
        $key = $request->header('Idempotency-Key') ?: $request->input('idempotency_key');
        if (! is_string($key) || strlen($key) < 8 || strlen($key) > 120) {
            throw new KopdesException('IDEMPOTENCY_KEY_REQUIRED', null, [], 400);
        }

        return $key;
    }

    /**
     * @param  callable():array  $fn  harus mengembalikan array JSON-serializable
     */
    public function run(string $action, string $key, ?int $userId, array $payload, callable $fn): array
    {
        $this->purgeExpired();
        $hash = hash('sha256', json_encode($payload));

        $existing = IdempotencyRecord::where('key', $key)->first();
        if ($existing) {
            return $this->replay($existing, $action, $userId);
        }

        try {
            $record = IdempotencyRecord::create([
                'key' => $key,
                'user_id' => $userId,
                'action' => $action,
                'request_hash' => $hash,
                'status' => 'PROCESSING',
                'expires_at' => now()->addHours((int) config('kopdes.idempotency_retention_hours', 24)),
            ]);
        } catch (QueryException) {
            // Balapan: request paralel dengan key sama sudah membuat record.
            $existing = IdempotencyRecord::where('key', $key)->first();
            if ($existing) {
                return $this->replay($existing, $action, $userId);
            }
            throw new KopdesException('IDEMPOTENCY_IN_PROGRESS', null, [], 409);
        }

        try {
            $result = $fn();
        } catch (Throwable $e) {
            $record->delete(); // gagal -> boleh retry dengan key yang sama
            throw $e;
        }

        $record->update(['status' => 'COMPLETED', 'response_payload' => json_encode($result)]);

        return $result;
    }

    private function replay(IdempotencyRecord $rec, string $action, ?int $userId): array
    {
        if ($rec->action !== $action || $rec->user_id !== $userId) {
            throw new KopdesException('IDEMPOTENCY_CONFLICT', null, [], 409);
        }
        if ($rec->status !== 'COMPLETED') {
            throw new KopdesException('IDEMPOTENCY_IN_PROGRESS', null, [], 409);
        }

        return json_decode((string) $rec->response_payload, true) ?? [];
    }

    private function purgeExpired(): void
    {
        IdempotencyRecord::where('expires_at', '<', now())->delete();
    }
}
