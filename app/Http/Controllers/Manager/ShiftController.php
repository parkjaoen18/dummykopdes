<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\ReportService;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request, ShiftService $shifts)
    {
        [$fromUtc, $toUtc, $from, $to] = ReportService::range($request->query('from'), $request->query('to'));
        $list = Shift::with('cashier')->whereBetween('opened_at', [$fromUtc, $toUtc])->latest('opened_at')->get()
            ->each(fn (Shift $s) => $s->setAttribute('live', $s->isActive() ? $shifts->summary($s) : $s->summary));

        return view('manager.shifts', ['shifts' => $list, 'from' => $from, 'to' => $to]);
    }
}
