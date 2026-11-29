<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Services\IdempotencyService;
use App\Services\ShiftService;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function __construct(private ShiftService $shifts) {}

    public function index()
    {
        $shift = $this->user()->activeShift();

        return view('cashier.shift', [
            'shift' => $shift,
            'summary' => $shift ? $this->shifts->summary($shift) : null,
            'history' => \App\Models\Shift::where('cashier_id', $this->user()->id)->where('status', '!=', 'ACTIVE')->latest('opened_at')->limit(10)->get(),
        ]);
    }

    public function open(Request $request)
    {
        $data = $request->validate(['opening_cash' => 'required|integer|min:0', 'note' => 'nullable|string|max:255']);
        $this->shifts->open($this->user(), (int) $data['opening_cash'], $data['note'] ?? null);

        return redirect()->route('cashier.home')->with('success', 'Shift dibuka. Selamat bertugas.');
    }

    public function close(Request $request)
    {
        $data = $request->validate(['counted_cash' => 'required|integer|min:0', 'note' => 'nullable|string|max:500']);
        $shift = $this->user()->activeShift();
        abort_unless($shift, 409, 'Tidak ada shift aktif.');
        $this->shifts->close($shift, $this->user(), (int) $data['counted_cash'], $data['note'] ?? null);

        return redirect()->route('cashier.shift')->with('success', 'Shift ditutup.');
    }
}
