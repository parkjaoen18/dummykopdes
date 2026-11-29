@extends('layouts.app')
@section('title', 'Dashboard Gudang')
@section('heading', 'Dashboard Gudang')
@section('content')
<div class="grid sm:grid-cols-3 gap-4 mb-4">
    <div class="stat"><div class="k">Stok kritis</div><div class="v {{ $low->count() ? 'text-danger' : '' }}">{{ $low->count() }}</div></div>
    <div class="stat"><div class="k">Penyesuaian menunggu</div><div class="v">{{ $pending->count() }}</div></div>
    <div class="stat"><div class="k">Nilai stok (HPP acuan)</div><div class="v">{{ rupiah($stockValue) }}</div></div>
</div>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="card">
        <h3 class="mb-2">Stok kritis</h3>
        <table class="tbl"><thead><tr><th>Produk</th><th class="num">Stok</th><th class="num">Min.</th><th></th></tr></thead><tbody>
        @forelse ($low as $p)
            <tr><td>{{ $p->name }}</td><td class="num font-semibold">{{ $p->stock }} {{ $p->base_unit }}</td><td class="num">{{ $p->min_stock }}</td><td><x-badge s="KRITIS"/></td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-ink2 py-6">Semua stok aman.</td></tr>
        @endforelse
        </tbody></table>
    </div>

    <div class="card">
        <h3 class="mb-2">Peringatan margin / HPP</h3>
        <table class="tbl"><thead><tr><th>Produk</th><th>Satuan</th><th>Peringatan</th></tr></thead><tbody>
        @forelse ($flagged as $f)
            @foreach ($f['flags'] as $fl)
                <tr><td>{{ $f['product']->name }}</td><td>{{ $fl['unit'] }}</td><td><x-badge :s="$fl['flag']"/></td></tr>
            @endforeach
        @empty
            <tr><td colspan="3" class="text-center text-ink2 py-6">Tidak ada peringatan.</td></tr>
        @endforelse
        </tbody></table>
    </div>

    <div class="card">
        <h3 class="mb-2">Barang masuk terbaru</h3>
        @forelse ($purchases as $p)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm">
                <div><div class="font-semibold">{{ $p->supplier_name }}</div><div class="text-xs text-ink2">{{ fmt_day($p->purchase_date) }} · {{ $p->creator->name }}</div></div>
                <div class="font-semibold">{{ rupiah($p->total_amount) }}</div></div>
        @empty
            <p class="text-ink2 text-sm">Belum ada barang masuk.</p>
        @endforelse
    </div>

    <div class="card">
        <h3 class="mb-2">Penyesuaian stok menunggu Manager</h3>
        @forelse ($pending as $a)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm">
                <div><div class="font-semibold">{{ $a->product->name }}</div><div class="text-xs text-ink2">{{ \App\Models\StockAdjustment::TYPES[$a->type] }}</div></div>
                <div class="font-semibold {{ $a->delta < 0 ? 'text-danger' : 'text-ok' }}">{{ $a->delta > 0 ? '+' : '' }}{{ $a->delta }}</div></div>
        @empty
            <p class="text-ink2 text-sm">Tidak ada.</p>
        @endforelse
    </div>
</div>
@endsection
