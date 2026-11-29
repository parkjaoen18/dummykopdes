@extends('layouts.app')
@section('title', 'Penyesuaian Stok')
@section('heading', 'Penyesuaian Stok')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card h-fit" x-data="{ type: 'OPNAME_PLUS', stocks: @js($products->pluck('stock', 'id')), pid: '' }">
        <h3 class="mb-1">Ajukan penyesuaian</h3>
        <div class="banner banner-info mb-3"><span>i</span><div>Semua penyesuaian wajib otorisasi Manager. Stok berubah setelah disetujui.</div></div>
        <form method="POST" action="{{ route('admin.adjustments.store') }}" class="space-y-3">@csrf
            <div><label class="label" for="p">Produk</label>
                <select id="p" name="product_id" class="select" x-model="pid" required><option value="">— pilih —</option>
                    @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                <p class="help" x-show="pid">Stok tercatat: <b x-text="stocks[pid]"></b></p></div>
            <div><label class="label" for="t">Jenis</label>
                <select id="t" name="type" class="select" x-model="type">
                    <option value="OPNAME_PLUS">Opname (input stok fisik)</option>
                    <option value="DAMAGED">Barang rusak</option><option value="LOST">Barang hilang</option>
                    <option value="RETURN_TO_SUPPLIER">Retur ke supplier</option><option value="CORRECTION">Koreksi (± selisih)</option></select></div>
            <div><label class="label" for="a" x-text="type === 'OPNAME_PLUS' ? 'Stok fisik hasil hitung' : (type === 'CORRECTION' ? 'Selisih (+/−)' : 'Jumlah dikurangi')"></label>
                <input id="a" name="amount" type="number" class="input" required></div>
            <div><label class="label" for="r">Alasan (wajib, min. 10 karakter)</label><textarea id="r" name="reason" class="textarea" rows="3" required minlength="10"></textarea></div>
            <button class="btn btn-primary w-full">Ajukan</button>
        </form>
    </div>

    <div class="card-flat lg:col-span-2 overflow-x-auto">
        <table class="tbl"><thead><tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th class="num">Selisih</th><th>Status</th></tr></thead><tbody>
        @forelse ($adjustments as $a)
            <tr><td class="text-xs">{{ fmt_dt($a->created_at) }}<div class="text-ink2">{{ $a->requester->name }}</div></td>
                <td>{{ $a->product->name }}<div class="text-xs text-ink2">{{ $a->reason }}</div></td>
                <td>{{ \App\Models\StockAdjustment::TYPES[$a->type] }}</td>
                <td class="num font-semibold {{ $a->delta < 0 ? 'text-danger' : 'text-ok' }}">{{ $a->delta > 0 ? '+' : '' }}{{ $a->delta }}</td>
                <td><x-badge :s="$a->status"/>@if($a->decision_note)<div class="text-xs text-ink2">{{ $a->decision_note }}</div>@endif</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-ink2 py-8">Belum ada penyesuaian.</td></tr>
        @endforelse
        </tbody></table>
        <div class="p-3">{{ $adjustments->links() }}</div>
    </div>
</div>
@endsection
