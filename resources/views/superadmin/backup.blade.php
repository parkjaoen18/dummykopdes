@extends('layouts.app')
@section('title', 'Backup & Restore')
@section('heading', 'Backup & Restore')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="space-y-4">
        <div class="card"><h3 class="mb-2">Backup manual</h3>
            <form method="POST" action="{{ route('superadmin.backup.create') }}">@csrf<button class="btn btn-primary w-full">Buat backup sekarang</button></form>
            <p class="help mt-2">Backup terjadwal harian pukul 02:00. File disimpan di storage privat, dengan checksum SHA-256.</p></div>

        <div class="card"><h3 class="mb-2">Mode maintenance</h3>
            <p class="text-sm mb-3">Status: @if($maintenance)<span class="badge badge-warn">! Aktif</span>@else<span class="badge badge-ok">Nonaktif</span>@endif</p>
            @if ($activeShifts > 0)<div class="banner banner-warn mb-3"><span>!</span><div>Ada {{ $activeShifts }} shift aktif. Minta kasir menutup shift sebelum maintenance/restore.</div></div>@endif
            <form method="POST" action="{{ route('superadmin.backup.maintenance') }}">@csrf<input type="hidden" name="on" value="{{ $maintenance ? 0 : 1 }}">
                <button class="btn {{ $maintenance ? 'btn-success' : 'btn-secondary' }} w-full">{{ $maintenance ? 'Matikan maintenance' : 'Aktifkan maintenance' }}</button></form></div>
    </div>

    <div class="card-flat lg:col-span-2 overflow-x-auto">
        <table class="tbl"><thead><tr><th>Waktu</th><th>Jenis</th><th class="num">Ukuran</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($backups as $b)
            <tr x-data="{ r: false }"><td>{{ fmt_dt($b->created_at) }}</td><td>{{ $b->kind }}</td><td class="num">{{ number_format($b->size / 1024, 1, ',', '.') }} KB</td>
                <td>@if($b->status === 'BACKUP_SUCCESS')<span class="badge badge-ok">✓ Berhasil</span>@elseif($b->status === 'BACKUP_FAILED')<span class="badge badge-danger" title="{{ $b->error }}">✕ Gagal</span>@else<span class="badge badge-info">Berjalan</span>@endif</td>
                <td class="text-right">
                    @if ($b->status === 'BACKUP_SUCCESS')
                        <a class="btn btn-secondary btn-sm" href="{{ route('superadmin.backup.download', $b) }}">Unduh</a>
                        @can('restore.manage')<button class="btn btn-danger btn-sm" @click="r = !r">Restore</button>@endcan
                    @endif
                    @if ($b->status === 'BACKUP_SUCCESS')
                    <form x-show="r" x-cloak method="POST" action="{{ route('superadmin.backup.restore', $b) }}" class="mt-2 p-3 bg-danger-soft rounded-md text-left whitespace-normal" onsubmit="return confirm('Restore akan MENGGANTI seluruh data saat ini. Lanjutkan?')">@csrf <x-idem/>
                        <p class="text-sm text-danger font-semibold mb-2">Restore mengganti seluruh data. Backup pra-restore dibuat otomatis. Wajib: mode maintenance aktif & tidak ada shift aktif.</p>
                        <input name="confirmation" class="input" placeholder="Ketik RESTORE untuk konfirmasi" required autocomplete="off">
                        <button class="btn btn-danger btn-sm mt-2">Jalankan restore</button></form>
                    @endif
                </td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-ink2 py-10">Belum ada backup.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endsection
