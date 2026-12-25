<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Product;
use App\Models\StockBatch;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\StockBatchService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $stocks = Stock::with('product')
            ->when($request->filled('search'), fn ($q) => $q->whereHas('product', fn ($p) => $p
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('sku', 'like', '%'.$request->search.'%')
                ->orWhere('barcode', 'like', '%'.$request->search.'%')))
            ->latest()
            ->paginate(100)->withQueryString();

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
        $data = $request->validate([
            'product_id' => 'required|integer',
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

        $product = Product::find($data['product_id']);
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Selected product is invalid.']);
        }

        try {
            $existed = DB::transaction(function () use ($data, $product) {
                $stock = Stock::where('product_id', $product->id)->lockForUpdate()->first();
                $existed = $stock !== null;
                $quantity = (float) $data['quantity'];

                if (! $stock) {
                    if ($data['stock_type'] === 'out') {
                        throw ValidationException::withMessages(['quantity' => 'Insufficient stock for this stock-out. Available: 0']);
                    }
                    $stock = Stock::create([
                        'product_id' => $product->id,
                        'quantity' => 0,
                        'current_stock' => 0,
                        'stock_type' => 'in',
                        'cost_per_unit' => $data['cost_per_unit'],
                    ]);
                }

                if ($data['stock_type'] === 'out' && (float) $stock->current_stock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Insufficient stock for this stock-out. Available: ' . number_format((float) $stock->current_stock, 2),
                    ]);
                }

                $stock->current_stock = $data['stock_type'] === 'in'
                    ? (float) $stock->current_stock + $quantity
                    : (float) $stock->current_stock - $quantity;
                $stock->quantity = $stock->current_stock;
                $stock->stock_type = $data['stock_type'];
                $stock->cost_per_unit = $data['cost_per_unit'];
                // Mirror of products.min_stock — the single low-stock rule lives on the product.
                $stock->min_stock_level = (float) ($product->min_stock ?? 0);
                $stock->location = $data['location'] ?? $stock->location ?? 'Main Store';
                $stock->batch_number = $data['batch_number'] ?? $stock->batch_number;
                $stock->expiry_date = $data['expiry_date'] ?? $stock->expiry_date;
                $stock->reference_id = $data['reference_id'] ?? $stock->reference_id;
                $stock->remarks = $data['remarks'] ?? $stock->remarks;
                $stock->save();

                if ($data['stock_type'] === 'in') {
                    StockBatch::create([
                        'product_id'         => $product->id,
                        'stock_id'           => $stock->id,
                        'batch_number'       => $data['batch_number'] ?? 'BATCH-' . now()->format('YmdHis'),
                        'expiry_date'        => $data['expiry_date'] ?? null,
                        'quantity'           => $quantity,
                        'remaining_quantity' => $quantity,
                        'cost_per_unit'      => $data['cost_per_unit'],
                        'location'           => $data['location'] ?? 'Main Store',
                        'supplier_reference' => $data['reference_id'] ?? null,
                        'remarks'            => $data['remarks'] ?? null,
                        'status'             => ! empty($data['expiry_date']) && Carbon::parse($data['expiry_date'])->isPast() ? 'expired' : 'active',
                    ]);
                } else {
                    app(StockBatchService::class)->deductForStockOut($product->id, $quantity);
                }

                return $existed;
            });

            return redirect()->route('stocks.index')
                ->with('success', 'Stock ' . ($existed ? 'updated' : 'added') . ' successfully');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Stock Error:', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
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
        $data = $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|numeric|min:0',
            'stock_type' => 'required|in:in,out',
            'cost_per_unit' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'min_stock_level' => 'nullable|integer|min:0',
            'location' => 'nullable|string|max:255',
            'batch_number' => 'nullable|string|max:255',
            'reference_id' => 'nullable|integer',
            'remarks' => 'nullable|string',
        ]);

        if ((int) $data['product_id'] !== (int) $stock->product_id) {
            throw ValidationException::withMessages([
                'product_id' => 'The product of a stock record cannot be changed. Create a stock adjustment for the correct product instead.',
            ]);
        }

        try {
            DB::transaction(function () use ($data, $stock) {
                $stock = Stock::where('id', $stock->id)->lockForUpdate()->firstOrFail();

                // The edit quantity is the corrected on-hand quantity. Move
                // current_stock (and batches) by the delta only; never
                // recompute from legacy in/out sums or overwrite a batch
                // that has already been partly sold.
                $target = (float) $data['quantity'];
                $delta = $target - (float) $stock->current_stock;

                $stock->current_stock = $target;
                $stock->quantity = $target;
                $stock->stock_type = $data['stock_type'];
                $stock->cost_per_unit = $data['cost_per_unit'];
                // Mirror of products.min_stock — the single low-stock rule lives on the product.
                $stock->min_stock_level = (float) ($stock->product->min_stock ?? 0);
                $stock->location = $data['location'] ?? $stock->location ?? 'Main Store';
                $stock->batch_number = $data['batch_number'] ?? $stock->batch_number;
                $stock->expiry_date = $data['expiry_date'] ?? null;
                $stock->reference_id = $data['reference_id'] ?? $stock->reference_id;
                $stock->remarks = $data['remarks'] ?? $stock->remarks;
                $stock->save();

                $batch = StockBatch::where('stock_id', $stock->id)->orderBy('id')->lockForUpdate()->first();
                if ($batch) {
                    $batch->expiry_date = $data['expiry_date'] ?? null;
                    $batch->batch_number = $data['batch_number'] ?? $batch->batch_number;
                    $batch->cost_per_unit = $data['cost_per_unit'];
                    $batch->location = $data['location'] ?? $batch->location;
                    $batch->supplier_reference = $data['reference_id'] ?? $batch->supplier_reference;
                    $batch->remarks = $data['remarks'] ?? $batch->remarks;
                    if (abs($delta) > 0.0001) {
                        $batch->remaining_quantity = max(0, (float) $batch->remaining_quantity + $delta);
                        if ($delta > 0) {
                            $batch->quantity = (float) $batch->quantity + $delta;
                        }
                    }
                    $batch->status = $batch->remaining_quantity <= 0
                        ? 'depleted'
                        : (! empty($data['expiry_date']) && Carbon::parse($data['expiry_date'])->isPast() ? 'expired' : 'active');
                    $batch->save();
                } elseif ($target > 0) {
                    StockBatch::create([
                        'product_id'         => $stock->product_id,
                        'stock_id'           => $stock->id,
                        'batch_number'       => $data['batch_number'] ?? 'BATCH-' . now()->format('YmdHis'),
                        'expiry_date'        => $data['expiry_date'] ?? null,
                        'quantity'           => $target,
                        'remaining_quantity' => $target,
                        'cost_per_unit'      => $data['cost_per_unit'],
                        'location'           => $data['location'] ?? 'Main Store',
                        'supplier_reference' => $data['reference_id'] ?? null,
                        'remarks'            => $data['remarks'] ?? null,
                        'status'             => ! empty($data['expiry_date']) && Carbon::parse($data['expiry_date'])->isPast() ? 'expired' : 'active',
                    ]);
                }
            });

            return redirect()->route('stocks.index')->with('success', 'Stock updated successfully');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('Stock Update Error:', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Stock $stock)
    {
        $consumed = StockBatch::where('product_id', $stock->product_id)
            ->whereColumn('remaining_quantity', '<', 'quantity')
            ->exists();

        if ($consumed || (float) $stock->current_stock > 0) {
            return redirect()->route('stocks.index')
                ->with('error', 'This stock record has on-hand or sold batch history and cannot be deleted. Use a stock adjustment instead.');
        }

        DB::transaction(function () use ($stock) {
            StockBatch::where('stock_id', $stock->id)->delete();
            $stock->delete();
        });

        return redirect()->route('stocks.index')->with('success', 'Stock deleted successfully');
    }

    public function createStockOut($productId, $quantity, $price, $orderId, $remarks = null)
    {
        return DB::transaction(function () use ($productId, $quantity, $orderId) {
            $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();
            if (! $stock || (float) $stock->current_stock < (float) $quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient stock for this stock-out.']);
            }

            $stock->current_stock = (float) $stock->current_stock - (float) $quantity;
            $stock->quantity = $stock->current_stock;
            $stock->save();

            app(StockBatchService::class)->deductForStockOut((int) $productId, (float) $quantity);

            return $stock;
        });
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