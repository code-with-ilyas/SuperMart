<?php

namespace App\Http\Controllers;

use App\Models\SupplierPurchase;
use App\Models\SupplierPurchaseItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Supplier;
use App\Models\Stock;
use App\Services\SupplierPurchaseSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SupplierPurchaseController extends Controller
{
    public function __construct(private SupplierPurchaseSyncService $sync) {}

    public function index(Request $request)
    {
        $purchases = SupplierPurchase::with(['supplier', 'items.product'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_no', 'like', '%'.$request->search.'%')
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$request->search.'%'))
                ->orWhereHas('items.product', fn ($p) => $p
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('sku', 'like', '%'.$request->search.'%')
                    ->orWhere('barcode', 'like', '%'.$request->search.'%'))))
            ->latest()
            ->paginate(100)->withQueryString();

        return view('supplier_purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();

        // Tenant-scoped product list for this account only.
        $products = Product::query()
            ->with('stock')
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'barcode'       => $p->barcode,
                'cost_price'    => (float) $p->cost_price,
                'selling_price' => (float) $p->selling_price,
                'profit_margin' => (float) $p->profit_margin,
                'min_stock'     => (float) ($p->min_stock ?? 10),
                'expiry_date'   => $p->expiry_date
                    ? Carbon::parse($p->expiry_date)->format('Y-m-d')
                    : null,
                'current_stock' => (float) ($p->stock->current_stock ?? 0),
            ])
            ->values();

        $invoiceNo = $this->generateInvoiceNumber();

        // ✅ Read the "just created product" ID from session (set by ProductController::store)
        $newProductId = session('new_product_id');

        return view('supplier_purchases.create', compact('suppliers', 'products', 'invoiceNo', 'newProductId'));
    }

    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'invoice_no' => ['required', 'string', 'max:255', Rule::unique('supplier_purchases', 'invoice_no')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'purchase_date' => 'required|date',
                'subtotal' => 'nullable|numeric|min:0',
                'discount' => 'nullable|numeric|min:0',
                'tax' => 'nullable|numeric|min:0',
                'shipping_cost' => 'nullable|numeric|min:0',
                'grand_total' => 'nullable|numeric|min:0',
                'payment_status' => 'nullable|in:paid,unpaid,partial',
                'payment_method' => 'nullable|string|max:50',
                'status' => 'nullable|in:pending,approved,received,cancelled',
                'received_date' => 'nullable|date',
                'notes' => 'nullable|string',
                'products' => 'required|array|min:1',
                'products.*.product_id' => 'required|string',
                'products.*.quantity' => 'required|numeric|min:0.01',
                'products.*.cost_price' => 'required|numeric|min:0',
                'products.*.profit_margin' => 'nullable|numeric|min:0',
                'products.*.selling_price' => 'nullable|numeric|min:0',
                'products.*.barcode' => 'nullable|string|max:255',
                'products.*.expiry_date' => 'nullable|date',
            ]);

            $resolvedProductIds = $this->resolveNewProducts($request->products);

            $this->validateBarcodes($request->products, $resolvedProductIds);

            $subtotal = 0;
            $totalProfit = 0;
            $items = [];

            foreach ($request->products as $index => $productData) {
                $rawProductId = $productData['product_id'] ?? '';
                $productId = $resolvedProductIds[$index] ?? null;

                if (!$productId) {
                    if (is_numeric($rawProductId)) {
                        $productId = (int) $rawProductId;
                    } else {
                        throw new \Exception("Could not resolve product for row #{$index}");
                    }
                }

                if (!Product::where('id', $productId)->exists()) {
                    throw new \Exception("Product ID #{$productId} does not exist.");
                }

                $quantity = $productData['quantity'];
                $costPrice = $productData['cost_price'];
                $itemSubtotal = $quantity * $costPrice;
                $profitMargin = $productData['profit_margin'] ?? 0;
                $sellingPrice = $productData['selling_price'] ?? ($costPrice * (1 + $profitMargin / 100));

                $subtotal += $itemSubtotal;
                $totalProfit += ($sellingPrice - $costPrice) * $quantity;

                $items[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'cost_price' => $costPrice,
                    'subtotal' => $itemSubtotal,
                    'profit_margin' => $profitMargin,
                    'selling_price' => $sellingPrice,
                    'barcode' => $productData['barcode'] ?? null,
                    'expiry_date' => $productData['expiry_date'] ?? null,
                ];
            }

            $discount = (float) ($request->discount ?? 0);
            $tax = (float) ($request->tax ?? 0);
            $shippingCost = (float) ($request->shipping_cost ?? 0);
            if ($discount > $subtotal) {
                throw \Illuminate\Validation\ValidationException::withMessages(['discount' => 'Discount cannot be greater than the purchase subtotal.']);
            }
            $grandTotal = $subtotal - $discount + $tax + $shippingCost;

            $status = $request->status ?? 'pending';

            $purchase = SupplierPurchase::create([
                'supplier_id' => $request->supplier_id,
                'invoice_no' => $request->invoice_no,
                'purchase_date' => $request->purchase_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total_amount' => $subtotal,
                'grand_total' => $grandTotal,
                'total_profit' => $totalProfit,
                'payment_status' => $request->payment_status ?? 'unpaid',
                'payment_method' => $request->payment_method ?? null,
                'status' => $status,
                'received_date' => $request->received_date ?? ($status === 'received' ? $request->purchase_date : null),
                'notes' => $request->notes ?? null,
            ]);

            $purchase->load('supplier');
            foreach ($items as $itemData) {
                $item = $purchase->items()->create($itemData);
                // Stock enters inventory only on receipt. Pending/approved
                // purchases are paper orders: no stock, no batches yet.
                if ($purchase->isReceived()) {
                    $this->sync->syncItem($purchase, $item);
                }
            }

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', match ($purchase->status) {
                    'cancelled' => 'Cancelled purchase recorded. No stock was added.',
                    'received' => 'Purchase created and stock updated!',
                    default => 'Purchase saved as ' . ucfirst($purchase->status) . ' — stock will be added when you mark it Received.',
                });
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Creation Error:', ['message' => $e->getMessage()]);
            return back()->with('error', 'Error creating purchase: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id)
    {
        // ✅ Load the purchase, items, their products (ignoring any global scopes),
        //    and supplier — so $item->product->name always works even for
        //    products that are inactive/archived.
        $purchase = SupplierPurchase::with(['items.product', 'supplier'])->findOrFail($id);

        $suppliers = Supplier::orderBy('name')->get();

        $products = Product::query()
            ->with('stock')
            ->orderBy('name')
            ->get()
            ->map(fn ($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'barcode'       => $p->barcode,
                'cost_price'    => (float) $p->cost_price,
                'selling_price' => (float) $p->selling_price,
                'profit_margin' => (float) $p->profit_margin,
                'min_stock'     => (float) ($p->min_stock ?? 10),
                'expiry_date'   => $p->expiry_date
                    ? Carbon::parse($p->expiry_date)->format('Y-m-d')
                    : null,
                'current_stock' => (float) ($p->stock->current_stock ?? 0),
            ])
            ->values();

        return view('supplier_purchases.edit', compact('purchase', 'suppliers', 'products'));
    }

    public function update(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $purchase = SupplierPurchase::with('items')->findOrFail($id);

            $validated = $request->validate([
                'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'invoice_no' => ['required', 'string', 'max:255', Rule::unique('supplier_purchases', 'invoice_no')->ignore($id)->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'purchase_date' => 'required|date',
                'subtotal' => 'nullable|numeric|min:0',
                'discount' => 'nullable|numeric|min:0',
                'tax' => 'nullable|numeric|min:0',
                'shipping_cost' => 'nullable|numeric|min:0',
                'grand_total' => 'nullable|numeric|min:0',
                'payment_status' => 'nullable|in:paid,unpaid,partial',
                'payment_method' => 'nullable|string|max:50',
                'status' => 'nullable|in:pending,approved,received,cancelled',
                'received_date' => 'nullable|date',
                'notes' => 'nullable|string',
                'products' => 'required|array|min:1',
                'products.*.product_id' => 'required|string',
                'products.*.quantity' => 'required|numeric|min:0.01',
                'products.*.cost_price' => 'required|numeric|min:0',
                'products.*.profit_margin' => 'nullable|numeric|min:0',
                'products.*.selling_price' => 'nullable|numeric|min:0',
                'products.*.barcode' => 'nullable|string|max:255',
                'products.*.expiry_date' => 'nullable|date',
            ]);

            $resolvedProductIds = $this->resolveNewProducts($request->products);
            $this->validateBarcodes($request->products, $resolvedProductIds);

            $subtotal = 0;
            $totalProfit = 0;
            $items = [];

            foreach ($request->products as $index => $productData) {
                $rawProductId = $productData['product_id'] ?? '';
                $productId = $resolvedProductIds[$index] ?? null;

                if (!$productId) {
                    if (is_numeric($rawProductId)) {
                        $productId = (int) $rawProductId;
                    } else {
                        throw new \Exception("Could not resolve product for row #{$index}");
                    }
                }

                if (!Product::where('id', $productId)->exists()) {
                    throw new \Exception("Product ID #{$productId} does not exist.");
                }

                $quantity = (float) $productData['quantity'];
                $costPrice = (float) $productData['cost_price'];
                $itemSubtotal = $quantity * $costPrice;
                $profitMargin = (float) ($productData['profit_margin'] ?? 0);
                $sellingPrice = (float) ($productData['selling_price'] ?? ($costPrice * (1 + $profitMargin / 100)));

                $subtotal += $itemSubtotal;
                $totalProfit += ($sellingPrice - $costPrice) * $quantity;

                $items[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'cost_price' => $costPrice,
                    'subtotal' => $itemSubtotal,
                    'profit_margin' => $profitMargin,
                    'selling_price' => $sellingPrice,
                    'barcode' => $productData['barcode'] ?? null,
                    'expiry_date' => $productData['expiry_date'] ?? null,
                ];
            }

            $discount = (float) ($request->discount ?? 0);
            $tax = (float) ($request->tax ?? 0);
            $shippingCost = (float) ($request->shipping_cost ?? 0);
            if ($discount > $subtotal) {
                throw \Illuminate\Validation\ValidationException::withMessages(['discount' => 'Discount cannot be greater than the purchase subtotal.']);
            }
            $grandTotal = $subtotal - $discount + $tax + $shippingCost;
            $newStatus = $request->status ?? 'pending';

            $normalize = function ($rows) {
                return collect($rows)->map(fn ($r) => [
                    (int) $r['product_id'],
                    round((float) $r['quantity'], 2),
                    round((float) $r['cost_price'], 2),
                    round((float) ($r['selling_price'] ?? 0), 2),
                    $r['barcode'] ?? null,
                    ! empty($r['expiry_date']) ? \Illuminate\Support\Carbon::parse($r['expiry_date'])->format('Y-m-d') : null,
                ])->sortBy(fn ($r) => implode('|', $r))->values()->all();
            };

            $oldItems = $purchase->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'quantity' => $i->quantity,
                'cost_price' => $i->cost_price,
                'selling_price' => $i->selling_price,
                'barcode' => $i->barcode,
                'expiry_date' => $i->expiry_date,
            ])->all();

            // Stock enters inventory only on receipt (status = received).
            // $wasSynced reflects reality (batches exist), which also covers
            // legacy pending purchases whose stock was synced before this
            // rule existed.
            $itemsChanged = $normalize($oldItems) !== $normalize($items)
                || (int) $purchase->supplier_id !== (int) $request->supplier_id
                || (string) $purchase->invoice_no !== (string) $request->invoice_no
                || round((float) $purchase->discount, 2) !== round($discount, 2)
                || round((float) $purchase->tax, 2) !== round($tax, 2)
                || round((float) $purchase->shipping_cost, 2) !== round($shippingCost, 2);

            $wasSynced = $this->sync->purchaseBatches($purchase)->isNotEmpty();
            $shouldSync = $newStatus === 'received';
            $stockRelevant = $itemsChanged || $newStatus !== $purchase->status;

            // Legacy pending purchase whose stock is already in inventory,
            // now being marked received with identical items: only the
            // status changes — never sync twice.
            $statusOnlySync = $wasSynced && $shouldSync && ! $itemsChanged;

            if ($stockRelevant && ! $statusOnlySync && $wasSynced && $this->sync->hasConsumedBatches($purchase)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'products' => 'This purchase cannot be edited because part of its stock has already been sold or used. Use a purchase return or stock adjustment instead.',
                ]);
            }

            $receivedDate = $request->received_date
                ?? ($shouldSync ? ($purchase->received_date ?? now()->toDateString()) : $purchase->received_date);

            if (! $stockRelevant || $statusOnlySync) {
                // Only non-stock fields change (payment, notes, or a
                // status-only receipt of already-synced legacy stock).
                $purchase->update([
                    'payment_status' => $request->payment_status ?? $purchase->payment_status,
                    'payment_method' => $request->payment_method ?? $purchase->payment_method,
                    'status' => $newStatus,
                    'received_date' => $receivedDate,
                    'notes' => $request->notes ?? $purchase->notes,
                ]);

                DB::commit();
                return redirect()->route('supplier-purchases.index')
                    ->with('success', $statusOnlySync
                        ? 'Purchase marked as received. Stock was already in inventory.'
                        : 'Purchase order updated successfully!');
            }

            if ($wasSynced) {
                $this->sync->reverseSync($purchase);
            }
            $purchase->items()->delete();

            $purchase->update([
                'supplier_id' => $request->supplier_id,
                'invoice_no' => $request->invoice_no,
                'purchase_date' => $request->purchase_date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total_amount' => $subtotal,
                'grand_total' => $grandTotal,
                'total_profit' => $totalProfit,
                'payment_status' => $request->payment_status ?? 'unpaid',
                'payment_method' => $request->payment_method ?? null,
                'status' => $newStatus,
                'received_date' => $receivedDate,
                'notes' => $request->notes ?? null,
            ]);

            $purchase->load('supplier');
            foreach ($items as $itemData) {
                $item = $purchase->items()->create($itemData);
                if ($shouldSync) {
                    $this->sync->syncItem($purchase, $item);
                }
            }

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', match ($newStatus) {
                    'cancelled' => 'Purchase cancelled. Its stock was reversed.',
                    'received' => 'Purchase updated and stock synced!',
                    default => 'Purchase updated as ' . ucfirst($newStatus) . ' — stock will be added when you mark it Received.',
                });
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Update Error:', ['message' => $e->getMessage()]);
            return back()->with('error', 'Error updating purchase: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Mark a pending/approved purchase as received: this is the moment its
     * stock enters inventory. Legacy purchases whose stock was synced
     * before the receipt rule existed only get their status updated.
     */
    public function markReceived($id)
    {
        try {
            DB::beginTransaction();

            $purchase = SupplierPurchase::with('items')->lockForUpdate()->findOrFail($id);

            if ($purchase->isReceived()) {
                DB::rollBack();
                return back()->with('error', 'This purchase is already marked as received.');
            }

            if ($purchase->status === 'cancelled') {
                DB::rollBack();
                return back()->with('error', 'A cancelled purchase cannot be marked as received.');
            }

            $alreadySynced = $this->sync->purchaseBatches($purchase)->isNotEmpty();

            $purchase->update([
                'status' => 'received',
                'received_date' => $purchase->received_date ?? now()->toDateString(),
            ]);

            if (! $alreadySynced) {
                $purchase->load('supplier');
                foreach ($purchase->items as $item) {
                    $this->sync->syncItem($purchase, $item);
                }
            }

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', $alreadySynced
                    ? 'Purchase marked as received. Stock was already in inventory.'
                    : 'Purchase received! Stock and batches updated.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Mark Received Error:', ['message' => $e->getMessage()]);
            return back()->with('error', 'Error marking purchase as received: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $purchase = SupplierPurchase::with('items')->findOrFail($id);

            if ($this->sync->hasConsumedBatches($purchase)) {
                DB::rollBack();
                return back()->with('error', 'This purchase cannot be deleted because part of its stock has already been sold or used.');
            }

            $this->sync->reverseSync($purchase);

            $purchase->delete();

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', 'Purchase order deleted successfully! Linked stock and batches removed.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Delete Error:', ['message' => $e->getMessage()]);
            return back()->with('error', 'Error deleting purchase: ' . $e->getMessage());
        }
    }

    private function generateInvoiceNumber()
    {
        $max = SupplierPurchase::where('invoice_no', 'like', 'INV%')
            ->pluck('invoice_no')
            ->map(fn ($no) => (int) preg_replace('/\D+/', '', (string) $no))
            ->max() ?? 0;

        return 'INV' . str_pad($max + 1, 6, '0', STR_PAD_LEFT);
    }

    public function getProductDetails($id)
    {
        $product = Product::with('stock')->find($id);
        if ($product) {
            return response()->json([
                'success' => true,
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'price' => $product->price,
                    'cost_price' => $product->cost_price,
                    'selling_price' => $product->selling_price,
                    'profit_margin' => $product->profit_margin,
                    'barcode' => $product->barcode,
                    'expiry_date' => $product->expiry_date
                        ? Carbon::parse($product->expiry_date)->format('Y-m-d')
                        : null,
                    'current_stock' => $product->stock->current_stock ?? 0,
                    'min_stock' => $product->min_stock ?? 10,
                ]
            ]);
        }
        return response()->json(['success' => false]);
    }

    public function lookupByBarcode(Request $request)
    {
        $barcode = trim((string) $request->query('barcode', ''));

        if ($barcode === '') {
            return response()->json([
                'status'  => 'empty',
                'message' => 'No barcode provided.',
            ], 400);
        }

        $matches = Product::query()
            ->with('stock')
            ->whereNotNull('barcode')
            ->whereRaw('LOWER(TRIM(barcode)) = ?', [strtolower($barcode)])
            ->get();

        if ($matches->isEmpty()) {
            $partial = collect();

            if (!$request->boolean('strict')) {
                $partial = Product::with('stock')
                    ->where(function ($q) use ($barcode) {
                        $q->where('sku', $barcode)
                            ->orWhere('barcode', 'like', '%' . $barcode . '%');
                    })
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

        if ($matches->count() > 1) {
            Log::warning('Duplicate barcode detected during purchase scan', [
                'barcode' => $barcode,
                'count'   => $matches->count(),
                'ids'     => $matches->pluck('id')->toArray(),
            ]);

            return response()->json([
                'status'      => 'duplicate',
                'message'     => "Barcode \"{$barcode}\" is assigned to {$matches->count()} products. Please fix product data before scanning.",
                'scanned'     => $barcode,
                'candidates'  => $matches->map(fn($p) => $this->formatProductForScan($p))->values(),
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

    public function storeQuickProduct(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'barcode'       => ['nullable', 'string', 'max:255', Rule::unique('products', 'barcode')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'cost_price'    => 'nullable|numeric|min:0',
                'selling_price' => 'nullable|numeric|min:0',
                'profit_margin' => 'nullable|numeric|min:0',
                'category_id'   => ['nullable', 'integer', Rule::exists('product_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
                'unit_id'       => ['nullable', 'integer', Rule::exists('product_units', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            ]);

            DB::beginTransaction();

            [$defaultCategoryId, $defaultUnitId] = $this->resolveDefaultCategoryAndUnit();

            $costPrice    = (float) ($validated['cost_price'] ?? 0);
            $profitMargin = (float) ($validated['profit_margin'] ?? 0);
            $sellingPrice = (float) ($validated['selling_price'] ?? ($costPrice * (1 + $profitMargin / 100)));

            $product = Product::create([
                'name'              => $validated['name'],
                'sku'               => $this->generateQuickSku($validated['name']),
                'barcode'           => $validated['barcode'] ?? null,
                'category_id'       => $validated['category_id'] ?? $defaultCategoryId,
                'unit_id'           => $validated['unit_id'] ?? $defaultUnitId,
                'price'             => $sellingPrice,
                'selling_price'     => $sellingPrice,
                'cost_price'        => $costPrice,
                'profit_margin'     => $profitMargin,
                'min_stock'         => 10,
                'tax_rate'          => 0,
                'status'            => 1,
                'expiry_applicable' => 0,
            ]);

            Stock::create([
                'product_id'      => $product->id,
                'current_stock'   => 0,
                'min_stock_level' => 10,
                'location'        => 'Main Store',
                'stock_type'      => 'in',
                'quantity'        => 0,
                'cost_per_unit'   => 0,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'created',
                'message' => 'Product created successfully.',
                'product' => $this->formatProductForScan($product->fresh('stock')),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Quick product creation error:', ['message' => $e->getMessage()]);
            return response()->json([
                'status'  => 'error',
                'message' => 'Could not create product: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function resolveNewProducts(array $products): array
    {
        $resolved = [];

        foreach ($products as $index => $row) {
            $rawId = trim((string) ($row['product_id'] ?? ''));

            if ($rawId === '') {
                continue;
            }

            if (str_starts_with($rawId, 'NEW:')) {
                $name = trim(substr($rawId, 4));
                if ($name === '') {
                    throw new \Exception("New product name is empty in row #{$index}.");
                }

                [$categoryId, $unitId] = $this->resolveDefaultCategoryAndUnit();

                $costPrice    = (float) ($row['cost_price'] ?? 0);
                $profitMargin = (float) ($row['profit_margin'] ?? 0);
                $sellingPrice = (float) ($row['selling_price'] ?? ($costPrice * (1 + $profitMargin / 100)));

                $product = Product::create([
                    'name'              => $name,
                    'sku'               => $this->generateQuickSku($name),
                    'barcode'           => $row['barcode'] ?? null,
                    'category_id'       => $categoryId,
                    'unit_id'           => $unitId,
                    'price'             => $sellingPrice,
                    'selling_price'     => $sellingPrice,
                    'cost_price'        => $costPrice,
                    'profit_margin'     => $profitMargin,
                    'min_stock'         => 10,
                    'tax_rate'          => 0,
                    'status'            => 1,
                    'expiry_applicable' => !empty($row['expiry_date']) ? 1 : 0,
                ]);

                Stock::create([
                    'product_id'      => $product->id,
                    'current_stock'   => 0,
                    'min_stock_level' => 10,
                    'location'        => 'Main Store',
                    'stock_type'      => 'in',
                    'quantity'        => 0,
                    'cost_per_unit'   => 0,
                ]);

                $resolved[$index] = $product->id;
                continue;
            }

            if (is_numeric($rawId)) {
                $resolved[$index] = (int) $rawId;
                continue;
            }

            throw new \Exception("Invalid product_id in row #{$index}: {$rawId}");
        }

        return $resolved;
    }

    private function resolveDefaultCategoryAndUnit(): array
    {
        $category = ProductCategory::firstOrCreate(
            ['name' => 'General'],
            ['status' => 1]
        );

        $unit = ProductUnit::firstOrCreate(
            ['name' => 'Piece']
        );

        return [$category->id, $unit->id];
    }

    private function generateQuickSku(string $name): string
    {
        $base = 'AUTO-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'PROD', 0, 6));
        $sku = $base . '-' . now()->format('His');

        $original = $sku;
        $i = 1;
        while (Product::where('sku', $sku)->exists()) {
            $sku = $original . '-' . $i;
            $i++;
        }

        return $sku;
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
            'profit_margin'  => (float) $product->profit_margin,
            'price'          => (float) $product->price,
            'expiry_date'    => $product->expiry_date
                ? Carbon::parse($product->expiry_date)->format('Y-m-d')
                : null,
            'current_stock'  => (float) ($product->stock->current_stock ?? 0),
            'min_stock'      => (float) ($product->min_stock ?? 10),
            'status'         => (int) $product->status,
        ];
    }

    private function validateBarcodes(array $products, array $resolvedProductIds = []): void
    {
        $barcodes = collect($products)
            ->pluck('barcode')
            ->filter()
            ->map(fn($b) => trim($b))
            ->unique()
            ->values();

        if ($barcodes->isEmpty()) {
            return;
        }

        $conflicts = Product::whereIn('barcode', $barcodes)
            ->get(['id', 'barcode', 'name']);

        $errors = [];

        foreach ($products as $index => $row) {
            $barcode = isset($row['barcode']) ? trim($row['barcode']) : '';

            if ($barcode === '') {
                continue;
            }

            $rowProductId = $resolvedProductIds[$index] ?? null;

            if ($rowProductId === null && is_numeric($row['product_id'] ?? null)) {
                $rowProductId = (int) $row['product_id'];
            }

            $conflict = $conflicts->firstWhere('barcode', $barcode);

            if ($conflict && (int) $conflict->id !== (int) $rowProductId) {
                $errors["products.{$index}.barcode"] =
                    "This barcode ({$barcode}) is already used by product \"{$conflict->name}\" (ID #{$conflict->id}). "
                    . "Each barcode must be unique.";
            }
        }

        if (!empty($errors)) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }
}