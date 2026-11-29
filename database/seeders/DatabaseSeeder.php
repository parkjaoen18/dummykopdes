<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\User;
use App\Models\WaTemplate;
use App\Services\ProductService;
use App\Services\PurchaseService;
use App\Services\ResidentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data awal. Password & PIN dari .env (SEED_PASSWORD, SEED_MANAGER_PIN) — GANTI setelah login pertama.
 * Data contoh produk/warga hanya dibuat di environment non-production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_PASSWORD', 'Kopdes@2026!');
        $pin = (string) env('SEED_MANAGER_PIN', '123456');

        $users = [
            ['superadmin', 'Superadmin Koperasi', 'superadmin'],
            ['manager', 'Manager Koperasi', 'manager'],
            ['admin', 'Admin Gudang', 'admin'],
            ['kasir1', 'Kasir Satu', 'kasir'],
            ['kasir2', 'Kasir Dua', 'kasir'],
        ];
        foreach ($users as [$username, $name, $role]) {
            User::updateOrCreate(['username' => $username], [
                'name' => $name, 'role' => $role, 'status' => 'active', 'password' => $password,
                'pin_hash' => in_array($role, ['manager', 'superadmin'], true) ? Hash::make($pin) : null,
            ]);
        }

        foreach (['coop_name' => 'KOPDES Merah Putih', 'timezone' => 'Asia/Jakarta'] as $k => $v) {
            if (Setting::query()->where('key', $k)->doesntExist()) {
                Setting::put($k, $v);
            }
        }

        WaTemplate::firstOrCreate(['code' => 'reminder_due'], [
            'body' => "Yth. {nama_warga}, pengingat dari {nama_koperasi}: tagihan Anda sebesar {total_tagihan} jatuh tempo pada {tanggal_jatuh_tempo}. Hubungi {kontak_koperasi} bila ada pertanyaan. Terima kasih.",
            'status' => 'active',
        ]);

        if (app()->environment('production')) {
            return;
        }
        $this->demoData();
    }

    private function demoData(): void
    {
        $admin = User::where('username', 'admin')->first();
        $manager = User::where('username', 'manager')->first();
        $kasir = User::where('username', 'kasir1')->first();

        $cat = [];
        foreach (['Sembako', 'Mie & Makanan Instan', 'Minuman', 'Kebutuhan Rumah'] as $n) {
            $cat[$n] = Category::firstOrCreate(['name' => $n], ['status' => 'active']);
        }

        $products = app(ProductService::class);
        $defs = [
            ['Mie Instan Goreng', 'Mie & Makanan Instan', 'bungkus', 'MIE-001', 40, [['bungkus', 1, 3000, '8991001000011'], ['renceng', 5, 14500, '8991001000012'], ['dus', 40, 112000, '8991001000013']]],
            ['Beras Premium 5kg', 'Sembako', 'karung', 'BRS-005', 5, [['karung', 1, 68000, '8991002000011']]],
            ['Minyak Goreng 1L', 'Sembako', 'botol', 'MYK-001', 12, [['botol', 1, 16500, '8991003000011'], ['dus', 12, 190000, '8991003000012']]],
            ['Gula Pasir 1kg', 'Sembako', 'kg', 'GLA-001', 10, [['kg', 1, 16000, '8991004000011']]],
            ['Air Mineral 600ml', 'Minuman', 'botol', 'AIR-600', 24, [['botol', 1, 3000, '8991005000011'], ['dus', 24, 66000, '8991005000012']]],
            ['Sabun Cuci Piring', 'Kebutuhan Rumah', 'pcs', 'SBN-001', 6, [['pcs', 1, 9000, null]]],
        ];
        $made = [];
        foreach ($defs as [$name, $c, $base, $code, $min, $units]) {
            $made[$code] = \App\Models\Product::where('internal_code', $code)->first() ?: $products->save(null, [
                'name' => $name, 'category_id' => $cat[$c]->id, 'base_unit' => $base, 'internal_code' => $code,
                'min_stock' => $min, 'status' => 'active',
                'units' => array_map(fn ($u) => ['unit_name' => $u[0], 'conversion_ratio' => $u[1], 'sell_price' => $u[2], 'barcode' => $u[3] ?? ''], $units),
            ]);
        }

        if (\App\Models\Purchase::count() === 0) {
            app(PurchaseService::class)->create($admin, [
                'supplier_name' => 'Grosir Sumber Rejeki (contoh)', 'purchase_date' => now()->toDateString(), 'notes' => 'Stok awal contoh',
                'items' => [
                    ['product_id' => $made['MIE-001']->id, 'qty' => 5, 'unit_name' => 'dus', 'conversion_ratio' => 40, 'total_buy_amount' => 5 * 96000],
                    ['product_id' => $made['BRS-005']->id, 'qty' => 20, 'unit_name' => 'karung', 'conversion_ratio' => 1, 'total_buy_amount' => 20 * 61000],
                    ['product_id' => $made['MYK-001']->id, 'qty' => 3, 'unit_name' => 'dus', 'conversion_ratio' => 12, 'total_buy_amount' => 3 * 168000],
                    ['product_id' => $made['GLA-001']->id, 'qty' => 50, 'unit_name' => 'kg', 'conversion_ratio' => 1, 'total_buy_amount' => 50 * 14000],
                    ['product_id' => $made['AIR-600']->id, 'qty' => 4, 'unit_name' => 'dus', 'conversion_ratio' => 24, 'total_buy_amount' => 4 * 57000],
                    ['product_id' => $made['SBN-001']->id, 'qty' => 30, 'unit_name' => 'pcs', 'conversion_ratio' => 1, 'total_buy_amount' => 30 * 7500],
                ],
            ]);
        }

        if (Resident::count() === 0) {
            $svc = app(ResidentService::class);
            // NIK contoh fiktif (bukan data nyata).
            $r1 = $svc->request($kasir, ['nik' => '3201010101010001', 'name' => 'Budi Santoso (contoh)', 'address' => 'Dusun I RT 01/RW 01', 'phone' => '081234567801', 'wa_consent' => true]);
            $svc->approve($r1, $manager, 500000);
            $r2 = $svc->request($kasir, ['nik' => '3201010202020002', 'name' => 'Siti Aminah (contoh)', 'address' => 'Dusun II RT 02/RW 01', 'phone' => '081234567802', 'wa_consent' => false]);
            $svc->approve($r2, $manager, 300000);
            $svc->request($kasir, ['nik' => '3201010303030003', 'name' => 'Agus Pratama (contoh)', 'address' => 'Dusun III RT 03/RW 02', 'phone' => '081234567803']);
        }
    }
}
