<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Backup;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Backup & restore tingkat aplikasi (design.md 8.16), database-agnostic.
 * Backup = dump JSON seluruh tabel (kecuali sessions/cache/jobs) ke storage privat + checksum SHA-256.
 * Restore = hanya saat maintenance mode aktif & tidak ada shift aktif; membuat backup pra-restore;
 * seluruh restore berjalan dalam satu transaksi sehingga gagal = data lama tetap utuh.
 * Catatan: untuk produksi tetap sarankan dump MySQL native (mysqldump) terjadwal sebagai lapis kedua.
 */
class BackupService
{
    private const SKIP = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'idempotency_records'];

    private function tables(): array
    {
        $names = array_map(fn ($t) => $t['name'], Schema::getTables());

        return array_values(array_filter($names, fn ($n) => ! in_array($n, self::SKIP, true)));
    }

    public function create(?User $by, string $kind = 'MANUAL'): Backup
    {
        $backup = Backup::create(['created_by' => $by?->id, 'kind' => $kind, 'status' => 'BACKUP_RUNNING']);
        try {
            $data = ['version' => 1, 'created_at' => now()->toIso8601String(), 'tables' => []];
            foreach ($this->tables() as $t) {
                $data['tables'][$t] = DB::table($t)->get()->map(fn ($r) => (array) $r)->all();
            }
            $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $path = 'backups/kopdes-'.now()->format('Ymd-His').'-'.$backup->id.'.json';
            Storage::disk('local')->put($path, $json);
            $backup->update([
                'location' => $path, 'size' => strlen($json),
                'checksum' => hash('sha256', $json), 'status' => 'BACKUP_SUCCESS',
            ]);
            AuditService::log('backup.create', $backup, null, ['kind' => $kind, 'size' => strlen($json)], null, $by);
        } catch (Throwable $e) {
            $backup->update(['status' => 'BACKUP_FAILED', 'error' => $e->getMessage()]);
            AuditService::log('backup.failed', $backup, null, null, $e->getMessage(), $by);
        }

        return $backup->refresh();
    }

    /** Verifikasi integritas file backup sebelum dipakai. */
    public function verify(Backup $b): bool
    {
        return $b->status === 'BACKUP_SUCCESS' && $b->location && Storage::disk('local')->exists($b->location)
            && hash('sha256', Storage::disk('local')->get($b->location)) === $b->checksum;
    }

    public function restore(Backup $b, User $by, string $confirmation): void
    {
        if ($confirmation !== 'RESTORE') {
            throw new KopdesException('RESTORE_BAD_CONFIRMATION');
        }
        if (! Setting::get('maintenance_mode', false)) {
            throw new KopdesException('RESTORE_BLOCKED_NO_MAINTENANCE');
        }
        if (Shift::where('status', 'ACTIVE')->exists()) {
            throw new KopdesException('RESTORE_BLOCKED_ACTIVE_SHIFT');
        }
        if (! $this->verify($b)) {
            throw new KopdesException('RESTORE_FAILED', 'File backup tidak valid atau rusak (checksum tidak cocok). Data saat ini tidak berubah.');
        }

        $this->create($by, 'PRE_RESTORE'); // titik aman sebelum restore

        $data = json_decode(Storage::disk('local')->get($b->location), true);
        $tables = $this->tables();

        try {
            Schema::disableForeignKeyConstraints();
            DB::transaction(function () use ($data, $tables) {
                foreach ($tables as $t) {
                    DB::table($t)->delete();
                }
                foreach ($data['tables'] as $t => $rows) {
                    if (! in_array($t, $tables, true)) {
                        continue;
                    }
                    foreach (array_chunk($rows, 200) as $chunk) {
                        DB::table($t)->insert($chunk);
                    }
                }
            });
        } catch (Throwable $e) {
            Schema::enableForeignKeyConstraints();
            AuditService::log('restore.failed', $b, null, null, $e->getMessage(), $by);
            throw new KopdesException('RESTORE_FAILED');
        }
        Schema::enableForeignKeyConstraints();
        Setting::flush();
        AuditService::log('restore.success', $b, null, ['backup_id' => $b->id], null, $by);
    }
}
