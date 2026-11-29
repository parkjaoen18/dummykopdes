<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;

class DebtPaymentController extends Controller
{
    public function index()
    {
        return view('cashier.debt-payment', [
            'shift' => $this->user()->activeShift(),
            'mock' => config('kopdes.payment_provider') === 'mock',
        ]);
    }
}
