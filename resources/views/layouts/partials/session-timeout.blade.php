{{-- Peringatan sesi habis (design.md 15.3): idle timeout dari config session.lifetime, peringatan 2 menit sebelumnya. --}}
@php($lifetimeMs = (int) config('session.lifetime') * 60 * 1000)
@php($warnMs = (int) \App\Models\Setting::get('session_warning_minutes', 2) * 60 * 1000)
<div x-data="sessionWatch({{ $lifetimeMs }}, {{ $warnMs }}, '{{ route('session.ping') }}', '{{ route('login') }}')" x-cloak>
    <div x-show="warning" class="fixed bottom-4 right-4 z-[60] max-w-sm banner banner-warn shadow-lg bg-white" role="alert">
        <div>
            <div class="font-semibold">Sesi akan berakhir dalam <span x-text="remaining"></span> detik.</div>
            <div class="text-xs mb-2">Keranjang POS tersimpan sebagai draft dan akan dipulihkan setelah login ulang.</div>
            <button class="btn btn-primary btn-sm" @click="extend()">Tetap masuk</button>
        </div>
    </div>
</div>
<script>
    function sessionWatch(total, warn, pingUrl, loginUrl) {
        return {
            warning: false, remaining: 0, last: Date.now(), timer: null,
            init() {
                ['click', 'keydown'].forEach(e => window.addEventListener(e, () => { if (!this.warning) this.last = Date.now(); }, { passive: true }));
                this.timer = setInterval(() => {
                    const left = total - (Date.now() - this.last);
                    this.remaining = Math.max(0, Math.ceil(left / 1000));
                    this.warning = left <= warn && left > 0;
                    if (left <= 0) { clearInterval(this.timer); window.location.href = loginUrl; }
                }, 1000);
            },
            async extend() {
                try { await fetch(pingUrl, { credentials: 'same-origin' }); this.last = Date.now(); this.warning = false; }
                catch (e) { /* koneksi terganggu: biarkan peringatan tampil */ }
            }
        }
    }
</script>
