@props(['s'])
@php
    // Status = warna + ikon + teks (design.md prinsip 7)
    $map = [
        'ACTIVE' => ['ok', '●', 'Aktif'], 'active' => ['ok', '●', 'Aktif'], 'inactive' => ['neutral', '○', 'Nonaktif'], 'INACTIVE' => ['neutral', '○', 'Nonaktif'],
        'PENDING_VERIFICATION' => ['warn', '⏳', 'Menunggu verifikasi'], 'REJECTED' => ['danger', '✕', 'Ditolak'],
        'BLOCKED_OVERDUE' => ['danger', '⛔', 'Diblokir: tunggakan'], 'BLOCKED_LIMIT' => ['danger', '⛔', 'Diblokir: limit'],
        'FINAL' => ['ok', '✓', 'Final'], 'VOID' => ['danger', '✕', 'Void'],
        'PENDING' => ['warn', '⏳', 'Menunggu'], 'PENDING_APPROVAL' => ['warn', '⏳', 'Menunggu otorisasi'],
        'APPLIED' => ['ok', '✓', 'Diterapkan'], 'EXPIRED' => ['neutral', '⌛', 'Kedaluwarsa'], 'CANCELLED' => ['neutral', '—', 'Dibatalkan'],
        'OPEN' => ['warn', '●', 'Belum lunas'], 'PAID' => ['ok', '✓', 'Lunas'],
        'CLOSED' => ['ok', '✓', 'Ditutup'], 'CLOSED_WITH_DISCREPANCY' => ['danger', '!', 'Ditutup, ada selisih'],
        'SETTLED' => ['ok', '✓', 'Selesai'], 'REFUND_PENDING' => ['warn', '⏳', 'Refund diproses'], 'REFUND_FAILED' => ['danger', '✕', 'Refund gagal'],
        'MANUAL_RECONCILIATION' => ['danger', '!', 'Rekonsiliasi manual'], 'REFUNDED' => ['ok', '✓', 'Refund selesai'], 'NOT_APPLICABLE' => ['neutral', '—', '-'],
        'SCHEDULED' => ['info', '🗓', 'Terjadwal'], 'QUEUED' => ['info', '⏳', 'Antre'], 'SENT_TO_PROVIDER' => ['info', '➤', 'Terkirim ke provider'],
        'DELIVERED' => ['ok', '✓', 'Terkirim'], 'FAILED' => ['danger', '✕', 'Gagal'], 'OPTED_OUT' => ['neutral', '⊘', 'Opt-out'],
        'SUCCEEDED' => ['ok', '✓', 'Berhasil'], 'UNKNOWN' => ['warn', '?', 'Belum diketahui'],
        'KRITIS' => ['danger', '!', 'Stok kritis'], 'MARGIN_THIN' => ['warn', '!', 'Margin tipis'], 'MARGIN_NEGATIVE' => ['danger', '!', 'Margin negatif'], 'HPP_MISSING' => ['warn', '?', 'HPP belum ada'],
        'REMOTE' => ['info', '', 'Jarak jauh'], 'PIN' => ['info', '', 'PIN'],
    ];
    [$tone, $icon, $label] = $map[$s] ?? ['neutral', '', $s];
@endphp
<span class="badge badge-{{ $tone }}">@if($icon)<span aria-hidden="true">{{ $icon }}</span>@endif{{ $slot->isEmpty() ? $label : $slot }}</span>
