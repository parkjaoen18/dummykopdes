<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Resident;
use App\Services\DebtService;
use App\Services\ResidentService;
use Illuminate\Http\Request;

/** Data untuk POS. TIDAK PERNAH memuat HPP/margin. */
class PosApiController extends Controller
{
    private function present(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'category_id' => $p->category_id,
            'base_unit' => $p->base_unit,
            'stock' => (int) $p->stock,
            'low' => $p->isLowStock(),
            'units' => $p->activeUnits->map(fn (ProductUnit $u) => [
                'id' => $u->id, 'name' => $u->unit_name, 'ratio' => (int) $u->conversion_ratio,
                'price' => (int) $u->sell_price, 'barcode' => $u->barcode,
                'available' => $u->availableFor($p),
            ])->values(),
        ];
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Product::with('activeUnits')->where('status', 'active');
        if ($cat = $request->query('category_id')) {
            $query->where('category_id', (int) $cat);
        }
        if ($q !== '') {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('internal_code', 'like', "%$q%")
                ->orWhereHas('units', fn ($u) => $u->where('barcode', $q)));
        }

        return response()->json($query->orderBy('name')->limit(60)->get()->map(fn ($p) => $this->present($p))->values());
    }

    /** Scan barcode: kembalikan produk + satuan yang cocok persis. */
    public function barcode(string $code)
    {
        $unit = ProductUnit::with('product.activeUnits')->where('barcode', $code)->where('status', 'active')->first();
        if (! $unit || $unit->product->status !== 'active') {
            return response()->json(['code' => 'NOT_FOUND', 'message' => 'Barcode tidak dikenal. Cari manual.'], 404);
        }

        return response()->json(['product' => $this->present($unit->product), 'unit_id' => $unit->id]);
    }

    /**
     * Validasi ulang draft keranjang (D-15): harga & ketersediaan TERKINI per satuan.
     * Item yang sudah tidak valid ditandai (ok=false) sehingga kasir bisa menghapusnya.
     */
    public function validateCart(Request $request)
    {
        $ids = collect($request->input('unit_ids', []))->map(fn ($i) => (int) $i)->filter()->unique()->values();
        $units = ProductUnit::with('product')->whereIn('id', $ids)->get()->keyBy('id');

        return response()->json($ids->map(function ($id) use ($units) {
            $u = $units->get($id);
            if (! $u || $u->status !== 'active' || $u->product->status !== 'active') {
                return ['unit_id' => $id, 'ok' => false];
            }

            return [
                'unit_id' => $id, 'ok' => true, 'price' => (int) $u->sell_price, 'ratio' => (int) $u->conversion_ratio,
                'stock' => (int) $u->product->stock, 'name' => $u->product->name, 'unit_name' => $u->unit_name,
            ];
        })->values());
    }

    public function residents(Request $request, ResidentService $residents, DebtService $debts)
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 3) {
            return response()->json([]);
        }

        return response()->json($residents->search($q)->map(fn (Resident $r) => $debts->summary($r))->values());
    }

    public function residentSummary(Resident $resident, DebtService $debts)
    {
        return response()->json($debts->summary($resident) + [
            'new_due_date' => DebtService::dueDate(local_now())->toDateString(),
        ]);
    }
}
