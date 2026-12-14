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
    public function index(Request $request)
    {
        $categories = ProductCategory::orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();

        $products = Product::with('stock')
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
                    'total' => $draft->total
                ];

                $draft->delete();
            }
        }

        // ✅ Pass customer_id to view for pre-selection
        $selectedCustomerId = $request->query('customer_id');

        return view('pos.index', compact('products', 'categories', 'customers', 'draftData', 'selectedCustomerId'));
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
                'customer_id' => 'nullable|exists:customers,id',
                'total' => 'required|numeric'
            ]);

            // Delete existing draft for this user if any
            DraftOrder::where('user_id', auth()->id())->delete();

            $draft = DraftOrder::create([
                'user_id' => auth()->id(),
                'customer_id' => $request->customer_id,
                'items' => json_encode($items), // ✅ Encode to JSON for storage
                'total' => $request->total,
                'status' => 'draft'
            ]);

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

        $products = Product::with('stock')
            ->where('barcode', $q)
            ->orWhere('sku', $q)
            ->orWhere('name', 'like', "%$q%")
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

            // ✅ Fix: Accept items as array or JSON
            $validated = $request->validate([
                'total' => 'required|numeric|min:0',
                'items' => 'required',
                'customer_id' => 'nullable|exists:customers,id',
                'paid_amount' => 'required|numeric|min:0',
                'remaining_balance' => 'nullable|numeric',
                'payment_type' => 'required|string'
            ]);

            // ✅ PAYMENT MATH (server-side, never trust the client's due):
            // paid is capped at the bill total — anything received above the
            // total is change (wapas) returned to the customer, not "paid".
            $billTotal = round((float) $request->total, 2);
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

            // ✅ Handle items - if it's a string, decode it; if it's an array, use it directly
            $items = $request->items;
            if (is_string($items)) {
                $items = json_decode($items, true);
            }

            // If it's still not an array, try to decode it again
            if (!is_array($items)) {
                $items = json_decode(json_encode($items), true);
            }

            Log::info('Decoded Items:', $items);

            if (!is_array($items) || count($items) === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No items found in cart'
                ], 400);
            }

            // ✅ SHORT EXPIRY: Block sale if all remaining stock for a product is expired
            foreach ($items as $item) {
                $productId = $item['id'] ?? $item['product_id'] ?? null;
                if (!$productId) continue;

                $product = Product::find($productId);
                if (!$product || !$product->expiry_applicable) continue;

                $hasExpired = StockBatch::where('product_id', $productId)
                    ->where('status', 'active')
                    ->where('remaining_quantity', '>', 0)
                    ->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '<', today())
                    ->exists();

                $hasUsable = StockBatch::where('product_id', $productId)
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
                'payment_type' => $request->payment_type,
                'payment_method' => $request->payment_type,
                'discount' => 0,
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

            if (!Schema::hasColumn('orders', 'tax')) {
                unset($orderData['tax']);
            }

            if (!Schema::hasColumn('orders', 'order_date')) {
                unset($orderData['order_date']);
            }

            $order = Order::create($orderData);

            Log::info('Order Created:', ['order_id' => $order->id]);

            // Create order items and deduct stock
            foreach ($items as $item) {
                $productId = $item['id'] ?? $item['product_id'] ?? null;
                $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
                $price = $item['price'] ?? 0;
                $total = $quantity * $price;

                if (!$productId) {
                    Log::error('Missing product ID in item:', $item);
                    continue;
                }

                // Check stock availability
                $stock = Stock::where('product_id', $productId)->first();
                if (!$stock || $stock->current_stock < $quantity) {
                    $productName = Product::find($productId)->name ?? 'Unknown';
                    throw new \Exception("Insufficient stock for '{$productName}'. Available: " . ($stock->current_stock ?? 0) . ", Required: {$quantity}");
                }

                // Create order item
                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $total,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                Log::info('Order Item Created:', ['item_id' => $orderItem->id, 'product_id' => $productId]);

                // Deduct stock
                $this->deductStockDirect($productId, $quantity, $order->id);
            }

            // ✅ Delete draft if exists
            if ($request->draft_id) {
                DraftOrder::where('id', $request->draft_id)->delete();
                Log::info('Draft deleted:', ['draft_id' => $request->draft_id]);
            }

            $order->load('items.product');

            Log::info('Order Completed:', ['order_id' => $order->id, 'items_count' => $order->items->count()]);

            DB::commit();

            return response()->json([
                'success' => true,
                'order_id' => $order->id,
                'order' => $order,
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
     */
    private function deductStockDirect($productId, $quantity, $orderId = null)
    {
        try {
            // 1️⃣ Legacy stocks row deduction (keeps old system in sync)
            $stock = Stock::where('product_id', $productId)->first();

            if ($stock) {
                $oldStock = $stock->current_stock;
                $newStock = max(0, $oldStock - $quantity);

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
                    'min_stock_level' => 10,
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
            app(StockBatchService::class)
                ->deductFefo((int) $productId, (float) $quantity);

            Log::info('FEFO batch deduction completed:', [
                'product_id' => $productId,
                'quantity'   => $quantity,
                'order_id'   => $orderId,
            ]);

        } catch (\Exception $e) {
            Log::error('Stock Deduction Error:', ['message' => $e->getMessage()]);
            throw $e;
        }
    }

    public function printOrder($id)
    {
        $order = Order::with('items.product', 'customer', 'user')->findOrFail($id);
        $order->created_at = Carbon::parse($order->created_at)->setTimezone(config('app.timezone'));
        return view('pos.print', compact('order'));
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
        $perPage = $request->get('per_page', 20);

        // Get completed orders (last 20)
        $orders = Order::with('customer', 'user', 'items.product')
            ->where('status', 'completed')
            ->latest()
            ->paginate($perPage);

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
        $perPage = $request->get('per_page', 20);

        $drafts = DraftOrder::with('customer', 'user')
            ->where('user_id', auth()->id())
            ->where('status', 'draft')
            ->latest()
            ->paginate($perPage);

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