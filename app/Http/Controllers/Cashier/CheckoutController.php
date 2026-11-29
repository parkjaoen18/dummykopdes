<?php

namespace App\Http\Controllers\Cashier;

use App\Adapters\Payment\MockPaymentAdapter;
use App\Adapters\Payment\PaymentAdapter;
use App\Exceptions\KopdesException;
use App\Http\Controllers\Controller;
use App\Models\DebtPayment;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\DebtService;
use App\Services\IdempotencyService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/** Semua endpoint di sini JSON + wajib Idempotency-Key. Shift aktif disediakan middleware shift.active. */
class CheckoutController extends Controller
{
    public function __construct(
        private CheckoutService $checkout,
        private PaymentService $payments,
        private DebtService $debts,
        private IdempotencyService $idem,
    ) {}

    private function items(Request $r): array
    {
        $r->validate(['items' => 'required|array|min:1', 'items.*.unit_id' => 'required|integer', 'items.*.qty' => 'required|integer|min:1']);

        return $r->input('items');
    }

    private function txPayload(Transaction $tx): array
    {
        return [
            'transaction_id' => $tx->id,
            'receipt_number' => $tx->receipt_number,
            'total' => (int) $tx->total_amount,
            'received' => $tx->cash_received,
            'change' => $tx->change_amount,
            'method' => $tx->method,
            'due_date' => $tx->due_date?->toDateString(),
            'receipt_url' => route('receipt.transaction', $tx),
        ];
    }

    public function cash(Request $request)
    {
        $items = $this->items($request);
        $request->validate(['received' => 'required|integer|min:1']);
        $key = IdempotencyService::keyFrom($request);
        $u = $this->user();
        $shift = $request->attributes->get('shift');

        $res = $this->idem->run('checkout.cash', $key, $u->id, $request->only('items', 'received'), function () use ($u, $shift, $items, $request) {
            $tx = $this->checkout->finalize($u, $shift, $items, 'CASH', ['received' => (int) $request->input('received')]);

            return $this->txPayload($tx);
        });

        return response()->json($res);
    }

    public function debt(Request $request)
    {
        $items = $this->items($request);
        $request->validate(['resident_id' => 'required|integer']);
        $key = IdempotencyService::keyFrom($request);
        $u = $this->user();
        $shift = $request->attributes->get('shift');

        $res = $this->idem->run('checkout.debt', $key, $u->id, $request->only('items', 'resident_id'), function () use ($u, $shift, $items, $request) {
            $tx = $this->checkout->finalize($u, $shift, $items, 'DEBT', ['resident_id' => (int) $request->input('resident_id')]);

            return $this->txPayload($tx) + ['remaining_debt' => $tx->resident?->outstanding()];
        });

        return response()->json($res);
    }

    public function qrisCreate(Request $request)
    {
        $items = $this->items($request);
        $key = IdempotencyService::keyFrom($request);
        $payment = $this->payments->createForSale($this->user(), $request->attributes->get('shift'), $items, $key);

        return response()->json($this->paymentPayload($payment));
    }

    public function debtPay(Request $request)
    {
        $data = $request->validate([
            'resident_id' => 'required|integer', 'amount' => 'required|integer|min:1', 'method' => 'required|in:CASH,QRIS',
        ]);
        $key = IdempotencyService::keyFrom($request);
        $u = $this->user();
        $shift = $request->attributes->get('shift');
        $resident = Resident::findOrFail($data['resident_id']);

        if ($data['method'] === 'QRIS') {
            $p = $this->payments->createForDebtPayment($u, $shift, $resident, (int) $data['amount'], $key);

            return response()->json($this->paymentPayload($p));
        }

        $res = $this->idem->run('debt.pay', $key, $u->id, $data, function () use ($u, $shift, $resident, $data) {
            $dp = $this->debts->pay($u, $shift, $resident, (int) $data['amount'], 'CASH');

            return $this->debtPayload($dp);
        });

        return response()->json($res);
    }

    public function paymentStatus(Payment $payment)
    {
        abort_unless($payment->user_id === $this->user()->id, 403);

        return response()->json($this->paymentPayload($this->payments->refresh($payment)));
    }

    /** Simulasi status dari sisi provider. HANYA saat PAYMENT_PROVIDER=mock. */
    public function simulate(Request $request, Payment $payment, PaymentAdapter $adapter)
    {
        abort_unless($payment->user_id === $this->user()->id, 403);
        if (! $adapter instanceof MockPaymentAdapter) {
            throw new KopdesException('FORBIDDEN', 'Simulasi hanya tersedia pada provider mock.', [], 403);
        }
        $status = $request->validate(['status' => 'required|in:PENDING,SUCCEEDED,FAILED,EXPIRED,UNKNOWN'])['status'];
        $adapter->setStatus((string) $payment->provider_charge_id, $status);

        return response()->json(['ok' => true]);
    }

    private function debtPayload(DebtPayment $dp): array
    {
        return [
            'debt_payment_id' => $dp->id, 'receipt_number' => $dp->receipt_number, 'amount' => (int) $dp->amount,
            'remaining_after' => (int) $dp->remaining_after, 'receipt_url' => route('receipt.debt', $dp),
        ];
    }

    private function paymentPayload(Payment $p): array
    {
        $out = [
            'payment_id' => $p->id,
            'status' => $p->status,
            'amount' => (int) $p->amount,
            'expires_at' => $p->expires_at?->toIso8601String(),
            'qr_payload' => $p->meta['qr_payload'] ?? null,
            'finalized' => (bool) ($p->transaction_id || $p->debt_payment_id),
            'finalize_error' => $p->meta['finalize_error'] ?? null,
        ];
        if ($p->transaction_id) {
            $out['result'] = $this->txPayload(Transaction::find($p->transaction_id));
        } elseif ($p->debt_payment_id) {
            $out['result'] = $this->debtPayload(DebtPayment::find($p->debt_payment_id));
        }

        return $out;
    }
}
