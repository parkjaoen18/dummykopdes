<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Verifikasi PIN Manager (design.md D-06): 6 digit, maks 5 gagal lalu kunci 15 menit,
 * otorisasi berlaku untuk satu request (pemanggil yang menjamin).
 */
class ApprovalService
{
    public function verifyManagerPin(string $managerUsername, string $pin): User
    {
        $manager = User::where('username', $managerUsername)
            ->whereIn('role', ['manager', 'superadmin'])
            ->where('status', 'active')
            ->first();

        if (! $manager || ! $manager->pin_hash) {
            throw new KopdesException('PIN_INVALID');
        }

        // Counter gagal harus tetap tersimpan walau request akhirnya ditolak,
        // jadi exception dilempar SETELAH transaksi selesai.
        $outcome = DB::transaction(function () use ($manager, $pin): User|string {
            $m = User::whereKey($manager->id)->lockForUpdate()->first();

            if ($m->pin_locked_until && $m->pin_locked_until->isFuture()) {
                AuditService::log('pin.blocked', $m, reason: 'PIN terkunci', actor: auth()->user());

                return 'PIN_LOCKED';
            }

            if (! preg_match('/^\d{6}$/', $pin) || ! Hash::check($pin, (string) $m->pin_hash)) {
                $attempts = $m->pin_failed_attempts + 1;
                $max = (int) Setting::get('pin_max_attempts', 5);
                $update = ['pin_failed_attempts' => $attempts];
                $locked = false;
                if ($attempts >= $max) {
                    $update['pin_locked_until'] = now()->addMinutes((int) Setting::get('pin_lock_minutes', 15));
                    $update['pin_failed_attempts'] = 0;
                    $locked = true;
                }
                $m->update($update);
                AuditService::log($locked ? 'pin.locked' : 'pin.failed', $m, reason: "percobaan ke-$attempts", actor: auth()->user());

                return $locked ? 'PIN_LOCKED' : 'PIN_INVALID';
            }

            $m->update(['pin_failed_attempts' => 0, 'pin_locked_until' => null]);
            AuditService::log('pin.success', $m, actor: auth()->user());

            return $m;
        });

        if (is_string($outcome)) {
            throw new KopdesException($outcome);
        }

        return $outcome;
    }
}
