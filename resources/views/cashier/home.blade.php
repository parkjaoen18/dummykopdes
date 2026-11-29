@extends('layouts.app')
@section('title', 'Beranda Kasir')
@section('heading', 'Beranda Kasir')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card lg:col-span-2">
        <div class="flex items-start justify-between flex-wrap gap-3">
            <div>
                <div class="text-ink2 text-sm">Halo, {{ auth()->user()->name }}</div>
                @if ($shift)
                    <div class="mt-1"><x-badge s="ACTIVE">Shift #{{ $shift->id }} aktif</x-badge></div>
                    <div class="text-sm text-ink2 mt-1">Dibuka {{ fmt_dt($shift->opened_at) }} · Modal awal <b>{{ rupiah($shift->opening_cash) }}</b></div>
                @else
                    <div class="mt-1"><x-badge s="PENDING">Shift belum dibuka</x-badge></div>
                    <div class="text-sm text-ink2 mt-1">Buka shift terlebih dahulu untuk mulai berjualan.</div>
                @endif
            </div>
            <div class="flex gap-2 flex-wrap">
                @if ($shift)
                    <a href="{{ route('cashier.pos') }}" class="btn btn-primary btn-lg">Lanjut ke POS</a>
                @else
                    <a href="{{ route('cashier.shift') }}" class="btn btn-primary btn-lg">Buka Shift</a>
                @endif
                <a href="{{ route('cashier.debt') }}" class="btn btn-secondary btn-lg">Pembayaran Utang</a>
            </div>
        </div>
    </div>

    <div class="card">
        <h3 class="mb-2">Transaksi terakhir shift ini</h3>
        @forelse ($recent as $t)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm">
                <div><div class="font-mono">{{ $t->receipt_number }}</div><div class="text-xs text-ink2">{{ fmt_dt($t->created_at, 'H:i') }} · {{ \App\Models\Transaction::METHOD_LABEL[$t->method] }}</div></div>
                <div class="text-right"><div class="font-semibold">{{ rupiah($t->total_amount) }}</div><x-badge :s="$t->status"/></div>
            </div>
        @empty
            <p class="text-ink2 text-sm">Belum ada transaksi.</p>
        @endforelse
    </div>
</div>

<div class="card mt-4">
    <div class="flex items-center justify-between mb-2"><h3>Pengajuan void terakhir & notifikasi persetujuan</h3><a class="btn btn-secondary btn-sm" href="{{ route('cashier.void') }}">Kelola void</a></div>
    <table class="tbl">
        <thead><tr><th>Nota</th><th>Alasan</th><th>Status</th><th>Diajukan</th></tr></thead>
        <tbody>
        @forelse ($voids as $v)
            <tr><td class="font-mono">{{ $v->transaction->receipt_number }}</td><td>{{ \Illuminate\Support\Str::limit($v->reason, 60) }}</td>
                <td><x-badge :s="$v->status"/></td><td class="text-ink2">{{ fmt_dt($v->created_at) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-ink2 py-6">Belum ada pengajuan void.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
