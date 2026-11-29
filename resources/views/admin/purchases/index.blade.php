@extends('layouts.app')
@section('title', 'Barang Masuk')
@section('heading', 'Barang Masuk (Kulakan)')
@section('content')
<div class="flex justify-between items-center mb-4">
    <p class="text-ink2 text-sm">Dokumen barang masuk tidak dapat diedit. Koreksi lewat Penyesuaian Stok.</p>
    <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary">+ Catat barang masuk</a>
</div>
<div class="space-y-3">
@forelse ($purchases as $p)
    <div class="card">
        <div class="flex justify-between flex-wrap gap-2">
            <div><div class="font-semibold">#{{ $p->id }} · {{ $p->supplier_name }}</div>
                <div class="text-xs text-ink2">{{ fmt_day($p->purchase_date) }} · dicatat {{ $p->creator->name }}</div></div>
            <div class="font-bold text-lg">{{ rupiah($p->total_amount) }}</div>
        </div>
        <table class="tbl mt-2"><thead><tr><th>Produk</th><th class="num">Masuk</th><th class="num">Qty dasar</th><th class="num">Total beli</th><th class="num">HPP / dasar</th></tr></thead><tbody>
        @foreach ($p->items as $i)
            <tr><td>{{ $i->product->name }}</td><td class="num">{{ $i->qty }} {{ $i->unit_name }} (×{{ $i->conversion_ratio }})</td><td class="num">+{{ $i->base_qty }} {{ $i->product->base_unit }}</td>
                <td class="num">{{ rupiah($i->total_buy_amount) }}</td><td class="num">{{ rupiah($i->hpp_per_base) }}</td></tr>
        @endforeach
        </tbody></table>
        @if ($p->notes)<p class="text-sm text-ink2 mt-2">Catatan: {{ $p->notes }}</p>@endif
    </div>
@empty
    <div class="card text-center text-ink2 py-10">Belum ada barang masuk.</div>
@endforelse
</div>
<div class="mt-4">{{ $purchases->links() }}</div>
@endsection
