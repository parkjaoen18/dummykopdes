<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Jobs\ProcessQrisRefund;
use App\Models\DebtInvoice;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VoidRequest;
use Illuminate\Support\Facades\DB;

/**
 * Void transaksi (design.md 8.11 / 10.6). Selama menunggu otorisasi, stok/kas/piutang TIDAK berubah.
 * Setelah disetujui: stok kembali, transaksi VOID, piutang/kas dikoreksi, QRIS -> proses refund.
 */
class VoidService
{
    public function __construct(
        private StockService $stock,
        private ResidentService $residents,
        private ApprovalService $approvals,
    ) {}

    public function request(User $cashier, Transaction $tx, string $reason): VoidRequest
    {
        if (mb_strlen(trim($reason)) < 10) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan void minimal 10 karakter.');
        }
        if ($tx->cashier_id !== $cashier->id) {
            throw new KopdesException('FORBIDDEN', 'Anda hanya dapat mengajukan void untuk transaksi Anda sendiri.', [], 403);
        }

        return DB::transaction(function () use ($cashier, $tx, $reason) {
            $t = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($t->status !== 'FINAL') {
                throw new KopdesException('VOID_NOT_ALLOWED');
            }
            if (VoidRequest::where('transaction_id', $t->id)->where('status', 'PENDING')->exists()) {
                throw new KopdesException('VOID_ALREADY_REQUESTED');
            }
            $vr = VoidRequest::create([
                'transaction_id' => $t->id,
                'requested_by' => $cashier->id,
                'reason' => trim($reason),
                'status' => 'PENDING',
                'expires_at' => now()->addHours((int) Setting::get('approval_ttl_hours', 24)),
            ]);
            AuditService::log('void.request', $vr, null, ['transaction' => $t->receipt_number], $reason, $cashier);

            return $vr;
        });
    }

    /** Persetujuan lewat PIN Manager yang dimasukkan di perangkat kasir. */
    public function approveWithPin(VoidRequest $vr, string $managerUsername, string $pin): Transaction
    {
        $this->assertStillPending($vr);
        $manager = $this->approvals->verifyManagerPin($managerUsername, $pin);

        return $this->approve($vr, $manager, 'PIN', null);
    }

    /** Persetujuan jarak jauh oleh Manager yang login. */
    public function approveRemote(VoidRequest $vr, User $manager, ?string $note = null): Transaction
    {
        return $this->approve($vr, $manager, 'REMOTE', $note);
    }

    private function assertStillPending(VoidRequest $vr): void
    {
        $vr->refresh();
        if ($vr->status === 'PENDING' && $vr->expires_at->isPast()) {
            $vr->update(['status' => 'EXPIRED']);
            AuditService::log('void.expire', $vr);
        }
        if ($vr->status === 'EXPIRED') {
            throw new KopdesException('VOID_EXPIRED');
        }
        if ($vr->status !== 'PENDING') {
            throw new KopdesException('VOID_NOT_PENDING');
        }
    }

    private function approve(VoidRequest $vr, User $manager, string $method, ?string $note): Transaction
    {
        $this->assertStillPending($vr);

        $tx = DB::transaction(function () use ($vr, $manager, $method, $note) {
            $v = VoidRequest::whereKey($vr->id)->lockForUpdate()->firstOrFail();
            if ($v->status !== 'PENDING') {
                throw new KopdesException('VOID_NOT_PENDING');
            }
            $tx = Transaction::whereKey($v->transaction_id)->lockForUpdate()->firstOrFail();
            if ($tx->status !== 'FINAL') {
                throw new KopdesException('VOID_NOT_ALLOWED', 'Status transaksi sudah berubah. Muat ulang halaman.');
            }

            // 1) Koreksi piutang bila utang. Tolak jika sudah dicicil (butuh penanganan manual).
            $invoice = null;
            if ($tx->method === 'DEBT') {
                $invoice = DebtInvoice::where('transaction_id', $tx->id)->lockForUpdate()->first();
                if ($invoice && $invoice->remaining_amount !== $invoice->original_amount) {
                    throw new KopdesException('VOID_DEBT_PARTIALLY_PAID');
                }
            }

            // 2) Kembalikan stok.
            $products = $this->stock->lockProducts($tx->items()->pluck('product_id')->all());
            foreach ($tx->items as $item) {
                $this->stock->applyDelta($products->get($item->product_id), $item->base_qty);
            }

            // 3) Koreksi finansial per metode.
            $settlement = 'NOT_APPLICABLE';
            $refundShift = null;
            if ($invoice) {
                $invoice->update(['remaining_amount' => 0, 'status' => 'VOID']);
                $res = $tx->resident()->lockForUpdate()->first();
                $this->residents->reevaluate($res->refresh());
            } elseif ($tx->method === 'CASH') {
                // Uang kembali ke pelanggan keluar dari laci shift kasir pemohon yang masih aktif (jika ada).
                $refundShift = Shift::where('cashier_id', $v->requested_by)->where('status', 'ACTIVE')->value('id') ?? $tx->shift_id;
            } elseif ($tx->method === 'QRIS') {
                $settlement = 'REFUND_PENDING';
            }

            $tx->update([
                'status' => 'VOID',
                'settlement_status' => $settlement,
                'void_request_id' => $v->id,
                'voided_at' => now(),
                'void_refund_shift_id' => $refundShift,
            ]);

            $v->update([
                'status' => 'APPLIED',
                'approved_by' => $manager->id,
                'approval_method' => $method,
                'approved_at' => now(),
                'applied_at' => now(),
                'decision_note' => $note,
            ]);

            AuditService::log('void.approve', $v, ['status' => 'PENDING'], ['status' => 'APPLIED', 'method' => $method, 'transaction' => $tx->receipt_number], $note, $manager);
            AuditService::log('transaction.void', $tx, ['status' => 'FINAL'], ['status' => 'VOID'], $v->reason, $manager);

            return $tx;
        });

        // Refund QRIS bersifat asynchronous dan dijalankan SETELAH transaksi void tersimpan.
        if ($tx->method === 'QRIS') {
            ProcessQrisRefund::dispatch($tx->id);
        }

        return $tx->refresh();
    }

    public function reject(VoidRequest $vr, User $manager, string $note): VoidRequest
    {
        if (mb_strlen(trim($note)) < 3) {
            throw new KopdesException('VALIDATION_ERROR', 'Alasan penolakan wajib diisi.');
        }
        $this->assertStillPending($vr);
        $vr->update(['status' => 'REJECTED', 'approved_by' => $manager->id, 'approved_at' => now(), 'decision_note' => trim($note)]);
        AuditService::log('void.reject', $vr, ['status' => 'PENDING'], ['status' => 'REJECTED'], $note, $manager);

        return $vr;
    }

    public function cancel(VoidRequest $vr, User $cashier): VoidRequest
    {
        if ($vr->requested_by !== $cashier->id) {
            throw new KopdesException('FORBIDDEN', null, [], 403);
        }
        if ($vr->status !== 'PENDING') {
            throw new KopdesException('VOID_NOT_PENDING');
        }
        $vr->update(['status' => 'CANCELLED']);
        AuditService::log('void.cancel', $vr, null, null, null, $cashier);

        return $vr;
    }

    public function expireDue(): int
    {
        $n = 0;
        foreach (VoidRequest::where('status', 'PENDING')->where('expires_at', '<', now())->get() as $vr) {
            $vr->update(['status' => 'EXPIRED']);
            AuditService::log('void.expire', $vr);
            $n++;
        }

        return $n;
    }

    /** Manager menandai selesai rekonsiliasi manual refund QRIS. */
    public function resolveReconciliation(Transaction $tx, User $by, string $note): Transaction
    {
        if (! in_array($tx->settlement_status, ['REFUND_FAILED', 'MANUAL_RECONCILIATION', 'REFUND_PENDING'], true)) {
            throw new KopdesException('VALIDATION_ERROR', 'Transaksi ini tidak menunggu rekonsiliasi.');
        }
        if (mb_strlen(trim($note)) < 5) {
            throw new KopdesException('VALIDATION_ERROR', 'Catatan rekonsiliasi wajib diisi.');
        }
        $old = $tx->settlement_status;
        $tx->update(['settlement_status' => 'REFUNDED']);
        AuditService::log('settlement.manual_resolved', $tx, ['settlement_status' => $old], ['settlement_status' => 'REFUNDED'], $note, $by);

        return $tx;
    }
}
