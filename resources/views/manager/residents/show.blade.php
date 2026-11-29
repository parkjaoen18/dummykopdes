@extends('layouts.app')
@section('title', $r->name)
@section('heading', 'Detail Warga')
@section('content')
<a href="{{ route('manager.residents') }}" class="text-sm text-ink2 hover:underline">← Daftar warga</a>
<div class="grid lg:grid-cols-3 gap-4 mt-3">
    <div class="card lg:col-span-2">
        <div class="flex justify-between items-start"><div><h2>{{ $r->name }}</h2>
            <div class="font-mono text-sm text-ink2">NIK: {{ $fullNik ?? $r->maskedNik() }}</div></div><x-badge :s="$r->status"/></div>
        @can('resident.view_full_nik')
            @unless ($fullNik)
                <form method="POST" action="{{ route('manager.residents.nik', $r) }}" class="mt-2">@csrf
                    <button class="btn btn-secondary btn-sm">Tampilkan NIK lengkap (dicatat di audit)</button></form>
            @else
                <p class="help">NIK lengkap hanya tampil sekali pada sesi ini dan sudah dicatat di audit.</p>
            @endunless
        @endcan
        <dl class="grid sm:grid-cols-2 gap-3 mt-4 text-sm">
            <div><dt class="text-ink2">Alamat</dt><dd>{{ $r->address }}</dd></div>
            <div><dt class="text-ink2">Kontak</dt><dd>{{ $r->phone }}</dd></div>
            <div><dt class="text-ink2">Limit utang</dt><dd class="font-bold text-lg">{{ rupiah($r->limit_amount) }}</dd></div>
            <div><dt class="text-ink2">Sisa utang</dt><dd class="font-bold text-lg {{ $outstanding > 0 ? 'text-danger' : '' }}">{{ rupiah($outstanding) }}</dd></div>
            <div><dt class="text-ink2">WhatsApp</dt><dd>@if($r->wa_opt_out)<x-badge s="OPTED_OUT"/>@elseif($r->wa_consent)<span class="badge badge-ok">✓ Consent aktif</span>@else<span class="badge badge-neutral">Tanpa consent</span>@endif</dd></div>
            @if ($r->rejected_reason)<div><dt class="text-ink2">Alasan penolakan</dt><dd>{{ $r->rejected_reason }}</dd></div>@endif
            @if ($r->notes)<div class="sm:col-span-2"><dt class="text-ink2">Catatan</dt><dd>{{ $r->notes }}</dd></div>@endif
        </dl>
    </div>

    <div class="space-y-4">
        @can('resident.set_limit')
        <div class="card"><h3 class="mb-2">Ubah limit utang</h3>
            <form method="POST" action="{{ route('manager.residents.limit', $r) }}" class="flex gap-2">@csrf
                <input type="number" min="0" name="limit_amount" class="input input-money" value="{{ $r->limit_amount }}" required><button class="btn btn-primary">Simpan</button></form></div>
        @endcan
        @can('resident.credit_exception')
        @if (in_array($r->status, ['ACTIVE','BLOCKED_OVERDUE','BLOCKED_LIMIT']))
        <div class="card"><h3 class="mb-1">Pengecualian satu transaksi</h3>
            <p class="help mb-2">Mengizinkan SATU transaksi utang walau diblokir. Tidak membuka blokir permanen. Berlaku 24 jam.</p>
            <form method="POST" action="{{ route('manager.residents.exception', $r) }}" class="space-y-2">@csrf
                <textarea name="reason" class="textarea" rows="2" placeholder="Alasan (min. 10 karakter)" required minlength="10"></textarea>
                <button class="btn btn-secondary w-full">Beri pengecualian</button></form></div>
        @endif
        @endcan
        @can('wa.manage_schedule')
        <div class="card"><h3 class="mb-2">Pengingat WhatsApp</h3>
            <form method="POST" action="{{ route('manager.residents.wa', $r) }}">@csrf
                <input type="hidden" name="opt_out" value="{{ $r->wa_opt_out ? 0 : 1 }}">
                <button class="btn btn-secondary w-full">{{ $r->wa_opt_out ? 'Cabut opt-out' : 'Tandai opt-out (hentikan pengingat)' }}</button></form></div>
        @endcan
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-4 mt-4">
    <div class="card"><h3 class="mb-2">Tagihan utang</h3>
        <table class="tbl"><thead><tr><th>Nota</th><th>Jatuh tempo</th><th class="num">Awal</th><th class="num">Sisa</th><th>Status</th></tr></thead><tbody>
        @forelse ($invoices as $i)
            <tr><td class="font-mono text-xs">{{ $i->transaction->receipt_number }}</td>
                <td>{{ fmt_day($i->due_date) }}@if($i->status==='OPEN' && $i->due_date->lt(local_now()->startOfDay()))<span class="badge badge-danger ml-1">! Lewat</span>@endif</td>
                <td class="num">{{ rupiah($i->original_amount) }}</td><td class="num font-semibold">{{ rupiah($i->remaining_amount) }}</td><td><x-badge :s="$i->status"/></td></tr>
        @empty<tr><td colspan="5" class="text-center text-ink2 py-6">Belum ada utang.</td></tr>@endforelse
        </tbody></table></div>
    <div class="card"><h3 class="mb-2">Riwayat pembayaran</h3>
        <table class="tbl"><thead><tr><th>Bukti</th><th>Waktu</th><th class="num">Dibayar</th><th class="num">Sisa</th></tr></thead><tbody>
        @forelse ($payments as $p)
            <tr><td class="font-mono text-xs">{{ $p->receipt_number }}</td><td>{{ fmt_dt($p->created_at) }}<div class="text-xs text-ink2">{{ $p->cashier->name }} · {{ $p->method }}</div></td>
                <td class="num">{{ rupiah($p->amount) }}</td><td class="num">{{ rupiah($p->remaining_after) }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-ink2 py-6">Belum ada pembayaran.</td></tr>@endforelse
        </tbody></table></div>
</div>
@endsection
