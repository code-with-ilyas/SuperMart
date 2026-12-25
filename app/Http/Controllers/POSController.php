<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Services\StockBatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class POSController extends Controller
{
    /**
     * Super Admin per-account switch: the POS bill discount only works
     * when the tenant's 'pos_discount' module is enabled (default on).
     * Enforced server-side in store()/storeDraft() — hiding the POS
     * discount box alone would not stop a crafted request.
     */
    private function discountEnabled(): bool
    {
        return auth()->user()?->tenant?->discountEnabled() ?? true;
    }

    public function index(Request $request)
    {
        $discountEnabled = $this->discountEnabled();
        $categories = ProductCategory::orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();

        $products = Product::with('stock')
            ->where('status', 1)
            ->when($request->category_id, function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            })
            ->get();

        // ✅ Check if we need to load a specific draft
        $loadDraftId = $request->query('load_draft');
        $draftData = null;

        if ($loadDraftId) {
            $draft = DraftOrder::where('id', $loadDraftId)
                ->where('user_id', auth()->id())
                ->where('status', 'draft')
                ->first();

            if ($draft) {
                $draftData = [
                    'id' => $draft->id,
                    'customer_id' => $draft->customer_id,
                    'items' => json_decode($draft->items, true),
                    'total' => $draft->total,
                    // Discount module off: a draft saved earlier must not
                    // bring its discount back into the bill.
                    'discount_type' => $discountEnabled ? ($draft->discount_type ?? 'amount') : 'amount',
                    'discount_value' => $discountEnabled ? (float) ($draft->discount_value ?? 0) : 0.0,
                ];

                $draft->delete();
            }
        }

        // ✅ Pass customer_id to view for pre-selection
        $selectedCustomerId = $request->query('customer_id');

        return view('pos.index', compact('products', 'categories', 'customers', 'draftData', 'selectedCustomerId', 'discountEnabled'));
    }

    // ✅ Save Draft Order
    public function storeDraft(Request $request)
    {
        try {
            // ✅ Accept items as array directly
            $items = $request->items;

            // If items is a string, decode it
            if (is_string($items)) {
                $items = json_decode($items, true);
            }

            $validated = $request->validate([
                'customer_id' => 'nullable|integer',
                'total' => 'required|numeric',
                'discount_type' => 'nullable|in:amount,percent',
                'discount_value' => 'nullable|numeric|min:0',
            ]);

            // exists:customers,id would bypass tenant scoping; resolve the
            // customer through the tenant-scoped model instead.
            if (!empty($validated['customer_id']) && !Customer::find($validated['customer_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected customer not found for this account.'
                ], 422);
            }

            // Discount module off for this account: a draft must not
            // carry a discount either.
            if ((float) ($validated['discount_value'] ?? 0) > 0 && ! $this->discountEnabled()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Discount is account ke liye band hai. Super Admin se rabta karen.'
                ], 422);
            }

            // Delete existing draft for this user if any
            DraftOrder::where('user_id', auth()->id())->delete();

            $draftData = [
                'user_id' => auth()->id(),
                'customer_id' => $request->customer_id,
                'items' => json_encode($items), // ✅ Encode to JSON for storage
                'total' => $request->total,
                'status' => 'draft'
            ];

            // Phase 4: keep the bill discount with the draft so loading
            // it restores the exact same bill.
            if (Schema::hasColumn('draft_orders', 'discount_type')) {
                $draftData['discount_type'] = $validated['discount_type'] ?? 'amount';
                $draftData['discount_value'] = round((float) ($validated['discount_value'] ?? 0), 2);
            }

            $draft = DraftOrder::create($draftData);

            return response()->json([
                'success' => true,
                'draft_id' => $draft->id,
                'message' => 'Draft saved successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Store Draft Error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error saving draft: ' . $e->getMessage()
            ], 500);
        }
    }

    public function search(Request $request)
    {
        $q = $request->query('query');
        if (!$q) return response()->json([]);

        // ORs must be grouped: ungrouped, the tenant global scope binds only
        // to the last OR branch and exact barcode/SKU matches leak other
        // tenants' products.
        $products = Product::with('stock')
            ->where('status', 1)
            ->where(function ($query) use ($q) {
                $query->where('barcode', $q)
                    ->orWhere('sku', $q)
                    ->orWhere('name', 'like', "%$q%");
            })
            ->get();

        if ($products->isEmpty()) return response()->json([]);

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
        })->toArray());
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            Log::info('POS Store Request:', $request->all());

            // Normalize payment_type before validation so 'Cash' / 'CASH'
            // are accepted and always stored as one canonical value.
            $request->merge([
                'payment_type' => strtolower(trim((string) $request->input('payment_type', ''))),
            ]);

            // ✅ Fix: Accept items as array or JSON
            $validated = $request->validate([
                'total' => 'required|numeric|min:0',
                'items' => 'required',
                'customer_id' => 'nullable|integer',
                'paid_amount' => 'required|numeric|min:0',
                'remaining_balance' => 'nullable|numeric',
                'payment_type' => 'required|in:cash,card,bank,cheque,online',
                // Phase 4 bill discount: the client only says HOW the
                // discount was entered; the amount is computed below.
                'discount_type' => 'nullable|in:amount,percent',
                'discount_value' => 'nullable|numeric|min:0',
            ]);

            // ✅ ITEMS ARE PRICED SERVER-SIDE: the client's total and item
            // prices are never trusted. Every item must resolve to an active
            // product of this tenant with qty > 0, otherwise the sale aborts.
            $items = $request->items;
            if (is_string($items)) {
                $items = json_decode($items, true);
            }
            if (!is_array($items)) {
                $items = json_decode(json_encode($items), true);
            }

            if (!is_array($items) || count($items) === 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No items found in cart'
                ], 400);
            }

            $resolvedItems = [];
            $billTotal = 0.0;
            foreach ($items as $item) {
                $productId = $item['id'] ?? $item['product_id'] ?? null;
                $quantity = $item['qty'] ?? $item['quantity'] ?? null;

                if (!$productId || !is_numeric($quantity) || (float) $quantity <= 0) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid cart item: every item needs a product and a quantity greater than zero.'
                    ], 422);
                }

                $product = Product::find($productId);
                if (!$product || !$product->status) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'One of the cart products is unavailable or inactive. Please refresh the POS and try again.'
                    ], 422);
                }

                $quantity = (float) $quantity;
                $price = round((float) $product->price, 2);
                $lineTotal = round($quantity * $price, 2);
                $billTotal = round($billTotal + $lineTotal, 2);

                $resolvedItems[] = [
                    'product'  => $product,
                    'quantity' => $quantity,
                    'price'    => $price,
                    'total'    => $lineTotal,
                ];
            }

            // ✅ BILL DISCOUNT (Phase 4, server-side): $billTotal is the
            // subtotal of server-priced items. The discount amount is
            // computed here from discount_type + discount_value — any
            // discount amount the client claims is ignored. Percent
            // above 100 is rejected; a fixed amount is capped at the
            // subtotal so the bill can never go negative.
            $subtotal = $billTotal;
            $discountType = $validated['discount_type'] ?? 'amount';
            $discountValue = round((float) ($validated['discount_value'] ?? 0), 2);

            // Super Admin per-account switch: when the 'pos_discount'
            // module is off for this account, no discount may be
            // applied — reject instead of silently ignoring it so the
            // cashier sees why the bill did not change.
            if ($discountValue > 0 && ! $this->discountEnabled()) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Discount is account ke liye band hai. Super Admin se rabta karen.'
                ], 422);
            }

            if ($discountType === 'percent' && $discountValue > 100) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Discount percent 100 se zyada nahi ho sakta.'
                ], 422);
            }

            $discountAmount = $discountType === 'percent'
                ? round($subtotal * $discountValue / 100, 2)
                : $discountValue;
            $discountAmount = round(min(max($discountAmount, 0), $subtotal), 2);

            if ($discountAmount <= 0) {
                $discountType = 'amount';
                $discountValue = 0.0;
            }

            $billTotal = round($subtotal - $discountAmount, 2);

            // ✅ PAYMENT MATH (server-side, never trust the client's due):
            // paid is capped at the bill total — anything received above the
            // total is change (wapas) returned to the customer, not "paid".
            $paidAmount = round(min(max((float) $request->paid_amount, 0), $billTotal), 2);
            $remainingBalance = round(max($billTotal - $paidAmount, 0), 2);

            // A customer from another tenant must never be attached to this sale.
            $customerId = $request->customer_id ?: null;
            if ($customerId && !Customer::find($customerId)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Selected customer not found for this account.'
                ], 422);
            }

            // ✅ DUE (BAQAYA) NEEDS A CUSTOMER: walk-in sales must be fully paid,
            // otherwise the due amount would have no ledger to live in.
            if ($remainingBalance > 0 && !$customerId) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Due (baqaya) ke liye pehle customer select karen. Walk-in customer ka due nahi rakha ja sakta.'
                ], 422);
            }

            // ✅ SHORT EXPIRY: Block sale if all remaining stock for a product is expired
            foreach ($resolvedItems as $resolved) {
                $product = $resolved['product'];
                if (!$product->expiry_applicable) continue;

                $hasExpired = StockBatch::where('product_id', $product->id)
                    ->where('status', 'active')
                    ->where('remaining_quantity', '>', 0)
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<', today())
                    ->exists();

                $hasUsable = StockBatch::where('product_id', $product->id)
                    ->where('status', 'active')
                    ->where('remaining_quantity', '>', 0)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')
                          ->orWhereDate('expiry_date', '>=', today());
                    })
                    ->exists();

                if ($hasExpired && !$hasUsable) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Cannot sell '{$product->name}' — all remaining stock is expired. Please dispose it first."
                    ], 422);
                }
            }

            // Build order data
            $orderData = [
                'customer_id' => $customerId,
                'user_id' => auth()->id(),
                'total_amount' => $billTotal,
                'paid_amount' => $paidAmount,
                'remaining_balance' => $remainingBalance,
                'payment_type' => $validated['payment_type'],
                'payment_method' => $validated['payment_type'],
                'discount' => $discountAmount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'tax' => 0,
                'order_date' => now(),
                'created_at' => now(),
                'updated_at' => now()
            ];

            // Only add columns that exist
            if (Schema::hasColumn('orders', 'status')) {
                $orderData['status'] = 'completed';
            }

            if (!Schema::hasColumn('orders', 'payment_method')) {
                unset($orderData['payment_method']);
            }

            if (!Schema::hasColumn('orders', 'payment_type')) {
                unset($orderData['payment_type']);
            }

            if (!Schema::hasColumn('orders', 'discount')) {
                unset($orderData['discount']);
            }

            if (!Schema::hasColumn('orders', 'discount_type')) {
                unset($orderData['discount_type'], $orderData['discount_value']);
            }

            if (!Schema::hasColumn('orders', 'tax')) {
                unset($orderData['tax']);
            }

            if (!Schema::hasColumn('orders', 'order_date')) {
                unset($orderData['order_date']);
            }

            $order = Order::create($orderData);

            Log::info('Order Created:', ['order_id' => $order->id]);

            // Create order items and deduct stock
            foreach ($resolvedItems as $resolved) {
                $product = $resolved['product'];
                $quantity = $resolved['quantity'];

                // Create order item (price/total computed server-side above)
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price' => $resolved['price'],
                    'total' => $resolved['total'],
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                Log::info('Order Item Created:', ['item_id' => $orderItem->id, 'product_id' => $product->id]);

                // Deduct stock (locks the stock row and fails if insufficient)
                // and capture the FEFO cost of the batches consumed, so the
                // sale line carries its true COGS snapshot for profit reports.
                $cost = $this->deductStockDirect($product->id, $quantity, $order->id);

                if (Schema::hasColumn('order_items', 'cost_total')) {
                    $orderItem->update([
                        'unit_cost'  => $cost['unit_cost'],
                        'cost_total' => $cost['cost_total'],
                    ]);
                }
            }

            // ✅ Delete draft if exists
            if ($request->draft_id) {
                DraftOrder::where('id', $request->draft_id)->where('user_id', auth()->id())->delete();
                Log::info('Draft deleted:', ['draft_id' => $request->draft_id]);
            }

            $order->load('items.product');

            Log::info('Order Completed:', ['order_id' => $order->id, 'items_count' => $order->items->count()]);

            DB::commit();

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'order' => $order,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'paid_amount' => $order->paid_amount,
                'remaining_balance' => $order->remaining_balance,
                // Change (wapas) = whatever was received above the bill total.
                'change' => round(max((float) $request->paid_amount - $billTotal, 0), 2),
                'items_count' => $order->items->count()
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Invalid payment data.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('POS Store Error:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error placing order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Deduct stock directly - updates existing row (legacy)
     * ✅ SHORT EXPIRY: also deducts FEFO from stock_batches
     *
     * Returns the FEFO cost snapshot of the batches consumed
     * (['unit_cost' => ..., 'cost_total' => ...]) so the caller can
     * store the sale line's true COGS. Deduction behaviour is unchanged.
     */
    private function deductStockDirect($productId, $quantity, $orderId = null): array
    {
        try {
            // 1️⃣ Legacy stocks row deduction (keeps old system in sync).
            // The row is locked so two concurrent sales cannot both pass the
            // stock check and lose an update; insufficient stock fails loudly
            // instead of being silently clamped to zero.
            $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();

            if ($stock) {
                $oldStock = $stock->current_stock;
                if ($oldStock < $quantity) {
                    $productName = Product::find($productId)->name ?? 'Unknown';
                    throw new \Exception("Insufficient stock for '{$productName}'. Available: {$oldStock}, Required: {$quantity}");
                }
                $newStock = $oldStock - $quantity;

                $stock->current_stock = $newStock;
                $stock->save();

                Log::info('Stock Deducted from Existing Row:', [
                    'product_id' => $productId,
                    'stock_id' => $stock->id,
                    'old_stock' => $oldStock,
                    'deducted' => $quantity,
                    'new_stock' => $newStock,
                    'order_id' => $orderId
                ]);
            } else {
                Log::warning('No stock found for product:', ['product_id' => $productId]);

                $stock = Stock::create([
                    'product_id' => $productId,
                    'current_stock' => 0,
                    // Mirror of products.min_stock (the single low-stock rule).
                    'min_stock_level' => (float) (\App\Models\Product::find($productId)?->min_stock ?? 0),
                    'location' => 'Main Store',
                    'stock_type' => 'in',
                    'quantity' => 0,
                    'cost_per_unit' => 0,
                ]);

                Log::info('Created new stock record for product:', ['product_id' => $productId]);
            }

            // 2️⃣ SHORT EXPIRY: FEFO deduction from stock_batches
            //    Sells batches with the earliest expiry date first.
            //    Skips batches already marked as expired.
            $deduction = app(StockBatchService::class)
                ->deductFefoDetailed((int) $productId, (float) $quantity);

            Log::info('FEFO batch deduction completed:', [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'order_id'   => $orderId,
            ]);

            // COGS snapshot: the real cost of the batches just consumed.
            // Fallback: if the batches carried no cost (legacy batches
            // created with cost 0), use the product's current cost_price
            // so profit reports still get a sensible cost for this line.
            $costTotal = (float) $deduction['cost_total'];
            if ($costTotal <= 0) {
                $fallbackUnitCost = (float) (Product::find($productId)?->cost_price ?? 0);
                $costTotal = round($fallbackUnitCost * (float) $quantity, 2);
            }

            return [
                'unit_cost'  => (float) $quantity > 0 ? round($costTotal / (float) $quantity, 2) : 0.0,
                'cost_total' => $costTotal,
            ];

        } catch (\Exception $e) {
            Log::error('Stock Deduction Error:', ['message' => $e->getMessage()]);
            throw $e;
        }
    }

    public function printOrder($id)
    {
        $order = Order::with('items.product', 'customer', 'user.branch')->findOrFail($id);
        $order->created_at = Carbon::parse($order->created_at)->setTimezone(config('app.timezone'));
        return view('pos.print', compact('order'));
    }

    /**
     * Invoice HTML partial for the in-page invoice dialog (no new tab).
     * Tenant isolation comes from the Order tenant global scope.
     */
    public function invoice($id)
    {
        $order = Order::with('items.product', 'customer', 'user.branch')->findOrFail($id);
        $order->created_at = Carbon::parse($order->created_at)->setTimezone(config('app.timezone'));
        return view('pos.partials.invoice', compact('order'));
    }

    public function getProductStock($id)
    {
        $stock = Stock::where('product_id', $id)->first();
        return response()->json([
            'current_stock' => $stock->current_stock ?? 0
        ]);
    }

    // ✅ Store Customer
    public function storeCustomer(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500'
            ]);

            $customer = Customer::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'customer' => $customer,
                'message' => 'Customer added successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Store Customer Error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error adding customer: ' . $e->getMessage()
            ], 500);
        }
    }

    // ✅ Delete Draft
    public function deleteDraft($id)
    {
        try {
            $draft = DraftOrder::where('id', $id)
                ->where('user_id', auth()->id())
                ->first();

            if (!$draft) {
                return response()->json([
                    'success' => false,
                    'message' => 'Draft not found'
                ], 404);
            }

            $draft->delete();

            return response()->json([
                'success' => true,
                'message' => 'Draft deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete Draft Error:', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error deleting draft: ' . $e->getMessage()
            ], 500);
        }
    }

    // ✅ POS History (unchanged — still provides drafts for backward compatibility)
    public function history(Request $request)
    {
        $perPage = 100;

        // Get completed orders (last 20)
        $orders = Order::with('customer', 'user', 'items.product')
            ->withSum('completedSaleReturns as returned_amount', 'total_amount')
            ->where('status', 'completed')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('id', 'like', '%'.$request->search.'%')
                ->orWhereHas('customer', fn ($c) => $c
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%'))
                ->orWhereHas('items.product', fn ($p) => $p
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('barcode', 'like', '%'.$request->search.'%'))))
            ->latest()
            ->paginate($perPage)->withQueryString();

        // Get draft orders
        $drafts = DraftOrder::with('customer', 'user')
            ->where('user_id', auth()->id())
            ->where('status', 'draft')
            ->latest()
            ->get();

        // Get summary stats
        $totalSales = Order::where('status', 'completed')->sum('total_amount');
        $todaySales = Order::where('status', 'completed')
            ->whereDate('created_at', Carbon::today())
            ->sum('total_amount');
        $orderCount = Order::where('status', 'completed')->count();
        $draftCount = DraftOrder::where('user_id', auth()->id())->where('status', 'draft')->count();

        return view('pos.history', compact(
            'orders',
            'drafts',
            'totalSales',
            'todaySales',
            'orderCount',
            'draftCount',
            'perPage'
        ));
    }

    /**
     * ✅ NEW: Drafts page — only drafts, no completed orders
     */
    public function drafts(Request $request)
    {
        $perPage = 100;

        $drafts = DraftOrder::with('customer', 'user')
            ->where('user_id', auth()->id())
            ->where('status', 'draft')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('id', 'like', '%'.$request->search.'%')
                ->orWhereHas('customer', fn ($c) => $c
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%'))))
            ->latest()
            ->paginate($perPage)->withQueryString();

        $draftCount = DraftOrder::where('user_id', auth()->id())->where('status', 'draft')->count();
        $totalDraftValue = DraftOrder::where('user_id', auth()->id())->where('status', 'draft')->sum('total');

        return view('pos.drafts', compact(
            'drafts',
            'draftCount',
            'totalDraftValue',
            'perPage'
        ));
    }
}