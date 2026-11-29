<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /** HPP per satuan dasar = total_harga_beli / (qty * rasio), dibulatkan half-up ke integer IDR. */
    public static function hppPerBase(int $totalBuy, int $baseQty): int
    {
        return intdiv(2 * $totalBuy + $baseQty, 2 * $baseQty);
    }

    /**
     * @param  array{supplier_name:string,purchase_date:string,notes?:?string,items:array}  $data
     *   items: [{product_id, qty, unit_name, conversion_ratio, total_buy_amount}]
     * @return array{purchase:Purchase,warnings:array}
     */
    public function create(User $by, array $data): array
    {
        return DB::transaction(function () use ($by, $data) {
            if (empty($data['items'])) {
                throw new KopdesException('VALIDATION_ERROR', 'Minimal satu item barang masuk.');
            }
            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));

            $purchase = Purchase::create([
                'supplier_name' => $data['supplier_name'],
                'purchase_date' => $data['purchase_date'],
                'created_by' => $by->id,
                'total_amount' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $total = 0;
            $warnings = [];
            foreach ($data['items'] as $i) {
                $qty = (int) $i['qty'];
                $ratio = (int) $i['conversion_ratio'];
                $buy = (int) $i['total_buy_amount'];
                if ($qty < 1 || $ratio < 1 || $buy < 0) {
                    throw new KopdesException('VALIDATION_ERROR', 'Qty & rasio harus > 0 dan harga beli tidak boleh negatif.');
                }
                /** @var Product|null $product */
                $product = $products->get((int) $i['product_id']);
                if (! $product) {
                    throw new KopdesException('NOT_FOUND', 'Produk tidak ditemukan.', [], 404);
                }
                $baseQty = $qty * $ratio;
                $hpp = self::hppPerBase($buy, $baseQty);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'unit_name' => $i['unit_name'],
                    'conversion_ratio' => $ratio,
                    'base_qty' => $baseQty,
                    'total_buy_amount' => $buy,
                    'hpp_per_base' => $hpp,
                ]);

                $oldHpp = $product->hpp_reference;
                $product->hpp_reference = $hpp;
                $this->stock->applyDelta($product, $baseQty); // menyimpan stok + hpp
                $total += $buy;

                AuditService::log('product.hpp_update', $product, ['hpp_reference' => $oldHpp], ['hpp_reference' => $hpp], 'Barang masuk #'.$purchase->id);

                foreach ($product->fresh('units')->marginFlags() as $f) {
                    if ($f['flag'] !== 'HPP_MISSING') {
                        $warnings[] = ['product' => $product->name, 'unit' => $f['unit'], 'flag' => $f['flag']];
                    }
                }
            }
            $purchase->update(['total_amount' => $total]);
            AuditService::log('purchase.create', $purchase, null, ['total' => $total, 'items' => count($data['items'])]);

            return ['purchase' => $purchase->load('items.product'), 'warnings' => $warnings];
        });
    }
}
