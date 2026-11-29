@php
    $u = auth()->user();
    $nav = [];
    if ($u->role === 'kasir') {
        $nav = [
            ['cashier.home', 'Beranda', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['cashier.pos', 'POS Kasir', 'M3 3h18v14H3zM8 21h8'],
            ['cashier.debt', 'Bayar Utang', 'M12 8c-2 0-3 1-3 2s1 2 3 2 3 1 3 2-1 2-3 2m0-10V6m0 12v-2'],
            ['cashier.shift', 'Shift Saya', 'M12 6v6l4 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['cashier.void', 'Ajukan Void', 'M6 18L18 6M6 6l12 12'],
            ['cashier.resident', 'Pengajuan Warga', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21a8 8 0 0116 0'],
        ];
    } elseif ($u->role === 'admin') {
        $nav = [
            ['admin.home', 'Dashboard Gudang', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['admin.products.index', 'Produk', 'M20 7l-8-4-8 4v10l8 4 8-4z'],
            ['admin.categories.index', 'Kategori', 'M4 6h16M4 12h16M4 18h16'],
            ['admin.purchases.index', 'Barang Masuk', 'M12 3v12m0 0l-4-4m4 4l4-4M4 21h16'],
            ['admin.adjustments.index', 'Penyesuaian Stok', 'M4 7h16M4 12h10M4 17h6'],
            ['admin.reports.stock', 'Laporan Stok', 'M9 17V9m4 8V5m4 12v-6'],
        ];
    } elseif ($u->role === 'manager') {
        $nav = [
            ['manager.home', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['manager.approvals', 'Otorisasi', 'M9 12l2 2 4-4M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['manager.residents', 'Warga & Utang', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21a8 8 0 0116 0'],
            ['manager.transactions', 'Transaksi', 'M4 6h16M4 12h16M4 18h16'],
            ['manager.shifts', 'Shift & Kas', 'M12 6v6l4 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['manager.reminders', 'Pengingat WA', 'M21 12a9 9 0 11-4-7.5L21 3v6h-6'],
            ['manager.reports', 'Laporan', 'M9 17V9m4 8V5m4 12v-6'],
            ['manager.audit', 'Audit Operasional', 'M9 5h10v14H5V9z'],
        ];
    } else {
        $nav = [
            ['superadmin.home', 'Dashboard Sistem', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['superadmin.users', 'Pengguna & Role', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21a8 8 0 0116 0'],
            ['superadmin.settings', 'Pengaturan', 'M12 15a3 3 0 100-6 3 3 0 000 6z'],
            ['superadmin.integrations', 'Integrasi', 'M13 10V3L4 14h7v7l9-11z'],
            ['superadmin.audit', 'Audit Log', 'M9 5h10v14H5V9z'],
            ['superadmin.backup', 'Backup & Restore', 'M4 7c0-2 4-3 8-3s8 1 8 3-4 3-8 3-8-1-8-3zm0 5c0 2 4 3 8 3s8-1 8-3M4 17c0 2 4 3 8 3s8-1 8-3'],
            ['manager.approvals', 'Otorisasi', 'M9 12l2 2 4-4M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['manager.residents', 'Warga & Utang', 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21a8 8 0 0116 0'],
            ['manager.reports', 'Laporan', 'M9 17V9m4 8V5m4 12v-6'],
            ['manager.shifts', 'Shift & Kas', 'M12 6v6l4 2M12 3a9 9 0 100 18 9 9 0 000-18z'],
            ['manager.reminders', 'Pengingat WA', 'M21 12a9 9 0 11-4-7.5L21 3v6h-6'],
        ];
    }
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'KOPDES') · {{ \App\Models\Setting::get('coop_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
</head>
<body x-data="{ menu: false }">
@include('layouts.partials.session-timeout')
<div class="min-h-screen lg:flex">
    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-line p-4 flex flex-col transform transition lg:static lg:translate-x-0"
           :class="menu ? 'translate-x-0' : '-translate-x-full'" x-cloak>
        <div class="flex items-center gap-2 mb-6">
            <div class="w-9 h-9 rounded-lg bg-brand text-white font-bold flex items-center justify-center">K</div>
            <div>
                <div class="font-bold leading-tight">KOPDES</div>
                <div class="text-xs text-ink2 leading-tight">Merah Putih</div>
            </div>
        </div>
        <nav class="space-y-1 flex-1 overflow-y-auto" aria-label="Menu utama">
            @foreach ($nav as [$route, $label, $icon])
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($route) ? 'nav-link-active' : '' }}" @if(request()->routeIs($route)) aria-current="page" @endif>
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="pt-3 border-t border-line text-xs text-ink2">
            <div class="font-semibold text-ink">{{ $u->name }}</div>
            <div>{{ $u->roleLabel() }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
                <button class="btn btn-secondary btn-sm w-full">Keluar</button>
            </form>
        </div>
    </aside>
    <div x-show="menu" x-cloak @click="menu=false" class="fixed inset-0 z-30 bg-ink/40 lg:hidden"></div>

    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-20 bg-white border-b border-line h-14 px-4 flex items-center gap-3">
            <button class="lg:hidden btn btn-secondary btn-sm" @click="menu=true" aria-label="Buka menu">☰</button>
            <h1 class="text-lg !leading-6 flex-1 truncate">@yield('heading', 'KOPDES')</h1>
            <span class="text-xs text-ink2 hidden sm:inline">{{ fmt_dt(now(), 'd M Y H:i') }} {{ coop_tz() === 'Asia/Jakarta' ? 'WIB' : '' }}</span>
        </header>
        <main class="p-4 lg:p-6 max-w-7xl">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
