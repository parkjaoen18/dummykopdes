<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\WaReminder;
use App\Services\AuditService;
use App\Services\WaReminderService;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function index(Request $request)
    {
        $q = WaReminder::with('resident')->orderByDesc('scheduled_at');
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('manager.reminders', [
            'reminders' => $q->paginate(25)->withQueryString(),
            'enabled' => (bool) Setting::get('wa_enabled', true),
            'start' => Setting::get('wa_start'), 'end' => Setting::get('wa_end'),
            'sysStart' => Setting::get('wa_system_start'), 'sysEnd' => Setting::get('wa_system_end'),
            'status' => $request->query('status'),
        ]);
    }

    /** Manager mengubah jam kirim & aktif/nonaktif, dalam batas sistem yang ditetapkan Superadmin. */
    public function settings(Request $request)
    {
        $d = $request->validate([
            'wa_start' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'wa_end' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ]);
        $sysStart = Setting::get('wa_system_start');
        $sysEnd = Setting::get('wa_system_end');
        if ($d['wa_start'] >= $d['wa_end'] || $d['wa_start'] < $sysStart || $d['wa_end'] > $sysEnd) {
            return back()->withErrors(['wa_start' => "Jam kirim harus berurutan dan berada dalam batas sistem $sysStart–$sysEnd."]);
        }
        $before = ['wa_enabled' => Setting::get('wa_enabled'), 'wa_start' => Setting::get('wa_start'), 'wa_end' => Setting::get('wa_end')];
        $enabled = $request->boolean('wa_enabled');
        Setting::put('wa_enabled', $enabled, $this->user()->id);
        Setting::put('wa_start', $d['wa_start'], $this->user()->id);
        Setting::put('wa_end', $d['wa_end'], $this->user()->id);
        AuditService::log('settings.wa_update', null, $before, ['wa_enabled' => $enabled] + $d, null, null, 'Setting', 'wa');

        return $this->ok('Pengaturan pengingat disimpan.');
    }

    public function resend(WaReminder $reminder, WaReminderService $wa)
    {
        $wa->retry($reminder);
        AuditService::log('wa.resend', $reminder);

        return $this->ok('Pengingat dijadwalkan ulang untuk dikirim pada siklus berikutnya.');
    }
}
