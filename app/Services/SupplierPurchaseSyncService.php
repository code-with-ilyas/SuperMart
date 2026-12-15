<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\SupplierPurchase;
use App\Models\SupplierPurchaseItem;

class SupplierPurchaseSyncService
{
    /**
     * Sync a single purchase item into:
     *   1. products   (cost, selling price, margin, barcode, expiry)
     *   2. stocks     (current_stock += qty, cost_per_unit)
     *   3. stock_batches (new batch row per line item)
     *
     * Returns the created StockBatch.
     */
    public function syncItem(
        SupplierPurchase $purchase,
        SupplierPurchaseItem $item
    ): StockBatch {
        // 1️⃣ Update the product master record
        $product = Product::find($item->product_id);
        if ($product) {
            $product->cost_price    = $item->cost_price;
            $product->profit_margin = $item->profit_margin ?? 0;
            $product->selling_price = $item->selling_price ?? $product->price;
            $product->price         = $item->selling_price ?? $product->price;
            if ($item->barcode)     $product->barcode = $item->barcode;
            if ($item->expiry_date) $product->expiry_date = $item->expiry_date;
            $product->save();
        }

        // 2️⃣ Update the stocks aggregate row
        $stock = Stock::firstOrCreate(
            ['product_id' => $item->product_id],
            [
                'current_stock'   => 0,
                // Mirror of products.min_stock (the single low-stock rule).
                'min_stock_level' => (float) ($product->min_stock ?? 0),
                'location'        => 'Main Store',
                'stock_type'      => 'in',
                'quantity'        => 0,
                'cost_per_unit'   => 0,
            ]
        );
        $stock->current_stock += $item->quantity;
        $stock->quantity = $stock->current_stock;
        $stock->cost_per_unit = $item->cost_price;
        if ($item->expiry_date) {
            $stock->expiry_date = $item->expiry_date;
        }
        $stock->save();

        // 3️⃣ Create the new stock batch (KEY: this is what drives Short Expiry)
        $batchNumber = $this->generateBatchNumber($purchase, $item);

        $batch = StockBatch::create([
            'product_id'         => $item->product_id,
            'stock_id'           => $stock->id,
            'batch_number'       => $batchNumber,
            'expiry_date'        => $item->expiry_date,
            'quantity'           => $item->quantity,
            'remaining_quantity' => $item->quantity,
            'cost_per_unit'      => $item->cost_price,
            'location'           => $stock->location ?? 'Main Store',
            'supplier_reference' => $purchase->invoice_no,
            'remarks'            => 'PO #' . $purchase->invoice_no . ' — ' . ($purchase->supplier->name ?? ''),
            'status'             => $item->expiry_date && \Carbon\Carbon::parse($item->expiry_date)->isPast()
                ? 'expired'
                : 'active',
        ]);

        return $batch;
    }

    /**
     * Reverse the sync — used by update() and destroy().
     *
     * For each batch linked to this purchase (matched via supplier_reference = invoice_no):
     *   - If remaining_quantity == quantity (untouched)  → safe to fully delete
     *   - If remaining_quantity <  quantity (partially sold) → mark depleted / dispose remainder
     *   - Reduce stocks.current_stock by the un-sold portion only
     */
    public function purchaseBatches(SupplierPurchase $purchase)
    {
        $productIds = $purchase->items()->pluck('product_id');

        return StockBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $purchase->tenant_id)
            ->where('supplier_reference', $purchase->invoice_no)
            ->when($productIds->isNotEmpty(), fn ($q) => $q->whereIn('product_id', $productIds))
            ->get();
    }

    public function hasConsumedBatches(SupplierPurchase $purchase): bool
    {
        return $this->purchaseBatches($purchase)->contains(function (StockBatch $batch) {
            return (float) $batch->remaining_quantity < (float) $batch->quantity - 0.0001
                || in_array($batch->status, ['depleted', 'disposed'], true);
        });
    }

    public function reverseSync(SupplierPurchase $purchase): void
    {
        if ($this->hasConsumedBatches($purchase)) {
            throw new \RuntimeException('This purchase cannot be reversed because part of its stock has already been sold or used.');
        }

        foreach ($this->purchaseBatches($purchase) as $batch) {
            $untouched = (float) $batch->remaining_quantity;

            $stock = Stock::withoutGlobalScope('tenant')
                ->where('tenant_id', $purchase->tenant_id)
                ->where('product_id', $batch->product_id)
                ->lockForUpdate()
                ->first();

            if ($stock && $untouched > 0) {
                $stock->current_stock = max(0, (float) $stock->current_stock - $untouched);
                $stock->quantity = $stock->current_stock;
                $stock->save();
            }

            $batch->delete();
        }
    }

    /**
     * Build a readable, unique batch number like INV-1758095898-P1
     */
    private function generateBatchNumber(SupplierPurchase $purchase, SupplierPurchaseItem $item): string
    {
        $suffix = 'P' . $item->id;
        return $purchase->invoice_no . '-' . $suffix;
    }
}