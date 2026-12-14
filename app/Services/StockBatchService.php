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