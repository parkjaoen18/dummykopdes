@extends('layouts.app')
@section('title', 'Shift Saya')
@section('heading', 'Shift Saya')
@section('content')
@if (! $shift)
    <div class="card max-w-xl">
        <h2 class="mb-1">Buka Shift</h2>
        <p class="text-ink2 mb-4">Kasir: <b>{{ auth()->user()->name }}</b> · Waktu buka: {{ fmt_dt(now()) }}</p>
        <form method="POST" action="{{ route('cashier.shift.open') }}" class="space-y-4">@csrf
            <div><label class="label" for="oc">Modal awal tunai (Rp)</label>
                <input id="oc" name="opening_cash" type="number" min="0" inputmode="numeric" class="input input-money !h-14 !text-2xl" value="{{ old('opening_cash', 0) }}" required autofocus></div>
            <div><label class="label" for="on">Catatan (opsional)</label><input id="on" name="note" class="input" value="{{ old('note') }}"></div>
            <button class="btn btn-primary btn-lg w-full">Buka Shift</button>
        </form>
    </div>
@else
    <div class="grid lg:grid-cols-2 gap-4" x-data="{ counted: '', expected: {{ $summary['expected_cash'] }} }">
        <div class="card">
            <div class="flex justify-between items-center mb-3"><h2>Rekap Shift #{{ $shift->id }}</h2><x-badge s="ACTIVE"/></div>
            <dl class="space-y-2 text-sm">
                @foreach ([
                    'Modal awal' => $summary['opening_cash'], 'Penjualan tunai' => $summary['cash_sales'],
                    'Pembayaran utang tunai' => $summary['debt_payments_cash'], 'Refund tunai (void)' => -$summary['cash_refunds'],
                ] as $k => $v)
                    <div class="flex justify-between"><dt class="text-ink2">{{ $k }}</dt><dd class="font-semibold num">{{ rupiah($v) }}</dd></div>
                @endforeach
                <div class="flex justify-between pt-2 border-t border-line text-base"><dt class="font-semibold">Kas diharapkan</dt><dd class="font-bold num">{{ rupiah($summary['expected_cash']) }}</dd></div>
            </dl>
            <h3 class="mt-5 mb-2 text-ink2 text-sm uppercase">Non-tunai & utang (tidak masuk kas tunai)</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink2">Penjualan QRIS</dt><dd class="num font-semibold">{{ rupiah($summary['qris_sales']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink2">Penjualan utang warga</dt><dd class="num font-semibold">{{ rupiah($summary['debt_sales']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink2">Pembayaran utang via QRIS</dt><dd class="num font-semibold">{{ rupiah($summary['debt_payments_qris']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-ink2">Jumlah transaksi / void</dt><dd class="num font-semibold">{{ $summary['tx_count'] }} / {{ $summary['void_count'] }}</dd></div>
            </dl>
        </div>

        <div class="card">
            <h2 class="mb-3">Tutup Shift</h2>
            <form method="POST" action="{{ route('cashier.shift.close') }}" class="space-y-4" onsubmit="return confirm('Tutup shift? Shift yang sudah ditutup tidak dapat dibuka kembali.')">@csrf
                <div><label class="label" for="cc">Kas dihitung (Rp)</label>
                    <input id="cc" name="counted_cash" type="number" min="0" inputmode="numeric" class="input input-money !h-14 !text-2xl" x-model.number="counted" required></div>
                <div class="p-3 rounded-md" :class="counted === '' ? 'bg-bg' : (counted - expected === 0 ? 'bg-ok-soft' : 'bg-danger-soft')">
                    <div class="text-sm text-ink2">Selisih (dihitung − diharapkan)</div>
                    <div class="money-lg" x-text="counted === '' ? '-' : ((counted - expected) < 0 ? '-' : '') + 'Rp' + Math.abs(counted - expected).toLocaleString('id-ID')"></div>
                </div>
                <div x-show="counted !== '' && counted - expected !== 0">
                    <label class="label" for="nt">Catatan selisih (wajib)</label>
                    <textarea id="nt" name="note" class="textarea" rows="3" :required="counted !== '' && counted - expected !== 0">{{ old('note') }}</textarea>
                </div>
                <button class="btn btn-danger btn-lg w-full">Tutup Shift</button>
            </form>
        </div>
    </div>
@endif

<div class="card mt-4">
    <h3 class="mb-2">Riwayat shift saya</h3>
    <table class="tbl"><thead><tr><th>Shift</th><th>Dibuka</th><th>Ditutup</th><th class="num">Diharapkan</th><th class="num">Dihitung</th><th class="num">Selisih</th><th>Status</th></tr></thead><tbody>
    @forelse ($history as $h)
        <tr><td>#{{ $h->id }}</td><td>{{ fmt_dt($h->opened_at) }}</td><td>{{ fmt_dt($h->closed_at) }}</td>
            <td class="num">{{ rupiah($h->expected_cash) }}</td><td class="num">{{ rupiah($h->counted_cash) }}</td>
            <td class="num {{ $h->discrepancy ? 'text-danger font-semibold' : '' }}">{{ rupiah($h->discrepancy) }}</td><td><x-badge :s="$h->status"/></td></tr>
    @empty
        <tr><td colspan="7" class="text-center text-ink2 py-6">Belum ada riwayat.</td></tr>
    @endforelse
    </tbody></table>
</div>
@endsection
