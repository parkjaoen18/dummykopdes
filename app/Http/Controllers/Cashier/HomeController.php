<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\VoidRequest;

class HomeController extends Controller
{
    public function index()
    {
        $u = $this->user();
        $shift = $u->activeShift();

        return view('cashier.home', [
            'shift' => $shift,
            'voids' => VoidRequest::with('transaction')->where('requested_by', $u->id)->latest()->limit(8)->get(),
            'recent' => $shift ? Transaction::where('shift_id', $shift->id)->latest()->limit(5)->get() : collect(),
        ]);
    }
}
