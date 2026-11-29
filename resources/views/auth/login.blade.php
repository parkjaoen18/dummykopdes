@extends('layouts.guest')
@section('content')
<div class="card-flat p-8 shadow-sm" x-data>
    <div class="flex items-center gap-3 mb-6">
        <div class="w-12 h-12 rounded-lg bg-brand text-white text-xl font-bold flex items-center justify-center">K</div>
        <div>
            <h1 class="!text-xl">KOPDES Merah Putih</h1>
            <p class="text-sm text-ink2">POS & manajemen koperasi desa</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="banner banner-danger mb-4" role="alert"><span aria-hidden="true">✕</span><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4"
          x-data="{ busy: false }" @submit="busy = true">
        @csrf
        <div>
            <label class="label" for="username">Username</label>
            <input id="username" name="username" class="input" value="{{ old('username') }}" autocomplete="username" autofocus required>
        </div>
        <div>
            <label class="label" for="password">Kata sandi</label>
            <input id="password" type="password" name="password" class="input" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary btn-lg w-full" :disabled="busy"><span x-text="busy ? 'Memproses…' : 'Masuk'">Masuk</span></button>
    </form>
</div>
@endsection
