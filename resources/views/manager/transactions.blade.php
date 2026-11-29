@extends('layouts.app')
@section('title', 'Transaksi')
@section('heading', 'Daftar Transaksi')
@section('content')
<form method="GET" class="flex gap-2 mb-4 flex-wrap">
    <input name="q" value="{{ request('q') }}" class="input max-w-xs" placeholder="Nota / kasir / warga">
    <select name="status" class="select !w-40" onchange="this.form.submit()"><option value="">Semua status</option><option value="FINAL" @selected(request('status')==='FINAL')>Final</option><option value="VOID" @selected(request('status')==='VOID')>Void</option></select>
    <button class="btn btn-secondary">Cari</button>
</form>
<div class="card-flat overflow-x-auto"><table class="tbl">
    <thead><tr><th>Nota</th><th>Waktu</th><th>Kasir</th><th>Metode</th><th class="num">Total</th><th>Status</th><th>Settlement</th><th></th></tr></thead>
    <tbody>
    @forelse ($transactions as $t)
        <tr><td class="font-mono">{{ $t->receipt_number }}</td><td>{{ fmt_dt($t->created_at) }}</td><td>{{ $t->cashier_name }}</td>
            <td>{{ \App\Models\Transaction::METHOD_LABEL[$t->method] }}@if($t->resident_name)<div class="text-xs text-ink2">{{ $t->resident_name }}</div>@endif</td>
            <td class="num font-semibold">{{ rupiah($t->total_amount) }}</td><td><x-badge :s="$t->status"/></td>
            <td>@if(! in_array($t->settlement_status, ['SETTLED','NOT_APPLICABLE']))<x-badge :s="$t->settlement_status"/>@endif</td>
            <td><a class="btn btn-secondary btn-sm" target="_blank" href="{{ route('receipt.transaction', ['transaction' => $t, 'reprint' => 1]) }}">Cetak ulang</a></td></tr>
    @empty
        <tr><td colspan="8" class="text-center text-ink2 py-10">Tidak ada transaksi.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $transactions->links() }}</div>
@endsection
