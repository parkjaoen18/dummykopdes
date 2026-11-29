<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', ['categories' => Category::withCount('products')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:80|unique:categories,name']);
        $c = Category::create($d + ['status' => 'active']);
        AuditService::log('category.create', $c, null, $c->toArray());

        return $this->ok('Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('categories', 'name')->ignore($category->id)],
            'status' => 'required|in:active,inactive',
        ]);
        $before = $category->toArray();
        $category->update($d);
        AuditService::log('category.update', $category, $before, $category->toArray());

        return $this->ok('Kategori diperbarui.');
    }
}
