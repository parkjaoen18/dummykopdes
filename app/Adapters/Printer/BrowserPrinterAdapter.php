<?php

namespace App\Adapters\Printer;

/**
 * Cetak lewat dialog cetak browser (CSS @page 80mm/58mm). Printer thermal terpasang di OS
 * kasir cukup dipilih di dialog cetak. PDF = "Simpan sebagai PDF" dari dialog yang sama.
 * Bisa diganti implementasi ESC/POS langsung tanpa mengubah controller.
 */
class BrowserPrinterAdapter implements PrinterAdapter
{
    public function printReceipt(string $receiptUrl, string $paperSize): array
    {
        $sep = str_contains($receiptUrl, '?') ? '&' : '?';

        return ['mode' => 'browser', 'url' => $receiptUrl.$sep.'print=1&paper='.($paperSize === '58' ? '58' : '80')];
    }

    public function generateReceiptPdf(string $receiptUrl): string
    {
        return $receiptUrl.(str_contains($receiptUrl, '?') ? '&' : '?').'print=1';
    }
}
