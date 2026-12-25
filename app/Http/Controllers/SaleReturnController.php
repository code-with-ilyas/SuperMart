<?php

namespace App\Http\Controllers;

use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\SaleReturnBaqayaService;
use App\Services\StockBatchService;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = SaleReturn::with(['product', 'order', 'customer']);

        // ============================================================
        // ✅ SEARCH BY ID OR PRODUCT NAME
        // ============================================================
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'LIKE', "%{$search}%")->orWhere('sku', 'LIKE', "%{$search}%")->orWhere('barcode', 'LIKE', "%{$search}%");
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
        $perPage = 100;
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

    // ✅ SEARCH ORDERS for order-linked returns (order #, customer name/phone)
    public function searchOrders(Request $request)
    {
        $q = trim((string) $request->query('query', ''));

        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $orders = Order::with('customer')
            ->where('status', 'completed')
            ->where(function ($query) use ($q) {
                if (is_numeric($q)) {
                    $query->where('id', (int) $q);
                }

                $query->orWhereHas('customer', function ($cq) use ($q) {
                    $cq->where('name', 'LIKE', "%{$q}%")
                        ->orWhere('phone', 'LIKE', "%{$q}%");
                });
            })
            ->latest()
            ->limit(10)
            ->get();

        return response()->json($orders->map(fn (Order $o) => [
            'id'            => $o->id,
            'customer_id'   => $o->customer_id,
            'customer_name' => $o->customer->name ?? 'Walk-In',
            'phone'         => $o->customer->phone ?? '',
            'date'          => optional($o->order_date ?? $o->created_at)->format('d M Y'),
            'total'         => (float) $o->total_amount,
            'paid'          => (float) $o->paid_amount,
            'remaining'     => (float) $o->remaining_balance,
            'discount'      => (float) ($o->discount ?? 0),
        ]));
    }

    // ✅ ORDER ITEMS with sold / returned / returnable quantities
    public function orderItems($id)
    {
        $order = Order::with(['customer', 'items.product'])->find($id);

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        if ($order->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Only completed orders can be returned against.'], 422);
        }

        $returnedByProduct = SaleReturn::where('order_id', $order->id)
            ->where('status', 'completed')
            ->selectRaw('product_id, SUM(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        // Phase 4: on a discounted bill the customer effectively paid
        // list price × discount factor per item, so the return credit
        // uses that effective price — never more than was paid.
        $factor = $order->discountFactor();
        $subtotal = $order->itemsSubtotal();

        $items = [];
        foreach ($order->items->groupBy('product_id') as $productId => $lines) {
            $soldQty = (float) $lines->sum('quantity');
            $returnedQty = (float) ($returnedByProduct[$productId] ?? 0);
            $lineTotal = (float) $lines->sum('total');
            $product = $lines->first()->product;
            $listPrice = $soldQty > 0 ? round($lineTotal / $soldQty, 2) : 0.0;

            $items[] = [
                'product_id'     => (int) $productId,
                'name'           => $product->name ?? 'Product #' . $productId,
                'image'          => $product && $product->image ? asset('storage/' . $product->image) : null,
                'price'          => round($listPrice * $factor, 2),
                'list_price'     => $listPrice,
                'sold_qty'       => $soldQty,
                'returned_qty'   => $returnedQty,
                'returnable_qty' => max($soldQty - $returnedQty, 0),
            ];
        }

        return response()->json([
            'success' => true,
            'order'   => [
                'id'               => $order->id,
                'customer_id'      => $order->customer_id,
                'customer_name'    => $order->customer->name ?? 'Walk-In',
                'phone'            => $order->customer->phone ?? '',
                'date'             => optional($order->order_date ?? $order->created_at)->format('d M Y'),
                'subtotal'         => $subtotal,
                'discount'         => (float) ($order->discount ?? 0),
                'discount_percent' => $factor < 1 ? round((1 - $factor) * 100, 2) : 0.0,
                'total'            => (float) $order->total_amount,
                'paid'             => (float) $order->paid_amount,
                'remaining'        => (float) $order->remaining_balance,
                'returned'         => $order->returnedAmount(),
            ],
            'items' => $items,
        ]);
    }

    // ✅ PROCESS RETURN
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|json',
            'reason' => 'nullable|string',
            'order_id' => 'nullable|integer',
        ]);

        try {
            $items = json_decode($request->items, true);
            if (! is_array($items) || $items === []) {
                throw ValidationException::withMessages(['items' => 'No return items supplied.']);
            }

            $reason = $request->reason ?? 'Customer return';
            $orderId = $request->filled('order_id') ? (int) $request->order_id : null;
            $totalReturnAmount = 0.0;
            $baqayaInfo = null;

            DB::transaction(function () use ($items, $reason, $orderId, &$totalReturnAmount, &$baqayaInfo) {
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

                // Phase 2: order-linked return. The order is resolved
                // tenant-scoped (another tenant's order is simply not
                // found), must be completed, and every returned product
                // must be on it. Price comes from the order item — the
                // client price is never trusted.
                $order = null;
                $orderLines = [];
                if ($orderId) {
                    $order = Order::with('items')->lockForUpdate()->find($orderId);

                    if (! $order) {
                        throw ValidationException::withMessages(['order_id' => 'Selected order was not found.']);
                    }

                    if ($order->status !== 'completed') {
                        throw ValidationException::withMessages(['order_id' => 'Only completed orders can be returned against.']);
                    }

                    // Phase 4: return credit is discount-adjusted. The
                    // customer effectively paid list price × factor
                    // (order total after discount ÷ subtotal), so the
                    // credit uses that effective price — returning a
                    // Rs 500 item from a 10%-discounted bill credits
                    // Rs 450, never more than was actually paid.
                    $discountFactor = $order->discountFactor();

                    foreach ($order->items->groupBy('product_id') as $pid => $lines) {
                        $soldQty = (float) $lines->sum('quantity');
                        $listPrice = $soldQty > 0 ? round((float) $lines->sum('total') / $soldQty, 2) : 0.0;
                        $orderLines[(int) $pid] = [
                            'sold_qty' => $soldQty,
                            'price'    => round($listPrice * $discountFactor, 2),
                        ];
                    }
                }

                $baqayaService = app(SaleReturnBaqayaService::class);
                $creditCreated = 0.0;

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

                    if ($order) {
                        if (! isset($orderLines[$productId])) {
                            throw ValidationException::withMessages([
                                'items' => "{$product->name} is not part of order #{$order->id}.",
                            ]);
                        }

                        $returnedOnOrder = (float) SaleReturn::where('order_id', $order->id)
                            ->where('product_id', $product->id)
                            ->where('status', 'completed')
                            ->sum('quantity');
                        $returnable = $orderLines[$productId]['sold_qty'] - $returnedOnOrder;

                        if ($quantity > $returnable + 0.0001) {
                            throw ValidationException::withMessages([
                                'items' => "Return quantity for {$product->name} exceeds the returnable quantity on order #{$order->id}. Sold: {$orderLines[$productId]['sold_qty']}, already returned: {$returnedOnOrder}.",
                            ]);
                        }

                        // Effective sale price from the order (list
                        // price × bill-discount factor), not the
                        // product's current price.
                        $price = $orderLines[$productId]['price'];
                    }

                    $total = round($quantity * $price, 2);
                    $totalReturnAmount += $total;

                    $return = SaleReturn::create([
                        'order_id' => $order?->id,
                        'customer_id' => $order?->customer_id,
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

                    // Phase 2: reduce the customer's baqaya (or create
                    // advance credit) in the same transaction.
                    if ($order && $order->customer_id) {
                        $credit = $baqayaService->applyReturnCredit($return->fresh());
                        $creditCreated += $credit ? $credit->unallocatedAmount() : 0.0;
                    }
                }

                if ($order && $order->customer_id) {
                    $customer = $order->customer()->first();

                    $baqayaInfo = [
                        'order_id'        => $order->id,
                        'order_remaining' => round((float) $order->fresh()->remaining_balance, 2),
                        'advance_credit'  => $customer ? $customer->advanceCredit() : 0.0,
                        'net_baqaya'      => $customer ? $customer->baqayaBalance() : 0.0,
                    ];
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Return processed successfully!',
                'total_return' => $totalReturnAmount,
                'baqaya' => $baqayaInfo,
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
                // Mirror of products.min_stock (the single low-stock rule).
                'min_stock_level' => (float) (Product::find($productId)?->min_stock ?? 0),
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
        $return = SaleReturn::with(['product', 'order', 'customer'])->findOrFail($id);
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

                // Phase 2: the baqaya credit is active only while the
                // return is completed (same basis as profit). Leaving
                // completed unwinds it; entering completed applies it.
                $baqayaService = app(SaleReturnBaqayaService::class);
                if ($oldStatus === 'completed' && $newStatus !== 'completed') {
                    $baqayaService->reverseReturnCredit($return);
                } elseif ($oldStatus !== 'completed' && $newStatus === 'completed') {
                    $baqayaService->applyReturnCredit($return->fresh());
                }
            });
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors());
        }

        return redirect()->back()
            ->with('success', 'Return status updated successfully!');
    }

    // ✅ DELETE RETURN — stock and baqaya effects are reversed first
    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $return = SaleReturn::lockForUpdate()->findOrFail($id);

                if ($return->status === 'completed') {
                    app(SaleReturnBaqayaService::class)->reverseReturnCredit($return);
                }

                // Stock is present for every status except rejected.
                if ($return->status !== 'rejected') {
                    $this->removeStockBack($return->product_id, (float) $return->quantity);
                }

                $return->delete();
            });
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors());
        }

        return redirect()->route('sale-returns.index')
            ->with('success', 'Sale return deleted. Stock and baqaya restored.');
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
        $return = SaleReturn::with(['product', 'order', 'customer'])->findOrFail($id);
        return view('sale-returns.print', compact('return'));
    }
}