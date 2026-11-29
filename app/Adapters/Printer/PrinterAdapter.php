<?php

namespace App\Adapters\Printer;

/** Kontrak printer struk (design.md 12.6). Default kertas 80mm, 58mm opsional. */
interface PrinterAdapter
{
    /** @return array{mode:string, url:string} cara cetak + URL halaman struk */
    public function printReceipt(string $receiptUrl, string $paperSize): array;

    /** Fallback bila printer gagal: halaman struk yang bisa "Simpan sebagai PDF" lewat dialog cetak browser. */
    public function generateReceiptPdf(string $receiptUrl): string;
}
