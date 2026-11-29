<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    private const KEYS = [
        'coop_name', 'coop_address', 'coop_contact', 'receipt_footer', 'timezone', 'margin_thin_pct',
        'pin_max_attempts', 'pin_lock_minutes', 'approval_ttl_hours', 'printer_paper',
        'wa_system_start', 'wa_system_end', 'audit_retention_months',
    ];

    public function index()
    {
        $values = [];
        foreach (self::KEYS as $k) {
            $values[$k] = Setting::get($k);
        }

        return view('superadmin.settings', ['v' => $values, 'timezones' => ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura']]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'coop_name' => 'required|string|max:120',
            'coop_address' => 'nullable|string|max:300',
            'coop_contact' => 'nullable|string|max:60',
            'receipt_footer' => 'nullable|string|max:200',
            'timezone' => 'required|timezone',
            'margin_thin_pct' => 'required|integer|between:0,100',
            'pin_max_attempts' => 'required|integer|between:3,10',
            'pin_lock_minutes' => 'required|integer|between:1,240',
            'approval_ttl_hours' => 'required|integer|between:1,168',
            'printer_paper' => 'required|in:58,80',
            'wa_system_start' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'wa_system_end' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'audit_retention_months' => 'required|integer|min:12|max:120',
        ]);
        if ($d['wa_system_start'] >= $d['wa_system_end']) {
            return back()->withInput()->withErrors(['wa_system_start' => 'Batas jam kirim sistem tidak valid.']);
        }
        $before = [];
        foreach (self::KEYS as $k) {
            $before[$k] = Setting::get($k);
        }
        foreach ($d as $k => $val) {
            if ($val !== null) {
                Setting::put($k, is_numeric($val) && ! in_array($k, ['coop_contact'], true) ? (int) $val : $val, $this->user()->id);
            }
        }
        AuditService::log('settings.update', null, $before, $d, null, null, 'Setting', 'system');

        return $this->ok('Pengaturan disimpan. Perubahan tidak mengubah transaksi lama.');
    }
}
