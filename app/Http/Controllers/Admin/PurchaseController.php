<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Services\IdempotencyService;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(private PurchaseService $purchases, private IdempotencyService $idem) {}

    public function index()
    {
        return view('admin.purchases.index', ['purchases' => Purchase::with('creator', 'items.product')->latest('purchase_date')->latest('id')->paginate(20)]);
    }

    public function create()
    {
        return view('admin.purchases.create', [
            'products' => Product::with('units')->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'supplier_name' => 'required|string|max:150',
            'purchase_date' => 'required|date',
            'notes' => 'nullable|string|max:300',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.unit_name' => 'required|string|max:40',
            'items.*.conversion_ratio' => 'required|integer|min:1',
            'items.*.total_buy_amount' => 'required|integer|min:0',
        ]);
        $key = IdempotencyService::keyFrom($request);
        $u = $this->user();

        $result = $this->idem->run('purchase.create', $key, $u->id, $data, function () use ($u, $data) {
            $r = $this->purchases->create($u, $data);

            return ['purchase_id' => $r['purchase']->id, 'warnings' => $r['warnings']];
        });

        $msg = 'Barang masuk #'.$result['purchase_id'].' dicatat. Stok dan HPP acuan diperbarui.';
        $resp = redirect()->route('admin.purchases.index')->with('success', $msg);
        if ($result['warnings']) {
            $resp->with('warnings', array_map(fn ($w) => "{$w['product']} ({$w['unit']}): ".($w['flag'] === 'MARGIN_NEGATIVE' ? 'margin NEGATIF, harga jual di bawah/sama dengan HPP' : 'margin tipis (< batas)'), $result['warnings']));
        }

        return $resp;
    }
}
