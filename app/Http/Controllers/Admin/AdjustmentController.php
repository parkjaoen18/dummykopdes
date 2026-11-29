<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\Request;

class AdjustmentController extends Controller
{
    public function __construct(private StockAdjustmentService $adjustments) {}

    public function index()
    {
        return view('admin.adjustments.index', [
            'products' => Product::where('status', 'active')->orderBy('name')->get(['id', 'name', 'stock', 'base_unit']),
            'adjustments' => StockAdjustment::with('product', 'requester', 'approver')->latest()->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:'.implode(',', array_keys(StockAdjustment::TYPES)),
            'amount' => 'required|integer',
            'reason' => 'required|string|min:10|max:500',
        ]);
        $this->adjustments->request($this->user(), (int) $d['product_id'], $d['type'], (int) $d['amount'], $d['reason']);

        return $this->ok('Penyesuaian diajukan. Stok berubah setelah Manager menyetujui.');
    }
}
