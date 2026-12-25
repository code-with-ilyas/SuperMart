<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\OrderItem;
use App\Models\ProductUnit;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\StockDisposal;
use App\Models\StockOut;
use App\Models\SupplierPurchaseItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = 100;

        $query = Product::with(['category', 'unit']);

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('sku', 'LIKE', "%{$search}%")
                    ->orWhere('barcode', 'LIKE', "%{$search}%");
            });
        }

        if ($request->has('category_id') && !empty($request->category_id)) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->latest()->paginate($perPage);

        $categories = ProductCategory::where('status', 1)->get();

        return view('products.index', compact('products', 'categories', 'perPage'));
    }

    public function create()
    {
        $categories = ProductCategory::orderBy('name')->get();
        $units = ProductUnit::orderBy('name')->get();

        return view('products.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'unit_id' => ['required', 'integer', Rule::exists('product_units', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',    // ✅ ADDED
            'profit_margin' => 'nullable|numeric|min:0',    // ✅ ADDED
            'min_stock' => 'nullable|integer|min:0',
            'tax_rate' => 'nullable|numeric|min:0',
            'status' => 'nullable|boolean',
            'expiry_applicable' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['status'] = $request->boolean('status');
        $validated['expiry_applicable'] = $request->boolean('expiry_applicable');

        // ✅ Keep price and selling_price in sync
        // (the form's "Selling Price" field is submitted as `price`)
        if (empty($validated['selling_price'])) {
            $validated['selling_price'] = $validated['price'];
        }

        // ✅ Auto-compute profit_margin from cost_price and selling_price
        if (empty($validated['profit_margin'])) {
            $cost = (float) ($validated['cost_price'] ?? 0);
            $sell = (float) $validated['selling_price'];
            if ($cost > 0 && $sell > 0) {
                $validated['profit_margin'] = round((($sell - $cost) / $cost) * 100, 2);
            }
        }

        if ($request->hasFile('image')) {
            // Random hash filename on the public disk; the upload is already
            // restricted to real jpg/png/webp images by validation above.
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        if (empty(trim((string) ($validated['sku'] ?? '')))) {
            $validated['sku'] = $this->generateNextSku();
        }
        // Barcode field removed from product pages: SKU is the single code,
        // mirrored so existing scan lookups keep working unchanged.
        $validated['barcode'] = $validated['sku'];

        $product = Product::create($validated);

        // ✅ If we came from the purchase form, go back there with the new product preselected
        if ($request->boolean('return_to_purchase')) {
            return redirect()
                ->route('supplier-purchases.create')
                ->with('new_product_id', $product->id)
                ->with('success', 'Product created! Now enter the purchase details below.');
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully');
    }

    public function edit(Product $product)
    {
        $categories = ProductCategory::orderBy('name')->get();
        $units = ProductUnit::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories', 'units'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product->id)->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'unit_id' => ['required', 'integer', Rule::exists('product_units', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',    // ✅ ADDED
            'profit_margin' => 'nullable|numeric|min:0',    // ✅ ADDED
            'min_stock' => 'nullable|integer|min:0',
            'tax_rate' => 'nullable|numeric|min:0',
            'status' => 'nullable|boolean',
            'expiry_applicable' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $validated['status'] = $request->boolean('status');
        $validated['expiry_applicable'] = $request->boolean('expiry_applicable');

        // ✅ Keep price and selling_price in sync
        if (empty($validated['selling_price'])) {
            $validated['selling_price'] = $validated['price'];
        }

        // ✅ Auto-compute profit_margin from cost_price and selling_price
        if (empty($validated['profit_margin'])) {
            $cost = (float) ($validated['cost_price'] ?? 0);
            $sell = (float) $validated['selling_price'];
            if ($cost > 0 && $sell > 0) {
                $validated['profit_margin'] = round((($sell - $cost) / $cost) * 100, 2);
            }
        }

        if ($request->hasFile('image')) {
            $oldImage = $product->image;
            $validated['image'] = $request->file('image')->store('products', 'public');
            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        if (empty(trim((string) ($validated['sku'] ?? '')))) {
            $validated['sku'] = $product->sku;
        }
        $validated['barcode'] = $validated['sku'];

        $product->update($validated);

        // Keep the legacy stocks.min_stock_level mirror in sync with the
        // product's min_stock (the single low-stock rule lives on products).
        $product->stock?->update(['min_stock_level' => (float) ($product->min_stock ?? 0)]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully');
    }

    public function destroy(Product $product)
    {
        // Products with transaction history must not be deleted: the FK
        // cascades would erase sales/purchase/return history with them.
        $hasHistory = OrderItem::where('product_id', $product->id)->exists()
            || SupplierPurchaseItem::where('product_id', $product->id)->exists()
            || SaleReturn::where('product_id', $product->id)->exists()
            || PurchaseReturn::where('product_id', $product->id)->exists()
            || StockOut::where('product_id', $product->id)->exists()
            || StockAdjustment::where('product_id', $product->id)->exists()
            || StockDisposal::where('product_id', $product->id)->exists()
            || StockBatch::where('product_id', $product->id)->where('remaining_quantity', '>', 0)->exists()
            || (float) ($product->stock->current_stock ?? 0) > 0;

        if ($hasHistory) {
            return redirect()->route('products.index')
                ->with('error', 'This product has stock or transaction history and cannot be deleted. Deactivate it instead.');
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully');
    }

    private function generateNextSku(): string
    {
        $tenantId = auth()->user()?->tenant_id;
        $max = Product::where('tenant_id', $tenantId)
            ->pluck('sku')
            ->filter(fn ($sku) => ctype_digit((string) $sku))
            ->map(fn ($sku) => (int) $sku)
            ->max() ?? 0;

        do {
            $max++;
            $sku = str_pad((string) $max, 3, '0', STR_PAD_LEFT);
        } while (Product::where('tenant_id', $tenantId)
            ->where(fn ($q) => $q->where('sku', $sku)->orWhere('barcode', $sku))
            ->exists());

        return $sku;
    }

    public function lookupByBarcode(Request $request)
    {
        $barcode = trim((string) $request->query('barcode', ''));
        $selfProductId = $request->query('self_product_id');

        if ($barcode === '') {
            return response()->json([
                'status'  => 'empty',
                'message' => 'No barcode provided.',
            ], 400);
        }

        $query = Product::whereNotNull('barcode')
            ->whereRaw('LOWER(TRIM(barcode)) = ?', [strtolower($barcode)]);

        if ($selfProductId) {
            $query->where('id', '!=', $selfProductId);
        }

        $match = $query->first(['id', 'name', 'sku', 'barcode']);

        if ($match) {
            return response()->json([
                'status'     => 'found',
                'message'    => "This barcode is already assigned to \"{$match->name}\" (ID #{$match->id}).",
                'product'    => [
                    'id'      => $match->id,
                    'name'    => $match->name,
                    'sku'     => $match->sku,
                    'barcode' => $match->barcode,
                ],
                'scanned'    => $barcode,
            ]);
        }

        return response()->json([
            'status'  => 'not_found',
            'message' => 'Barcode is available.',
            'scanned' => $barcode,
        ]);
    }
}