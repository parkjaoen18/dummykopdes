@extends('layouts.app')
@section('title', 'Dashboard Sistem')
@section('heading', 'Dashboard Sistem')
@section('content')
@if ($maintenance)<div class="banner banner-warn mb-4"><span>!</span><div>Mode maintenance AKTIF. Hanya Superadmin yang dapat beroperasi. <a class="underline font-semibold" href="{{ route('superadmin.backup') }}">Kelola</a></div></div>@endif

<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="stat"><div class="k">Pengguna aktif</div><div class="v">{{ $activeUsers }}</div></div>
    <div class="stat"><div class="k">Shift aktif</div><div class="v">{{ $activeShifts }}</div></div>
    <div class="stat"><div class="k">Backup terakhir</div><div class="v !text-base">{{ $lastBackup ? fmt_dt($lastBackup->created_at) : 'Belum ada' }}</div>
        @unless ($lastBackup)<div class="text-xs text-danger mt-1">! Buat backup pertama</div>@endunless</div>
    <div class="stat"><div class="k">Konfigurasi</div><div class="v !text-base {{ count($incomplete) ? 'text-warn' : 'text-ok' }}">{{ count($incomplete) ? count($incomplete).' perlu dilengkapi' : 'Lengkap' }}</div></div>
</div>

@if ($incomplete)
<div class="banner banner-warn mb-4"><span>!</span><div><div class="font-semibold">Konfigurasi belum lengkap</div><ul class="list-disc ml-5">@foreach ($incomplete as $i)<li>{{ $i }}</li>@endforeach</ul></div></div>
@endif

<div class="grid lg:grid-cols-2 gap-4">
    <div class="card"><h3 class="mb-2">Status integrasi</h3>
        @foreach ($integrations as $n => $m)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm"><span>{{ $n }}</span>
                <span class="badge {{ $m === 'mock' ? 'badge-info' : 'badge-warn' }}">{{ $m === 'mock' ? 'Sandbox (mock)' : $m }}</span></div>
        @endforeach
        <a href="{{ route('superadmin.integrations') }}" class="btn btn-secondary btn-sm mt-3">Kelola integrasi</a></div>

    <div class="card"><h3 class="mb-2">Login terakhir</h3>
        @foreach ($lastLogins as $u)<div class="flex justify-between py-2 border-b border-line last:border-0 text-sm"><span>{{ $u->name }} <span class="text-ink2">({{ $u->roleLabel() }})</span></span><span class="text-ink2">{{ fmt_dt($u->last_login_at) }}</span></div>@endforeach</div>

    <div class="card lg:col-span-2"><h3 class="mb-2">Audit terbaru</h3>
        <table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th></tr></thead><tbody>
        @forelse ($audit as $a)<tr><td class="text-xs">{{ fmt_dt($a->created_at) }}</td><td>{{ $a->actor_name ?? '-' }}</td><td class="font-mono text-xs">{{ $a->action }}</td><td class="text-xs">{{ $a->object_type }} {{ $a->object_id }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-ink2 py-6">Belum ada aktivitas.</td></tr>@endforelse
        </tbody></table></div>
</div>
@endsection
