@extends('layouts.app')
@section('title', 'Dashboard Manager')
@section('heading', 'Dashboard Manager')
@section('content')
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <div class="stat"><div class="k">Omzet hari ini</div><div class="v">{{ rupiah($today['revenue']) }}</div><div class="text-xs text-ink2 mt-1">{{ $today['tx_count'] }} transaksi · {{ $today['void_count'] }} void</div></div>
    <div class="stat"><div class="k">Laba kotor hari ini</div><div class="v text-ok">{{ rupiah($today['gross_profit']) }}</div>
        @if ($today['revenue_without_hpp'] > 0)<div class="text-xs text-warn mt-1">! {{ rupiah($today['revenue_without_hpp']) }} penjualan tanpa HPP tidak dihitung</div>@endif</div>
    <div class="stat"><div class="k">Piutang beredar</div><div class="v">{{ rupiah($recv['total']) }}</div><div class="text-xs text-ink2 mt-1">{{ $recv['residents'] }} warga</div></div>
    <div class="stat"><div class="k">Lewat jatuh tempo</div><div class="v {{ $recv['overdue'] ? 'text-danger' : '' }}">{{ rupiah($recv['overdue']) }}</div></div>
</div>

<a href="{{ route('manager.approvals') }}" class="card block mb-4 hover:border-brand">
    <div class="flex flex-wrap items-center gap-4">
        <h3 class="mr-auto">Otorisasi menunggu</h3>
        <span class="badge badge-warn">Void: {{ $pendingVoid }}</span>
        <span class="badge badge-warn">Penyesuaian stok: {{ $pendingStock }}</span>
        <span class="badge badge-warn">Pengajuan warga: {{ $pendingResident }}</span>
        @if ($reconcile)<span class="badge badge-danger">! Rekonsiliasi refund: {{ $reconcile }}</span>@endif
    </div>
</a>

<div class="grid lg:grid-cols-2 gap-4">
    <div class="card"><h3 class="mb-2">Barang terlaris hari ini</h3>
        <table class="tbl"><tbody>
        @forelse ($top as $t)<tr><td>{{ $t->product_name }}</td><td class="num">{{ $t->base_qty }}</td><td class="num font-semibold">{{ rupiah($t->revenue) }}</td></tr>
        @empty<tr><td class="text-center text-ink2 py-6">Belum ada penjualan hari ini.</td></tr>@endforelse
        </tbody></table></div>

    <div class="card"><h3 class="mb-2">Stok kritis</h3>
        <table class="tbl"><tbody>
        @forelse ($low as $p)<tr><td>{{ $p->name }}</td><td class="num font-semibold">{{ $p->stock }} {{ $p->base_unit }}</td><td><x-badge s="KRITIS"/></td></tr>
        @empty<tr><td class="text-center text-ink2 py-6">Semua stok aman.</td></tr>@endforelse
        </tbody></table></div>

    <div class="card"><h3 class="mb-2">Shift aktif</h3>
        @forelse ($activeShifts as $s)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm"><div>{{ $s->cashier->name }}<div class="text-xs text-ink2">sejak {{ fmt_dt($s->opened_at, 'H:i') }}</div></div><x-badge s="ACTIVE"/></div>
        @empty<p class="text-ink2 text-sm">Tidak ada shift aktif.</p>@endforelse
        <h3 class="mt-4 mb-2">Selisih kas terakhir</h3>
        @forelse ($discrepancies as $s)
            <div class="flex justify-between py-2 border-b border-line last:border-0 text-sm"><div>{{ $s->cashier->name }} · {{ fmt_dt($s->closed_at, 'd/m H:i') }}</div><b class="text-danger">{{ rupiah($s->discrepancy) }}</b></div>
        @empty<p class="text-ink2 text-sm">Tidak ada selisih.</p>@endforelse
    </div>

    <div class="card"><h3 class="mb-2">Status pengingat WA</h3>
        <div class="grid grid-cols-2 gap-3"><div class="stat !shadow-none"><div class="k">Terkirim hari ini</div><div class="v">{{ $waSent }}</div></div>
            <div class="stat !shadow-none"><div class="k">Gagal</div><div class="v {{ $waFailed ? 'text-danger' : '' }}">{{ $waFailed }}</div></div></div>
        <a href="{{ route('manager.reminders') }}" class="btn btn-secondary btn-sm mt-3">Kelola pengingat</a></div>
</div>
@endsection
