<?php

namespace App\Http\Controllers;

use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\StockBatchService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = SaleReturn::with(['product']);

        // ============================================================
        // ✅ SEARCH BY ID OR PRODUCT NAME
        // ============================================================
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        // ============================================================
        // ✅ CUSTOM DATE RANGE FILTER
        // ============================================================
        if ($request->has('from_date') && !empty($request->from_date)) {
            $query->whereDate('return_date', '>=', $request->from_date);
        }
        if ($request->has('to_date') && !empty($request->to_date)) {
            $query->whereDate('return_date', '<=', $request->to_date);
        }

        // ============================================================
        // ✅ MONTH WISE FILTER
        // ============================================================
        if ($request->has('month') && !empty($request->month)) {
            $month = $request->month;
            $year = $request->has('year') ? $request->year : date('Y');
            $query->whereMonth('return_date', $month)
                ->whereYear('return_date', $year);
        }

        // ============================================================
        // ✅ STATUS FILTER
        // ============================================================
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // ✅ Get results with pagination
        $perPage = $request->get('per_page', 4);
        $returns = $query->latest()->paginate($perPage);

        // ✅ Statistics
        $totalReturns = SaleReturn::count();
        $totalRefund = SaleReturn::sum('total_amount');

        // ✅ Get current month and year for dropdowns
        $currentMonth = $request->month ?? date('m');
        $currentYear = $request->year ?? date('Y');

        // ✅ Available months
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];

        // ✅ Available years (last 5 years)
        $years = range(date('Y'), date('Y') - 5);

        return view('sale-returns.index', compact(
            'returns',
            'totalReturns',
            'totalRefund',
            'months',
            'years',
            'currentMonth',
            'currentYear',
            'perPage'
        ));
    }

    public function create()
    {
        $products = Product::with('stock')->orderBy('name')->get();
        return view('sale-returns.create', compact('products'));
    }

    // ✅ SEARCH PRODUCTS (exactly like POS)
    public function searchProducts(Request $request)
    {
        $q = $request->query('query');

        // If no query or less than 2 characters, return empty
        if (!$q || strlen($q) < 2) {
            return response()->json([]);
        }

        try {
            $products = Product::with('stock')
                ->where(function ($query) use ($q) {
                    $query->where('barcode', 'LIKE', "%{$q}%")
                        ->orWhere('sku', 'LIKE', "%{$q}%")
                        ->orWhere('name', 'LIKE', "%{$q}%");
                })
                ->limit(10)
                ->get();

            if ($products->isEmpty()) {
                return response()->json([]);
            }

            return response()->json($products->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'price' => $p->price,
                    'barcode' => $p->barcode,
                    'image' => $p->image ? asset('storage/' . $p->image) : null,
                    'current_stock' => $p->stock->current_stock ?? 0,
                ];
            }));
        } catch (\Exception $e) {
            Log::error('Search Products Error:', ['message' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ✅ PROCESS RETURN
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|json',
            'reason' => 'nullable|string',
        ]);

        try {
            $items = json_decode($request->items, true);
            if (! is_array($items) || $items === []) {
                throw ValidationException::withMessages(['items' => 'No return items supplied.']);
            }

            $reason = $request->reason ?? 'Customer return';
            $totalReturnAmount = 0.0;

            DB::transaction(function () use ($items, $reason, &$totalReturnAmount) {
                // Aggregate duplicate product lines, resolve products
                // server-side, and cap returns at the quantity actually sold.
                $byProduct = [];
                foreach ($items as $item) {
                    $productId = (int) ($item['id'] ?? 0);
                    $quantity = $item['qty'] ?? null;
                    if ($productId <= 0 || ! is_numeric($quantity) || (float) $quantity <= 0) {
                        throw ValidationException::withMessages(['items' => 'Each return item needs a valid product and quantity.']);
                    }
                    $byProduct[$productId] = ($byProduct[$productId] ?? 0) + (float) $quantity;
                }

                foreach ($byProduct as $productId => $quantity) {
                    $product = Product::find($productId);
                    if (! $product) {
                        throw ValidationException::withMessages(['items' => 'One of the return products is invalid.']);
                    }

                    $soldQty = (float) OrderItem::where('product_id', $product->id)
                        ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
                        ->sum('quantity');
                    $alreadyReturned = (float) SaleReturn::where('product_id', $product->id)
                        ->where('status', 'completed')
                        ->sum('quantity');

                    if ($alreadyReturned + $quantity > $soldQty) {
                        throw ValidationException::withMessages([
                            'items' => "Return quantity for {$product->name} exceeds sold quantity. Sold: {$soldQty}, already returned: {$alreadyReturned}.",
                        ]);
                    }

                    $price = (float) $product->price;
                    $total = $quantity * $price;
                    $totalReturnAmount += $total;

                    $return = SaleReturn::create([
                        'order_id' => null,
                        'customer_id' => null,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                        'price' => $price,
                        'total_amount' => $total,
                        'reason' => $reason,
                        'return_date' => now(),
                        'status' => 'completed'
                    ]);

                    // Record the cost of the stock restored to batches so
                    // profit reports stop counting returned goods in COGS.
                    $restoredUnitCost = $this->addStockBack($product->id, $quantity);

                    if (\Illuminate\Support\Facades\Schema::hasColumn('sale_returns', 'cost_total')) {
                        $return->update([
                            'unit_cost'  => round($restoredUnitCost, 2),
                            'cost_total' => round($restoredUnitCost * $quantity, 2),
                        ]);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Return processed successfully!',
                'total_return' => $totalReturnAmount
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Invalid return.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Sale Return Error:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ✅ ADD STOCK BACK — returns the unit cost of the batch restored into
    private function addStockBack($productId, $quantity): float
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();

        if ($stock) {
            $stock->current_stock = (float) $stock->current_stock + (float) $quantity;
            $stock->quantity = (float) $stock->quantity + (float) $quantity;
            $stock->save();
        } else {
            Stock::create([
                'product_id' => $productId,
                'current_stock' => $quantity,
                'min_stock_level' => 10,
                'location' => 'Main Store',
                'stock_type' => 'in',
                'quantity' => $quantity,
                'cost_per_unit' => 0,
            ]);
        }

        // Returned units must be sellable again: restore batch quantity too.
        return app(StockBatchService::class)->restoreToBatchDetailed((int) $productId, (float) $quantity);
    }

    private function removeStockBack($productId, $quantity): void
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();
        if (! $stock || (float) $stock->current_stock < (float) $quantity) {
            throw ValidationException::withMessages(['status' => 'Cannot reject this return because the returned stock has already been sold.']);
        }

        $stock->current_stock = (float) $stock->current_stock - (float) $quantity;
        $stock->quantity = (float) $stock->quantity - (float) $quantity;
        $stock->save();

        app(StockBatchService::class)->deductForStockOut((int) $productId, (float) $quantity);
    }

    public function show($id)
    {
        $return = SaleReturn::with(['product'])->findOrFail($id);
        return view('sale-returns.show', compact('return'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,completed,rejected'
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $return = SaleReturn::lockForUpdate()->findOrFail($id);
                $oldStatus = $return->status;
                $newStatus = $request->status;

                if ($oldStatus === $newStatus) {
                    return;
                }

                // Stock is present for every status except rejected, so
                // transitions across the rejected boundary move stock both ways.
                if ($newStatus === 'rejected' && $oldStatus !== 'rejected') {
                    $this->removeStockBack($return->product_id, (float) $return->quantity);
                } elseif ($oldStatus === 'rejected' && $newStatus !== 'rejected') {
                    $restoredUnitCost = $this->addStockBack($return->product_id, (float) $return->quantity);

                    if (\Illuminate\Support\Facades\Schema::hasColumn('sale_returns', 'cost_total')) {
                        $return->unit_cost = round($restoredUnitCost, 2);
                        $return->cost_total = round($restoredUnitCost * (float) $return->quantity, 2);
                    }
                }

                $return->update(['status' => $newStatus]);
            });
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors());
        }

        return redirect()->back()
            ->with('success', 'Return status updated successfully!');
    }

    // ✅ Get Return Stats for Dashboard
    public function getReturnStats()
    {
        $totalReturnAmount = SaleReturn::where('status', 'completed')->sum('total_amount');
        $totalReturnCount = SaleReturn::where('status', 'completed')->count();

        return response()->json([
            'total_return_amount' => $totalReturnAmount ?? 0,
            'total_return_count' => $totalReturnCount ?? 0
        ]);
    }

    // ✅ PRINT - Loads print view with auto-print
    public function print($id)
    {
        $return = SaleReturn::with(['product'])->findOrFail($id);
        return view('sale-returns.print', compact('return'));
    }
}