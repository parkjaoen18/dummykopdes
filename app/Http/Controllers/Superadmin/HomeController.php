<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Models\WaTemplate;

class HomeController extends Controller
{
    public function index()
    {
        $incomplete = [];
        if (! Setting::get('coop_address')) {
            $incomplete[] = 'Alamat koperasi belum diisi (tampil di struk).';
        }
        if (! Setting::get('coop_contact')) {
            $incomplete[] = 'Kontak koperasi belum diisi (dipakai di pesan WA).';
        }
        if (! WaTemplate::where('code', 'reminder_due')->where('status', 'active')->exists()) {
            $incomplete[] = 'Template WA "reminder_due" belum aktif.';
        }
        if (User::where('role', 'manager')->whereNull('pin_hash')->exists()) {
            $incomplete[] = 'Ada Manager yang belum memiliki PIN otorisasi.';
        }
        if (config('kopdes.webhook_secret') === 'change-me' && app()->environment('production')) {
            $incomplete[] = 'WEBHOOK_SECRET masih default.';
        }

        return view('superadmin.home', [
            'activeUsers' => User::where('status', 'active')->count(),
            'lastLogins' => User::whereNotNull('last_login_at')->orderByDesc('last_login_at')->limit(5)->get(),
            'lastBackup' => Backup::where('status', 'BACKUP_SUCCESS')->latest()->first(),
            'audit' => AuditLog::latest('id')->limit(8)->get(),
            'integrations' => [
                'QRIS (pembayaran)' => config('kopdes.payment_provider'),
                'WhatsApp' => config('kopdes.wa_provider'),
                'Printer struk' => config('kopdes.printer_mode'),
            ],
            'maintenance' => (bool) Setting::get('maintenance_mode', false),
            'activeShifts' => Shift::where('status', 'ACTIVE')->count(),
            'incomplete' => $incomplete,
        ]);
    }
}
