<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\PurchaseItem;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;

class ProductService
{
    /**
     * @param  array{name:string,category_id:?int,base_unit:string,internal_code:string,min_stock:int,status:string,units:array}  $data
     *   units: [{id?, unit_name, conversion_ratio, sell_price, barcode?, status?}], satuan dasar (rasio 1) wajib ada.
     */
    public function save(?Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $units = $this->normalizeUnits($data['units'], $data['base_unit']);
            $this->assertBarcodesUnique($units, $product);

            $isNew = $product === null;
            $before = $product ? $product->load('units')->toArray() : null;

            if ($isNew) {
                $product = new Product;
                $product->stock = 0;
            } elseif ($product->base_unit !== $data['base_unit'] && $this->hasHistory($product)) {
                throw new KopdesException('VALIDATION_ERROR', 'Satuan dasar tidak boleh diubah karena produk sudah punya stok/transaksi. Buat produk baru.');
            }

            $base = collect($units)->firstWhere('conversion_ratio', 1);
            $product->fill([
                'category_id' => $data['category_id'] ?? null,
                'name' => $data['name'],
                'base_unit' => $data['base_unit'],
                'internal_code' => $data['internal_code'],
                'min_stock' => (int) $data['min_stock'],
                'status' => $data['status'] ?? 'active',
                'base_price' => (int) $base['sell_price'],
            ]);
            $product->save();

            $keptIds = [];
            foreach ($units as $u) {
                $row = null;
                if (! empty($u['id'])) {
                    $row = ProductUnit::where('product_id', $product->id)->find($u['id']);
                }
                $row ??= ProductUnit::where('product_id', $product->id)->where('unit_name', $u['unit_name'])->first();
                $row ??= new ProductUnit(['product_id' => $product->id]);
                $row->fill([
                    'unit_name' => $u['unit_name'],
                    'conversion_ratio' => (int) $u['conversion_ratio'],
                    'sell_price' => (int) $u['sell_price'],
                    'barcode' => $u['barcode'] !== '' ? $u['barcode'] : null,
                    'status' => $u['status'] ?? 'active',
                ])->save();
                $keptIds[] = $row->id;
            }
            // Satuan yang dihapus dari form dinonaktifkan (histori transaksi memakai snapshot, tapi aman).
            ProductUnit::where('product_id', $product->id)->whereNotIn('id', $keptIds)->update(['status' => 'inactive']);

            $product->load('units');
            AuditService::log(
                $isNew ? 'product.create' : 'product.update',
                $product,
                $before,
                $product->toArray(),
            );

            return $product;
        });
    }

    private function hasHistory(Product $p): bool
    {
        return $p->stock > 0
            || TransactionItem::where('product_id', $p->id)->exists()
            || PurchaseItem::where('product_id', $p->id)->exists();
    }

    private function normalizeUnits(array $units, string $baseUnit): array
    {
        $out = [];
        $names = [];
        $hasBase = false;
        foreach ($units as $u) {
            $name = trim((string) ($u['unit_name'] ?? ''));
            $ratio = (int) ($u['conversion_ratio'] ?? 0);
            if ($name === '' || $ratio < 1) {
                throw new KopdesException('VALIDATION_ERROR', 'Nama satuan wajib diisi dan rasio konversi minimal 1.');
            }
            if (isset($names[mb_strtolower($name)])) {
                throw new KopdesException('VALIDATION_ERROR', "Satuan \"$name\" duplikat.");
            }
            $names[mb_strtolower($name)] = true;
            if ($ratio === 1) {
                if ($hasBase) {
                    throw new KopdesException('VALIDATION_ERROR', 'Hanya boleh ada satu satuan dengan rasio 1 (satuan dasar).');
                }
                $hasBase = true;
                if (mb_strtolower($name) !== mb_strtolower($baseUnit)) {
                    throw new KopdesException('VALIDATION_ERROR', 'Satuan dengan rasio 1 harus sama dengan satuan dasar.');
                }
            }
            if ((int) ($u['sell_price'] ?? -1) < 0) {
                throw new KopdesException('VALIDATION_ERROR', 'Harga jual tidak boleh negatif.');
            }
            $out[] = [
                'id' => $u['id'] ?? null,
                'unit_name' => $name,
                'conversion_ratio' => $ratio,
                'sell_price' => (int) $u['sell_price'],
                'barcode' => trim((string) ($u['barcode'] ?? '')),
                'status' => ($u['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
            ];
        }
        if (! $hasBase) {
            throw new KopdesException('VALIDATION_ERROR', 'Satuan dasar (rasio 1) wajib ada beserta harga jualnya.');
        }

        return $out;
    }

    private function assertBarcodesUnique(array $units, ?Product $product): void
    {
        $seen = [];
        foreach ($units as $u) {
            if ($u['barcode'] === '') {
                continue;
            }
            if (isset($seen[$u['barcode']])) {
                throw new KopdesException('VALIDATION_ERROR', "Barcode {$u['barcode']} dipakai dua kali.");
            }
            $seen[$u['barcode']] = true;
            $q = ProductUnit::where('barcode', $u['barcode']);
            if (! empty($u['id'])) {
                $q->where('id', '!=', $u['id']);
            } elseif ($product) {
                $q->where(fn ($w) => $w->where('product_id', '!=', $product->id)->orWhere('unit_name', '!=', $u['unit_name']));
            }
            if ($q->exists()) {
                throw new KopdesException('VALIDATION_ERROR', "Barcode {$u['barcode']} sudah dipakai produk/satuan lain.");
            }
        }
    }
}
