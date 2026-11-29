@extends('layouts.app')
@section('title', 'Shift & Kas')
@section('heading', 'Shift & Kas')
@section('content')
<form method="GET" class="card flex flex-wrap gap-3 items-end mb-4">
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <button class="btn btn-secondary">Terapkan</button>
</form>
<div class="card-flat overflow-x-auto"><table class="tbl">
    <thead><tr><th>Shift</th><th>Kasir</th><th>Waktu</th><th class="num">Modal</th><th class="num">Tunai</th><th class="num">QRIS</th><th class="num">Utang</th><th class="num">Diharapkan</th><th class="num">Dihitung</th><th class="num">Selisih</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($shifts as $s)
        @php($l = $s->live ?? [])
        <tr><td>#{{ $s->id }}</td><td>{{ $s->cashier->name }}</td>
            <td class="text-xs">{{ fmt_dt($s->opened_at) }}<br>{{ $s->closed_at ? fmt_dt($s->closed_at) : 'berjalan' }}</td>
            <td class="num">{{ rupiah($s->opening_cash) }}</td>
            <td class="num">{{ rupiah(($l['cash_sales'] ?? 0) + ($l['debt_payments_cash'] ?? 0) - ($l['cash_refunds'] ?? 0)) }}</td>
            <td class="num">{{ rupiah($l['qris_sales'] ?? 0) }}</td><td class="num">{{ rupiah($l['debt_sales'] ?? 0) }}</td>
            <td class="num">{{ rupiah($s->expected_cash ?? ($l['expected_cash'] ?? 0)) }}</td>
            <td class="num">{{ $s->counted_cash !== null ? rupiah($s->counted_cash) : '-' }}</td>
            <td class="num {{ $s->discrepancy ? 'text-danger font-bold' : '' }}">{{ $s->discrepancy !== null ? rupiah($s->discrepancy) : '-' }}</td>
            <td><x-badge :s="$s->status"/>@if($s->discrepancy_note)<div class="text-xs text-ink2 max-w-[180px]">{{ $s->discrepancy_note }}</div>@endif</td></tr>
    @empty
        <tr><td colspan="11" class="text-center text-ink2 py-10">Tidak ada shift pada periode ini.</td></tr>
    @endforelse
    </tbody></table></div>
@endsection
