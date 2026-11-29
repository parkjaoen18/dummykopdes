<?php

namespace App\Http\Controllers\Superadmin;

use App\Exceptions\KopdesException;
use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\IdempotencyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BackupController extends Controller
{
    public function __construct(private BackupService $backups, private IdempotencyService $idem) {}

    public function index()
    {
        return view('superadmin.backup', [
            'backups' => Backup::latest()->limit(30)->get(),
            'maintenance' => (bool) Setting::get('maintenance_mode', false),
            'activeShifts' => Shift::where('status', 'ACTIVE')->count(),
        ]);
    }

    public function create()
    {
        $b = $this->backups->create($this->user(), 'MANUAL');

        return back()->with($b->status === 'BACKUP_SUCCESS' ? 'success' : 'error', $b->status === 'BACKUP_SUCCESS' ? 'Backup berhasil dibuat.' : 'Backup gagal: '.$b->error);
    }

    public function download(Backup $backup)
    {
        abort_unless($backup->status === 'BACKUP_SUCCESS' && $backup->location, 404);
        AuditService::log('backup.download', $backup);

        return Storage::disk('local')->download($backup->location);
    }

    public function maintenance(Request $request)
    {
        $on = $request->boolean('on');
        if ($on && Shift::where('status', 'ACTIVE')->exists()) {
            throw new KopdesException('RESTORE_BLOCKED_ACTIVE_SHIFT', 'Maintenance tidak bisa diaktifkan: masih ada shift aktif. Minta kasir menutup shift.');
        }
        Setting::put('maintenance_mode', $on, $this->user()->id);
        AuditService::log('settings.maintenance', null, null, ['maintenance_mode' => $on], null, null, 'Setting', 'maintenance_mode');

        return $this->ok($on ? 'Mode maintenance aktif. Hanya Superadmin yang dapat beroperasi.' : 'Mode maintenance dimatikan.');
    }

    public function restore(Request $request, Backup $backup)
    {
        $d = $request->validate(['confirmation' => 'required|string']);
        $key = IdempotencyService::keyFrom($request);
        $u = $this->user();
        $this->idem->run('restore', $key, $u->id, ['backup' => $backup->id], function () use ($backup, $u, $d) {
            $this->backups->restore($backup, $u, $d['confirmation']);

            return ['ok' => true];
        });

        return $this->ok('Restore berhasil. Matikan mode maintenance setelah memeriksa data.');
    }
}
