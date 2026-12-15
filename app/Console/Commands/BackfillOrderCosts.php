<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 (asal profit): fills the FEFO cost snapshot columns on sale
 * lines and sale returns created before cost snapshots existed.
 *
 * Best effort: unit_cost = the product's current cost_price (0 when the
 * product or its cost is missing), cost_total = unit_cost × quantity.
 * Idempotent — only rows with a NULL snapshot are touched, so running
 * it twice changes nothing the second time.
 *
 * Usage:
 *   php artisan orders:backfill-costs            (fill NULL snapshots)
 *   php artisan orders:backfill-costs --dry-run  (count only, no writes)
 */
class BackfillOrderCosts extends Command
{
    protected $signature = 'orders:backfill-costs
        {--dry-run : Count the rows that would be filled without writing anything}';

    protected $description = 'Backfill FEFO cost snapshots (unit_cost/cost_total) on old order items and sale returns';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (!Schema::hasColumn('order_items', 'cost_total')) {
            $this->error('order_items.cost_total column does not exist yet. Run `php artisan migrate` first.');
            return self::FAILURE;
        }

        $orderStats  = $this->backfillTable('order_items', $dryRun);
        $returnStats = Schema::hasColumn('sale_returns', 'cost_total')
            ? $this->backfillTable('sale_returns', $dryRun)
            : ['filled' => 0, 'zero' => 0];

        $verb = $dryRun ? 'Would fill' : 'Filled';
        $this->info("{$verb} {$orderStats['filled']} order item(s) ({$orderStats['zero']} with zero cost — product cost_price missing/0).");
        $this->info("{$verb} {$returnStats['filled']} sale return(s) ({$returnStats['zero']} with zero cost).");

        if ($dryRun) {
            $this->comment('Dry run: nothing was written.');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{filled: int, zero: int}
     */
    private function backfillTable(string $table, bool $dryRun): array
    {
        $filled = 0;
        $zero = 0;
        $productCosts = [];

        DB::table($table)
            ->whereNull('cost_total')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($table, $dryRun, &$filled, &$zero, &$productCosts) {
                foreach ($rows as $row) {
                    if (!array_key_exists($row->product_id, $productCosts)) {
                        $productCosts[$row->product_id] = (float) (DB::table('products')
                            ->where('id', $row->product_id)
                            ->value('cost_price') ?? 0);
                    }

                    $unitCost = round($productCosts[$row->product_id], 2);
                    $costTotal = round($unitCost * (float) $row->quantity, 2);

                    if (!$dryRun) {
                        DB::table($table)->where('id', $row->id)->update([
                            'unit_cost'  => $unitCost,
                            'cost_total' => $costTotal,
                        ]);
                    }

                    $filled++;
                    if ($unitCost <= 0) {
                        $zero++;
                    }
                }
            });

        return ['filled' => $filled, 'zero' => $zero];
    }
}
