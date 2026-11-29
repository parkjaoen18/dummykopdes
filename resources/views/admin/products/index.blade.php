@extends('layouts.app')
@section('title', 'Produk')
@section('heading', 'Produk')
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-4">
    <form class="flex gap-2 flex-1 min-w-[240px]" method="GET">
        <input name="q" value="{{ request('q') }}" class="input" placeholder="Cari nama / kode…">
        <label class="flex items-center gap-1 text-sm whitespace-nowrap"><input type="checkbox" name="low" value="1" @checked(request('low')) onchange="this.form.submit()"> Stok kritis</label>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">+ Produk baru</a>
</div>
<div class="card-flat overflow-x-auto">
    <table class="tbl">
        <thead><tr><th>Produk</th><th>Kategori</th><th class="num">Stok</th><th class="num">HPP acuan</th><th>Satuan jual</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td><div class="font-semibold">{{ $p->name }}</div><div class="text-xs font-mono text-ink2">{{ $p->internal_code }}</div></td>
                <td>{{ $p->category?->name ?? '-' }}</td>
                <td class="num font-semibold">{{ $p->stock }} {{ $p->base_unit }} @if($p->isLowStock())<x-badge s="KRITIS"/>@endif</td>
                <td class="num">{{ $p->hpp_reference !== null ? rupiah($p->hpp_reference) : '-' }}</td>
                <td class="text-xs">@foreach ($p->units->where('status','active') as $u){{ $u->unit_name }} ({{ rupiah($u->sell_price) }})@if(! $loop->last), @endif @endforeach
                    @foreach ($p->marginFlags() as $f)<div class="mt-1"><x-badge :s="$f['flag']"/> <span class="text-ink2">{{ $f['unit'] }}</span></div>@endforeach</td>
                <td><x-badge :s="$p->status"/></td>
                <td class="text-right"><a class="btn btn-secondary btn-sm" href="{{ route('admin.products.edit', $p) }}">Ubah</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-ink2 py-10">Belum ada produk. Tambahkan produk pertama Anda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
