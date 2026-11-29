<?php

namespace App\Services;

use App\Exceptions\KopdesException;
use App\Models\CreditException;
use App\Models\DebtInvoice;
use App\Models\DebtPayment;
use App\Models\DebtPaymentAllocation;
use App\Models\Resident;
use App\Models\Sequence;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DebtService
{
    public function __construct(private ResidentService $residents) {}

    /**
     * Jatuh tempo otomatis (siklus tanggal 1), memakai tanggal LOKAL koperasi:
     *  - tanggal 1-20  -> tanggal 1 bulan berikutnya
     *  - tanggal 21-akhir -> tanggal 1 dua bulan berikutnya
     */
    public static function dueDate(CarbonInterface $localDate): Carbon
    {
        $base = Carbon::create($localDate->year, $localDate->month, 1, 0, 0, 0, $localDate->getTimezone());

        return $base->addMonthsNoOverflow($localDate->day <= 20 ? 1 : 2);
    }

    /** Pengecualian aktif (belum dipakai & belum kedaluwarsa), di-lock untuk dipakai satu transaksi. */
    public function activeException(Resident $r, bool $lock = false): ?CreditException
    {
        $q = CreditException::where('resident_id', $r->id)->whereNull('used_at')->where('expires_at', '>', now())->orderBy('id');
        if ($lock) {
            $q->lockForUpdate();
        }

        return $q->first();
    }

    /**
     * Cek kelayakan utang baru (design.md 8.7). Pengecualian Manager mem-bypass tunggakan & limit,
     * tetapi tidak bypass status PENDING/INACTIVE/REJECTED.
     */
    public function assertCanTakeDebt(Resident $r, int $amount, ?CreditException $exception): void
    {
        $r = $this->residents->reevaluate($r);

        if ($r->status === 'PENDING_VERIFICATION') {
            throw new KopdesException('RESIDENT_PENDING');
        }
        if (in_array($r->status, ['INACTIVE', 'REJECTED'], true)) {
            throw new KopdesException('RESIDENT_INACTIVE');
        }
        if ($exception) {
            return;
        }
        if ($r->status === 'BLOCKED_OVERDUE') {
            throw new KopdesException('RESIDENT_BLOCKED_OVERDUE');
        }
        if ($r->status === 'BLOCKED_LIMIT') {
            throw new KopdesException('RESIDENT_BLOCKED_LIMIT');
        }
        $remainingLimit = $r->limit_amount - $r->outstanding();
        if ($amount > $remainingLimit) {
            throw new KopdesException(
                'INSUFFICIENT_LIMIT',
                'Limit utang tidak cukup. Sisa limit '.rupiah(max(0, $remainingLimit)).', total belanja '.rupiah($amount).'.'
            );
        }
    }

    /** Info ringkas untuk UI (kasir). */
    public function summary(Resident $r): array
    {
        $r = $this->residents->reevaluate($r);
        $outstanding = $r->outstanding();
        $nearest = $r->openInvoices()->orderBy('due_date')->first();

        return [
            'id' => $r->id,
            'name' => $r->name,
            'nik_masked' => $r->maskedNik(),
            'status' => $r->status,
            'limit' => (int) $r->limit_amount,
            'outstanding' => $outstanding,
            'remaining_limit' => max(0, $r->limit_amount - $outstanding),
            'nearest_due' => $nearest?->due_date?->toDateString(),
            'has_exception' => $this->activeException($r) !== null,
        ];
    }

    /**
     * Bayar utang (tunai atau QRIS yang sudah SUCCEEDED). Alokasi ke tagihan tertua
     * (due_date lalu id). Tidak boleh overpayment. Panggil di luar transaksi; method ini membuka transaksi sendiri.
     */
    public function pay(User $cashier, Shift $shift, Resident $resident, int $amount, string $method): DebtPayment
    {
        return DB::transaction(function () use ($cashier, $shift, $resident, $amount, $method) {
            $shift = Shift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            if (! $shift->isActive()) {
                throw new KopdesException('SHIFT_CLOSED');
            }
            $res = Resident::whereKey($resident->id)->lockForUpdate()->firstOrFail();
            $invoices = DebtInvoice::where('resident_id', $res->id)->where('status', 'OPEN')
                ->orderBy('due_date')->orderBy('id')->lockForUpdate()->get();
            $total = (int) $invoices->sum('remaining_amount');

            if ($amount <= 0) {
                throw new KopdesException('VALIDATION_ERROR', 'Nominal bayar harus lebih dari 0.');
            }
            if ($amount > $total) {
                throw new KopdesException('VALIDATION_ERROR', 'Nominal bayar tidak boleh melebihi sisa utang ('.rupiah($total).').');
            }

            $date = local_now()->format('ymd');
            $payment = DebtPayment::create([
                'receipt_number' => 'BYR'.$date.'-'.str_pad((string) Sequence::next('debtpay-'.$date), 4, '0', STR_PAD_LEFT),
                'resident_id' => $res->id,
                'cashier_id' => $cashier->id,
                'shift_id' => $shift->id,
                'method' => $method,
                'amount' => $amount,
                'remaining_after' => $total - $amount,
                'status' => 'COMPLETED',
            ]);

            $left = $amount;
            foreach ($invoices as $inv) {
                if ($left <= 0) {
                    break;
                }
                $take = min($left, $inv->remaining_amount);
                DebtPaymentAllocation::create(['debt_payment_id' => $payment->id, 'debt_invoice_id' => $inv->id, 'amount' => $take]);
                $inv->remaining_amount -= $take;
                if ($inv->remaining_amount === 0) {
                    $inv->status = 'PAID';
                }
                $inv->save();
                $left -= $take;
            }

            $res->refresh();
            $this->residents->reevaluate($res); // evaluasi ulang blokir setelah bayar

            AuditService::log('debt.payment', $payment, null, [
                'resident_id' => $res->id, 'amount' => $amount, 'method' => $method, 'remaining_after' => $payment->remaining_after,
            ], null, $cashier);

            return $payment;
        });
    }
}
