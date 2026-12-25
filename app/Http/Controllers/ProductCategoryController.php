<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductCategoryController extends Controller
{
    public function index(Request $request)
    {
        // ✅ Get per_page from request or default to 15
        $perPage = 100;

        // ✅ Get categories with pagination
        $categories = ProductCategory::with('parent')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('code', 'like', '%'.$request->search.'%')))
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
            'code' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('product_categories', 'code')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'parent_id' => 'nullable|integer',
            'status' => 'nullable|boolean', // make nullable
        ]);

        $this->assertValidParent($request->parent_id);

        // Ensure status is set to 0 if unchecked
        $data = $request->only(['name', 'code', 'parent_id']);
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
            'code' => ['nullable', 'string', 'max:255', \Illuminate\Validation\Rule::unique('product_categories', 'code')->ignore($product_category->id)->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'parent_id' => 'nullable|integer',
        ]);

        $this->assertValidParent($request->parent_id, $product_category->id);

        $data = $request->only(['name', 'code', 'parent_id']);
        $data['status'] = $request->has('status') ? 1 : 0;

        $product_category->update($data);

        return redirect()->route('product-categories.index')
            ->with('success', 'Category updated successfully');
    }

    public function destroy(ProductCategory $product_category)
    {
        if ($product_category->products()->exists() || $product_category->children()->exists()) {
            return redirect()->route('product-categories.index')
                ->with('error', 'This category has products or sub-categories and cannot be deleted.');
        }

        $product_category->delete();

        return redirect()->route('product-categories.index')
            ->with('success', 'Category deleted successfully');
    }

    private function assertValidParent($parentId, ?int $selfId = null): void
    {
        if ($parentId === null || $parentId === '') {
            return;
        }

        $parent = ProductCategory::find($parentId);
        if (! $parent || $parent->parent_id !== null || ($selfId !== null && (int) $parentId === $selfId)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Parent category must be a top-level category of this account.',
            ]);
        }
    }
}
