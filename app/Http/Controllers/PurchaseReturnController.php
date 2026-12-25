<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Services\StockBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $returns = PurchaseReturn::with(['supplier', 'product', 'supplierPurchase'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$request->search.'%'))
                ->orWhereHas('product', fn ($p) => $p
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('sku', 'like', '%'.$request->search.'%')
                    ->orWhere('barcode', 'like', '%'.$request->search.'%'))))
            ->latest('return_date')
            ->paginate(100)->withQueryString();
        // Only received purchases hold stock that can be returned.
        $purchases = SupplierPurchase::with('supplier')->where('status', 'received')->latest()->limit(100)->get();
        $suppliers = Supplier::orderBy('name')->get();
        $products  = Product::orderBy('name')->get();
        $totalReturned = PurchaseReturn::where('status', 'completed')->sum('total_amount');

        return view('purchase_returns.index', compact(
            'returns',
            'purchases',
            'suppliers',
            'products',
            'totalReturned'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateReturnData($request);

        try {
            DB::transaction(function () use (&$data) {
                [$purchase, $product, $quantity] = $this->resolveReturnContext($data);

                $return = PurchaseReturn::create($data);

                if ($return->status === 'completed') {
                    $this->deductReturnedStock($purchase, $product->id, $quantity);
                }
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return back()->with('success', 'Purchase return recorded successfully.');
    }

    public function edit(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load(['supplier', 'product', 'supplierPurchase']);

        // Received purchases hold returnable stock; the return's own
        // purchase stays selectable even if its status changed later.
        $purchases = SupplierPurchase::with('supplier')
            ->where(function ($q) use ($purchaseReturn) {
                $q->where('status', 'received')
                    ->orWhere('id', $purchaseReturn->supplier_purchase_id);
            })
            ->latest()
            ->limit(100)
            ->get();
        $suppliers = Supplier::orderBy('name')->get();
        $products  = Product::orderBy('name')->get();

        // Returnable hint for the return's current purchase + product.
        $purchasedQty = 0.0;
        $returnedByOthers = 0.0;
        if ($purchaseReturn->supplierPurchase) {
            $purchasedQty = (float) $purchaseReturn->supplierPurchase->items()
                ->where('product_id', $purchaseReturn->product_id)
                ->sum('quantity');
            $returnedByOthers = (float) PurchaseReturn::where('supplier_purchase_id', $purchaseReturn->supplier_purchase_id)
                ->where('product_id', $purchaseReturn->product_id)
                ->where('status', 'completed')
                ->where('id', '!=', $purchaseReturn->id)
                ->sum('quantity');
        }

        return view('purchase_returns.edit', compact(
            'purchaseReturn',
            'purchases',
            'suppliers',
            'products',
            'purchasedQty',
            'returnedByOthers'
        ));
    }

    /**
     * Phase 4 — edit a purchase return. The stock effect is reversed
     * and re-applied inside one transaction, exactly mirroring
     * store/destroy: reverse the old completed effect, save the new
     * values, then apply the new completed effect (with the same
     * consumed-batch guard). Supplier due is computed from
     * purchase_returns totals, so it follows automatically.
     */
    public function update(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $data = $this->validateReturnData($request);

        try {
            DB::transaction(function () use (&$data, $purchaseReturn) {
                $return = PurchaseReturn::lockForUpdate()->findOrFail($purchaseReturn->id);

                [$purchase, $product, $quantity] = $this->resolveReturnContext($data, $return->id);

                // Reverse the old stock effect before applying the new one.
                if ($return->status === 'completed') {
                    $oldPurchase = SupplierPurchase::find($return->supplier_purchase_id);
                    $this->restoreReturnedStock($oldPurchase, (int) $return->product_id, (float) $return->quantity);
                }

                $return->update($data);

                if ($return->status === 'completed') {
                    $this->deductReturnedStock($purchase, $product->id, $quantity);
                }
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('purchase-returns.index')
            ->with('success', 'Purchase return updated. Stock and supplier due adjusted.');
    }

    private function validateReturnData(Request $request): array
    {
        return $request->validate([
            'supplier_purchase_id' => ['required', 'integer'],
            'supplier_id'          => ['required', 'integer'],
            'product_id'           => ['required', 'integer'],
            'quantity'             => ['required', 'integer', 'min:1'],
            'price'                => ['required', 'numeric', 'min:0'],
            'return_date'          => ['required', 'date'],
            'status'               => ['required', 'in:pending,completed,cancelled'],
            'reason'               => ['nullable', 'string', 'max:500'],
        ]);
    }

    /**
     * Resolve and guard a purchase return (shared by store/update):
     * tenant-scoped purchase/supplier/product, supplier must match
     * the purchase, completed returns only on received purchases
     * (Phase 3 guard), product must be on the purchase, and the
     * completed quantity may not exceed purchased minus already
     * returned (excluding $excludeReturnId when editing). The price
     * is recomputed from the purchase cost actually paid.
     *
     * @return array{0: SupplierPurchase, 1: Product, 2: float}
     */
    private function resolveReturnContext(array &$data, ?int $excludeReturnId = null): array
    {
        $purchase = SupplierPurchase::find($data['supplier_purchase_id']);
        $supplier = Supplier::find($data['supplier_id']);
        $product = Product::find($data['product_id']);

        if (! $purchase || ! $supplier || ! $product) {
            throw ValidationException::withMessages(['supplier_purchase_id' => 'Selected purchase, supplier or product is invalid for this account.']);
        }

        if ((int) $purchase->supplier_id !== (int) $supplier->id) {
            throw ValidationException::withMessages(['supplier_id' => 'Selected supplier does not match the selected purchase.']);
        }

        // A pending/approved purchase has no stock in inventory yet,
        // so there is nothing to return. Completed returns deduct
        // stock — only received purchases may be returned.
        if ($data['status'] === 'completed' && ! $purchase->isReceived()) {
            throw ValidationException::withMessages([
                'supplier_purchase_id' => 'Only received purchases can be returned. Mark the purchase as received first.',
            ]);
        }

        $items = $purchase->items()->where('product_id', $product->id)->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['product_id' => 'Selected product was not part of the selected purchase.']);
        }

        $purchasedQty = (float) $items->sum('quantity');
        $quantity = (float) $data['quantity'];

        if ($data['status'] === 'completed') {
            $alreadyReturned = (float) PurchaseReturn::where('supplier_purchase_id', $purchase->id)
                ->where('product_id', $product->id)
                ->where('status', 'completed')
                ->when($excludeReturnId, fn ($q) => $q->where('id', '!=', $excludeReturnId))
                ->sum('quantity');

            if ($alreadyReturned + $quantity > $purchasedQty) {
                throw ValidationException::withMessages([
                    'quantity' => "Return quantity exceeds purchased quantity. Purchased: {$purchasedQty}, already returned: {$alreadyReturned}.",
                ]);
            }
        }

        // Value the return at the purchase cost actually paid, not a
        // client-supplied price.
        $unitCost = $purchasedQty > 0 ? (float) $items->sum('subtotal') / $purchasedQty : (float) $data['price'];
        $data['price'] = round($unitCost, 2);
        $data['total_amount'] = round($quantity * $unitCost, 2);

        return [$purchase, $product, $quantity];
    }

    public function destroy(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        try {
            DB::transaction(function () use ($purchaseReturn) {
                if ($purchaseReturn->status === 'completed') {
                    $purchase = SupplierPurchase::find($purchaseReturn->supplier_purchase_id);
                    $this->restoreReturnedStock($purchase, (int) $purchaseReturn->product_id, (float) $purchaseReturn->quantity);
                }
                $purchaseReturn->delete();
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Purchase return deleted.');
    }

    private function deductReturnedStock(SupplierPurchase $purchase, int $productId, float $quantity): void
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();
        if (! $stock || (float) $stock->current_stock < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Cannot return more stock than is currently on hand.']);
        }

        $batches = StockBatch::where('product_id', $productId)
            ->where('supplier_reference', $purchase->invoice_no)
            ->where('remaining_quantity', '>', 0)
            ->whereIn('status', ['active', 'expired'])
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        if ((float) $batches->sum('remaining_quantity') < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Cannot return stock from this purchase because part of it has already been sold or used.']);
        }

        $remaining = $quantity;
        foreach ($batches as $batch) {
            if ($remaining <= 0) break;
            $take = min((float) $batch->remaining_quantity, $remaining);
            $batch->remaining_quantity = (float) $batch->remaining_quantity - $take;
            $remaining -= $take;
            if ($batch->remaining_quantity <= 0) {
                $batch->remaining_quantity = 0;
                $batch->status = 'depleted';
            }
            $batch->save();
        }

        $stock->current_stock = (float) $stock->current_stock - $quantity;
        $stock->quantity = $stock->current_stock;
        $stock->save();
    }

    private function restoreReturnedStock(?SupplierPurchase $purchase, int $productId, float $quantity): void
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();
        if (! $stock) {
            $stock = Stock::create([
                'product_id' => $productId,
                'quantity' => 0,
                'current_stock' => 0,
                'stock_type' => 'in',
                'cost_per_unit' => 0,
            ]);
        }

        $stock->current_stock = (float) $stock->current_stock + $quantity;
        $stock->quantity = $stock->current_stock;
        $stock->save();

        if ($purchase) {
            $batch = StockBatch::where('product_id', $productId)
                ->where('supplier_reference', $purchase->invoice_no)
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->first();

            if ($batch) {
                $batch->remaining_quantity = (float) $batch->remaining_quantity + $quantity;
                $batch->status = 'active';
                $batch->save();
                return;
            }
        }

        app(StockBatchService::class)->restoreToBatch($productId, $quantity);
    }
}
