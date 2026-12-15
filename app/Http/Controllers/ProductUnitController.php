<?php

namespace App\Http\Controllers;

use App\Models\ProductUnit;
use Illuminate\Http\Request;

class ProductUnitController extends Controller
{
     public function index(Request $request)
    {
        $perPage = $request->get('per_page', 1);
        
        $query = ProductUnit::query();
        
        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('short', 'LIKE', "%{$search}%");
            });
        }
        
        $units = $query->latest()->paginate($perPage);
        
        return view('product_units.index', compact('units', 'perPage'));
    }

    public function create()
    {
        return view('product_units.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'conversion_factor' => 'nullable|numeric'
        ]);

        $data = $request->all();
        $data['status'] = $request->has('status') ? 1 : 0;
        ProductUnit::create($data);

        return redirect()->route('product-units.index')
            ->with('success', 'Unit created successfully');
    }

    public function edit(ProductUnit $product_unit)
    {
        return view('product_units.edit', compact('product_unit'));
    }

    public function update(Request $request, ProductUnit $product_unit)
    {
        $request->validate([
            'name' => 'required',
            'conversion_factor' => 'nullable|numeric'
        ]);

        $data = $request->all();
        $data['status'] = $request->has('status') ? 1 : 0;
        $product_unit->update($data);

        return redirect()->route('product-units.index')
            ->with('success', 'Unit updated successfully');
    }

    public function destroy(ProductUnit $product_unit)
    {
        if ($product_unit->products()->exists()) {
            return redirect()->route('product-units.index')
                ->with('error', 'This unit is used by products and cannot be deleted.');
        }

        $product_unit->delete();
        return redirect()->route('product-units.index')
            ->with('success', 'Unit deleted successfully');
    }
}
