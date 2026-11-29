@extends('layouts.app')
@section('title', 'Kategori')
@section('heading', 'Kategori Produk')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card h-fit">
        <h3 class="mb-3">Tambah kategori</h3>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-3">@csrf
            <div><label class="label" for="n">Nama</label><input id="n" name="name" class="input" required></div>
            <button class="btn btn-primary w-full">Tambah</button>
        </form>
    </div>
    <div class="card-flat lg:col-span-2">
        <table class="tbl"><thead><tr><th>Kategori</th><th class="num">Produk</th><th>Status</th><th></th></tr></thead><tbody>
        @forelse ($categories as $c)
            <tr>
                <td colspan="4">
                    <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="flex items-center gap-2">@csrf @method('PUT')
                        <input name="name" value="{{ $c->name }}" class="input flex-1" aria-label="Nama kategori">
                        <span class="text-ink2 text-sm w-20 text-right">{{ $c->products_count }} produk</span>
                        <select name="status" class="select !w-32"><option value="active" @selected($c->status==='active')>Aktif</option><option value="inactive" @selected($c->status==='inactive')>Nonaktif</option></select>
                        <button class="btn btn-secondary btn-sm">Simpan</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-ink2 py-8">Belum ada kategori.</td></tr>
        @endforelse
        </tbody></table>
    </div>
</div>
@endsection
