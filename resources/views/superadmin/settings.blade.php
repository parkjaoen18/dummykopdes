@extends('layouts.app')
@section('title', 'Pengaturan')
@section('heading', 'Pengaturan Sistem')
@section('content')
<form method="POST" action="{{ route('superadmin.settings.update') }}" class="space-y-4 max-w-4xl">@csrf
    <div class="card grid sm:grid-cols-2 gap-4">
        <h3 class="sm:col-span-2">Identitas koperasi & struk</h3>
        <div class="sm:col-span-2"><label class="label">Nama koperasi</label><input name="coop_name" class="input" value="{{ old('coop_name', $v['coop_name']) }}" required></div>
        <div class="sm:col-span-2"><label class="label">Alamat</label><textarea name="coop_address" class="textarea" rows="2">{{ old('coop_address', $v['coop_address']) }}</textarea></div>
        <div><label class="label">Kontak</label><input name="coop_contact" class="input" value="{{ old('coop_contact', $v['coop_contact']) }}"></div>
        <div><label class="label">Ukuran kertas struk</label><select name="printer_paper" class="select"><option value="80" @selected(old('printer_paper', $v['printer_paper'])==80)>80 mm (default)</option><option value="58" @selected(old('printer_paper', $v['printer_paper'])==58)>58 mm</option></select></div>
        <div class="sm:col-span-2"><label class="label">Footer struk</label><input name="receipt_footer" class="input" value="{{ old('receipt_footer', $v['receipt_footer']) }}"></div>
    </div>
    <div class="card grid sm:grid-cols-2 gap-4">
        <h3 class="sm:col-span-2">Parameter operasional</h3>
        <div><label class="label">Zona waktu</label><select name="timezone" class="select">@foreach ($timezones as $z)<option @selected(old('timezone', $v['timezone'])===$z)>{{ $z }}</option>@endforeach</select></div>
        <div><label class="label">Ambang margin tipis (%)</label><input type="number" name="margin_thin_pct" class="input" value="{{ old('margin_thin_pct', $v['margin_thin_pct']) }}" required></div>
        <div><label class="label">Maks. percobaan PIN salah</label><input type="number" name="pin_max_attempts" class="input" value="{{ old('pin_max_attempts', $v['pin_max_attempts']) }}" required></div>
        <div><label class="label">Durasi kunci PIN (menit)</label><input type="number" name="pin_lock_minutes" class="input" value="{{ old('pin_lock_minutes', $v['pin_lock_minutes']) }}" required></div>
        <div><label class="label">Kedaluwarsa permintaan otorisasi (jam)</label><input type="number" name="approval_ttl_hours" class="input" value="{{ old('approval_ttl_hours', $v['approval_ttl_hours']) }}" required></div>
        <div><label class="label">Retensi audit (bulan, min. 12)</label><input type="number" name="audit_retention_months" class="input" value="{{ old('audit_retention_months', $v['audit_retention_months']) }}" required></div>
        <div><label class="label">Batas awal jam kirim WA (sistem)</label><input type="time" name="wa_system_start" class="input" value="{{ old('wa_system_start', $v['wa_system_start']) }}" required></div>
        <div><label class="label">Batas akhir jam kirim WA (sistem)</label><input type="time" name="wa_system_end" class="input" value="{{ old('wa_system_end', $v['wa_system_end']) }}" required></div>
    </div>
    <div class="banner banner-info"><span>i</span><div>Perubahan pengaturan tidak mengubah transaksi lama dan tercatat di audit.</div></div>
    <button class="btn btn-primary btn-lg">Simpan pengaturan</button>
</form>
@endsection
