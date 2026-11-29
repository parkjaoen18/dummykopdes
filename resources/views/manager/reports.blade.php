@extends('layouts.app')
@section('title', 'Laporan')
@section('heading', 'Laporan')
@section('content')
@php($stockOnly = $stockOnly ?? false)
@unless ($stockOnly)
<div class="flex flex-wrap gap-2 mb-3">
    @foreach ($types as $k => $l)
        @continue($k === 'profit' && ! auth()->user()->can('report.view_profit'))
        <a href="{{ route('manager.reports', ['type' => $k, 'from' => $from, 'to' => $to]) }}" class="btn btn-sm {{ $type === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $l }}</a>
    @endforeach
</div>
<form method="GET" class="card flex flex-wrap gap-3 items-end mb-4">
    <input type="hidden" name="type" value="{{ $type }}">
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <button class="btn btn-secondary">Terapkan</button>
    @can('report.export')<a class="btn btn-primary" href="{{ route('manager.reports.export', ['type' => $type, 'from' => $from, 'to' => $to]) }}">Ekspor CSV</a>@endcan
</form>
@else
<div class="flex justify-end mb-3">@can('report.export')<a class="btn btn-primary" href="{{ route('manager.reports.export', ['type' => 'stock']) }}">Ekspor CSV</a>@endcan</div>
@endunless

@if ($summary)
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    @foreach ($summary as $k => $v)<div class="stat"><div class="k">{{ $k }}</div><div class="v !text-xl">{{ $v }}</div></div>@endforeach
</div>
@endif

<div class="card-flat overflow-x-auto"><table class="tbl">
    <thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>@foreach ($row as $c)<td class="{{ is_int($c) ? 'num' : '' }}">{{ is_int($c) && abs($c) >= 1000 && ! in_array($headers[$loop->index] ?? '', ['Qty dasar','Qty','Stok','Minimum','Selisih','Jumlah']) ? number_format($c, 0, ',', '.') : $c }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($headers) }}" class="text-center text-ink2 py-10">Tidak ada data pada periode ini.</td></tr>
    @endforelse
    </tbody></table></div>
<p class="text-xs text-ink2 mt-2">Diperbarui {{ fmt_dt($updated, 'd/m/Y H:i') }}. NIK selalu tersamar pada laporan & ekspor.</p>
@endsection
