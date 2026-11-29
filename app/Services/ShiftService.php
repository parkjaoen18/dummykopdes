<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\DebtPayment;
use App\Models\Payment;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Shift kasir (design.md 8.12): satu shift aktif per kasir, modal awal, rekap, selisih, tidak bisa dibuka ulang. */
class ShiftService
{
    public function open(User $cashier, int $openingCash, ?string $note = null): Shift
    {
        if ($openingCash < 0) {
            throw new KopdesException('VALIDATION_ERROR', 'Modal awal tidak boleh negatif.');
        }

        return DB::transaction(function () use ($cashier, $openingCash, $note) {
            User::whereKey($cashier->id)->lockForUpdate()->first(); // serialisasi per kasir
            if (Shift::where('cashier_id', $cashier->id)->where('status', 'ACTIVE')->exists()) {
                throw new KopdesException('SHIFT_ALREADY_ACTIVE');
            }
            $shift = Shift::create([
                'cashier_id' => $cashier->id,
                'opened_at' => now(),
                'opening_cash' => $openingCash,
                'open_note' => $note,
                'status' => 'ACTIVE',
            ]);
            AuditService::log('shift.open', $shift, null, ['opening_cash' => $openingCash], null, $cashier);

            return $shift;
        });
    }

    /**
     * Rekap shift. kas_diharapkan = modal + penjualan tunai + bayar utang tunai - refund tunai.
     * Non-tunai & utang dilaporkan terpisah dan TIDAK masuk kas tunai.
     */
    public function summary(Shift $shift): array
    {
        $tx = Transaction::where('shift_id', $shift->id)->get();
        $final = $tx->where('status', 'FINAL');

        $cashSales = (int) $tx->where('method', 'CASH')->sum('total_amount'); // bruto (termasuk yang nanti di-void)
        $refunds = (int) Transaction::where('status', 'VOID')->where('method', 'CASH')
            ->where('void_refund_shift_id', $shift->id)->sum('total_amount');
        $debtPaid = DebtPayment::where('shift_id', $shift->id)->get();
        $debtCash = (int) $debtPaid->where('method', 'CASH')->sum('amount');
        $debtQris = (int) $debtPaid->where('method', 'QRIS')->sum('amount');

        return [
            'opening_cash' => (int) $shift->opening_cash,
            'cash_sales' => $cashSales,
            'cash_refunds' => $refunds,
            'debt_payments_cash' => $debtCash,
            'debt_payments_qris' => $debtQris,
            'qris_sales' => (int) $final->where('method', 'QRIS')->sum('total_amount'),
            'debt_sales' => (int) $final->where('method', 'DEBT')->sum('total_amount'),
            'tx_count' => $final->count(),
            'void_count' => $tx->where('status', 'VOID')->count(),
            'expected_cash' => (int) $shift->opening_cash + $cashSales + $debtCash - $refunds,
        ];
    }

    public function close(Shift $shift, User $cashier, int $countedCash, ?string $note): Shift
    {
        if ($countedCash < 0) {
            throw new KopdesException('VALIDATION_ERROR', 'Kas dihitung tidak boleh negatif.');
        }

        return DB::transaction(function () use ($shift, $cashier, $countedCash, $note) {
            $s = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $s->isActive()) {
                throw new KopdesException('SHIFT_CLOSED');
            }
            if ($s->cashier_id !== $cashier->id) {
                throw new KopdesException('FORBIDDEN', null, [], 403);
            }
            if (Payment::where('shift_id', $s->id)->whereIn('status', ['PENDING', 'UNKNOWN'])
                ->whereNull('transaction_id')->whereNull('debt_payment_id')->exists()) {
                throw new KopdesException('QRIS_PENDING_EXISTS');
            }

            $sum = $this->summary($s);
            $diff = $countedCash - $sum['expected_cash'];
            if ($diff !== 0 && mb_strlen(trim((string) $note)) < 3) {
                throw new KopdesException('VALIDATION_ERROR', 'Ada selisih kas ('.rupiah($diff).'). Catatan selisih wajib diisi.');
            }

            $s->update([
                'closed_at' => now(),
                'expected_cash' => $sum['expected_cash'],
                'counted_cash' => $countedCash,
                'discrepancy' => $diff,
                'discrepancy_note' => $note,
                'status' => $diff === 0 ? 'CLOSED' : 'CLOSED_WITH_DISCREPANCY',
                'summary' => $sum,
            ]);
            AuditService::log('shift.close', $s, null, ['expected' => $sum['expected_cash'], 'counted' => $countedCash, 'discrepancy' => $diff], $note, $cashier);

            return $s;
        });
    }
}
