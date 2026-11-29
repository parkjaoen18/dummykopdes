<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Models\Shift;
use App\Models\StockAdjustment;
use App\Models\Transaction;
use App\Models\VoidRequest;
use App\Models\WaReminder;
use App\Services\ReportService;

class HomeController extends Controller
{
    public function index(ReportService $reports)
    {
        $from = local_now()->startOfDay()->utc();
        $to = local_now()->endOfDay()->utc();

        return view('manager.home', [
            'today' => $reports->sales($from, $to),
            'top' => $reports->topProducts($from, $to, 5),
            'low' => $reports->lowStock()->take(6),
            'recv' => $reports->receivables(),
            'pendingVoid' => VoidRequest::where('status', 'PENDING')->count(),
            'pendingStock' => StockAdjustment::where('status', 'PENDING_APPROVAL')->count(),
            'pendingResident' => Resident::where('status', 'PENDING_VERIFICATION')->count(),
            'activeShifts' => Shift::with('cashier')->where('status', 'ACTIVE')->get(),
            'discrepancies' => Shift::with('cashier')->where('status', 'CLOSED_WITH_DISCREPANCY')->latest('closed_at')->limit(5)->get(),
            'reconcile' => Transaction::whereIn('settlement_status', ['REFUND_FAILED', 'MANUAL_RECONCILIATION', 'REFUND_PENDING'])->count(),
            'waFailed' => WaReminder::where('status', 'FAILED')->count(),
            'waSent' => WaReminder::whereIn('status', ['SENT_TO_PROVIDER', 'DELIVERED'])->whereDate('sent_at', now()->toDateString())->count(),
        ]);
    }
}
