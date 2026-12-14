<?php

namespace App\Http\Controllers;

use App\Models\StockOut;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StockOutController extends Controller
{
    public function index()
    {
        $stockOuts = StockOut::with(['product', 'user'])->latest()->paginate(1);

        // Overall statistics (not filtered by pagination)
        $totalRecords = StockOut::count();
        $totalQuantity = StockOut::sum('quantity');
        $uniqueProducts = StockOut::distinct('product_id')->count('product_id');
        $avgQuantity = $totalRecords > 0 ? $totalQuantity / $totalRecords : 0;

        return view('stock_outs.index', compact('stockOuts', 'totalRecords', 'totalQuantity', 'uniqueProducts', 'avgQuantity'));
    }

    public function create()
    {
        // ✅ Eager-load stock so the scan/dropdown can display current stock
        $products = Product::with('stock')->where('status', true)->get();

        return view('stock_outs.create', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|numeric|min:0.01',
            'date'       => 'required|date',
            'reason'     => 'required|string|max:255',
        ]);

        // Create Stock Out record
        $stockOut = StockOut::create([
            'product_id' => $request->product_id,
            'quantity'   => $request->quantity,
            'date'       => $request->date,
            'reason'     => $request->reason,
        ]);

        // Reduce product stock safely
        $stock = Stock::firstOrCreate(
            ['product_id' => $request->product_id],
            ['quantity' => 0, 'stock_type' => 'in', 'cost_per_unit' => 0]
        );

        $stock->quantity -= $request->quantity;
        $stock->save();

        return redirect()->route('stock_outs.index')->with('success', 'Stock out recorded successfully.');
    }

    public function edit(StockOut $stockOut)
    {
        // ✅ Eager-load stock so the scan/dropdown can display current stock
        $products = Product::with('stock')->where('status', true)->get();

        return view('stock_outs.edit', compact('stockOut', 'products'));
    }

    public function update(Request $request, StockOut $stockOut)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity'   => 'required|numeric|min:0.01',
            'date'       => 'required|date',
            'reason'     => 'required|string|max:255',
        ]);

        // Adjust stock: revert old quantity first
        $oldStock = Stock::firstOrCreate(
            ['product_id' => $stockOut->product_id],
            ['quantity' => 0, 'stock_type' => 'in', 'cost_per_unit' => 0]
        );
        $oldStock->quantity += $stockOut->quantity;
        $oldStock->save();

        // Update stock out
        $stockOut->update([
            'product_id' => $request->product_id,
            'quantity'   => $request->quantity,
            'date'       => $request->date,
            'reason'     => $request->reason,
        ]);

        // Reduce new stock quantity
        $newStock = Stock::firstOrCreate(
            ['product_id' => $request->product_id],
            ['quantity' => 0, 'stock_type' => 'in', 'cost_per_unit' => 0]
        );
        $newStock->quantity -= $request->quantity;
        $newStock->save();

        return redirect()->route('stock_outs.index')->with('success', 'Stock out updated successfully.');
    }

    public function show(StockOut $stockOut)
    {
        $stockOut->load(['product', 'user']);
        return view('stock_outs.show', compact('stockOut'));
    }

    public function destroy(StockOut $stockOut)
    {
        // Restore stock quantity
        $stock = Stock::firstOrCreate(
            ['product_id' => $stockOut->product_id],
            ['quantity' => 0, 'stock_type' => 'in', 'cost_per_unit' => 0]
        );
        $stock->quantity += $stockOut->quantity;
        $stock->save();

        $stockOut->delete();

        return redirect()->route('stock_outs.index')->with('success', 'Stock out deleted successfully.');
    }

    /**
     * ✅ NEW: Barcode scan lookup for Stock Out forms.
     *
     * Called by the scan field on create/edit forms via:
     *   GET /stock-outs/lookup?barcode=XXX
     *
     * Returns:
     *   - status=found      → full product + current stock
     *   - status=not_found  → no match (frontend shows "create/assign" modal)
     *   - status=partial    → similar products (frontend shows candidates)
     *   - status=duplicate  → multiple products share this barcode (409)
     *   - status=inactive   → product exists but inactive (frontend warns)
     *   - status=empty      → empty barcode (400)
     */
    public function lookupByBarcode(Request $request)
    {
        $barcode = trim((string) $request->query('barcode', ''));

        if ($barcode === '') {
            return response()->json([
                'status'  => 'empty',
                'message' => 'No barcode provided.',
            ], 400);
        }

        // Exact match (case-insensitive, trim-safe)
        $matches = Product::with('stock')
            ->whereNotNull('barcode')
            ->whereRaw('LOWER(TRIM(barcode)) = ?', [strtolower($barcode)])
            ->get();

        // No exact match → try partial/SKU fallback
        if ($matches->isEmpty()) {
            $partial = collect();

            if (!$request->boolean('strict')) {
                $partial = Product::with('stock')
                    ->where('sku', $barcode)
                    ->orWhere('barcode', 'like', '%' . $barcode . '%')
                    ->limit(5)
                    ->get();
            }

            if ($partial->isNotEmpty()) {
                return response()->json([
                    'status'     => 'partial',
                    'message'    => 'Exact barcode not found, but similar products exist.',
                    'candidates' => $partial->map(fn($p) => $this->formatProductForScan($p))->values(),
                    'scanned'    => $barcode,
                ]);
            }

            return response()->json([
                'status'  => 'not_found',
                'message' => "No product found with barcode \"{$barcode}\".",
                'scanned' => $barcode,
            ]);
        }

        // Duplicate barcodes
        if ($matches->count() > 1) {
            Log::warning('Duplicate barcode detected during stock-out scan', [
                'barcode' => $barcode,
                'count'   => $matches->count(),
                'ids'     => $matches->pluck('id')->toArray(),
            ]);

            return response()->json([
                'status'     => 'duplicate',
                'message'    => "Barcode \"{$barcode}\" is assigned to {$matches->count()} products. Please fix product data before scanning.",
                'scanned'    => $barcode,
                'candidates' => $matches->map(fn($p) => $this->formatProductForScan($p))->values(),
            ], 409);
        }

        // Single match
        $product = $matches->first();

        // Inactive product
        if ((int) $product->status === 0) {
            return response()->json([
                'status'  => 'inactive',
                'message' => "Product \"{$product->name}\" is inactive.",
                'product' => $this->formatProductForScan($product),
                'scanned' => $barcode,
            ]);
        }

        return response()->json([
            'status'  => 'found',
            'message' => 'Product found.',
            'product' => $this->formatProductForScan($product),
            'scanned' => $barcode,
        ]);
    }

    /**
     * ✅ Format a product consistently for scan responses.
     */
    private function formatProductForScan(Product $product): array
    {
        return [
            'id'             => $product->id,
            'name'           => $product->name,
            'sku'            => $product->sku,
            'barcode'        => $product->barcode,
            'cost_price'     => (float) $product->cost_price,
            'selling_price'  => (float) $product->selling_price,
            'profit_margin'  => (float) $product->profit_margin,
            'price'          => (float) $product->price,
            'expiry_date'    => $product->expiry_date ? $product->expiry_date->format('Y-m-d') : null,
            'current_stock'  => (float) ($product->stock->current_stock ?? ($product->stock->quantity ?? 0)),
            'min_stock'      => (float) ($product->min_stock ?? 10),
            'status'         => (int) $product->status,
        ];
    }
}