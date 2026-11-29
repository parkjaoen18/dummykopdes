<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    /** Aksi keamanan/sistem yang hanya terlihat oleh Superadmin (D-25). */
    private const SYSTEM_PREFIXES = ['auth.', 'user.', 'settings.', 'backup.', 'restore.', 'pin.', 'wa.template'];

    public function index(Request $request)
    {
        $full = auth()->user()->can('audit.view_full');
        $q = AuditLog::query()->orderByDesc('id');

        if (! $full) { // Manager: audit operasional saja
            $q->where(function ($w) {
                foreach (self::SYSTEM_PREFIXES as $p) {
                    $w->where('action', 'not like', $p.'%');
                }
            });
        }
        if ($v = $request->query('actor')) {
            $q->where('actor_name', 'like', "%$v%");
        }
        if ($v = $request->query('role')) {
            $q->where('role', $v);
        }
        if ($v = $request->query('action')) {
            $q->where('action', 'like', "%$v%");
        }
        if ($v = $request->query('object')) {
            $q->where('object_type', 'like', "%$v%");
        }
        if ($v = $request->query('from')) {
            $q->where('created_at', '>=', \Illuminate\Support\Carbon::parse($v, coop_tz())->startOfDay()->utc());
        }
        if ($v = $request->query('to')) {
            $q->where('created_at', '<=', \Illuminate\Support\Carbon::parse($v, coop_tz())->endOfDay()->utc());
        }

        return view('superadmin.audit', ['logs' => $q->paginate(40)->withQueryString(), 'full' => $full]);
    }
}
