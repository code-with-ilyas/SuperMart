<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * System totals for a MartRecord month (Phase 5).
 *
 * MartRecords used to be typed by hand, so the register could disagree
 * with the system. Now the amounts always come from the same source
 * as every report: ProfitCalculator.
 *
 *   total_sale    = completed sales (after discount) − sale returns
 *   total_expense = expenses in the month
 *   net_cash      = total_sale − total_expense (model hook)
 */
class MartRecordCalculator
{
    public function __construct(private ProfitCalculator $profit) {}

    /**
     * @return array{gross_sales: float, sale_returns: float, total_sale: float,
     *               total_expense: float, net_cash: float, orders_count: int}
     */
    public function forMonth(int $tenantId, int $year, int $month): array
    {
        $from = Carbon::create($year, $month, 1)->startOfMonth();
        $to   = $from->copy()->endOfMonth();

        $p = $this->profit->forPeriod($tenantId, $from, $to);

        return [
            'gross_sales'   => $p['gross_sales'],
            'sale_returns'  => $p['sale_returns'],
            'total_sale'    => $p['net_sales'],
            'total_expense' => $p['expenses'],
            'net_cash'      => round($p['net_sales'] - $p['expenses'], 2),
            'orders_count'  => $p['orders_count'],
        ];
    }
}
