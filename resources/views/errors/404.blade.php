@extends('layouts.guest')
@section('title', 'Tidak ditemukan')
@section('content')
<div class="card-flat p-8 text-center">
    <div class="text-5xl font-bold text-brand mb-2">404</div>
    <h1 class="mb-2">Halaman tidak ditemukan</h1>
    <p class="text-ink2 mb-6">Alamat yang Anda buka tidak ada atau sudah dipindahkan.</p>
    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
</div>
@endsection
