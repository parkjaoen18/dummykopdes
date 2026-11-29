@extends('layouts.app')
@section('title', 'Otorisasi')
@section('heading', 'Pusat Otorisasi')
@section('content')
<div class="space-y-6">

<section>
    <h2 class="mb-2">Permintaan void <span class="badge badge-warn">{{ $voids->count() }}</span></h2>
    <div class="grid lg:grid-cols-2 gap-3">
    @forelse ($voids as $v)
        @php($t = $v->transaction)
        <div class="card" x-data="{ reject: false }">
            <div class="flex justify-between"><div><span class="font-mono font-semibold">{{ $t->receipt_number }}</span>
                <div class="text-xs text-ink2">Diajukan {{ $v->requester->name }} · {{ fmt_dt($v->created_at) }} · kedaluwarsa {{ fmt_dt($v->expires_at, 'd/m H:i') }}</div></div>
                <div class="text-right font-bold">{{ rupiah($t->total_amount) }}<div class="text-xs font-normal text-ink2">{{ \App\Models\Transaction::METHOD_LABEL[$t->method] }}</div></div></div>
            <p class="mt-2 p-2 bg-bg rounded-md text-sm"><b>Alasan:</b> {{ $v->reason }}</p>
            <div class="mt-2 text-sm"><b>Dampak jika disetujui:</b>
                <ul class="list-disc ml-5 text-ink2">
                    <li>Stok kembali: @foreach ($t->items as $i){{ $i->product_name }} +{{ $i->base_qty }}@if(! $loop->last), @endif @endforeach</li>
                    @if ($t->method === 'CASH')<li>Kas tunai dikoreksi {{ rupiah($t->total_amount) }} (refund tunai ke pelanggan)</li>@endif
                    @if ($t->method === 'DEBT')<li>Piutang {{ $t->resident_name }} berkurang {{ rupiah($t->total_amount) }}</li>@endif
                    @if ($t->method === 'QRIS')<li>Refund QRIS diproses (bisa memerlukan rekonsiliasi manual)</li>@endif
                </ul></div>
            <div class="flex gap-2 mt-3">
                <form method="POST" action="{{ route('manager.void.approve', $v) }}" onsubmit="return confirm('Setujui void {{ $t->receipt_number }}?')">@csrf<button class="btn btn-success btn-sm">Setujui</button></form>
                <button class="btn btn-secondary btn-sm" @click="reject = !reject">Tolak</button>
            </div>
            <form x-show="reject" x-cloak method="POST" action="{{ route('manager.void.reject', $v) }}" class="mt-2 flex gap-2">@csrf
                <input name="note" class="input" placeholder="Alasan penolakan" required><button class="btn btn-danger btn-sm">Kirim</button></form>
        </div>
    @empty
        <div class="card text-ink2 text-center py-6 lg:col-span-2">Tidak ada permintaan void.</div>
    @endforelse
    </div>
</section>

<section>
    <h2 class="mb-2">Penyesuaian stok <span class="badge badge-warn">{{ $adjustments->count() }}</span></h2>
    <div class="grid lg:grid-cols-2 gap-3">
    @forelse ($adjustments as $a)
        <div class="card" x-data="{ reject: false }">
            <div class="flex justify-between"><div><div class="font-semibold">{{ $a->product->name }}</div>
                <div class="text-xs text-ink2">{{ \App\Models\StockAdjustment::TYPES[$a->type] }} · {{ $a->requester->name }} · {{ fmt_dt($a->created_at) }}</div></div>
                <div class="text-right"><div class="font-bold text-lg {{ $a->delta < 0 ? 'text-danger' : 'text-ok' }}">{{ $a->delta > 0 ? '+' : '' }}{{ $a->delta }}</div>
                    <div class="text-xs text-ink2">Stok tercatat saat diajukan {{ $a->recorded_stock }}@if($a->physical_stock !== null) → fisik {{ $a->physical_stock }}@endif</div></div></div>
            <p class="mt-2 p-2 bg-bg rounded-md text-sm"><b>Alasan:</b> {{ $a->reason }}</p>
            <div class="flex gap-2 mt-3">
                <form method="POST" action="{{ route('manager.adjust.approve', $a) }}">@csrf<button class="btn btn-success btn-sm">Setujui & terapkan</button></form>
                <button class="btn btn-secondary btn-sm" @click="reject = !reject">Tolak</button></div>
            <form x-show="reject" x-cloak method="POST" action="{{ route('manager.adjust.reject', $a) }}" class="mt-2 flex gap-2">@csrf
                <input name="note" class="input" placeholder="Alasan penolakan" required><button class="btn btn-danger btn-sm">Kirim</button></form>
        </div>
    @empty
        <div class="card text-ink2 text-center py-6 lg:col-span-2">Tidak ada penyesuaian menunggu.</div>
    @endforelse
    </div>
</section>

<section>
    <h2 class="mb-2">Pengajuan warga baru <span class="badge badge-warn">{{ $residents->count() }}</span></h2>
    <div class="grid lg:grid-cols-2 gap-3">
    @forelse ($residents as $r)
        <div class="card" x-data="{ reject: false }">
            <div class="font-semibold">{{ $r->name }}</div>
            <div class="text-xs font-mono text-ink2">{{ $r->maskedNik() }} · {{ $r->phone }}</div>
            <div class="text-sm mt-1">{{ $r->address }}</div>
            <div class="text-xs text-ink2 mt-1">Diajukan {{ $r->creator?->name }} · {{ fmt_dt($r->created_at) }} · Consent WA: {{ $r->wa_consent ? 'ya' : 'tidak' }}</div>
            <form method="POST" action="{{ route('manager.resident.approve', $r) }}" class="flex gap-2 mt-3 items-end">@csrf
                <div class="flex-1"><label class="label">Limit utang awal (Rp)</label><input type="number" min="0" name="limit_amount" class="input input-money" required></div>
                <button class="btn btn-success">Verifikasi & aktifkan</button></form>
            <button class="btn btn-secondary btn-sm mt-2" @click="reject = !reject">Tolak</button>
            <form x-show="reject" x-cloak method="POST" action="{{ route('manager.resident.reject', $r) }}" class="mt-2 flex gap-2">@csrf
                <input name="reason" class="input" placeholder="Alasan penolakan" required><button class="btn btn-danger btn-sm">Kirim</button></form>
        </div>
    @empty
        <div class="card text-ink2 text-center py-6 lg:col-span-2">Tidak ada pengajuan warga.</div>
    @endforelse
    </div>
</section>

<section>
    <h2 class="mb-2">Rekonsiliasi refund QRIS <span class="badge {{ $settlements->count() ? 'badge-danger' : 'badge-neutral' }}">{{ $settlements->count() }}</span></h2>
    <div class="card-flat overflow-x-auto"><table class="tbl"><thead><tr><th>Nota</th><th class="num">Nominal</th><th>Status</th><th>Selesaikan</th></tr></thead><tbody>
    @forelse ($settlements as $t)
        <tr><td class="font-mono">{{ $t->receipt_number }}</td><td class="num">{{ rupiah($t->total_amount) }}</td><td><x-badge :s="$t->settlement_status"/></td>
            <td><form method="POST" action="{{ route('manager.settlement.resolve', $t) }}" class="flex gap-2">@csrf
                <input name="note" class="input" placeholder="Catatan (refund manual dilakukan…)" required><button class="btn btn-secondary btn-sm">Tandai selesai</button></form></td></tr>
    @empty
        <tr><td colspan="4" class="text-center text-ink2 py-6">Tidak ada refund yang perlu rekonsiliasi.</td></tr>
    @endforelse
    </tbody></table></div>
</section>
</div>
@endsection
