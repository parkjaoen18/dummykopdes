@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', $full ? 'Audit Log' : 'Audit Operasional')
@section('content')
<form method="GET" class="card grid sm:grid-cols-3 lg:grid-cols-6 gap-3 items-end mb-4">
    <div><label class="label">Pengguna</label><input name="actor" class="input" value="{{ request('actor') }}"></div>
    <div><label class="label">Role</label><select name="role" class="select"><option value="">Semua</option>@foreach (\App\Models\User::ROLES as $k => $l)<option value="{{ $k }}" @selected(request('role')===$k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="label">Aksi</label><input name="action" class="input" value="{{ request('action') }}" placeholder="mis. void"></div>
    <div><label class="label">Objek</label><input name="object" class="input" value="{{ request('object') }}"></div>
    <div><label class="label">Dari</label><input type="date" name="from" class="input" value="{{ request('from') }}"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" class="input" value="{{ request('to') }}"></div>
    <button class="btn btn-secondary">Filter</button>
</form>
<div class="card-flat overflow-x-auto"><table class="tbl">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Sebelum → Sesudah</th><th>Alasan</th></tr></thead>
    <tbody>
    @forelse ($logs as $l)
        <tr x-data="{ o: false }"><td class="text-xs whitespace-nowrap">{{ fmt_dt($l->created_at, 'd/m/Y H:i:s') }}</td>
            <td>{{ $l->actor_name ?? '-' }}<div class="text-xs text-ink2">{{ $l->role }}</div></td>
            <td class="font-mono text-xs">{{ $l->action }}</td><td class="text-xs">{{ $l->object_type }} {{ $l->object_id }}</td>
            <td class="text-xs max-w-xs">
                @if ($l->before_masked || $l->after_masked)
                    <button class="underline text-info" @click="o = !o" x-text="o ? 'Sembunyikan' : 'Lihat'"></button>
                    <pre x-show="o" x-cloak class="mt-1 whitespace-pre-wrap break-all bg-bg p-2 rounded-md">{{ json_encode(['sebelum' => $l->before_masked, 'sesudah' => $l->after_masked], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                @else - @endif</td>
            <td class="text-xs">{{ $l->reason }}</td></tr>
    @empty
        <tr><td colspan="6" class="text-center text-ink2 py-10">Tidak ada catatan audit untuk filter ini.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $logs->links() }}</div>
<p class="text-xs text-ink2 mt-2">Audit bersifat append-only. Password, PIN, token, dan NIK tidak pernah dicatat.</p>
@endsection
