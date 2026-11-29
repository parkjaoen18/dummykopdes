@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', 'Pengguna & Role')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card h-fit"><h3 class="mb-3">Tambah pengguna</h3>
        <form method="POST" action="{{ route('superadmin.users.store') }}" class="space-y-3" autocomplete="off">@csrf
            <div><label class="label">Nama</label><input name="name" class="input" value="{{ old('name') }}" required></div>
            <div><label class="label">Username</label><input name="username" class="input" value="{{ old('username') }}" required></div>
            <div><label class="label">Role</label><select name="role" class="select">@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected(old('role')===$k)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="label">Kata sandi awal (min. 8)</label><input type="password" name="password" class="input" required minlength="8" autocomplete="new-password"></div>
            <button class="btn btn-primary w-full">Tambah</button>
        </form></div>

    <div class="lg:col-span-2 space-y-3">
    @foreach ($users as $u)
        <div class="card" x-data="{ open: false }">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div><div class="font-semibold">{{ $u->name }} <span class="text-ink2 font-normal">&#64;{{ $u->username }}</span></div>
                    <div class="text-xs text-ink2">{{ $u->roleLabel() }} · login terakhir {{ $u->last_login_at ? fmt_dt($u->last_login_at) : '-' }}
                        @if (in_array($u->role, ['manager','superadmin'])) · PIN: {{ $u->pin_hash ? 'sudah diatur' : 'BELUM diatur' }} @endif</div></div>
                <div class="flex items-center gap-2"><x-badge :s="$u->status"/><button class="btn btn-secondary btn-sm" @click="open = !open">Kelola</button></div>
            </div>
            <div x-show="open" x-cloak class="mt-3 pt-3 border-t border-line grid md:grid-cols-2 gap-3">
                <form method="POST" action="{{ route('superadmin.users.update', $u) }}" class="space-y-2">@csrf @method('PUT')
                    <input name="name" class="input" value="{{ $u->name }}" required aria-label="Nama">
                    <select name="role" class="select" @disabled($u->id === auth()->id())>@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected($u->role===$k)>{{ $l }}</option>@endforeach</select>
                    <select name="status" class="select" @disabled($u->id === auth()->id())><option value="active" @selected($u->status==='active')>Aktif</option><option value="inactive" @selected($u->status==='inactive')>Nonaktif</option></select>
                    @if ($u->id === auth()->id())<input type="hidden" name="role" value="{{ $u->role }}"><input type="hidden" name="status" value="{{ $u->status }}"><p class="help">Role & status akun sendiri tidak dapat diubah.</p>@endif
                    <button class="btn btn-primary btn-sm">Simpan</button></form>
                <div class="space-y-2">
                    <form method="POST" action="{{ route('superadmin.users.password', $u) }}" class="flex gap-2" autocomplete="off">@csrf
                        <input type="password" name="password" class="input" placeholder="Kata sandi baru" minlength="8" required autocomplete="new-password"><button class="btn btn-secondary btn-sm">Reset</button></form>
                    @if (in_array($u->role, ['manager','superadmin']))
                    <form method="POST" action="{{ route('superadmin.users.pin', $u) }}" class="flex gap-2" autocomplete="off">@csrf
                        <input type="password" name="pin" class="input" placeholder="PIN 6 digit" inputmode="numeric" pattern="\d{6}" maxlength="6" required autocomplete="off"><button class="btn btn-secondary btn-sm">Atur PIN</button></form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
    </div>
</div>
@endsection
