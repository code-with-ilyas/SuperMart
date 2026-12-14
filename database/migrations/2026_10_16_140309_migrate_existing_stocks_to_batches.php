<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        $stocks = DB::table('stocks')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                  ->from('stock_batches')
                  ->whereColumn('stock_batches.stock_id', 'stocks.id');
            })
            ->get();

        foreach ($stocks as $stock) {
            $remaining = (float) ($stock->current_stock ?? $stock->quantity ?? 0);
            if ($remaining <= 0) continue;

            $expiry = $stock->expiry_date ?? null;
            $status = 'active';
            if ($expiry && Carbon::parse($expiry)->isPast()) {
                $status = 'expired';
            }

            DB::table('stock_batches')->insert([
                'product_id'         => $stock->product_id,
                'stock_id'           => $stock->id,
                'batch_number'       => $stock->batch_number ?? 'MIGRATED-' . $stock->id,
                'expiry_date'        => $expiry,
                'quantity'           => $remaining,
                'remaining_quantity' => $remaining,
                'cost_per_unit'      => $stock->cost_per_unit ?? 0,
                'location'           => $stock->location ?? 'Main Store',
                'supplier_reference' => null,
                'remarks'            => 'Auto-migrated from stocks row #' . $stock->id,
                'status'             => $status,
                'created_at'         => $stock->created_at ?? now(),
                'updated_at'         => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('stock_batches')->whereNotNull('stock_id')->delete();
    }
};