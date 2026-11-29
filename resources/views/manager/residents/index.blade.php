@extends('layouts.app')
@section('title', 'Warga & Utang')
@section('heading', 'Warga & Buku Utang')
@section('content')
@php($filters = ['all' => 'Semua', 'active' => 'Aktif', 'pending' => 'Pending', 'blocked' => 'Diblokir', 'due_soon' => 'Jatuh tempo dekat', 'overdue' => 'Lewat jatuh tempo', 'largest' => 'Utang terbesar'])
<div class="flex flex-wrap gap-2 mb-3">
    @foreach ($filters as $k => $label)
        <a href="{{ route('manager.residents', ['filter' => $k, 'q' => request('q')]) }}" class="btn btn-sm {{ $filter === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $label }}</a>
    @endforeach
</div>
<form method="GET" class="flex gap-2 mb-4 max-w-md"><input type="hidden" name="filter" value="{{ $filter }}">
    <input name="q" value="{{ request('q') }}" class="input" placeholder="Nama atau NIK 16 digit"><button class="btn btn-secondary">Cari</button></form>

<div class="card-flat overflow-x-auto"><table class="tbl">
    <thead><tr><th>Warga</th><th>Kontak</th><th class="num">Limit</th><th class="num">Sisa utang</th><th>Jatuh tempo terdekat</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($residents as $r)
        <tr>
            <td><div class="font-semibold">{{ $r->name }}</div><div class="text-xs font-mono text-ink2">{{ $r->maskedNik() }}</div></td>
            <td>{{ $r->phone }}</td>
            <td class="num">{{ rupiah($r->limit_amount) }}</td>
            <td class="num font-semibold">{{ rupiah($r->outstanding_amount_cache) }}</td>
            <td>{{ isset($nearest[$r->id]) ? fmt_day($nearest[$r->id]) : '-' }}</td>
            <td><x-badge :s="$r->status"/></td>
            <td class="text-right"><a href="{{ route('manager.residents.show', $r) }}" class="btn btn-secondary btn-sm">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center text-ink2 py-10">Tidak ada warga untuk filter ini.</td></tr>
    @endforelse
    </tbody></table></div>
<div class="mt-4">{{ $residents->links() }}</div>
@endsection
