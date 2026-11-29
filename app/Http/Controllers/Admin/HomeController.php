<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockAdjustment;
use App\Services\ReportService;

class HomeController extends Controller
{
    public function index(ReportService $reports)
    {
        $flagged = Product::with('units')->where('status', 'active')->get()
            ->map(fn ($p) => ['product' => $p, 'flags' => $p->marginFlags()])->filter(fn ($x) => $x['flags'])->values();

        return view('admin.home', [
            'low' => $reports->lowStock(),
            'purchases' => Purchase::with('creator')->latest()->limit(5)->get(),
            'flagged' => $flagged,
            'pending' => StockAdjustment::with('product', 'requester')->where('status', 'PENDING_APPROVAL')->latest()->get(),
            'stockValue' => $reports->stockValue(),
        ]);
    }
}
