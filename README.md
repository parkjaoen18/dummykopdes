# KOPDES Merah Putih — Kasir & Manajemen Koperasi Desa

Aplikasi web kasir (POS), stok/gudang, utang warga, dan laporan untuk koperasi desa.
Laravel 12 (PHP 8.3+), Blade + Alpine.js + Tailwind v4. Dibuat mengikuti `plan.md` dan `design.md`.

> **STATUS: BELUM DIJALANKAN / BELUM DIUJI.**
> Kode ditulis tanpa bisa menjalankan `composer install` (Packagist tidak terjangkau di lingkungan pembuatan),
> sehingga Laravel, migrasi, view Blade, dan test **belum pernah dieksekusi**. Hanya `php -l` (sintaks PHP)
> dan build CSS yang sudah dicek. Harap jalankan langkah di bawah dan laporkan error yang muncul.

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
