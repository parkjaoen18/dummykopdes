<!doctype html>
<html lang="id"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bukti bayar {{ $dp->receipt_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>@page { size: {{ $paper }}mm auto; }</style>
</head>
<body class="bg-bg">
<div class="no-print p-3 text-center">
    <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    <a href="?paper={{ $paper === '80' ? '58' : '80' }}{{ $reprint ? '&reprint=1' : '' }}" class="btn btn-secondary">Kertas {{ $paper === '80' ? '58' : '80' }}mm</a>
</div>
<div class="receipt receipt-{{ $paper }}">
    <div class="c b" style="font-size:1.15em">{{ $coop['name'] }}</div>
    @if ($coop['address'])<div class="c">{{ $coop['address'] }}</div>@endif
    @if ($coop['contact'])<div class="c">{{ $coop['contact'] }}</div>@endif
    <div class="c b">BUKTI PEMBAYARAN UTANG</div>
    @if ($reprint)<div class="c b" style="border:1px solid #000;margin:4px 0;padding:2px">*** CETAK ULANG ***</div>@endif
    <hr>
    <div class="row"><span>Bukti</span><span>{{ $dp->receipt_number }}</span></div>
    <div class="row"><span>Waktu</span><span>{{ fmt_dt($dp->created_at) }}</span></div>
    <div class="row"><span>Kasir</span><span>{{ $dp->cashier->name }}</span></div>
    <div class="row"><span>Warga</span><span>{{ $dp->resident->name }}</span></div>
    <div class="row"><span>NIK</span><span>{{ $dp->resident->maskedNik() }}</span></div>
    <hr>
    <div class="row b" style="font-size:1.1em"><span>DIBAYAR</span><span>{{ rupiah($dp->amount) }}</span></div>
    <div class="row"><span>Metode</span><span>{{ $dp->method === 'CASH' ? 'Tunai' : 'QRIS' }}</span></div>
    <div class="row"><span>Sisa utang</span><span>{{ rupiah($dp->remaining_after) }}</span></div>
    <hr>
    <div class="c">{{ $coop['footer'] }}</div>
</div>
@if (request()->boolean('print'))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>@endif
</body></html>
