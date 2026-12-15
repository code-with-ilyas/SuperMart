<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\StockDisposal;

class StockBatchService
{
    /**
     * FEFO deduction — closest expiry first, skips expired batches.
     */
    public function deductFefo(int $productId, float $quantity): array
    {
        $consumed = [];

        $batches = StockBatch::where('product_id', $productId)
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                  ->orWhereDate('expiry_date', '>=', today());
            })
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;

        foreach ($batches as $batch) {
            if ($remaining <= 0) break;
            $take = min($batch->remaining_quantity, $remaining);
            $batch->remaining_quantity -= $take;
            $remaining -= $take;

            if ($batch->remaining_quantity <= 0) {
                $batch->remaining_quantity = 0;
                $batch->status = 'depleted';
            }
            $batch->save();

            $consumed[$batch->id] = ($consumed[$batch->id] ?? 0) + $take;
        }

        if ($remaining > 0) {
            throw new \Exception("Not enough non-expired batch stock. Short by {$remaining} units.");
        }

        return $consumed;
    }

    /**
     * Put quantity back into batch stock (sale returns, stock-out reversal).
     * Revives the earliest-expiry depleted/active batch; creates a return
     * batch when the product has no batch to revive. Without this, returned
     * units raised stocks.current_stock but stayed unsellable at POS
     * because FEFO found no batch quantity.
     */
    public function restoreToBatch(int $productId, float $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $batch = StockBatch::where('product_id', $productId)
            ->whereIn('status', ['active', 'depleted'])
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->first();

        if ($batch) {
            $batch->remaining_quantity += $quantity;
            $batch->status = 'active';
            $batch->save();
            return;
        }

        $product = \App\Models\Product::withoutGlobalScope('tenant')->find($productId);
        $stock = \App\Models\Stock::withoutGlobalScope('tenant')->where('product_id', $productId)->first();

        $batch = new StockBatch([
            'product_id'         => $productId,
            'stock_id'           => $stock?->id,
            'batch_number'       => 'RET-' . now()->format('YmdHis'),
            'expiry_date'        => null,
            'quantity'           => $quantity,
            'remaining_quantity' => $quantity,
            'cost_per_unit'      => (float) ($product?->cost_price ?? 0),
            'status'             => 'active',
        ]);
        $batch->tenant_id = $product?->tenant_id;
        $batch->save();
    }

    /**
     * Deduct batch stock for a manual stock-out (damage/wastage). Unlike
     * POS FEFO this may consume expired batches (wastage is often expired
     * stock) and never throws on batch shortfall: legacy stock without
     * batches is deducted from the stocks row by the caller.
     */
    public function deductForStockOut(int $productId, float $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $batches = StockBatch::where('product_id', $productId)
            ->whereIn('status', ['active', 'expired'])
            ->where('remaining_quantity', '>', 0)
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $remaining = $quantity;
        foreach ($batches as $batch) {
            if ($remaining <= 0) break;
            $take = min($batch->remaining_quantity, $remaining);
            $batch->remaining_quantity -= $take;
            $remaining -= $take;
            if ($batch->remaining_quantity <= 0) {
                $batch->remaining_quantity = 0;
                $batch->status = 'depleted';
            }
            $batch->save();
        }
    }

    public function hasExpiredStock(int $productId): bool
    {
        return StockBatch::where('product_id', $productId)
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', today())
            ->exists();
    }

    public function dispose(StockBatch $batch, float $quantity, string $reason, ?string $notes = null): StockDisposal
    {
        $quantity = min($quantity, $batch->remaining_quantity);
        $loss = $quantity * $batch->cost_per_unit;

        $disposal = StockDisposal::create([
            'stock_batch_id' => $batch->id,
            'product_id'     => $batch->product_id,
            'quantity'       => $quantity,
            'loss_value'     => $loss,
            'reason'         => $reason,
            'notes'          => $notes,
            'disposed_by'    => auth()->id(),
            'disposed_at'    => now(),
        ]);

        $batch->remaining_quantity -= $quantity;
        if ($batch->remaining_quantity <= 0) {
            $batch->remaining_quantity = 0;
            $batch->status = 'disposed';
        }
        $batch->save();

        $this->syncStockRow($batch->product_id);

        return $disposal;
    }

    public function syncStockRow(int $productId): void
    {
        $total = StockBatch::where('product_id', $productId)
            ->whereIn('status', ['active', 'expired'])
            ->sum('remaining_quantity');

        \App\Models\Stock::where('product_id', $productId)
            ->update(['current_stock' => $total]);
    }
}