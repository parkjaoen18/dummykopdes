<!doctype html>
<html lang="id"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $tx->receipt_number }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <style>@page { size: {{ $paper }}mm auto; }</style>
</head>
<body class="bg-bg">
<div class="no-print p-3 text-center">
    <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    <a href="?paper={{ $paper === '80' ? '58' : '80' }}{{ $reprint ? '&reprint=1' : '' }}" class="btn btn-secondary">Kertas {{ $paper === '80' ? '58' : '80' }}mm</a>
    <p class="help">Jika printer tidak tersedia, pilih "Simpan sebagai PDF" pada dialog cetak.</p>
</div>
<div class="receipt receipt-{{ $paper }}">
    <div class="c b" style="font-size:1.15em">{{ $coop['name'] }}</div>
    @if ($coop['address'])<div class="c">{{ $coop['address'] }}</div>@endif
    @if ($coop['contact'])<div class="c">{{ $coop['contact'] }}</div>@endif
    @if ($reprint)<div class="c b" style="border:1px solid #000;margin:4px 0;padding:2px">*** CETAK ULANG ***</div>@endif
    @if ($tx->status === 'VOID')<div class="c b" style="border:1px solid #000;margin:4px 0;padding:2px">*** VOID ***</div>@endif
    <hr>
    <div class="row"><span>Nota</span><span>{{ $tx->receipt_number }}</span></div>
    <div class="row"><span>Waktu</span><span>{{ fmt_dt($tx->created_at) }}</span></div>
    <div class="row"><span>Kasir</span><span>{{ $tx->cashier_name }}</span></div>
    <hr>
    @foreach ($tx->items as $i)
        <div>{{ $i->product_name }}</div>
        <div class="row"><span>{{ $i->qty }} {{ $i->unit_name }} x {{ number_format($i->sell_price, 0, ',', '.') }}</span><span>{{ number_format($i->subtotal, 0, ',', '.') }}</span></div>
    @endforeach
    <hr>
    <div class="row b" style="font-size:1.1em"><span>TOTAL</span><span>{{ rupiah($tx->total_amount) }}</span></div>
    <div class="row"><span>Metode</span><span>{{ \App\Models\Transaction::METHOD_LABEL[$tx->method] }}</span></div>
    @if ($tx->method === 'CASH')
        <div class="row"><span>Tunai</span><span>{{ rupiah($tx->cash_received) }}</span></div>
        <div class="row"><span>Kembali</span><span>{{ rupiah($tx->change_amount) }}</span></div>
    @endif
    @if ($tx->method === 'DEBT' && $resident)
        <hr>
        <div class="row"><span>Warga</span><span>{{ $resident->name }}</span></div>
        <div class="row"><span>NIK</span><span>{{ $resident->maskedNik() }}</span></div>
        <div class="row"><span>Jatuh tempo</span><span>{{ fmt_day($tx->due_date) }}</span></div>
        <div class="row"><span>Sisa utang</span><span>{{ rupiah($remaining) }}</span></div>
    @endif
    <hr>
    <div class="c">{{ $coop['footer'] }}</div>
</div>
@if (request()->boolean('print'))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>@endif
</body></html>
