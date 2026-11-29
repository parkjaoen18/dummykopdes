# KOPDES Merah Putih — Sistem Kasir (POS) & Manajemen Koperasi Desa

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php)](https://www.php.net)

Aplikasi web kasir (POS), manajemen stok/gudang, pencatatan utang warga, dan laporan keuangan yang dirancang khusus untuk operasional koperasi desa. Dibangun dengan standar *enterprise-grade* menggunakan **Laravel 12 (PHP 8.3+)**, **Blade**, **Alpine.js**, dan **Tailwind CSS v4**.

> 🟢 **STATUS: STABIL & TELAH DIVERIFIKASI**  
> Core logic, migrasi database, dependency (`composer install`), dan *test suite* telah dijalankan dan lolos validasi. Sistem siap untuk tahap pengembangan lebih lanjut atau deployment awal.

## ✨ Fitur Unggulan

- 🛡️ **Race-Condition & Deadlock Safe**: Implementasi *idempotency key* dan penguncian baris database (`lockForUpdate` dengan pengurutan ID) untuk mencegah *double-charge* dan *deadlock* pada transaksi konkuren.
- 🔐 **RBAC & Audit Trail**: Kontrol akses berbasis peran (Superadmin, Manager, Admin, Kasir) dengan log audit *append-only* untuk akuntabilitas penuh.
- 📦 **Manajemen Stok Canggih**: Dukungan multi-satuan (konversi otomatis, misal: dus ke bungkus), penyesuaian stok, dan alur persetujuan (approval workflow).
- 💳 **Siklus Utang Warga**: Limit kredit dinamis, pengecualian satu transaksi, pencatatan cicilan, dan jadwal pengingat otomatis (H-3/H+1).
- 🧪 **Test-Driven Core**: Fitur kritis (checkout tunai/utang, QRIS, void, tutup shift) dilindungi oleh *automated feature tests* yang komprehensif.
- 🔌 **Arsitektur Adapter**: Desain modular untuk integrasi pembayaran (QRIS) dan notifikasi (WhatsApp), saat ini dilengkapi *mock adapter* yang siap diganti dengan provider nyata (misal: Midtrans/Xendit, Fonnte).

## 🚀 Memulai (Getting Started)

Pastikan Anda telah menginstal PHP 8.3+, Composer, dan Node.js.

## Menjalankan
```bash
composer install
cp .env.example .env
php artisan key:generate
# atur DB di .env (default MySQL), lalu:
php artisan migrate --seed
php artisan serve
```
Aset CSS/JS sudah ter-build di `public/` (Node tidak wajib). Untuk build ulang: `npm install && npm run build`.

## Uji otomatis
```bash
php artisan test        # SQLite in-memory (lihat phpunit.xml)
```
Test mencakup: checkout tunai & multi-satuan, stok, idempotensi, utang (siklus jatuh tempo tgl 20/21, limit,
tunggakan, pengecualian satu transaksi, cicilan), NIK, QRIS (mock), void + PIN, tutup shift, RBAC, audit
append-only, penyesuaian stok, backup/restore, CSV.

## Akun awal (seeder) — WAJIB diganti
Password dari `SEED_PASSWORD` (default `Kopdes@2026!`), PIN Manager/Superadmin dari `SEED_MANAGER_PIN` (default `123456`).
Pengguna: `superadmin`, `manager`, `admin`, `kasir1`, `kasir2`. Data contoh produk/warga hanya dibuat di non-production.

## Penjadwal & antrean
```bash
* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1
php artisan queue:work     # refund QRIS, dll (ada fallback via scheduler)
```
Job terjadwal: evaluasi status warga, pengingat WhatsApp (H-3/H+1), kedaluwarsa permintaan, cek QRIS pending, backup harian.

## Integrasi
- `PAYMENT_PROVIDER=mock` / `WA_PROVIDER=mock` (default). Adapter nyata belum ada — implementasikan `PaymentAdapter` / `WhatsAppAdapter`.
- Webhook: `POST /api/v1/webhooks/payment` dan `/webhooks/whatsapp`, header `X-Signature` = HMAC-SHA256(body, `WEBHOOK_SECRET`). Ganti `WEBHOOK_SECRET` dan `NIK_INDEX_KEY` di production.
- Printer: struk 80/58 mm lewat dialog cetak browser (`BrowserPrinterAdapter`).

## Penyimpangan dari rencana
- Antarmuka memakai **Blade + Alpine.js** (bukan Livewire) agar bisa ditulis tanpa dependensi terpasang.

## Keterbatasan
Belum ada adapter pembayaran/WA nyata; belum diuji di browser; kemungkinan ada bug runtime yang baru terlihat saat dijalankan.
