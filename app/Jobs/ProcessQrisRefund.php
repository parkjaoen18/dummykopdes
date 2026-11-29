<?php

namespace App\Jobs;

use App\Adapters\Payment\PaymentAdapter;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\AuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Refund QRIS asynchronous (design.md D-03). Refund TIDAK diasumsikan berhasil:
 *  - sukses  -> settlement REFUNDED
 *  - pending -> tetap REFUND_PENDING (dicek ulang oleh qris:check-pending-payments)
 *  - gagal   -> MANUAL_RECONCILIATION (Manager/Superadmin menyelesaikan manual)
 */
class ProcessQrisRefund implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(public int $transactionId) {}

    public function handle(PaymentAdapter $adapter): void
    {
        $tx = Transaction::find($this->transactionId);
        if (! $tx || $tx->status !== 'VOID' || $tx->settlement_status !== 'REFUND_PENDING') {
            return; // sudah diproses
        }
        $payment = Payment::where('transaction_id', $tx->id)->first();
        if (! $payment || ! $payment->provider_charge_id) {
            $tx->update(['settlement_status' => 'MANUAL_RECONCILIATION']);
            AuditService::log('refund.no_payment', $tx, null, null, 'Data pembayaran QRIS tidak ditemukan', null, null, null);

            return;
        }

        $result = $adapter->refundCharge($payment->provider_charge_id, (int) $payment->amount, 'refund-'.$payment->id);
        $payment->update(['refund_id' => $result['refund_id'], 'refund_status' => $result['status']]);

        $settlement = match ($result['status']) {
            'REFUND_SUCCEEDED' => 'REFUNDED',
            'REFUND_PENDING' => 'REFUND_PENDING',
            default => 'MANUAL_RECONCILIATION',
        };
        $tx->update(['settlement_status' => $settlement]);
        AuditService::log('refund.'.strtolower($result['status']), $tx, null, ['settlement' => $settlement], null, null, null, null);
    }
}
