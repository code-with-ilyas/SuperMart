<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Product;
use App\Models\StockBatch;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockController extends Controller
{
    public function index()
    {
        $stocks = Stock::with('product')
            ->latest()
            ->paginate(2);

        return view('stocks.index', compact('stocks'));
    }

    public function create(Request $request)
    {
        // ✅ Eager-load stock so the searchable dropdown can show current stock
        $products = Product::with('stock')->get();
        $selectedProductId = $request->query('product_id');

        return view('stocks.create', compact('products', 'selectedProductId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.01',
            'stock_type' => 'required|in:in,out',
            'cost_per_unit' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'min_stock_level' => 'nullable|integer|min:0',
            'location' => 'nullable|string|max:255',
            'batch_number' => 'nullable|string|max:255',
            'reference_id' => 'nullable|integer',
            'remarks' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $data = $request->all();
            $data['min_stock_level'] = $data['min_stock_level'] ?? 10;
            $data['location'] = $data['location'] ?? 'Main Store';

            $existingStock = Stock::where('product_id', $data['product_id'])->first();

            if ($existingStock) {
                if ($data['stock_type'] == 'in') {
                    $existingStock->current_stock += $data['quantity'];
                } else {
                    $existingStock->current_stock = max(0, $existingStock->current_stock - $data['quantity']);
                }

                $existingStock->cost_per_unit = $data['cost_per_unit'];
                $existingStock->min_stock_level = $data['min_stock_level'];
                $existingStock->location = $data['location'];
                $existingStock->batch_number = $data['batch_number'] ?? $existingStock->batch_number;
                $existingStock->expiry_date = $data['expiry_date'] ?? $existingStock->expiry_date;
                $existingStock->remarks = $data['remarks'] ?? $existingStock->remarks;
                $existingStock->save();

                Log::info('Stock Updated:', [
                    'product_id' => $data['product_id'],
                    'new_stock' => $existingStock->current_stock
                ]);

                $stock = $existingStock;
            } else {
                $data['current_stock'] = $data['stock_type'] == 'in' ? $data['quantity'] : -$data['quantity'];
                $stock = Stock::create($data);

                Log::info('Stock Created:', [
                    'product_id' => $data['product_id'],
                    'stock' => $stock->current_stock
                ]);
            }

            // ✅ SHORT EXPIRY: create a stock batch when stock_type is 'in'
            if (($data['stock_type'] ?? 'in') === 'in') {
                StockBatch::create([
                    'product_id'         => $data['product_id'],
                    'stock_id'           => $stock->id,
                    'batch_number'       => $data['batch_number'] ?? 'BATCH-' . now()->format('YmdHis'),
                    'expiry_date'        => $data['expiry_date'] ?? null,
                    'quantity'           => $data['quantity'],
                    'remaining_quantity' => $data['quantity'],
                    'cost_per_unit'      => $data['cost_per_unit'],
                    'location'           => $data['location'] ?? 'Main Store',
                    'supplier_reference' => $data['reference_id'] ?? null,
                    'remarks'            => $data['remarks'] ?? null,
                    'status'             => 'active',
                ]);

                Log::info('Stock Batch Created:', [
                    'product_id' => $data['product_id'],
                    'quantity'   => $data['quantity'],
                    'expiry'     => $data['expiry_date'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('stocks.index')
                ->with('success', 'Stock ' . ($existingStock ? 'updated' : 'added') . ' successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock Error:', ['message' => $e->getMessage()]);

            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit(Stock $stock)
    {
        // ✅ Eager-load stock for the searchable dropdown
        $products = Product::with('stock')->get();

        return view('stocks.edit', compact('stock', 'products'));
    }

    public function update(Request $request, Stock $stock)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.01',
            'stock_type' => 'required|in:in,out',
            'cost_per_unit' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'min_stock_level' => 'nullable|integer|min:0',
            'location' => 'nullable|string|max:255',
            'batch_number' => 'nullable|string|max:255',
            'reference_id' => 'nullable|integer',
            'remarks' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $stock->update($request->all());

            $this->updateProductCurrentStock($stock->product_id);

            $batch = StockBatch::where('stock_id', $stock->id)->first();

            if ($request->stock_type === 'in') {
                if ($batch) {
                    $batch->expiry_date        = $request->expiry_date;
                    $batch->batch_number       = $request->batch_number ?? $batch->batch_number;
                    $batch->cost_per_unit      = $request->cost_per_unit;
                    $batch->location           = $request->location ?? $batch->location;
                    $batch->supplier_reference = $request->reference_id ?? $batch->supplier_reference;
                    $batch->remarks            = $request->remarks ?? $batch->remarks;
                    $batch->quantity           = $request->quantity;
                    $batch->remaining_quantity = $request->quantity;

                    if ($request->expiry_date && Carbon::parse($request->expiry_date)->isPast()) {
                        $batch->status = 'expired';
                    } else {
                        $batch->status = 'active';
                    }

                    $batch->save();
                } else {
                    StockBatch::create([
                        'product_id'         => $request->product_id,
                        'stock_id'           => $stock->id,
                        'batch_number'       => $request->batch_number ?? 'BATCH-' . now()->format('YmdHis'),
                        'expiry_date'        => $request->expiry_date,
                        'quantity'           => $request->quantity,
                        'remaining_quantity' => $request->quantity,
                        'cost_per_unit'      => $request->cost_per_unit,
                        'location'           => $request->location ?? 'Main Store',
                        'supplier_reference' => $request->reference_id ?? null,
                        'remarks'            => $request->remarks ?? null,
                        'status'             => $request->expiry_date && Carbon::parse($request->expiry_date)->isPast()
                            ? 'expired'
                            : 'active',
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('stocks.index')
                ->with('success', 'Stock updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock Update Error:', ['message' => $e->getMessage()]);

            return redirect()->back()
                ->with('error', 'Error: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(Stock $stock)
    {
        $productId = $stock->product_id;

        StockBatch::where('stock_id', $stock->id)->delete();

        $stock->delete();

        $this->updateProductCurrentStock($productId);

        return redirect()->route('stocks.index')
            ->with('success', 'Stock deleted successfully');
    }

    private function updateProductCurrentStock($productId)
    {
        $stockIn = Stock::where('product_id', $productId)
            ->where('stock_type', 'in')
            ->sum('quantity');

        $stockOut = Stock::where('product_id', $productId)
            ->where('stock_type', 'out')
            ->sum('quantity');

        $currentStock = $stockIn - $stockOut;

        Stock::where('product_id', $productId)
            ->update(['current_stock' => $currentStock]);
    }

    private function updateCurrentStock()
    {
        $productIds = Stock::distinct()->pluck('product_id');

        foreach ($productIds as $productId) {
            $this->updateProductCurrentStock($productId);
        }
    }

    public function createStockOut($productId, $quantity, $price, $orderId, $remarks = null)
    {
        $stock = Stock::create([
            'product_id' => $productId,
            'quantity' => $quantity,
            'stock_type' => 'out',
            'cost_per_unit' => $price,
            'reference_id' => $orderId,
            'order_id' => $orderId,
            'remarks' => $remarks ?? 'Sale from POS - Order #' . $orderId,
            'location' => 'Main Store',
            'batch_number' => 'SALE-' . $orderId,
            'current_stock' => 0,
        ]);

        $this->updateProductCurrentStock($productId);

        return $stock;
    }

    /**
     * ✅ NEW: Barcode scan lookup for Stock forms.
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

        $matches = Product::with('stock')
            ->whereNotNull('barcode')
            ->whereRaw('LOWER(TRIM(barcode)) = ?', [strtolower($barcode)])
            ->get();

        if ($matches->isEmpty()) {
            return response()->json([
                'status'  => 'not_found',
                'message' => "No product found with barcode \"{$barcode}\".",
                'scanned' => $barcode,
            ]);
        }

        if ($matches->count() > 1) {
            return response()->json([
                'status'     => 'duplicate',
                'message'    => "Barcode \"{$barcode}\" is assigned to {$matches->count()} products.",
                'scanned'    => $barcode,
                'candidates' => $matches->map(fn($p) => $this->formatProductForScan($p))->values(),
            ], 409);
        }

        $product = $matches->first();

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

    private function formatProductForScan(Product $product): array
    {
        return [
            'id'             => $product->id,
            'name'           => $product->name,
            'sku'            => $product->sku,
            'barcode'        => $product->barcode,
            'cost_price'     => (float) $product->cost_price,
            'selling_price'  => (float) $product->selling_price,
            'price'          => (float) $product->price,
            'expiry_date'    => $product->expiry_date ? $product->expiry_date->format('Y-m-d') : null,
            'current_stock'  => (float) ($product->stock->current_stock ?? ($product->stock->quantity ?? 0)),
            'min_stock'      => (float) ($product->min_stock ?? 10),
            'status'         => (int) $product->status,
        ];
    }
}