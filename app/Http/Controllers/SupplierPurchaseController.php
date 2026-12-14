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

    public function index()
    {
        $purchases = SupplierPurchase::with(['supplier', 'items.product'])
            ->latest()
            ->paginate(20);

        return view('supplier_purchases.index', compact('purchases'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();

        // ✅ Include ALL products (ignore global scopes) so the dropdown list is complete
        $products = Product::withoutGlobalScopes()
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
                'supplier_id' => 'required|exists:suppliers,id',
                'invoice_no' => 'required|unique:supplier_purchases',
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

            $discount = $request->discount ?? 0;
            $tax = $request->tax ?? 0;
            $shippingCost = $request->shipping_cost ?? 0;
            $grandTotal = $subtotal - $discount + $tax + $shippingCost;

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
                'status' => $request->status ?? 'pending',
                'received_date' => $request->received_date ?? null,
                'notes' => $request->notes ?? null,
            ]);

            $purchase->load('supplier');
            foreach ($items as $itemData) {
                $item = $purchase->items()->create($itemData);
                $this->sync->syncItem($purchase, $item);
            }

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', 'Purchase order created successfully! Stock and batches updated.');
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
        $purchase = SupplierPurchase::with([
            'items.product' => fn ($q) => $q->withoutGlobalScopes(),
            'supplier'
        ])->findOrFail($id);

        $suppliers = Supplier::orderBy('name')->get();

        // ✅ Include ALL products (ignore global scopes) so prefilled rows
        //    can always find their matching <li> by product_id.
        $products = Product::withoutGlobalScopes()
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

            $purchase = SupplierPurchase::findOrFail($id);

            $validated = $request->validate([
                'supplier_id' => 'required|exists:suppliers,id',
                'invoice_no' => 'required|unique:supplier_purchases,invoice_no,' . $id,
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

            $this->sync->reverseSync($purchase);
            $purchase->items()->delete();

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

            $discount = $request->discount ?? 0;
            $tax = $request->tax ?? 0;
            $shippingCost = $request->shipping_cost ?? 0;
            $grandTotal = $subtotal - $discount + $tax + $shippingCost;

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
                'status' => $request->status ?? 'pending',
                'received_date' => $request->received_date ?? null,
                'notes' => $request->notes ?? null,
            ]);

            $purchase->load('supplier');
            foreach ($items as $itemData) {
                $item = $purchase->items()->create($itemData);
                $this->sync->syncItem($purchase, $item);
            }

            DB::commit();

            return redirect()->route('supplier-purchases.index')
                ->with('success', 'Purchase order updated successfully! Stock and batches re-synced.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Update Error:', ['message' => $e->getMessage()]);
            return back()->with('error', 'Error updating purchase: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $purchase = SupplierPurchase::with('items')->findOrFail($id);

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
        $lastPurchase = SupplierPurchase::latest()->first();
        $nextNumber = $lastPurchase ? intval(substr($lastPurchase->invoice_no, 3)) + 1 : 1;
        return 'INV' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }

    public function getProductDetails($id)
    {
        $product = Product::withoutGlobalScopes()->with('stock')->find($id);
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

        // ✅ Ignore global scopes so scanning finds inactive products too
        $matches = Product::withoutGlobalScopes()
            ->with('stock')
            ->whereNotNull('barcode')
            ->whereRaw('LOWER(TRIM(barcode)) = ?', [strtolower($barcode)])
            ->get();

        if ($matches->isEmpty()) {
            $partial = collect();

            if (!$request->boolean('strict')) {
                $partial = Product::withoutGlobalScopes()
                    ->with('stock')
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
                'barcode'       => 'nullable|string|max:255|unique:products,barcode',
                'cost_price'    => 'nullable|numeric|min:0',
                'selling_price' => 'nullable|numeric|min:0',
                'profit_margin' => 'nullable|numeric|min:0',
                'category_id'   => 'nullable|exists:product_categories,id',
                'unit_id'       => 'nullable|exists:product_units,id',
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

        $conflicts = Product::withoutGlobalScopes()
            ->whereIn('barcode', $barcodes)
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