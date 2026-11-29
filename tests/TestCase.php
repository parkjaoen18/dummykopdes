<?php

namespace Tests;

use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Services\ResidentService;
use App\Services\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::flush();
    }

    protected function makeUser(string $role = 'kasir', array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + [
            'username' => $role.$n, 'name' => ucfirst($role).' '.$n, 'password' => 'password123', 'role' => $role, 'status' => 'active',
            'pin_hash' => in_array($role, ['manager', 'superadmin'], true) ? bcrypt('123456') : null,
        ]);
    }

    /** Produk dengan satuan dasar + (opsional) satuan lebih besar. Mengembalikan [Product, ProductUnit base, ProductUnit dus|null]. */
    protected function makeProduct(int $stock = 100, int $price = 3000, ?int $hpp = 2000, bool $withDus = true, string $code = null): array
    {
        static $c = 0;
        $c++;
        $p = Product::create([
            'name' => 'Mie '.$c, 'base_unit' => 'bungkus', 'internal_code' => $code ?? 'P'.$c, 'base_price' => $price,
            'hpp_reference' => $hpp, 'stock' => $stock, 'min_stock' => 5, 'status' => 'active',
        ]);
        $base = ProductUnit::create(['product_id' => $p->id, 'unit_name' => 'bungkus', 'conversion_ratio' => 1, 'sell_price' => $price, 'barcode' => '899'.$c.'01', 'status' => 'active']);
        $dus = $withDus ? ProductUnit::create(['product_id' => $p->id, 'unit_name' => 'dus', 'conversion_ratio' => 40, 'sell_price' => $price * 38, 'barcode' => '899'.$c.'02', 'status' => 'active']) : null;

        return [$p, $base, $dus];
    }

    protected function openShift(User $cashier, int $opening = 100000): Shift
    {
        return app(ShiftService::class)->open($cashier, $opening);
    }

    /** Warga aktif dengan limit tertentu. */
    protected function makeResident(int $limit = 500000, string $nik = '3201010101010001'): Resident
    {
        $manager = $this->makeUser('manager');
        $svc = app(ResidentService::class);
        $r = $svc->request($this->makeUser('kasir'), ['nik' => $nik, 'name' => 'Warga Uji', 'address' => 'Dusun 1', 'phone' => '081234567890']);

        return $svc->approve($r, $manager, $limit);
    }
}
