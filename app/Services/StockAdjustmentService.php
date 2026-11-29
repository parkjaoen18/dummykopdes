<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\Product;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Penyesuaian stok (design.md 8.6): semua wajib otorisasi Manager; stok berubah hanya saat APPLIED. */
class StockAdjustmentService
{
    public function __construct(private StockService $stock) {}

    public function request(User $by, int $productId, string $type, int $amount, string $reason): StockAdjustment
    {
        if (! array_key_exists($type, StockAdjustment::TYPES)) {
            throw new KopdesException('VALIDATION_ERROR', 'Jenis penyesuaian tidak valid.');
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan minimal 10 karakter.');
        }

        return DB::transaction(function () use ($by, $productId, $type, $amount, $reason) {
            $product = Product::whereKey($productId)->lockForUpdate()->firstOrFail();
            $physical = null;

            if (in_array($type, ['OPNAME_PLUS', 'OPNAME_MINUS'], true)) {
                // $amount = stok fisik hasil hitung
                if ($amount < 0) {
                    throw new KopdesException('VALIDATION_ERROR', 'Stok fisik tidak boleh negatif.');
                }
                $physical = $amount;
                $delta = $amount - $product->stock;
                if ($delta === 0) {
                    throw new KopdesException('VALIDATION_ERROR', 'Stok fisik sama dengan stok tercatat; tidak ada selisih.');
                }
                $type = $delta > 0 ? 'OPNAME_PLUS' : 'OPNAME_MINUS';
            } elseif (in_array($type, ['DAMAGED', 'LOST', 'RETURN_TO_SUPPLIER'], true)) {
                if ($amount < 1) {
                    throw new KopdesException('VALIDATION_ERROR', 'Jumlah harus lebih dari 0.');
                }
                $delta = -$amount;
            } else { // CORRECTION: selisih bertanda
                if ($amount === 0) {
                    throw new KopdesException('VALIDATION_ERROR', 'Selisih tidak boleh 0.');
                }
                $delta = $amount;
            }

            $adj = StockAdjustment::create([
                'product_id' => $product->id,
                'type' => $type,
                'recorded_stock' => $product->stock,
                'physical_stock' => $physical,
                'delta' => $delta,
                'reason' => trim($reason),
                'status' => 'PENDING_APPROVAL',
                'requested_by' => $by->id,
                'expires_at' => now()->addHours((int) Setting::get('approval_ttl_hours', 24)),
            ]);
            AuditService::log('stock_adjustment.request', $adj, null, ['type' => $type, 'delta' => $delta], $reason, $by);

            return $adj;
        });
    }

    /** Setujui lalu terapkan atomik. Jika stok jadi negatif, apply gagal dan request tetap PENDING. */
    public function approve(StockAdjustment $adj, User $manager, ?string $note = null): StockAdjustment
    {
        if ($adj->status === 'PENDING_APPROVAL' && $adj->expires_at && $adj->expires_at->isPast()) {
            $adj->update(['status' => 'EXPIRED']);
            throw new KopdesException('VOID_EXPIRED', 'Permintaan penyesuaian kedaluwarsa.');
        }

        return DB::transaction(function () use ($adj, $manager, $note) {
            $a = StockAdjustment::whereKey($adj->id)->lockForUpdate()->firstOrFail();
            if ($a->status !== 'PENDING_APPROVAL') {
                throw new KopdesException('VOID_NOT_PENDING');
            }
            $product = Product::whereKey($a->product_id)->lockForUpdate()->firstOrFail();

            // Opname: hitung ulang selisih terhadap stok saat ini (stok bisa berubah sejak pengajuan).
            $delta = $a->physical_stock !== null ? $a->physical_stock - $product->stock : $a->delta;
            $this->stock->applyDelta($product, $delta); // melempar STOCK_NEGATIVE bila < 0 -> rollback

            $a->update([
                'delta' => $delta,
                'status' => 'APPLIED',
                'approved_by' => $manager->id,
                'decision_note' => $note,
                'applied_at' => now(),
            ]);
            AuditService::log('stock_adjustment.apply', $a, ['status' => 'PENDING_APPROVAL'], ['status' => 'APPLIED', 'delta' => $delta], $note, $manager);

            return $a;
        });
    }

    public function reject(StockAdjustment $adj, User $manager, string $note): StockAdjustment
    {
        if (mb_strlen(trim($note)) < 3) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan penolakan wajib diisi.');
        }
        if ($adj->status !== 'PENDING_APPROVAL') {
            throw new KopdesException('VOID_NOT_PENDING');
        }
        $adj->update(['status' => 'REJECTED', 'approved_by' => $manager->id, 'decision_note' => $note]);
        AuditService::log('stock_adjustment.reject', $adj, null, ['status' => 'REJECTED'], $note, $manager);

        return $adj;
    }

    public function expireDue(): int
    {
        $n = 0;
        foreach (StockAdjustment::where('status', 'PENDING_APPROVAL')->where('expires_at', '<', now())->get() as $a) {
            $a->update(['status' => 'EXPIRED']);
            AuditService::log('stock_adjustment.expire', $a, null, null, null, null, 'StockAdjustment', $a->id);
            $n++;
        }

        return $n;
    }
}
