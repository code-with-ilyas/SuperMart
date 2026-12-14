<?php

namespace App\Http\Controllers;

use App\Models\StockAdjustment;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    // List all adjustments
    public function index()
    {
        $adjustments = StockAdjustment::with('product')->latest()->paginate(10);
        
        // Overall statistics
        $totalAdjustments = StockAdjustment::count();
        $totalAdjusted = StockAdjustment::sum('adjusted_quantity');
        $uniqueProducts = StockAdjustment::distinct('product_id')->count('product_id');
        $avgAdjustment = $totalAdjustments > 0 ? abs($totalAdjusted / $totalAdjustments) : 0;
        
        return view('stock_adjustments.index', compact('adjustments', 'totalAdjustments', 'totalAdjusted', 'uniqueProducts', 'avgAdjustment'));
    }

    // Show create form
    public function create()
    {
        $products = Product::with('stock')->get();
        return view('stock_adjustments.create', compact('products'));
    }

    // Store new adjustment
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'actual_quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'date' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        $product = Product::findOrFail($request->product_id);

        // Calculate system quantity
        $systemQty = $product->stock->quantity ?? 0;
        $adjustedQty = $request->actual_quantity - $systemQty;

        $adjustment = StockAdjustment::create([
            'product_id' => $product->id,
            'system_quantity' => $systemQty,
            'actual_quantity' => $request->actual_quantity,
            'adjusted_quantity' => $adjustedQty,
            'reason' => $request->reason,
            'date' => $request->date,
            'remarks' => $request->remarks,
        ]);

        // Update stock table
        $stock = Stock::firstOrCreate(
            ['product_id' => $product->id],
            ['quantity' => 0, 'current_stock' => 0]
        );
        $stock->quantity = $request->actual_quantity;
        $stock->current_stock = $request->actual_quantity;
        $stock->save();

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment recorded successfully.');
    }

    // Show single adjustment
    public function show(StockAdjustment $stockAdjustment)
    {
        return view('stock_adjustments.show', compact('stockAdjustment'));
    }

    // Show edit form
    public function edit(StockAdjustment $stockAdjustment)
    {
        $products = Product::with('stock')->get();
        return view('stock_adjustments.edit', compact('stockAdjustment', 'products'));
    }

    // Update adjustment
    public function update(Request $request, StockAdjustment $stockAdjustment)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'actual_quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'date' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        $product = Product::findOrFail($request->product_id);
        $systemQty = $product->stock->quantity ?? 0;
        $adjustedQty = $request->actual_quantity - $systemQty;

        $stockAdjustment->update([
            'product_id' => $product->id,
            'system_quantity' => $systemQty,
            'actual_quantity' => $request->actual_quantity,
            'adjusted_quantity' => $adjustedQty,
            'reason' => $request->reason,
            'date' => $request->date,
            'remarks' => $request->remarks,
        ]);

        // Update stock table
        $stock = Stock::firstOrCreate(
            ['product_id' => $product->id],
            ['quantity' => 0, 'current_stock' => 0]
        );
        $stock->quantity = $request->actual_quantity;
        $stock->current_stock = $request->actual_quantity;
        $stock->save();

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment updated successfully.');
    }

    // Delete adjustment
    public function destroy(StockAdjustment $stockAdjustment)
    {
        $productId = $stockAdjustment->product_id;
        
        // Delete the adjustment
        $stockAdjustment->delete();
        
        // Recalculate and update stock from remaining adjustments
        $this->recalculateStock($productId);

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment deleted successfully.');
    }

    // Recalculate stock from adjustments
    private function recalculateStock($productId)
    {
        $latestAdjustment = StockAdjustment::where('product_id', $productId)
            ->latest('date')
            ->first();

        $stock = Stock::firstOrCreate(
            ['product_id' => $productId],
            ['quantity' => 0, 'current_stock' => 0]
        );

        if ($latestAdjustment) {
            $stock->quantity = $latestAdjustment->actual_quantity;
            $stock->current_stock = $latestAdjustment->actual_quantity;
        } else {
            $stock->quantity = 0;
            $stock->current_stock = 0;
        }
        $stock->save();
    }
}