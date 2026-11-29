@extends('layouts.app')
@section('title', 'Pembayaran Utang')
@section('heading', 'Pembayaran Utang Warga')
@section('content')
@unless ($shift)
    <div class="banner banner-danger mb-4"><span aria-hidden="true">!</span><div>Buka shift terlebih dahulu untuk menerima pembayaran. <a class="underline font-semibold" href="{{ route('cashier.shift') }}">Buka shift</a></div></div>
@endunless

<div x-data="debtPay()" class="grid lg:grid-cols-2 gap-4 max-w-5xl">
    <div class="card">
        <label class="label" for="rq">Cari warga (NIK 16 digit atau nama)</label>
        <input id="rq" class="input" x-model="rq" @input.debounce.300ms="search()" placeholder="Min. 3 karakter" autofocus>
        <div class="mt-3 space-y-2">
            <template x-for="r in results" :key="r.id">
                <button class="w-full card text-left hover:border-brand" @click="select(r.id)">
                    <div class="flex justify-between"><span class="font-semibold" x-text="r.name"></span><span class="font-semibold" x-text="rp(r.outstanding)"></span></div>
                    <div class="text-xs font-mono text-ink2" x-text="r.nik_masked"></div>
                </button>
            </template>
            <p x-show="searched && results.length === 0" class="text-ink2 text-sm">Warga tidak ditemukan. <a class="underline" href="{{ route('cashier.resident') }}">Ajukan pendaftaran</a>.</p>
        </div>
    </div>

    <div class="card" x-show="r" x-cloak>
        <div class="flex justify-between"><h2 x-text="r?.name"></h2></div>
        <div class="text-xs font-mono text-ink2" x-text="r?.nik_masked"></div>
        <dl class="grid grid-cols-2 gap-3 my-4 text-sm">
            <div><dt class="text-ink2">Total sisa utang</dt><dd class="money-lg !text-2xl" x-text="rp(r?.outstanding)"></dd></div>
            <div><dt class="text-ink2">Jatuh tempo terdekat</dt><dd class="font-semibold" x-text="r?.nearest_due || '-'"></dd></div>
        </dl>
        <div x-show="r && r.outstanding === 0" class="banner banner-ok"><span>✓</span><div>Warga ini tidak memiliki utang.</div></div>
        <div x-show="r && r.outstanding > 0">
            <label class="label" for="amt">Nominal bayar (Rp)</label>
            <input id="amt" type="number" min="1" :max="r?.outstanding" class="input input-money !h-14 !text-2xl" x-model.number="amount">
            <div class="flex gap-2 mt-2"><button class="btn btn-secondary btn-sm" @click="amount = r.outstanding">Lunasi semua</button></div>
            <div class="mt-3 p-3 bg-bg rounded-md text-sm">Sisa setelah bayar: <b x-text="rp(Math.max(0, r.outstanding - (amount||0)))"></b>
                <span class="text-ink2">(dialokasikan ke tagihan tertua lebih dulu)</span></div>
            <div class="err" x-show="amount > r.outstanding" x-text="'Nominal melebihi sisa utang (' + rp(r.outstanding) + ').'"></div>
            <fieldset class="mt-3"><legend class="label">Metode</legend>
                <label class="mr-4"><input type="radio" value="CASH" x-model="method"> Tunai</label>
                <label><input type="radio" value="QRIS" x-model="method"> QRIS</label></fieldset>
            <div class="err" x-text="error"></div>

            <div x-show="qr.paymentId" class="mt-3 p-3 border border-line rounded-md text-center">
                <div class="mx-auto w-40 h-40 border-2 border-dashed border-line rounded-lg p-2 break-all text-[10px] font-mono text-ink2 flex items-center justify-center" x-text="qr.payload"></div>
                <div class="mt-2"><span class="badge badge-info" x-text="qr.state"></span></div>
                @if ($mock)
                    <div class="flex flex-wrap gap-2 justify-center mt-2">
                        <button class="btn btn-secondary btn-sm" @click="simulate('SUCCEEDED')">Simulasi sukses</button>
                        <button class="btn btn-secondary btn-sm" @click="simulate('EXPIRED')">Kedaluwarsa</button>
                    </div>
                @endif
                <button class="btn btn-secondary btn-sm mt-2" @click="check()">Cek status</button>
                <button class="btn btn-primary btn-sm mt-2" x-show="['EXPIRED','FAILED'].includes(qr.state)" @click="pay(true)">Buat QRIS baru</button>
            </div>

            <button class="btn btn-primary btn-lg w-full mt-4" :disabled="busy || !amount || amount < 1 || amount > r.outstanding || !online || !{{ $shift ? 'true' : 'false' }}" @click="pay(false)" x-text="busy ? 'Memproses…' : 'Terima pembayaran'"></button>
        </div>

        <div x-show="done" x-cloak class="banner banner-ok mt-4"><span>✓</span>
            <div>Pembayaran <b x-text="rp(done?.amount)"></b> diterima. Sisa utang <b x-text="rp(done?.remaining_after)"></b>.
                <a class="underline font-semibold" target="_blank" :href="done?.receipt_url + '?print=1'">Cetak bukti</a></div></div>
    </div>
</div>

@push('scripts')
<script>
function debtPay() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k-' + Date.now() + Math.random().toString(16).slice(2));
    async function api(url, { method = 'GET', body = null, key = null } = {}) {
        const h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
        if (body) h['Content-Type'] = 'application/json'; if (key) h['Idempotency-Key'] = key;
        const res = await fetch(url, { method, headers: h, body: body ? JSON.stringify(body) : null, credentials: 'same-origin' });
        let d = null; try { d = await res.json(); } catch (e) {}
        if (!res.ok) throw new Error((d && d.message) || 'Terjadi kesalahan.');
        return d;
    }
    return {
        rq: '', results: [], searched: false, r: null, amount: null, method: 'CASH', busy: false, error: '', done: null,
        online: navigator.onLine, key: null, qr: { paymentId: null, payload: '', state: '' }, timer: null,
        rp(n) { n = Math.round(Number(n) || 0); return 'Rp' + n.toLocaleString('id-ID'); },
        async search() {
            this.searched = false; if (this.rq.trim().length < 3) { this.results = []; return; }
            try { this.results = await api(@json(route('api.residents.search')) + '?q=' + encodeURIComponent(this.rq.trim())); } catch (e) { this.error = e.message; }
            this.searched = true;
        },
        async select(id) { this.r = await api(@json(url('/api/v1/residents')) + '/' + id + '/summary'); this.amount = null; this.done = null; this.key = null; this.qr = { paymentId: null, payload: '', state: '' }; this.error = ''; },
        async pay(fresh) {
            if (this.busy) return; this.busy = true; this.error = '';
            if (fresh || !this.key) this.key = uuid(); // retry memakai key sama: tidak ada pembayaran ganda
            try {
                const res = await api(@json(route('api.debt.pay')), { method: 'POST', key: this.key, body: { resident_id: this.r.id, amount: this.amount, method: this.method } });
                if (this.method === 'CASH') { this.finish(res); }
                else { this.apply(res); this.timer = setInterval(() => this.check(true), 3000); }
            } catch (e) { this.error = e.message; } finally { this.busy = false; }
        },
        apply(p) { this.qr = { paymentId: p.payment_id, payload: p.qr_payload || this.qr.payload, state: p.status }; if (p.finalized && p.result) this.finish(p.result); if (['EXPIRED','FAILED'].includes(p.status)) clearInterval(this.timer); },
        async check(silent) { if (!this.qr.paymentId) return; try { this.apply(await api(@json(url('/api/v1/payments')) + '/' + this.qr.paymentId + '/status')); } catch (e) { if (!silent) this.error = e.message; } },
        async simulate(s) { await api(@json(url('/api/v1/payments')) + '/' + this.qr.paymentId + '/simulate', { method: 'POST', body: { status: s } }); this.check(); },
        finish(res) { clearInterval(this.timer); this.done = res; this.key = null; this.qr = { paymentId: null, payload: '', state: '' }; this.r.outstanding = res.remaining_after; this.amount = null; window.open(res.receipt_url + '?print=1', '_blank'); },
    };
}
</script>
@endpush
@endsection
