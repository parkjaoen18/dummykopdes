@extends('layouts.pos')
@section('title', 'POS Kasir')
@section('content')
<div x-data="pos()" x-init="init()" class="h-screen flex flex-col">

    {{-- Header POS --}}
    <header class="bg-white border-b border-line h-14 px-4 flex items-center gap-4 shrink-0">
        <a href="{{ route('cashier.home') }}" class="flex items-center gap-2 font-bold">
            <span class="w-8 h-8 rounded-md bg-brand text-white flex items-center justify-center">K</span> KOPDES
        </a>
        @if ($shift)
            <x-badge s="ACTIVE">Shift #{{ $shift->id }} aktif sejak {{ fmt_dt($shift->opened_at, 'H:i') }}</x-badge>
        @else
            <x-badge s="REJECTED">Shift belum dibuka</x-badge>
        @endif
        <span class="badge" :class="online ? 'badge-ok' : 'badge-danger'"><span aria-hidden="true" x-text="online ? '●' : '✕'"></span><span x-text="online ? 'Online' : 'Koneksi terganggu'"></span></span>
        <div class="flex-1"></div>
        <span class="text-sm text-ink2 hidden md:inline">{{ auth()->user()->name }}</span>
        <a href="{{ route('cashier.home') }}" class="btn btn-secondary btn-sm">Beranda</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">Keluar</button></form>
    </header>

    @unless ($shift)
        <div class="banner banner-danger m-4"><span aria-hidden="true">!</span>
            <div>Buka shift terlebih dahulu agar bisa memfinalisasi transaksi. <a class="underline font-semibold" href="{{ route('cashier.shift') }}">Buka shift</a></div></div>
    @endunless
    <div x-show="!online" x-cloak class="banner banner-danger mx-4 mt-3"><span aria-hidden="true">✕</span><div>Koneksi terganggu. Finalisasi ditahan sampai koneksi pulih. Keranjang tetap tersimpan sebagai draft.</div></div>
    <div x-show="restored" x-cloak class="banner banner-info mx-4 mt-3"><span aria-hidden="true">i</span>
        <div>Draft keranjang dipulihkan dan divalidasi ulang. <span x-show="invalidCount>0" class="font-semibold" x-text="invalidCount + ' item tidak lagi tersedia dan ditandai.'"></span></div></div>

    <div class="flex-1 min-h-0 flex flex-col lg:flex-row gap-4 p-4">

        {{-- Kiri: scan + katalog --}}
        <section class="flex-1 min-w-0 flex flex-col min-h-0">
            <div class="flex gap-2 mb-3">
                <input x-ref="scan" x-model="q" @input.debounce.250ms="search()" @keydown.enter.prevent="submitScan()"
                       class="input !h-14 !text-base" placeholder="Scan barcode atau ketik nama / kode barang… (Enter)" autofocus aria-label="Scan atau cari barang">
                <button class="btn btn-secondary !h-14" @click="view = view === 'grid' ? 'list' : 'grid'" x-text="view === 'grid' ? 'Daftar' : 'Grid'"></button>
            </div>
            <div class="flex gap-2 mb-3 overflow-x-auto pb-1">
                <button class="btn btn-sm shrink-0" :class="category === '' ? 'btn-primary' : 'btn-secondary'" @click="category=''; search()">Semua</button>
                @foreach ($categories as $c)
                    <button class="btn btn-sm shrink-0" :class="category === '{{ $c->id }}' ? 'btn-primary' : 'btn-secondary'" @click="category='{{ $c->id }}'; search()">{{ $c->name }}</button>
                @endforeach
            </div>

            <div x-show="toast" x-cloak x-transition class="banner banner-warn mb-3" role="status"><span aria-hidden="true">!</span><div x-text="toast"></div></div>

            <div class="flex-1 overflow-y-auto pr-1">
                <div x-show="loading" class="text-ink2 p-6 text-center">Memuat produk…</div>
                <div x-show="!loading && products.length === 0" class="card text-center text-ink2 py-10">Tidak ada produk ditemukan. Coba kata kunci lain.</div>

                <div :class="view === 'grid' ? 'grid grid-cols-2 xl:grid-cols-3 gap-3' : 'space-y-2'">
                    <template x-for="p in products" :key="p.id">
                        <button class="card text-left hover:border-brand transition disabled:opacity-50" :disabled="p.stock <= 0" @click="pick(p)">
                            <div class="flex justify-between gap-2">
                                <div class="font-semibold" x-text="p.name"></div>
                                <span x-show="p.low && p.stock > 0" class="badge badge-warn shrink-0">! Menipis</span>
                                <span x-show="p.stock <= 0" class="badge badge-danger shrink-0">✕ Habis</span>
                            </div>
                            <div class="text-lg font-bold mt-1" x-text="priceLabel(p)"></div>
                            <div class="text-xs text-ink2 mt-1">
                                Stok: <span class="font-semibold" x-text="p.stock + ' ' + p.base_unit"></span>
                                <span x-show="p.units.length > 1"> · <span x-text="p.units.map(u => u.name).join(' / ')"></span></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        {{-- Kanan: keranjang --}}
        <aside class="w-full lg:w-[400px] shrink-0 flex flex-col card-flat min-h-0 max-h-[55vh] lg:max-h-none">
            <div class="p-4 border-b border-line flex items-center justify-between">
                <h2 class="!text-lg">Keranjang <span class="text-ink2 font-normal text-sm" x-text="'(' + cart.length + ' item)'"></span></h2>
                <button class="btn btn-ghost btn-sm" x-show="cart.length" @click="if (confirm('Kosongkan keranjang?')) clearCart()">Kosongkan</button>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-line">
                <div x-show="cart.length === 0" class="p-8 text-center text-ink2">Keranjang kosong. Scan atau pilih barang.</div>
                <template x-for="(it, i) in cart" :key="it.unit_id">
                    <div class="p-3" :class="it.invalid ? 'bg-danger-soft' : ''">
                        <div class="flex justify-between gap-2">
                            <div>
                                <div class="font-semibold" x-text="it.name"></div>
                                <div class="text-xs text-ink2"><span x-text="it.unit_name"></span> · <span x-text="rp(it.price)"></span>
                                    <span x-show="it.ratio > 1" x-text="' (= ' + it.ratio + ' ' + it.base_unit + ')'"></span></div>
                                <div x-show="it.invalid" class="err">Item tidak lagi tersedia. Hapus dari keranjang.</div>
                                <div x-show="!it.invalid && overStock(it)" class="err" x-text="'Stok kurang. Tersedia ' + stockOf(it.product_id) + ' ' + it.base_unit + '.'"></div>
                            </div>
                            <button class="text-ink2 hover:text-danger px-1" @click="remove(i)" aria-label="Hapus item">✕</button>
                        </div>
                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center gap-1">
                                <button class="btn btn-secondary !h-11 !w-11 !px-0" @click="dec(i)" aria-label="Kurangi">−</button>
                                <input type="number" min="1" class="input !h-11 !w-16 text-center" x-model.number="it.qty" @change="normalize(i)" aria-label="Jumlah">
                                <button class="btn btn-secondary !h-11 !w-11 !px-0" @click="inc(i)" aria-label="Tambah">+</button>
                            </div>
                            <div class="font-bold text-lg" x-text="rp(it.qty * it.price)"></div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="p-4 border-t border-line bg-white">
                <div class="flex items-end justify-between mb-3">
                    <span class="text-ink2 font-medium">TOTAL</span>
                    <span class="money-lg !text-4xl" x-text="rp(total)"></span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <button class="btn btn-primary btn-lg" :disabled="!canPay" @click="open('cash')">Tunai</button>
                    <button class="btn btn-primary btn-lg" :disabled="!canPay" @click="open('qris')">QRIS</button>
                    <button class="btn btn-secondary btn-lg" :disabled="!canPay" @click="open('debt')">Utang</button>
                </div>
                <p class="help" x-show="!shiftActive">Shift belum aktif. Buka shift untuk menyelesaikan transaksi.</p>
            </div>
        </aside>
    </div>

    {{-- Modal pilih satuan --}}
    <div class="modal-bg" x-show="modal==='unit'" x-cloak @keydown.escape.window="if(modal==='unit') modal=null">
        <div class="modal" @click.outside="modal=null" role="dialog" aria-modal="true" aria-label="Pilih satuan">
            <h2 class="mb-1" x-text="unitProduct?.name"></h2>
            <p class="text-ink2 mb-4">Pilih satuan jual.</p>
            <div class="space-y-2">
                <template x-for="u in (unitProduct?.units || [])" :key="u.id">
                    <button class="w-full card flex justify-between items-center hover:border-brand disabled:opacity-50" :disabled="u.available < 1" @click="addUnit(unitProduct, u); modal=null">
                        <div class="text-left">
                            <div class="font-semibold" x-text="u.name"></div>
                            <div class="text-xs text-ink2"><span x-text="'= ' + u.ratio + ' ' + unitProduct.base_unit"></span> · tersedia <span x-text="u.available"></span></div>
                        </div>
                        <div class="font-bold text-lg" x-text="rp(u.price)"></div>
                    </button>
                </template>
            </div>
            <button class="btn btn-secondary w-full mt-4" @click="modal=null">Batal</button>
        </div>
    </div>

    {{-- Modal tunai --}}
    <div class="modal-bg" x-show="modal==='cash'" x-cloak>
        <div class="modal" role="dialog" aria-modal="true" aria-label="Pembayaran tunai">
            <h2 class="mb-4">Pembayaran Tunai</h2>
            <div class="text-ink2 text-sm">Total belanja</div>
            <div class="money-lg mb-4" x-text="rp(total)"></div>
            <label class="label" for="received">Uang diterima</label>
            <input id="received" x-ref="received" type="number" min="0" inputmode="numeric" class="input input-money !h-14 !text-2xl" x-model.number="received" @keydown.enter.prevent="if (cashOk) payCash()">
            <div class="flex flex-wrap gap-2 mt-2">
                <button class="btn btn-secondary btn-sm" @click="received = total">Uang pas</button>
                <template x-for="n in quick()" :key="n"><button class="btn btn-secondary btn-sm" @click="received = n" x-text="rp(n)"></button></template>
            </div>
            <div class="mt-4 p-3 rounded-md" :class="received >= total && received > 0 ? 'bg-ok-soft' : 'bg-bg'">
                <div class="text-sm text-ink2" x-text="received >= total && received > 0 ? 'Kembalian' : 'Kurang'"></div>
                <div class="money-lg" :class="received >= total && received > 0 ? 'text-ok' : 'text-danger'" x-text="rp(Math.abs(received - total))"></div>
            </div>
            <div class="err" x-show="!cashOk && received > 0" x-text="'Uang diterima kurang ' + rp(total - received) + '.'"></div>
            <div class="err" x-text="error"></div>
            <div class="flex gap-2 mt-5">
                <button class="btn btn-secondary btn-lg flex-1" @click="modal=null" :disabled="busy">Batal</button>
                <button class="btn btn-success btn-lg flex-[2]" :disabled="!cashOk || busy || !online" @click="payCash()" x-text="busy ? 'Memproses…' : 'Selesaikan & Cetak'"></button>
            </div>
        </div>
    </div>

    {{-- Modal QRIS --}}
    <div class="modal-bg" x-show="modal==='qris'" x-cloak>
        <div class="modal text-center" role="dialog" aria-modal="true" aria-label="Pembayaran QRIS">
            <h2 class="mb-2">Pembayaran QRIS</h2>
            <div class="money-lg mb-3" x-text="rp(total)"></div>
            <div x-show="qr.state === 'CREATING'" class="p-8 text-ink2">Membuat kode QR…</div>
            <div x-show="qr.payload && ['PENDING','CHECKING','UNKNOWN'].includes(qr.state)">
                <div class="mx-auto w-48 h-48 border-2 border-dashed border-line rounded-lg flex items-center justify-center p-2 break-all text-[10px] font-mono text-ink2" x-text="qr.payload"></div>
                <p class="help">Tampilan QR sandbox. Pada provider nyata, kode QR dirender dari payload ini.</p>
            </div>
            <div class="mt-3"><span class="badge" :class="qrBadge()" x-text="qrLabel()"></span></div>
            <div class="text-sm text-ink2 mt-2" x-show="qr.state==='PENDING' || qr.state==='CHECKING'">Berlaku s.d. <span x-text="qr.expires"></span>. Menunggu pembayaran…</div>
            <div class="err mt-2" x-text="error"></div>
            <div class="err mt-2" x-show="qr.finalizeError" x-text="'Pembayaran masuk tetapi finalisasi gagal: ' + qr.finalizeError + '. Hubungi Manager untuk rekonsiliasi.'"></div>

            @if ($mock)
                <div class="mt-4 p-3 rounded-md bg-info-soft text-left" x-show="qr.paymentId && !qr.finalized">
                    <div class="text-xs font-semibold text-info mb-2">SIMULASI SANDBOX (provider mock)</div>
                    <div class="flex flex-wrap gap-2">
                        <button class="btn btn-secondary btn-sm" @click="simulate('SUCCEEDED')">Bayar sukses</button>
                        <button class="btn btn-secondary btn-sm" @click="simulate('EXPIRED')">Kedaluwarsa</button>
                        <button class="btn btn-secondary btn-sm" @click="simulate('FAILED')">Gagal</button>
                        <button class="btn btn-secondary btn-sm" @click="simulate('UNKNOWN')">Tidak diketahui</button>
                    </div>
                </div>
            @endif

            <div class="flex gap-2 mt-5">
                <button class="btn btn-secondary flex-1" @click="closeQris()" :disabled="qr.state==='CREATING'">Ganti metode / Batal</button>
                <button class="btn btn-secondary flex-1" x-show="['UNKNOWN','PENDING','CHECKING'].includes(qr.state)" @click="pollOnce()">Cek status</button>
                <button class="btn btn-primary flex-1" x-show="['EXPIRED','FAILED'].includes(qr.state)" @click="startQris(true)">Buat QRIS baru</button>
            </div>
        </div>
    </div>

    {{-- Modal utang --}}
    <div class="modal-bg" x-show="modal==='debt'" x-cloak>
        <div class="modal" role="dialog" aria-modal="true" aria-label="Utang warga">
            <h2 class="mb-1">Utang Warga</h2>
            <div class="text-ink2 mb-3">Total belanja <span class="font-bold text-ink" x-text="rp(total)"></span></div>

            <div x-show="!resident">
                <label class="label" for="rq">Cari warga (NIK 16 digit atau nama)</label>
                <input id="rq" x-ref="rq" class="input" x-model="rq" @input.debounce.300ms="searchResident()" placeholder="Min. 3 karakter">
                <div class="mt-2 space-y-2">
                    <template x-for="r in residentResults" :key="r.id">
                        <button class="w-full card text-left hover:border-brand" @click="selectResident(r)">
                            <div class="font-semibold" x-text="r.name"></div>
                            <div class="text-xs text-ink2 font-mono" x-text="r.nik_masked"></div>
                        </button>
                    </template>
                </div>
                <div x-show="rq.length >= 3 && searched && residentResults.length === 0" class="banner banner-warn mt-3">
                    <div>Warga belum terdaftar. Keranjang tetap tersimpan sebagai draft.
                        <a class="underline font-semibold" href="{{ route('cashier.resident') }}">Ajukan pendaftaran warga</a> atau pilih Tunai/QRIS.</div>
                </div>
            </div>

            <div x-show="resident" x-cloak>
                <div class="card mb-3">
                    <div class="flex justify-between"><div class="font-semibold" x-text="resident?.name"></div>
                        <span class="badge" :class="statusTone(resident?.status)" x-text="statusLabel(resident?.status)"></span></div>
                    <div class="text-xs font-mono text-ink2" x-text="resident?.nik_masked"></div>
                    <dl class="grid grid-cols-2 gap-2 mt-3 text-sm">
                        <div><dt class="text-ink2">Limit</dt><dd class="font-semibold" x-text="rp(resident?.limit)"></dd></div>
                        <div><dt class="text-ink2">Sisa utang</dt><dd class="font-semibold" x-text="rp(resident?.outstanding)"></dd></div>
                        <div><dt class="text-ink2">Sisa limit</dt><dd class="font-semibold" x-text="rp(resident?.remaining_limit)"></dd></div>
                        <div><dt class="text-ink2">Jatuh tempo terdekat</dt><dd class="font-semibold" x-text="resident?.nearest_due || '-'"></dd></div>
                    </dl>
                </div>
                <div class="banner banner-info mb-3"><span aria-hidden="true">i</span><div>Jatuh tempo transaksi ini: <b x-text="newDue"></b>.</div></div>
                <div class="banner banner-danger mb-3" x-show="blockedReason()"><span aria-hidden="true">⛔</span>
                    <div x-text="blockedReason()"></div></div>
                <button class="btn btn-ghost btn-sm" @click="resident=null; residentResults=[]; rq=''">Ganti warga</button>
            </div>

            <div class="err mt-2" x-text="error"></div>
            <div class="flex gap-2 mt-5">
                <button class="btn btn-secondary btn-lg flex-1" @click="modal=null" :disabled="busy">Batal</button>
                <button class="btn btn-primary btn-lg flex-[2]" :disabled="!resident || busy || !online" @click="payDebt()" x-text="busy ? 'Memproses…' : 'Proses Utang'"></button>
            </div>
        </div>
    </div>

    {{-- Sukses --}}
    <div class="modal-bg" x-show="done" x-cloak>
        <div class="modal text-center" role="dialog" aria-modal="true">
            <div class="text-5xl text-ok mb-2" aria-hidden="true">✓</div>
            <h2 class="mb-1">Transaksi selesai</h2>
            <div class="text-ink2 font-mono" x-text="done?.receipt_number"></div>
            <div class="money-lg my-3" x-text="rp(done?.total)"></div>
            <div x-show="done?.method === 'CASH'" class="text-lg">Kembalian <b x-text="rp(done?.change)"></b></div>
            <div x-show="done?.method === 'DEBT'" class="text-sm text-ink2">Jatuh tempo <b x-text="done?.due_date"></b> · Sisa utang warga <b x-text="rp(done?.remaining_debt)"></b></div>
            <div class="flex gap-2 mt-5">
                <a :href="done?.receipt_url + '?print=1&paper={{ $paper }}'" target="_blank" class="btn btn-secondary btn-lg flex-1">Cetak ulang struk</a>
                <button class="btn btn-primary btn-lg flex-1" @click="done=null; $nextTick(() => $refs.scan.focus())">Transaksi baru</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function pos() {
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const urls = {
        search: @json(route('api.products.search')), barcode: @json(url('/api/v1/products/barcode')),
        validate: @json(route('api.cart.validate')),
        cash: @json(route('api.checkout.cash')), debt: @json(route('api.checkout.debt')),
        qris: @json(route('api.checkout.qris')), status: @json(url('/api/v1/payments')),
        residents: @json(route('api.residents.search')), summary: @json(url('/api/v1/residents')),
        login: @json(route('login')),
    };
    const draftKey = 'kopdes_cart_{{ auth()->id() }}_{{ $shift?->id ?? 0 }}';
    const uuid = () => (crypto.randomUUID ? crypto.randomUUID() : 'k-' + Date.now() + '-' + Math.random().toString(16).slice(2));

    async function api(url, { method = 'GET', body = null, key = null } = {}) {
        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' };
        if (body) headers['Content-Type'] = 'application/json';
        if (key) headers['Idempotency-Key'] = key;
        const res = await fetch(url, { method, headers, body: body ? JSON.stringify(body) : null, credentials: 'same-origin' });
        let data = null; try { data = await res.json(); } catch (e) {}
        if (res.status === 401 || res.status === 419) { const err = new Error('Sesi berakhir. Login ulang; draft keranjang tersimpan.'); err.session = true; throw err; }
        if (!res.ok) { const err = new Error((data && data.message) || 'Terjadi kesalahan.'); err.code = data && data.code; err.status = res.status; throw err; }
        return data;
    }

    return {
        q: '', category: '', view: 'grid', products: [], loading: false, cart: [], toast: '', toastT: null,
        modal: null, unitProduct: null, received: 0, busy: false, error: '', done: null, online: navigator.onLine,
        shiftActive: @json((bool) $shift), restored: false, invalidCount: 0, idemKey: null,
        rq: '', residentResults: [], searched: false, resident: null, newDue: '',
        qr: { state: 'IDLE', payload: '', paymentId: null, expires: '', finalized: false, finalizeError: '' }, poll: null,

        init() {
            window.addEventListener('online', () => this.online = true);
            window.addEventListener('offline', () => this.online = false);
            this.search();
            this.restoreDraft();
            this.$watch('cart', () => this.saveDraft());
        },

        // ---------- util ----------
        rp(n) { n = Math.round(Number(n) || 0); return (n < 0 ? '-' : '') + 'Rp' + Math.abs(n).toLocaleString('id-ID'); },
        notify(msg) { this.toast = msg; clearTimeout(this.toastT); this.toastT = setTimeout(() => this.toast = '', 4000); },
        get total() { return this.cart.reduce((s, i) => s + i.qty * i.price, 0); },
        get canPay() { return this.shiftActive && this.cart.length > 0 && this.cart.every(i => !i.invalid && !this.overStock(i)) && this.online; },
        get cashOk() { return this.received >= this.total && this.received > 0; },
        quick() { const t = this.total, out = new Set(); [5000, 10000, 20000, 50000, 100000].forEach(d => { const v = Math.ceil(t / d) * d; if (v >= t) out.add(v); }); return [...out].filter(v => v !== t).slice(0, 4); },

        // ---------- draft (D-15) ----------
        saveDraft() { try { localStorage.setItem(draftKey, JSON.stringify(this.cart)); } catch (e) {} },
        async restoreDraft() {
            let saved = []; try { saved = JSON.parse(localStorage.getItem(draftKey) || '[]'); } catch (e) {}
            if (!saved.length) return;
            this.cart = saved; this.restored = true;
            try { // validasi ulang harga & stok terkini
                const res = await api(urls.validate, { method: 'POST', body: { unit_ids: saved.map(i => i.unit_id) } });
                res.forEach(r => {
                    const it = this.cart.find(c => c.unit_id === r.unit_id); if (!it) return;
                    if (!r.ok) { it.invalid = true; return; }
                    it.price = r.price; it.ratio = r.ratio; it.stock = r.stock; it.name = r.name; it.unit_name = r.unit_name;
                });
                this.invalidCount = this.cart.filter(i => i.invalid).length;
            } catch (e) { this.notify(e.message); }
        },
        clearCart() { this.cart = []; this.idemKey = null; try { localStorage.removeItem(draftKey); } catch (e) {} },

        // ---------- katalog ----------
        async search() {
            this.loading = true;
            try { this.products = await api(urls.search + '?q=' + encodeURIComponent(this.q) + '&category_id=' + this.category); }
            catch (e) { this.notify(e.message); } finally { this.loading = false; }
        },
        priceLabel(p) { const pr = p.units.map(u => u.price); if (!pr.length) return '-'; const base = p.units.find(u => u.ratio === 1) || p.units[0]; return this.rp(base.price) + ' / ' + base.name; },
        async submitScan() {
            const code = this.q.trim(); if (!code) return;
            if (/^[A-Za-z0-9\-_.]{3,}$/.test(code)) {
                try {
                    const r = await api(urls.barcode + '/' + encodeURIComponent(code));
                    const unit = r.product.units.find(u => u.id === r.unit_id);
                    this.addUnit(r.product, unit); this.q = ''; this.search(); this.$refs.scan.focus(); return;
                } catch (e) { if (e.status !== 404) { this.notify(e.message); return; } }
            }
            await this.search();
            if (this.products.length === 1) { this.pick(this.products[0]); this.q = ''; }
            else if (this.products.length === 0) this.notify('Barcode/barang tidak dikenal. Cari manual dengan nama.');
        },
        pick(p) {
            const units = p.units.filter(u => u.available >= 1);
            if (units.length === 0) return this.notify(p.name + ': stok tidak cukup.');
            if (p.units.length === 1) return this.addUnit(p, units[0]);
            this.unitProduct = p; this.modal = 'unit'; // multi-satuan: wajib pilih
        },

        // ---------- keranjang ----------
        usedBase(pid, exceptIdx = -1) { return this.cart.reduce((s, i, idx) => idx === exceptIdx || i.product_id !== pid ? s : s + i.qty * i.ratio, 0); },
        stockOf(pid) { const it = this.cart.find(c => c.product_id === pid); return it ? it.stock : 0; },
        overStock(it) { return this.usedBase(it.product_id) > it.stock; },
        addUnit(p, u) {
            const ex = this.cart.find(c => c.unit_id === u.id);
            const used = this.usedBase(p.id) + u.ratio;
            if (used > p.stock) return this.notify('Stok ' + p.name + ' tidak cukup (tersedia ' + p.stock + ' ' + p.base_unit + ').');
            if (ex) ex.qty++;
            else this.cart.push({ unit_id: u.id, product_id: p.id, name: p.name, unit_name: u.name, price: u.price, qty: 1, ratio: u.ratio, base_unit: p.base_unit, stock: p.stock });
            this.idemKey = null;
        },
        inc(i) { const it = this.cart[i]; if (this.usedBase(it.product_id) + it.ratio > it.stock) return this.notify('Stok tidak cukup.'); it.qty++; this.idemKey = null; },
        dec(i) { if (this.cart[i].qty > 1) this.cart[i].qty--; else this.remove(i); this.idemKey = null; },
        remove(i) { this.cart.splice(i, 1); this.idemKey = null; },
        normalize(i) { const it = this.cart[i]; it.qty = Math.max(1, parseInt(it.qty) || 1); this.idemKey = null; },

        // ---------- pembayaran ----------
        open(kind) {
            this.error = ''; this.idemKey = this.idemKey || uuid();
            if (kind === 'cash') { this.received = 0; this.modal = 'cash'; this.$nextTick(() => this.$refs.received.focus()); }
            else if (kind === 'qris') { this.modal = 'qris'; this.startQris(false); }
            else { this.resident = null; this.rq = ''; this.residentResults = []; this.searched = false; this.modal = 'debt'; this.$nextTick(() => this.$refs.rq.focus()); }
        },
        itemsPayload() { return this.cart.map(i => ({ unit_id: i.unit_id, qty: i.qty })); },
        finish(r) { this.modal = null; this.done = r; this.clearCart(); this.stopPoll(); window.open(r.receipt_url + '?print=1&paper={{ $paper }}', '_blank'); },
        handleErr(e) { this.error = e.message; if (e.session) setTimeout(() => location.href = urls.login, 1500); },

        async payCash() {
            if (!this.cashOk || this.busy) return; this.busy = true; this.error = '';
            try { this.finish(await api(urls.cash, { method: 'POST', key: this.idemKey, body: { items: this.itemsPayload(), received: this.received } })); }
            catch (e) { this.handleErr(e); } finally { this.busy = false; }
        },

        // QRIS
        qrLabel() { return { CREATING: 'Membuat QR…', PENDING: 'Menunggu pembayaran', CHECKING: 'Memeriksa…', SUCCEEDED: 'Berhasil', FAILED: 'Pembayaran gagal', EXPIRED: 'QR kedaluwarsa', UNKNOWN: 'Status belum diketahui, cek status' }[this.qr.state] || ''; },
        qrBadge() { return { SUCCEEDED: 'badge-ok', FAILED: 'badge-danger', EXPIRED: 'badge-neutral', UNKNOWN: 'badge-warn' }[this.qr.state] || 'badge-info'; },
        async startQris(fresh) {
            this.error = ''; this.stopPoll();
            if (fresh) this.idemKey = uuid(); // QR baru = operasi baru (key baru); retry biasa memakai key yang sama
            this.qr = { state: 'CREATING', payload: '', paymentId: null, expires: '', finalized: false, finalizeError: '' };
            try {
                const p = await api(urls.qris, { method: 'POST', key: this.idemKey, body: { items: this.itemsPayload() } });
                this.applyPayment(p); this.startPoll();
            } catch (e) { this.qr.state = 'UNKNOWN'; this.handleErr(e); }
        },
        applyPayment(p) {
            this.qr.paymentId = p.payment_id; this.qr.payload = p.qr_payload || this.qr.payload;
            this.qr.expires = p.expires_at ? new Date(p.expires_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '';
            this.qr.state = p.status; this.qr.finalized = p.finalized; this.qr.finalizeError = p.finalize_error || '';
            if (p.finalized && p.result) this.finish(p.result);
            if (['EXPIRED', 'FAILED'].includes(p.status) || p.finalize_error) this.stopPoll();
        },
        startPoll() { this.stopPoll(); this.poll = setInterval(() => this.pollOnce(true), 3000); },
        stopPoll() { if (this.poll) clearInterval(this.poll); this.poll = null; },
        async pollOnce(silent) {
            if (!this.qr.paymentId) return;
            if (!silent) this.qr.state = 'CHECKING';
            try { this.applyPayment(await api(urls.status + '/' + this.qr.paymentId + '/status')); }
            catch (e) { if (!silent) this.handleErr(e); this.qr.state = 'UNKNOWN'; } // koneksi hilang: jangan buat charge baru, cek ulang
        },
        async simulate(status) { await api(urls.status + '/' + this.qr.paymentId + '/simulate', { method: 'POST', body: { status } }); this.pollOnce(); },
        closeQris() { this.stopPoll(); this.modal = null; /* idemKey dipertahankan agar tidak double charge bila kembali */ },

        // Utang
        async searchResident() {
            this.searched = false; if (this.rq.trim().length < 3) { this.residentResults = []; return; }
            try { this.residentResults = await api(urls.residents + '?q=' + encodeURIComponent(this.rq.trim())); } catch (e) { this.handleErr(e); }
            this.searched = true;
        },
        statusLabel(s) { return { ACTIVE: 'Aktif', PENDING_VERIFICATION: 'Menunggu verifikasi', BLOCKED_OVERDUE: 'Diblokir: tunggakan', BLOCKED_LIMIT: 'Diblokir: limit', INACTIVE: 'Nonaktif', REJECTED: 'Ditolak' }[s] || s; },
        statusTone(s) { return s === 'ACTIVE' ? 'badge-ok' : (s === 'PENDING_VERIFICATION' ? 'badge-warn' : 'badge-danger'); },
        blockedReason() {
            const r = this.resident; if (!r) return '';
            if (r.status === 'PENDING_VERIFICATION') return 'Warga masih menunggu verifikasi Manager. Belum bisa berutang.';
            if (['INACTIVE', 'REJECTED'].includes(r.status)) return 'Warga tidak aktif / pengajuan ditolak. Gunakan Tunai atau QRIS.';
            if (r.has_exception) return '';
            if (r.status === 'BLOCKED_OVERDUE') return 'Ada tunggakan lewat jatuh tempo. Utang baru ditahan; Tunai/QRIS tetap bisa. Manager dapat memberi pengecualian satu transaksi.';
            if (this.total > r.remaining_limit) return 'Total belanja ' + this.rp(this.total) + ' melebihi sisa limit ' + this.rp(r.remaining_limit) + '.';
            return '';
        },
        async payDebt() {
            if (!this.resident || this.busy) return; this.busy = true; this.error = '';
            try { this.finish(await api(urls.debt, { method: 'POST', key: this.idemKey, body: { items: this.itemsPayload(), resident_id: this.resident.id } })); }
            catch (e) { this.handleErr(e); } finally { this.busy = false; }
        },
        async selectResident(r) {
            this.error = '';
            try { const sum = await api(urls.summary + '/' + r.id + '/summary'); this.resident = sum; this.newDue = new Date(sum.new_due_date + 'T00:00:00').toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }); }
            catch (e) { this.handleErr(e); }
        },
    };
}
</script>
@endpush
