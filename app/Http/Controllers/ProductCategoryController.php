<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    public function index(Request $request)
    {
        // ✅ Get per_page from request or default to 15
        $perPage = $request->get('per_page', 2);

        // ✅ Get categories with pagination
        $categories = ProductCategory::with('parent')
            ->latest()
            ->paginate($perPage);

        return view('product_categories.index', compact('categories', 'perPage'));
    }

    public function create()
    {
        $categories = ProductCategory::whereNull('parent_id')->get();
        return view('product_categories.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'code' => 'nullable|unique:product_categories,code',
            'parent_id' => 'nullable|exists:product_categories,id',
            'status' => 'nullable|boolean', // make nullable
        ]);

        // Ensure status is set to 0 if unchecked
        $data = $request->all();
        $data['status'] = $request->has('status') ? 1 : 0;

        ProductCategory::create($data);

        return redirect()->route('product-categories.index')
            ->with('success', 'Category created successfully');
    }

    public function edit(ProductCategory $product_category)
    {
        $categories = ProductCategory::whereNull('parent_id')
            ->where('id', '!=', $product_category->id)
            ->get();

        return view('product_categories.edit', compact('product_category', 'categories'));
    }

    public function update(Request $request, ProductCategory $product_category)
    {
        $request->validate([
            'name' => 'required',
            'code' => 'nullable|unique:product_categories,code,' . $product_category->id,
            'parent_id' => 'nullable|exists:product_categories,id',
        ]);

        $data = $request->all();
        $data['status'] = $request->has('status') ? 1 : 0;

        $product_category->update($data);

        return redirect()->route('product-categories.index')
            ->with('success', 'Category updated successfully');
    }

    public function destroy(ProductCategory $product_category)
    {
        $product_category->delete();

        return redirect()->route('product-categories.index')
            ->with('success', 'Category deleted successfully');
    }
}
