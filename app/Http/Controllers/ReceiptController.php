<?php

namespace App\Http\Controllers;

use App\Models\DebtPayment;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Struk 80mm (default) / 58mm. Cetak ulang diberi label CETAK ULANG & diaudit.
 * Tidak pernah memuat NIK lengkap, HPP, margin, PIN, atau token.
 */
class ReceiptController extends Controller
{
    public function transaction(Request $request, Transaction $transaction)
    {
        $this->authorizeTx($transaction->cashier_id);
        $reprint = $request->boolean('reprint');
        if ($reprint) {
            Gate::authorize('transaction.reprint');
            AuditService::log('receipt.reprint', $transaction, null, ['receipt' => $transaction->receipt_number]);
        }
        $transaction->load('items', 'resident', 'invoice');

        return view('receipts.transaction', [
            'tx' => $transaction,
            'reprint' => $reprint,
            'paper' => $this->paper($request),
            'coop' => $this->coop(),
            'resident' => $transaction->resident,
            'remaining' => $transaction->resident?->outstanding(),
        ]);
    }

    public function debt(Request $request, DebtPayment $debtPayment)
    {
        $this->authorizeTx($debtPayment->cashier_id);
        $reprint = $request->boolean('reprint');
        if ($reprint) {
            Gate::authorize('transaction.reprint');
            AuditService::log('receipt.reprint', $debtPayment, null, ['receipt' => $debtPayment->receipt_number]);
        }
        $debtPayment->load('resident', 'cashier');

        return view('receipts.debt', [
            'dp' => $debtPayment,
            'reprint' => $reprint,
            'paper' => $this->paper($request),
            'coop' => $this->coop(),
        ]);
    }

    private function authorizeTx(int $cashierId): void
    {
        $u = $this->user();
        if ($u->role === 'kasir') {
            abort_unless($cashierId === $u->id, 403);
        } else {
            Gate::authorize('transaction.view_all');
        }
    }

    private function paper(Request $request): string
    {
        $p = $request->query('paper', Setting::get('printer_paper', '80'));

        return $p === '58' ? '58' : '80';
    }

    private function coop(): array
    {
        return [
            'name' => Setting::get('coop_name'), 'address' => Setting::get('coop_address'),
            'contact' => Setting::get('coop_contact'), 'footer' => Setting::get('receipt_footer'),
        ];
    }
}
