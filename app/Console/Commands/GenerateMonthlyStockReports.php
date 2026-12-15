<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\StockReportGenerator;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateMonthlyStockReports extends Command
{
    protected $signature = 'stock-reports:generate-monthly
        {--month= : Month to generate, format YYYY-MM (default: previous month)}
        {--force : Regenerate even if a report already exists for the month}';

    protected $description = 'Generate the monthly stock report for every active tenant (runs automatically on the 1st of each month)';

    public function handle(StockReportGenerator $generator): int
    {
        $monthOption = $this->option('month');

        if ($monthOption) {
            try {
                $target = Carbon::createFromFormat('Y-m', $monthOption)->startOfMonth();
            } catch (\Throwable) {
                $this->error("Invalid --month value '{$monthOption}'. Use format YYYY-MM, e.g. 2026-11.");
                return self::FAILURE;
            }
        } else {
            $target = now()->subMonthNoOverflow()->startOfMonth();
        }

        $year = (int) $target->format('Y');
        $month = (int) $target->format('n');
        $label = $target->format('F Y');

        $tenants = Tenant::where('is_active', true)->orderBy('id')->get();

        if ($tenants->isEmpty()) {
            $this->warn('No active tenants found. Nothing to generate.');
            return self::SUCCESS;
        }

        $this->info("Generating {$label} stock reports for {$tenants->count()} active tenant(s)...");

        $created = 0;
        $skipped = 0;
        $noData = 0;

        foreach ($tenants as $tenant) {
            $result = $generator->generate(
                tenantId: $tenant->id,
                year: $year,
                month: $month,
                createdBy: null, // null = auto-generated (notes field records this)
                force: (bool) $this->option('force'),
            );

            match ($result['status']) {
                StockReportGenerator::STATUS_CREATED => $this->line("  ✓ {$tenant->name}: report #{$result['report']->id} created"),
                StockReportGenerator::STATUS_EXISTS => $this->line("  • {$tenant->name}: report already exists, skipped"),
                default => $this->line("  • {$tenant->name}: no stock data for {$label}, skipped"),
            };

            $created += $result['status'] === StockReportGenerator::STATUS_CREATED ? 1 : 0;
            $skipped += $result['status'] === StockReportGenerator::STATUS_EXISTS ? 1 : 0;
            $noData += $result['status'] === StockReportGenerator::STATUS_NO_DATA ? 1 : 0;
        }

        $this->info("Done. Created: {$created}, already existed: {$skipped}, no data: {$noData}.");

        return self::SUCCESS;
    }
}
