<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat audit append-only (design.md 8.15). Data sensitif disamarkan:
 * password/PIN/token/NIK tidak pernah disimpan.
 */
class AuditService
{
    private const SENSITIVE = ['password', 'pin', 'pin_hash', 'token', 'nik', 'nik_encrypted', 'nik_hash', 'remember_token', 'secret'];

    public static function log(
        string $action,
        ?Model $object = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?User $actor = null,
        ?string $objectType = null,
        string|int|null $objectId = null,
    ): AuditLog {
        $actor ??= auth()->user();

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'role' => $actor?->role,
            'action' => $action,
            'object_type' => $objectType ?? ($object ? class_basename($object) : null),
            'object_id' => (string) ($objectId ?? $object?->getKey() ?? ''),
            'before_masked' => $before === null ? null : self::mask($before),
            'after_masked' => $after === null ? null : self::mask($after),
            'reason' => $reason,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    public static function mask(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), self::SENSITIVE, true)) {
                $out[$k] = '[disamarkan]';
            } elseif (is_array($v)) {
                $out[$k] = self::mask($v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
