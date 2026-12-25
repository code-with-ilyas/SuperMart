<?php

namespace App\Http\Controllers;

use App\Models\StockAdjustment;
use App\Models\Product;
use App\Models\Stock;
use App\Services\StockBatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentController extends Controller
{
    // List all adjustments
    public function index(Request $request)
    {
        $adjustments = StockAdjustment::with('product')
            ->when($request->filled('search'), fn ($q) => $q->whereHas('product', fn ($p) => $p
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('sku', 'like', '%'.$request->search.'%')
                ->orWhere('barcode', 'like', '%'.$request->search.'%')))
            ->latest()->paginate(100)->withQueryString();
        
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
        $data = $request->validate([
            'product_id' => 'required|integer',
            'actual_quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'date' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        $product = Product::find($data['product_id']);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Selected product is invalid.']);
        }

        DB::transaction(function () use ($data, $product) {
            $stock = $this->lockedStock($product->id);
            $systemQty = (float) $stock->current_stock;
            $actualQty = (float) $data['actual_quantity'];
            $adjustedQty = $actualQty - $systemQty;

            StockAdjustment::create([
                'product_id' => $product->id,
                'system_quantity' => $systemQty,
                'actual_quantity' => $actualQty,
                'adjusted_quantity' => $adjustedQty,
                'reason' => $data['reason'],
                'date' => $data['date'],
                'user_id' => auth()->id(),
            ]);

            $this->applyStockDelta($stock, $adjustedQty);
        });

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment recorded successfully.');
    }

    // Show single adjustment
    public function show(StockAdjustment $stockAdjustment)
    {
        $stockAdjustment->load(['product.stock', 'user']);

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
        $data = $request->validate([
            'product_id' => 'required|integer',
            'actual_quantity' => 'required|numeric|min:0',
            'reason' => 'required|string|max:255',
            'date' => 'required|date',
            'remarks' => 'nullable|string',
        ]);

        $product = Product::find($data['product_id']);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Selected product is invalid.']);
        }

        DB::transaction(function () use ($data, $product, $stockAdjustment) {
            $actualQty = (float) $data['actual_quantity'];

            if ((int) $stockAdjustment->product_id !== (int) $product->id) {
                // Move the adjustment: reverse its delta on the old product,
                // then apply it fresh on the new product.
                $oldStock = $this->lockedStock((int) $stockAdjustment->product_id);
                $this->applyStockDelta($oldStock, -(float) $stockAdjustment->adjusted_quantity);

                $stock = $this->lockedStock($product->id);
                $systemQty = (float) $stock->current_stock;
                $adjustedQty = $actualQty - $systemQty;
                $this->applyStockDelta($stock, $adjustedQty);
            } else {
                // Same product: only the change in counted quantity moves
                // stock, so sales/purchases after the adjustment survive.
                $stock = $this->lockedStock($product->id);
                $deltaChange = $actualQty - (float) $stockAdjustment->actual_quantity;
                $this->applyStockDelta($stock, $deltaChange);
                $systemQty = (float) $stockAdjustment->system_quantity;
                $adjustedQty = $actualQty - $systemQty;
            }

            $stockAdjustment->update([
                'product_id' => $product->id,
                'system_quantity' => $systemQty,
                'actual_quantity' => $actualQty,
                'adjusted_quantity' => $adjustedQty,
                'reason' => $data['reason'],
                'date' => $data['date'],
                'user_id' => auth()->id(),
            ]);
        });

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment updated successfully.');
    }

    // Delete adjustment
    public function destroy(StockAdjustment $stockAdjustment)
    {
        try {
            DB::transaction(function () use ($stockAdjustment) {
                // Deleting an adjustment reverses only its own delta; it must
                // never reset the product's stock to zero or to another
                // adjustment's counted quantity.
                $stock = $this->lockedStock((int) $stockAdjustment->product_id);
                $this->applyStockDelta($stock, -(float) $stockAdjustment->adjusted_quantity);
                $stockAdjustment->delete();
            });
        } catch (ValidationException $e) {
            return redirect()->route('stock_adjustments.index')->withErrors($e->errors());
        }

        return redirect()->route('stock_adjustments.index')
            ->with('success', 'Stock adjustment deleted successfully.');
    }

    private function lockedStock(int $productId): Stock
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();

        if (! $stock) {
            $stock = Stock::create([
                'product_id' => $productId,
                'quantity' => 0,
                'current_stock' => 0,
                'stock_type' => 'in',
                'cost_per_unit' => 0,
            ]);
        }

        return $stock;
    }

    private function applyStockDelta(Stock $stock, float $delta): void
    {
        $newStock = (float) $stock->current_stock + $delta;
        if ($newStock < -0.0001) {
            throw ValidationException::withMessages([
                'actual_quantity' => 'This adjustment cannot be changed because the adjusted stock has already been sold or used.',
            ]);
        }

        $stock->current_stock = max(0, $newStock);
        $stock->quantity = $stock->current_stock;
        $stock->save();

        $batches = app(StockBatchService::class);
        if ($delta > 0) {
            $batches->restoreToBatch((int) $stock->product_id, $delta);
        } elseif ($delta < 0) {
            $batches->deductForStockOut((int) $stock->product_id, abs($delta));
        }
    }
}
