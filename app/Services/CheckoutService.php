<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\DebtInvoice;
use App\Models\Payment;
use App\Models\ProductUnit;
use App\Models\Resident;
use App\Models\Sequence;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Finalisasi penjualan: tunai, QRIS (setelah SUCCEEDED), utang.
 * Stok dipotong atomik saat transaksi final (row lock). Keranjang bukan transaksi.
 */
class CheckoutService
{
    public function __construct(
        private StockService $stock,
        private DebtService $debts,
        private ResidentService $residents,
    ) {}

    /**
     * Validasi & bangun baris keranjang. Stok dicek terhadap total qty dasar per produk.
     *
     * @param  array<int,array{unit_id:int,qty:int}>  $items
     * @return array{lines:array,total:int}
     */
    public function prepareLines(array $items, bool $lock): array
    {
        if (empty($items)) {
            throw new KopdesException('VALIDATION_ERROR', 'Keranjang kosong.');
        }

        $unitIds = array_map(fn ($i) => (int) ($i['unit_id'] ?? 0), $items);
        $units = ProductUnit::with('product')->whereIn('id', $unitIds)->get()->keyBy('id');

        $needByProduct = [];
        foreach ($items as $i) {
            $qty = $i['qty'] ?? null;
            if (! is_numeric($qty) || (int) $qty != $qty || (int) $qty < 1) {
                throw new KopdesException('VALIDATION_ERROR', 'Qty harus bilangan bulat lebih dari 0.');
            }
            $unit = $units->get((int) $i['unit_id']);
            if (! $unit || $unit->status !== 'active' || $unit->product->status !== 'active') {
                throw new KopdesException('NOT_FOUND', 'Salah satu produk/satuan tidak ditemukan atau nonaktif.', [], 404);
            }
            $needByProduct[$unit->product_id] = ($needByProduct[$unit->product_id] ?? 0) + (int) $qty * $unit->conversion_ratio;
        }

        $productIds = array_keys($needByProduct);
        $products = $lock
            ? $this->stock->lockProducts($productIds)
            : \App\Models\Product::whereIn('id', $productIds)->get()->keyBy('id');

        foreach ($needByProduct as $pid => $need) {
            $p = $products->get($pid);
            if ($p->stock < $need) {
                throw new KopdesException(
                    'INSUFFICIENT_STOCK',
                    "Stok {$p->name} tidak cukup (tersedia {$p->stock} {$p->base_unit}, dibutuhkan $need).",
                    [['field' => 'items', 'issue' => 'stock', 'product_id' => $pid]]
                );
            }
        }

        $lines = [];
        $total = 0;
        foreach ($items as $i) {
            $unit = $units->get((int) $i['unit_id']);
            $product = $products->get($unit->product_id);
            $qty = (int) $i['qty'];
            $subtotal = $qty * $unit->sell_price;
            $total += $subtotal;
            $lines[] = [
                'product' => $product,
                'unit' => $unit,
                'qty' => $qty,
                'base_qty' => $qty * $unit->conversion_ratio,
                'price' => (int) $unit->sell_price,
                'subtotal' => $subtotal,
            ];
        }

        return ['lines' => $lines, 'total' => $total];
    }

    public function quote(array $items): array
    {
        $p = $this->prepareLines($items, false);

        return ['total' => $p['total'], 'lines' => array_map(fn ($l) => [
            'unit_id' => $l['unit']->id, 'qty' => $l['qty'], 'price' => $l['price'], 'subtotal' => $l['subtotal'],
        ], $p['lines'])];
    }

    /**
     * @param  array{received?:int,resident_id?:int,payment?:Payment}  $opts
     */
    public function finalize(User $cashier, Shift $shift, array $items, string $method, array $opts = []): Transaction
    {
        return DB::transaction(function () use ($cashier, $shift, $items, $method, $opts) {
            $shift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $shift->isActive()) {
                throw new KopdesException('SHIFT_CLOSED');
            }

            $prep = $this->prepareLines($items, true);
            $total = $prep['total'];

            $received = null;
            $change = null;
            if ($method === 'CASH') {
                $received = (int) ($opts['received'] ?? 0);
                if ($received <= 0) {
                    throw new KopdesException('VALIDATION_ERROR', 'Nominal uang diterima tidak boleh kosong.');
                }
                if ($received < $total) {
                    throw new KopdesException('INSUFFICIENT_CASH', 'Uang diterima kurang '.rupiah($total - $received).'.');
                }
                $change = $received - $total;
            }

            $resident = null;
            $exception = null;
            $due = null;
            if ($method === 'DEBT') {
                $resident = Resident::whereKey((int) ($opts['resident_id'] ?? 0))->lockForUpdate()->first();
                if (! $resident) {
                    throw new KopdesException('NOT_FOUND', 'Warga tidak ditemukan.', [], 404);
                }
                $exception = $this->debts->activeException($resident, true);
                $this->debts->assertCanTakeDebt($resident, $total, $exception);
                $due = DebtService::dueDate(local_now())->toDateString();
            }

            $date = local_now()->format('ymd');
            $tx = Transaction::create([
                'receipt_number' => 'KOP'.$date.'-'.str_pad((string) Sequence::next('receipt-'.$date), 4, '0', STR_PAD_LEFT),
                'shift_id' => $shift->id,
                'cashier_id' => $cashier->id,
                'cashier_name' => $cashier->name,
                'method' => $method,
                'total_amount' => $total,
                'cash_received' => $received,
                'change_amount' => $change,
                'status' => 'FINAL',
                'settlement_status' => 'SETTLED',
                'resident_id' => $resident?->id,
                'resident_name' => $resident?->name,
                'due_date' => $due,
            ]);

            foreach ($prep['lines'] as $l) {
                TransactionItem::create([
                    'transaction_id' => $tx->id,
                    'product_id' => $l['product']->id,
                    'product_name' => $l['product']->name,
                    'unit_name' => $l['unit']->unit_name,
                    'conversion_ratio' => $l['unit']->conversion_ratio,
                    'qty' => $l['qty'],
                    'base_qty' => $l['base_qty'],
                    'sell_price' => $l['price'],
                    'subtotal' => $l['subtotal'],
                    'hpp_snapshot' => $l['product']->hpp_reference, // HPP acuan per satuan dasar
                ]);
                // Potong stok (produk sudah ter-lock). Dikurangi per baris; cek total sudah di prepareLines.
                $this->stock->applyDelta($l['product'], -$l['base_qty']);
            }

            if ($method === 'DEBT') {
                DebtInvoice::create([
                    'transaction_id' => $tx->id,
                    'resident_id' => $resident->id,
                    'original_amount' => $total,
                    'remaining_amount' => $total,
                    'due_date' => $due,
                    'status' => 'OPEN',
                ]);
                if ($exception) {
                    $exception->update(['used_at' => now(), 'transaction_id' => $tx->id]);
                }
                $resident->refresh();
                $this->residents->reevaluate($resident);
            }

            if (isset($opts['payment'])) {
                $opts['payment']->update(['transaction_id' => $tx->id]);
            }

            AuditService::log('transaction.create', $tx, null, [
                'receipt' => $tx->receipt_number, 'method' => $method, 'total' => $total, 'exception_used' => (bool) $exception,
            ], null, $cashier);

            return $tx->load('items');
        });
    }
}
