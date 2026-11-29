<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\WaTemplate;
use App\Services\AuditService;
use Illuminate\Http\Request;

class IntegrationController extends Controller
{
    private const REQUIRED_VARS = ['{nama_warga}', '{nama_koperasi}', '{total_tagihan}', '{tanggal_jatuh_tempo}', '{kontak_koperasi}'];

    public function index()
    {
        $pay = config('kopdes.payment_provider');
        $wa = config('kopdes.wa_provider');

        return view('superadmin.integrations', [
            'integrations' => [
                ['name' => 'QRIS (PaymentAdapter)', 'mode' => $pay, 'connected' => $pay === 'mock' ? 'Sandbox (mock)' : 'Belum Terhubung', 'env' => 'PAYMENT_PROVIDER'],
                ['name' => 'WhatsApp (WhatsAppAdapter)', 'mode' => $wa, 'connected' => $wa === 'mock' ? 'Sandbox (mock)' : 'Belum Terhubung', 'env' => 'WA_PROVIDER'],
                ['name' => 'Printer struk', 'mode' => config('kopdes.printer_mode'), 'connected' => 'Cetak browser / PDF', 'env' => 'PRINTER_MODE'],
            ],
            'template' => WaTemplate::where('code', 'reminder_due')->first(),
            'vars' => self::REQUIRED_VARS,
        ]);
    }

    public function template(Request $request)
    {
        $d = $request->validate(['body' => 'required|string|max:1000', 'status' => 'required|in:active,inactive']);
        // Pesan tidak boleh memuat NIK / rincian belanja: hanya variabel resmi yang diizinkan.
        preg_match_all('/\{([a-z_]+)\}/', $d['body'], $m);
        $allowed = array_map(fn ($v) => trim($v, '{}'), self::REQUIRED_VARS);
        $bad = array_diff($m[1], $allowed);
        if ($bad) {
            return back()->withInput()->withErrors(['body' => 'Variabel tidak dikenal: {'.implode('}, {', $bad).'}. Gunakan hanya variabel resmi.']);
        }
        $t = WaTemplate::firstOrNew(['code' => 'reminder_due']);
        $before = $t->exists ? $t->only('body', 'status') : null;
        $t->fill($d)->save();
        AuditService::log('wa.template_update', $t, $before, $d);

        return $this->ok('Template WA disimpan.');
    }
}
