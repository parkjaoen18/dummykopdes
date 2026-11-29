<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\CreditException;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ResidentService
{
    /** Kasir mengajukan warga baru (design.md 8.10). Status PENDING_VERIFICATION. */
    public function request(User $by, array $data): Resident
    {
        $nik = preg_replace('/\s+/', '', (string) ($data['nik'] ?? ''));
        if (! preg_match('/^\d{16}$/', $nik)) {
            throw new KopdesException('INVALID_NIK');
        }
        if (Resident::where('nik_hash', Resident::hashNik($nik))->exists()) {
            throw new KopdesException('DUPLICATE_NIK');
        }

        $r = new Resident([
            'name' => trim($data['name']),
            'address' => trim($data['address']),
            'phone' => trim($data['phone']),
            'wa_consent' => (bool) ($data['wa_consent'] ?? false),
            'notes' => $data['notes'] ?? null,
            'status' => 'PENDING_VERIFICATION',
            'limit_amount' => 0,
            'created_by' => $by->id,
        ]);
        $r->setNik($nik);
        $r->save();

        AuditService::log('resident.request', $r, null, ['name' => $r->name, 'nik_last4' => $r->nik_last4], null, $by);

        return $r;
    }

    public function approve(Resident $r, User $manager, int $limit): Resident
    {
        if ($r->status !== 'PENDING_VERIFICATION') {
            throw new KopdesException('VOID_NOT_PENDING', 'Pengajuan warga sudah diproses.');
        }
        if ($limit < 0) {
            throw new KopdesException('VALIDATION_ERROR', 'Limit utang tidak boleh negatif.');
        }
        $r->update([
            'status' => 'ACTIVE',
            'limit_amount' => $limit,
            'approved_by' => $manager->id,
            'approved_at' => now(),
            'rejected_reason' => null,
        ]);
        AuditService::log('resident.approve', $r, ['status' => 'PENDING_VERIFICATION'], ['status' => 'ACTIVE', 'limit_amount' => $limit], null, $manager);

        return $r;
    }

    public function reject(Resident $r, User $manager, string $reason): Resident
    {
        if ($r->status !== 'PENDING_VERIFICATION') {
            throw new KopdesException('VOID_NOT_PENDING', 'Pengajuan warga sudah diproses.');
        }
        if (mb_strlen(trim($reason)) < 3) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan penolakan wajib diisi.');
        }
        $r->update(['status' => 'REJECTED', 'rejected_reason' => trim($reason), 'approved_by' => $manager->id, 'approved_at' => now()]);
        AuditService::log('resident.reject', $r, ['status' => 'PENDING_VERIFICATION'], ['status' => 'REJECTED'], $reason, $manager);

        return $r;
    }

    public function setLimit(Resident $r, User $manager, int $limit): Resident
    {
        if ($limit < 0) {
            throw new KopdesException('VALIDATION_ERROR', 'Limit utang tidak boleh negatif.');
        }
        $old = $r->limit_amount;
        $r->update(['limit_amount' => $limit]);
        $this->reevaluate($r);
        AuditService::log('resident.limit_change', $r, ['limit_amount' => $old], ['limit_amount' => $limit], null, $manager);

        return $r;
    }

    /** Pengecualian utang untuk SATU transaksi (D-13). Tidak membuka blokir permanen. */
    public function grantException(Resident $r, User $manager, string $reason): CreditException
    {
        if (mb_strlen(trim($reason)) < 10) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan pengecualian minimal 10 karakter.');
        }
        if (! in_array($r->status, ['ACTIVE', 'BLOCKED_OVERDUE', 'BLOCKED_LIMIT'], true)) {
            throw new KopdesException('RESIDENT_INACTIVE');
        }
        $e = CreditException::create([
            'resident_id' => $r->id,
            'approved_by' => $manager->id,
            'reason' => trim($reason),
            'expires_at' => now()->addHours((int) Setting::get('approval_ttl_hours', 24)),
        ]);
        AuditService::log('resident.credit_exception', $r, null, ['exception_id' => $e->id, 'expires_at' => $e->expires_at->toIso8601String()], $reason, $manager);

        return $e;
    }

    public function setWaOptOut(Resident $r, User $by, bool $optOut): void
    {
        $r->update(['wa_opt_out' => $optOut]);
        AuditService::log($optOut ? 'resident.wa_opt_out' : 'resident.wa_opt_in', $r, null, ['wa_opt_out' => $optOut], null, $by);
        if ($optOut) {
            \App\Models\WaReminder::where('resident_id', $r->id)->whereIn('status', ['SCHEDULED', 'QUEUED'])
                ->update(['status' => 'OPTED_OUT']);
        }
    }

    /**
     * Evaluasi ulang status blokir (design.md 8.7): tunggakan lewat jatuh tempo -> BLOCKED_OVERDUE,
     * total utang melebihi limit -> BLOCKED_LIMIT, selain itu ACTIVE. Status PENDING/INACTIVE/REJECTED tidak disentuh.
     * Blokir hanya menahan UTANG BARU.
     */
    public function reevaluate(Resident $r): Resident
    {
        if (! in_array($r->status, ['ACTIVE', 'BLOCKED_OVERDUE', 'BLOCKED_LIMIT'], true)) {
            return $r;
        }
        $today = local_now()->toDateString();
        $overdue = $r->openInvoices()->where('remaining_amount', '>', 0)->whereDate('due_date', '<', $today)->exists();
        $outstanding = $r->outstanding();

        $new = $overdue ? 'BLOCKED_OVERDUE' : ($outstanding > $r->limit_amount ? 'BLOCKED_LIMIT' : 'ACTIVE');
        $r->outstanding_amount_cache = $outstanding;
        if ($new !== $r->status) {
            $old = $r->status;
            $r->status = $new;
            $r->save();
            AuditService::log('resident.status_change', $r, ['status' => $old], ['status' => $new], 'evaluasi otomatis', null, null, null);
        } else {
            $r->save();
        }

        return $r;
    }

    public function reevaluateAll(): int
    {
        $n = 0;
        Resident::whereIn('status', ['ACTIVE', 'BLOCKED_OVERDUE', 'BLOCKED_LIMIT'])->each(function (Resident $r) use (&$n) {
            DB::transaction(fn () => $this->reevaluate($r));
            $n++;
        });

        return $n;
    }

    /** Cari warga berdasarkan NIK 16 digit (blind index) atau nama. */
    public function search(string $q, int $limit = 10)
    {
        $q = trim($q);
        $query = Resident::query();
        if (preg_match('/^\d{16}$/', $q)) {
            $query->where('nik_hash', Resident::hashNik($q));
        } else {
            $query->where('name', 'like', '%'.$q.'%');
        }

        return $query->orderBy('name')->limit($limit)->get();
    }
}
