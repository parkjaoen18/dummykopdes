<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\StockAdjustment;
use App\Models\Transaction;
use App\Models\VoidRequest;
use App\Services\ResidentService;
use App\Services\StockAdjustmentService;
use App\Services\VoidService;
use Illuminate\Http\Request;

/** Pusat otorisasi Manager: void, penyesuaian stok, pengajuan warga, rekonsiliasi refund. */
class ApprovalController extends Controller
{
    public function index()
    {
        return view('manager.approvals', [
            'voids' => VoidRequest::with('transaction.items', 'requester')->where('status', 'PENDING')->orderBy('created_at')->get(),
            'adjustments' => StockAdjustment::with('product', 'requester')->where('status', 'PENDING_APPROVAL')->orderBy('created_at')->get(),
            'residents' => Resident::with('creator')->where('status', 'PENDING_VERIFICATION')->orderBy('created_at')->get(),
            'settlements' => Transaction::whereIn('settlement_status', ['REFUND_FAILED', 'MANUAL_RECONCILIATION', 'REFUND_PENDING'])->latest('voided_at')->get(),
        ]);
    }

    public function voidApprove(Request $request, VoidRequest $voidRequest, VoidService $voids)
    {
        $tx = $voids->approveRemote($voidRequest, $this->user(), $request->input('note'));

        return $this->ok("Void {$tx->receipt_number} disetujui. Stok dikembalikan.");
    }

    public function voidReject(Request $request, VoidRequest $voidRequest, VoidService $voids)
    {
        $d = $request->validate(['note' => 'required|string|min:3|max:300']);
        $voids->reject($voidRequest, $this->user(), $d['note']);

        return $this->ok('Permintaan void ditolak.');
    }

    public function stockApprove(Request $request, StockAdjustment $adjustment, StockAdjustmentService $svc)
    {
        $svc->approve($adjustment, $this->user(), $request->input('note'));

        return $this->ok('Penyesuaian stok disetujui dan diterapkan.');
    }

    public function stockReject(Request $request, StockAdjustment $adjustment, StockAdjustmentService $svc)
    {
        $d = $request->validate(['note' => 'required|string|min:3|max:300']);
        $svc->reject($adjustment, $this->user(), $d['note']);

        return $this->ok('Penyesuaian stok ditolak.');
    }

    public function residentApprove(Request $request, Resident $resident, ResidentService $svc)
    {
        $d = $request->validate(['limit_amount' => 'required|integer|min:0']);
        $svc->approve($resident, $this->user(), (int) $d['limit_amount']);

        return $this->ok("Warga {$resident->name} aktif dengan limit ".rupiah($d['limit_amount']).'.');
    }

    public function residentReject(Request $request, Resident $resident, ResidentService $svc)
    {
        $d = $request->validate(['reason' => 'required|string|min:3|max:300']);
        $svc->reject($resident, $this->user(), $d['reason']);

        return $this->ok('Pengajuan warga ditolak.');
    }

    public function settlementResolve(Request $request, Transaction $transaction, VoidService $voids)
    {
        $d = $request->validate(['note' => 'required|string|min:5|max:300']);
        $voids->resolveReconciliation($transaction, $this->user(), $d['note']);

        return $this->ok('Rekonsiliasi refund ditandai selesai.');
    }
}
