<?php

namespace App\Console\Commands;

use App\Models\StockBatch;
use App\Models\SupplierPurchase;
use App\Services\SupplierPurchaseSyncService;
use Illuminate\Console\Command;

class BackfillPurchaseBatches extends Command
{
    protected $signature = 'purchases:backfill-batches {--force : Also re-create batches that already exist}';

    protected $description = 'Create stock_batches rows for existing supplier purchases that were saved before batch tracking was added.';

    public function handle(SupplierPurchaseSyncService $sync): int
    {
        $this->info('🔄 Backfilling stock_batches from existing purchases...');
        $this->warn('   (This will NOT modify stocks.current_stock — only create batch rows)');

        $purchases = SupplierPurchase::with(['items', 'supplier'])->get();

        $created = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($purchases as $purchase) {
            foreach ($purchase->items as $item) {
                $batchNumber = $purchase->invoice_no . '-P' . $item->id;
                $exists = StockBatch::where('batch_number', $batchNumber)->exists();

                if ($exists && !$this->option('force')) {
                    $skipped++;
                    continue;
                }

                if ($exists && $this->option('force')) {
                    StockBatch::where('batch_number', $batchNumber)->delete();
                }

                try {
                    // ✅ Only create the batch — do NOT touch stocks.current_stock
                    StockBatch::create([
                        'product_id'         => $item->product_id,
                        'stock_id'           => optional(\App\Models\Stock::where('product_id', $item->product_id)->first())->id,
                        'batch_number'       => $batchNumber,
                        'expiry_date'        => $item->expiry_date,
                        'quantity'           => $item->quantity,
                        'remaining_quantity' => $item->quantity,
                        'cost_per_unit'      => $item->cost_price,
                        'location'           => 'Main Store',
                        'supplier_reference' => $purchase->invoice_no,
                        'remarks'            => 'Backfilled from PO ' . $purchase->invoice_no,
                        'status'             => $item->expiry_date && \Carbon\Carbon::parse($item->expiry_date)->isPast()
                            ? 'expired'
                            : 'active',
                    ]);

                    $created++;
                    $this->line("  ✅ {$purchase->invoice_no} → product #{$item->product_id} (batch {$batchNumber})");
                } catch (\Exception $e) {
                    $errors++;
                    $this->error("  ❌ {$purchase->invoice_no} → product #{$item->product_id}: {$e->getMessage()}");
                }
            }
        }

        $this->newLine();
        $this->info("✅ Done. Created: {$created}, Skipped: {$skipped}, Errors: {$errors}");

        return self::SUCCESS;
    }
}