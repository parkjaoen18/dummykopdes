<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $q = Transaction::with('items')->latest();
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('receipt_number', 'like', "%$s%")->orWhere('cashier_name', 'like', "%$s%")->orWhere('resident_name', 'like', "%$s%"));
        }
        if ($st = $request->query('status')) {
            $q->where('status', $st);
        }

        return view('manager.transactions', ['transactions' => $q->paginate(25)->withQueryString()]);
    }
}
