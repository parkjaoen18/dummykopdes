<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Product;

/** Semua perubahan stok lewat sini, di dalam DB::transaction pemanggil, dengan row lock. */
class StockService
{
    /** Kunci produk (urut id agar tidak deadlock) dan kembalikan keyed by id. */
    public function lockProducts(array $ids)
    {
        $ids = array_values(array_unique($ids));
        sort($ids);

        return Product::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /** @param Product $product sudah ter-lock */
    public function applyDelta(Product $product, int $delta): void
    {
        if ($product->stock + $delta < 0) {
            throw new KopdesException('STOCK_NEGATIVE', "Stok {$product->name} tidak boleh negatif (stok {$product->stock}, perubahan {$delta}).");
        }
        $product->stock += $delta;
        $product->save();
    }
}
