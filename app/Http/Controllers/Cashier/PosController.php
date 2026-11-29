<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;

class PosController extends Controller
{
    public function index()
    {
        $u = $this->user();

        return view('cashier.pos', [
            'shift' => $u->activeShift(),
            'categories' => Category::where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'paper' => Setting::get('printer_paper', '80'),
            'mock' => config('kopdes.payment_provider') === 'mock',
            'sessionMinutes' => (int) config('session.lifetime'),
        ]);
    }
}
