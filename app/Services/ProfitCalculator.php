<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for profit (Phase 1 — asal profit).
 *
 * Profit is COGS-based:
 *   Net Profit = (Completed Sales − Sale Returns)
 *              − (FEFO Cost Snapshots − Restored Return Cost)
 *              − Expenses
 *              − Disposal Losses (expired/damaged stock)
 *
 * Every report (Profit Report, Trading Report, Dashboard) must use
 * this service so the owner never sees two different profit numbers.
 *
 * Lines sold before cost snapshots existed (cost_total NULL) fall back
 * to quantity × the product's current cost_price until
 * `php artisan orders:backfill-costs` fills the snapshots in.
 */
class ProfitCalculator
{
    /**
     * Profit breakdown for a period. Null bounds mean open-ended
     * (lifetime). Date bounds are inclusive: from = start of day,
     * to = end of day.
     *
     * @return array{
     *     gross_sales: float, sale_returns: float, net_sales: float,
     *     cogs: float, gross_profit: float, expenses: float,
     *     disposal_losses: float, net_profit: float,
     *     orders_count: int, profit_margin: float
     * }
     */
    public function forPeriod(?int $tenantId, $from = null, $to = null): array
    {
        $tenantId = $tenantId ?? auth()->user()?->tenant_id;

        $fromAt = $from ? Carbon::parse($from)->startOfDay() : null;
        $toAt   = $to ? Carbon::parse($to)->endOfDay() : null;

        // ---- Sales (completed orders only) ------------------------------
        $orders = DB::table('orders')
            ->where('status', 'completed')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($fromAt, fn ($q) => $q->where('created_at', '>=', $fromAt))
            ->when($toAt, fn ($q) => $q->where('created_at', '<=', $toAt));

        $grossSales  = (float) (clone $orders)->sum('total_amount');
        $ordersCount = (int) (clone $orders)->count();

        // ---- COGS from FEFO cost snapshots ------------------------------
        $cogsGross = $this->costSum(
            table: 'order_items',
            dateColumn: 'orders.created_at',
            tenantId: $tenantId,
            fromAt: $fromAt,
            toAt: $toAt,
            joinOrders: true,
        );

        // ---- Sale returns (revenue back out, restored cost back out) ----
        $saleReturns = 0.0;
        $returnsCost = 0.0;
        if (Schema::hasTable('sale_returns')) {
            $returns = DB::table('sale_returns')
                ->where('status', 'completed')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->when($fromAt, fn ($q) => $q->whereDate('return_date', '>=', $fromAt->toDateString()))
                ->when($toAt, fn ($q) => $q->whereDate('return_date', '<=', $toAt->toDateString()));

            $saleReturns = (float) (clone $returns)->sum('total_amount');
            $returnsCost = $this->costSum(
                table: 'sale_returns',
                dateColumn: 'sale_returns.return_date',
                tenantId: $tenantId,
                fromAt: $fromAt,
                toAt: $toAt,
                joinOrders: false,
            );
        }

        $netSales = round($grossSales - $saleReturns, 2);
        $cogs = round($cogsGross - $returnsCost, 2);
        $grossProfit = round($netSales - $cogs, 2);

        // ---- Expenses ----------------------------------------------------
        $expenses = (float) DB::table('expenses')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($fromAt, fn ($q) => $q->whereDate('expense_date', '>=', $fromAt->toDateString()))
            ->when($toAt, fn ($q) => $q->whereDate('expense_date', '<=', $toAt->toDateString()))
            ->sum('amount');

        // ---- Disposal losses (expired/damaged stock written off) --------
        $disposalLosses = 0.0;
        if (Schema::hasTable('stock_disposals')) {
            $disposalLosses = (float) DB::table('stock_disposals')
                ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                ->when($fromAt, fn ($q) => $q->where('disposed_at', '>=', $fromAt))
                ->when($toAt, fn ($q) => $q->where('disposed_at', '<=', $toAt))
                ->sum('loss_value');
        }

        $expenses = round($expenses, 2);
        $disposalLosses = round($disposalLosses, 2);
        $netProfit = round($grossProfit - $expenses - $disposalLosses, 2);

        return [
            'gross_sales'     => round($grossSales, 2),
            'sale_returns'    => round($saleReturns, 2),
            'net_sales'       => $netSales,
            'cogs'            => $cogs,
            'gross_profit'    => $grossProfit,
            'expenses'        => $expenses,
            'disposal_losses' => $disposalLosses,
            'net_profit'      => $netProfit,
            'orders_count'    => $ordersCount,
            'profit_margin'   => $netSales > 0 ? round(($netProfit / $netSales) * 100, 2) : 0.0,
        ];
    }

    /**
     * Sum of line costs for order_items (completed orders) or
     * sale_returns (completed returns). Uses the stored cost_total
     * snapshot; NULL snapshots (pre-Phase-1 rows) fall back to
     * quantity × product cost_price.
     */
    private function costSum(string $table, string $dateColumn, ?int $tenantId, ?Carbon $fromAt, ?Carbon $toAt, bool $joinOrders): float
    {
        $hasCostColumn = Schema::hasColumn($table, 'cost_total');

        $costExpression = $hasCostColumn
            ? "COALESCE({$table}.cost_total, {$table}.quantity * COALESCE(products.cost_price, 0))"
            : "{$table}.quantity * COALESCE(products.cost_price, 0)";

        $query = DB::table($table)
            ->join('products', 'products.id', '=', "{$table}.product_id");

        if ($joinOrders) {
            $query->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', 'completed')
                ->when($tenantId, fn ($q) => $q->where('orders.tenant_id', $tenantId))
                ->when($fromAt, fn ($q) => $q->where($dateColumn, '>=', $fromAt))
                ->when($toAt, fn ($q) => $q->where($dateColumn, '<=', $toAt));
        } else {
            $query->where("{$table}.status", 'completed')
                ->when($tenantId, fn ($q) => $q->where("{$table}.tenant_id", $tenantId))
                ->when($fromAt, fn ($q) => $q->whereDate($dateColumn, '>=', $fromAt->toDateString()))
                ->when($toAt, fn ($q) => $q->whereDate($dateColumn, '<=', $toAt->toDateString()));
        }

        return round((float) $query->sum(DB::raw($costExpression)), 2);
    }
}
