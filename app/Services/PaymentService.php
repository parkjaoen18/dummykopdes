<?php

namespace App\Services;

use App\Adapters\Payment\PaymentAdapter;
use App\Exceptions\KopdesException;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Alur QRIS (design.md 9.5 / 10.3). QRIS TIDAK dianggap lunas sampai adapter melaporkan SUCCEEDED.
 * purpose: 'sale' (checkout) atau 'debt_payment' (bayar utang via QRIS).
 */
class PaymentService
{
    public function __construct(
        private PaymentAdapter $adapter,
        private CheckoutService $checkout,
        private DebtService $debts,
    ) {}

    public function createForSale(User $cashier, Shift $shift, array $items, string $idempotencyKey): Payment
    {
        $quote = $this->checkout->quote($items); // validasi awal stok & harga

        return $this->create($cashier, $shift, 'sale', $quote['total'], $idempotencyKey, [
            'items' => array_map(fn ($i) => ['unit_id' => (int) $i['unit_id'], 'qty' => (int) $i['qty']], $items),
        ]);
    }

    public function createForDebtPayment(User $cashier, Shift $shift, Resident $resident, int $amount, string $idempotencyKey): Payment
    {
        $total = $resident->outstanding();
        if ($amount <= 0 || $amount > $total) {
            throw new KopdesException('VALIDATION_ERROR', 'Nominal bayar harus > 0 dan tidak melebihi sisa utang ('.rupiah($total).').');
        }

        return $this->create($cashier, $shift, 'debt_payment', $amount, $idempotencyKey, ['resident_id' => $resident->id]);
    }

    private function create(User $cashier, Shift $shift, string $purpose, int $amount, string $key, array $meta): Payment
    {
        $existing = Payment::where('idempotency_key', $key)->first();
        if ($existing) {
            return $existing; // jangan double charge
        }

        // Charge dibuat dengan idempotency key; baris payment disimpan sesudahnya.
        $charge = $this->adapter->createCharge($amount, $purpose.'-'.$shift->id.'-'.substr($key, 0, 8), $key);

        $payment = Payment::create([
            'purpose' => $purpose,
            'method' => 'QRIS',
            'amount' => $amount,
            'provider' => config('kopdes.payment_provider'),
            'provider_charge_id' => $charge['charge_id'],
            'idempotency_key' => $key,
            'status' => $charge['status'] ?? 'PENDING',
            'expires_at' => $charge['expires_at'],
            'user_id' => $cashier->id,
            'shift_id' => $shift->id,
            'meta' => array_merge($meta, ['qr_payload' => $charge['qr_payload']]),
        ]);
        AuditService::log('payment.create', $payment, null, ['amount' => $amount, 'purpose' => $purpose], null, $cashier);

        return $payment;
    }

    /**
     * Sinkronkan status dari provider (polling / webhook) dan finalisasi bila SUCCEEDED.
     * Sumber kebenaran = status provider yang terverifikasi.
     */
    public function refresh(Payment $payment): Payment
    {
        if ($payment->transaction_id || $payment->debt_payment_id) {
            return $payment; // sudah final
        }
        if ($payment->status === 'FAILED' || $payment->status === 'EXPIRED') {
            return $payment;
        }

        $status = $this->adapter->getChargeStatus((string) $payment->provider_charge_id);
        $payment->update(['status' => $status, 'verified_at' => now()]);

        if ($status === 'SUCCEEDED') {
            $payment = $this->finalize($payment);
        }

        return $payment->refresh();
    }

    private function finalize(Payment $payment): Payment
    {
        // Lock baris payment agar webhook & polling bersamaan tidak finalisasi dua kali.
        try {
            return DB::transaction(function () use ($payment) {
                $p = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                if ($p->transaction_id || $p->debt_payment_id) {
                    return $p;
                }
                $cashier = User::findOrFail($p->user_id);
                $shift = Shift::findOrFail($p->shift_id);

                if ($p->purpose === 'sale') {
                    $tx = $this->checkout->finalize($cashier, $shift, $p->meta['items'], 'QRIS', ['payment' => $p]);
                    $p->update(['transaction_id' => $tx->id]);
                } else {
                    $resident = Resident::findOrFail($p->meta['resident_id']);
                    $dp = $this->debts->pay($cashier, $shift, $resident, $p->amount, 'QRIS');
                    $p->update(['debt_payment_id' => $dp->id]);
                }

                return $p;
            });
        } catch (KopdesException $e) {
            // Pelanggan sudah membayar tetapi finalisasi gagal (mis. stok berubah / shift ditutup).
            // Jangan hilangkan jejak: tandai untuk rekonsiliasi manual.
            $meta = $payment->meta ?? [];
            $meta['finalize_error'] = $e->errorCode.': '.$e->getMessage();
            $payment->update(['meta' => $meta]);
            AuditService::log('payment.finalize_failed', $payment, null, ['error' => $meta['finalize_error']], 'Perlu rekonsiliasi manual', null, null, null);

            return $payment->refresh();
        }
    }

    /** Dipakai webhook: payload sudah diverifikasi signature oleh adapter. */
    public function handleWebhook(string $payload, ?string $signature): ?Payment
    {
        $event = $this->adapter->verifyWebhook($payload, $signature);
        $payment = Payment::where('provider_charge_id', $event['charge_id'])->first();
        if (! $payment) {
            return null;
        }

        // Webhook hanya pemicu; status akhir tetap dibaca dari adapter (sumber kebenaran).
        return $this->refresh($payment);
    }

    /** Cron: cek pembayaran pending yang aman di-poll. */
    public function checkPending(): int
    {
        $n = 0;
        Payment::whereIn('status', ['PENDING', 'UNKNOWN'])->whereNull('transaction_id')->whereNull('debt_payment_id')
            ->where('created_at', '>', now()->subHours(6))->each(function (Payment $p) use (&$n) {
                $this->refresh($p);
                $n++;
            });

        return $n;
    }
}
