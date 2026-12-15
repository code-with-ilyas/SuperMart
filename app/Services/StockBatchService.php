<?php

namespace App\Services;

use App\Models\StockBatch;
use App\Models\StockDisposal;

class StockBatchService
{
    /**
     * FEFO deduction — closest expiry first, skips expired batches.
     * Returns the consumed map [batch_id => quantity].
     */
    public function deductFefo(int $productId, float $quantity): array
    {
        return $this->deductFefoDetailed($productId, $quantity)['consumed'];
    }

    /**
     * Same FEFO deduction as deductFefo(), but also reports the cost of
     * the batches consumed so a sale line can store its true COGS
     * snapshot. Deduction behaviour is identical — this only records
     * what was taken and at what cost.
     *
     * @return array{consumed: array<int, float>, cost_total: float, unit_cost: float, batches: array<int, array{quantity: float, unit_cost: float, cost_total: float}>}
     */
    public function deductFefoDetailed(int $productId, float $quantity): array
    {
        $consumed = [];
        $batchesDetail = [];
        $costTotal = 0.0;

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

            $batchUnitCost = (float) $batch->cost_per_unit;
            $batchCost = round($take * $batchUnitCost, 2);
            $costTotal = round($costTotal + $batchCost, 2);
            $batchesDetail[$batch->id] = [
                'quantity'   => ($batchesDetail[$batch->id]['quantity'] ?? 0) + $take,
                'unit_cost'  => $batchUnitCost,
                'cost_total' => round(($batchesDetail[$batch->id]['cost_total'] ?? 0) + $batchCost, 2),
            ];
        }

        if ($remaining > 0) {
            throw new \Exception("Not enough non-expired batch stock. Short by {$remaining} units.");
        }

        return [
            'consumed'   => $consumed,
            'cost_total' => $costTotal,
            'unit_cost'  => $quantity > 0 ? round($costTotal / $quantity, 2) : 0.0,
            'batches'    => $batchesDetail,
        ];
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
        $this->restoreToBatchDetailed($productId, $quantity);
    }

    /**
     * Same restore as restoreToBatch(), but returns the unit cost of
     * the batch the stock went back into, so a sale return can record
     * the cost that should stop counting in COGS.
     */
    public function restoreToBatchDetailed(int $productId, float $quantity): float
    {
        if ($quantity <= 0) {
            return 0.0;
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
            return (float) $batch->cost_per_unit;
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

        return (float) $batch->cost_per_unit;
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