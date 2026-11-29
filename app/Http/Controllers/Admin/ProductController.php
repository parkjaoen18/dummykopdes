<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request)
    {
        $q = Product::with('category', 'units')->orderBy('name');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('internal_code', 'like', "%$s%"));
        }
        if ($request->query('low')) {
            $q->whereColumn('stock', '<=', 'min_stock');
        }

        return view('admin.products.index', ['products' => $q->paginate(25)->withQueryString()]);
    }

    public function create()
    {
        return view('admin.products.form', ['product' => null, 'categories' => Category::where('status', 'active')->orderBy('name')->get()]);
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load('units'),
            'categories' => Category::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    private function rules(?Product $product): array
    {
        return [
            'name' => 'required|string|max:150',
            'category_id' => 'nullable|exists:categories,id',
            'base_unit' => 'required|string|max:40',
            'internal_code' => ['required', 'string', 'max:60', Rule::unique('products', 'internal_code')->ignore($product?->id)],
            'min_stock' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
            'units' => 'required|array|min:1',
            'units.*.id' => 'nullable|integer',
            'units.*.unit_name' => 'required|string|max:40',
            'units.*.conversion_ratio' => 'required|integer|min:1',
            'units.*.sell_price' => 'required|integer|min:0',
            'units.*.barcode' => 'nullable|string|max:80',
            'units.*.status' => 'nullable|in:active,inactive',
        ];
    }

    public function store(Request $request)
    {
        $p = $this->products->save(null, $request->validate($this->rules(null)));

        return redirect()->route('admin.products.edit', $p)->with('success', 'Produk disimpan. Stok awal diisi lewat Barang Masuk.');
    }

    public function update(Request $request, Product $product)
    {
        $p = $this->products->save($product, $request->validate($this->rules($product)));

        return redirect()->route('admin.products.edit', $p)->with('success', 'Produk diperbarui.');
    }
}
