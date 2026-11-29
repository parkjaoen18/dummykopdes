@extends('layouts.guest')
@section('title', 'Akses ditolak')
@section('content')
<div class="card-flat p-8 text-center">
    <div class="text-5xl font-bold text-brand mb-2">403</div>
    <h1 class="mb-2">Akses ditolak</h1>
    <p class="text-ink2 mb-6">{{ $exception->getMessage() && ! str_contains($exception->getMessage(), 'This action') ? $exception->getMessage() : 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
</div>
@endsection
