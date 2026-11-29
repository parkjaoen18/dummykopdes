@extends('layouts.guest')
@section('title', 'Maintenance')
@section('content')
<div class="card-flat p-8 text-center">
    <div class="text-5xl font-bold text-brand mb-2">503</div>
    <h1 class="mb-2">Sistem sedang maintenance</h1>
    <p class="text-ink2 mb-6">{{ $exception->getMessage() ?: 'Silakan coba beberapa saat lagi.' }}</p>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary">Keluar</button></form>
</div>
@endsection
