@extends('layouts.app')
@section('title', 'Ajukan Void')
@section('heading', 'Ajukan Void Transaksi')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
    <div class="card">
        <h2 class="mb-1">Pengajuan baru</h2>
        <div class="banner banner-info mb-4"><span aria-hidden="true">i</span><div>Selama menunggu otorisasi Manager, transaksi tetap berlaku: stok, kas, dan piutang belum berubah.</div></div>
        <form method="POST" action="{{ route('cashier.void.store') }}" class="space-y-4">@csrf
            <div><label class="label" for="tx">Transaksi final</label>
                <select id="tx" name="transaction_id" class="select" required>
                    <option value="">— pilih transaksi —</option>
                    @foreach ($transactions as $t)
                        <option value="{{ $t->id }}" @selected(old('transaction_id') == $t->id)>{{ $t->receipt_number }} · {{ fmt_dt($t->created_at, 'd/m H:i') }} · {{ \App\Models\Transaction::METHOD_LABEL[$t->method] }} · {{ rupiah($t->total_amount) }}</option>
                    @endforeach
                </select></div>
            <div><label class="label" for="rs">Alasan void (wajib, min. 10 karakter)</label>
                <textarea id="rs" name="reason" class="textarea" rows="3" required minlength="10">{{ old('reason') }}</textarea></div>
            <button class="btn btn-primary w-full">Kirim permintaan void</button>
        </form>
    </div>

    <div class="card">
        <h2 class="mb-3">Permintaan saya</h2>
        <div class="space-y-3">
            @forelse ($requests as $v)
                <div class="border border-line rounded-md p-3 {{ session('highlight') == $v->id ? 'ring-2 ring-info' : '' }}" x-data="{ pin: false }">
                    <div class="flex justify-between items-start gap-2">
                        <div><div class="font-mono font-semibold">{{ $v->transaction->receipt_number }}</div>
                            <div class="text-sm text-ink2">{{ rupiah($v->transaction->total_amount) }} · {{ fmt_dt($v->created_at) }}</div></div>
                        <x-badge :s="$v->status"/>
                    </div>
                    <p class="text-sm mt-2">{{ $v->reason }}</p>
                    @if ($v->decision_note)<p class="text-sm text-ink2 mt-1">Catatan Manager: {{ $v->decision_note }}</p>@endif
                    @if ($v->status === 'APPLIED' && $v->transaction->settlement_status !== 'NOT_APPLICABLE' && $v->transaction->settlement_status !== 'SETTLED')
                        <div class="mt-1"><x-badge :s="$v->transaction->settlement_status"/></div>
                    @endif
                    @if ($v->status === 'PENDING')
                        <div class="text-xs text-ink2 mt-1">Kedaluwarsa {{ fmt_dt($v->expires_at) }}</div>
                        <div class="flex gap-2 mt-3">
                            <button class="btn btn-secondary btn-sm" @click="pin = !pin">Otorisasi PIN Manager</button>
                            <form method="POST" action="{{ route('cashier.void.cancel', $v) }}">@csrf<button class="btn btn-ghost btn-sm">Batalkan</button></form>
                        </div>
                        <form x-show="pin" x-cloak method="POST" action="{{ route('cashier.void.pin', $v) }}" class="mt-3 grid grid-cols-2 gap-2 p-3 bg-bg rounded-md" autocomplete="off">@csrf
                            <div><label class="label">Username Manager</label><input name="manager_username" class="input" required autocomplete="off"></div>
                            <div><label class="label">PIN (6 digit)</label><input name="pin" type="password" inputmode="numeric" pattern="\d{6}" maxlength="6" class="input" required autocomplete="off"></div>
                            <button class="btn btn-primary col-span-2">Setujui dengan PIN</button>
                            <p class="help col-span-2">PIN tidak ditampilkan. 5 kali salah mengunci PIN selama 15 menit. Atau tunggu persetujuan jarak jauh dari Manager.</p>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-ink2 text-center py-6">Belum ada permintaan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
