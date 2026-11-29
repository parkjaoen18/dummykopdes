@extends('layouts.app')
@section('title', 'Pengajuan Warga')
@section('heading', 'Pengajuan Warga Baru')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <div class="card">
        <h2 class="mb-1">Data warga (sesuai KTP)</h2>
        <p class="text-ink2 text-sm mb-4">Warga baru bisa berutang setelah diverifikasi Manager. Kasir tidak menetapkan limit.</p>
        <form method="POST" action="{{ route('cashier.resident.store') }}" class="space-y-4" autocomplete="off">@csrf
            <div><label class="label" for="nik">NIK (16 digit)</label>
                <input id="nik" name="nik" class="input font-mono" inputmode="numeric" maxlength="16" pattern="\d{16}" value="{{ old('nik') }}" required>
                <p class="help">NIK hanya diisi di sini; setelah tersimpan hanya tampil tersamar.</p></div>
            <div><label class="label" for="nm">Nama sesuai KTP</label><input id="nm" name="name" class="input" value="{{ old('name') }}" required></div>
            <div><label class="label" for="ad">Alamat</label><textarea id="ad" name="address" class="textarea" rows="2" required>{{ old('address') }}</textarea></div>
            <div><label class="label" for="ph">Kontak aktif (HP/WA)</label><input id="ph" name="phone" class="input" inputmode="tel" value="{{ old('phone') }}" placeholder="081234567890" required></div>
            <label class="flex items-start gap-2"><input type="checkbox" name="wa_consent" value="1" class="mt-1" @checked(old('wa_consent'))>
                <span class="text-sm">Warga menyetujui menerima pengingat tagihan lewat WhatsApp.</span></label>
            <div><label class="label" for="nt">Catatan (opsional)</label><input id="nt" name="notes" class="input" value="{{ old('notes') }}"></div>
            <button class="btn btn-primary w-full">Kirim pengajuan</button>
        </form>
    </div>
    <div class="card">
        <h2 class="mb-3">Pengajuan saya</h2>
        <table class="tbl"><thead><tr><th>Nama</th><th>NIK</th><th>Status</th></tr></thead><tbody>
        @forelse ($mine as $r)
            <tr><td>{{ $r->name }}@if($r->status==='REJECTED')<div class="text-xs text-danger">Alasan: {{ $r->rejected_reason }}. Tawarkan Tunai/QRIS.</div>@endif</td>
                <td class="font-mono text-xs">{{ $r->maskedNik() }}</td><td><x-badge :s="$r->status"/></td></tr>
        @empty
            <tr><td colspan="3" class="text-center text-ink2 py-6">Belum ada pengajuan.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endsection
