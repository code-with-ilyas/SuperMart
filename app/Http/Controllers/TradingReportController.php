<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TradingReportController extends Controller
{
    private function scopedTable(string $table)
    {
        $tenantId = auth()->user()?->tenant_id;

        return DB::table($table)->when(
            $tenantId,
            fn ($q) => $q->where("{$table}.tenant_id", $tenantId)
        );
    }

    private function buildSummary(string $fromDate, string $toDate): array
    {
        $range = [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'];
        $dateRange = [$fromDate, $toDate];

        $hasPurchaseReturns  = Schema::hasTable('purchase_returns');
        $hasSaleReturns      = Schema::hasTable('sale_returns');
        $hasRemainingBalance = Schema::hasColumn('orders', 'remaining_balance');

        // Purchases are valued at grand_total (discount/tax/shipping included)
        // on purchase_date; cancelled purchases never count.
        $totalPurchase = $this->scopedTable('supplier_purchases')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('purchase_date', $range)
            ->sum('grand_total') ?? 0;

        $purchaseIncludingTax = $totalPurchase;

        $purchaseReturn = $hasPurchaseReturns
            ? ($this->scopedTable('purchase_returns')->where('status', 'completed')->whereBetween('return_date', $range)->sum('total_amount') ?? 0)
            : 0;

        $supplierPayments = Schema::hasTable('supplier_payments')
            ? ($this->scopedTable('supplier_payments')->whereBetween('payment_date', $range)->sum('amount') ?? 0)
            : 0;

        // Real supplier payable for the period: purchases - returns - payments.
        $purchaseDue = max(0, (float) $totalPurchase - (float) $purchaseReturn - (float) $supplierPayments);

        $totalSale = $this->scopedTable('orders')
            ->where('status', 'completed')
            ->whereBetween('created_at', $range)
            ->sum('total_amount') ?? 0;

        $saleIncludingTax = $totalSale;

        $saleReturn = $hasSaleReturns
            ? ($this->scopedTable('sale_returns')->where('status', 'completed')->whereBetween('return_date', $range)->sum('total_amount') ?? 0)
            : 0;

        $saleDue = $hasRemainingBalance
            ? ($this->scopedTable('orders')->where('status', 'completed')->whereBetween('created_at', $range)->where('remaining_balance', '>', 0)->sum('remaining_balance') ?? 0)
            : 0;

        $netSale = (float) $totalSale - (float) $saleReturn;
        $netPurchase = (float) $totalPurchase - (float) $purchaseReturn;

        // Asal profit (Phase 1): COGS-based, not sale − purchase.
        // Purchases stay in the report as trading/cash-flow information,
        // but profit now comes from the shared ProfitCalculator:
        // net sales − FEFO cost − expenses − disposal losses.
        $profitBreakdown = app(\App\Services\ProfitCalculator::class)->forPeriod(
            auth()->user()?->tenant_id,
            $fromDate,
            $toDate
        );
        $cogs            = $profitBreakdown['cogs'];
        $grossProfit     = $profitBreakdown['gross_profit'];
        $expensesTotal   = $profitBreakdown['expenses'];
        $disposalLosses  = $profitBreakdown['disposal_losses'];
        $netProfit       = $profitBreakdown['net_profit'];
        // Net due position: receivable minus payable (never add the two).
        $overallDue         = (float) $saleDue - (float) $purchaseDue;
        $profitMargin       = $profitBreakdown['profit_margin'];
        $totalPurchaseCount = $this->scopedTable('supplier_purchases')->where('status', '!=', 'cancelled')->whereBetween('purchase_date', $range)->count();
        $totalSaleCount     = $this->scopedTable('orders')->where('status', 'completed')->whereBetween('created_at', $range)->count();

        return compact(
            'fromDate',
            'toDate',
            'totalPurchase',
            'purchaseIncludingTax',
            'purchaseReturn',
            'purchaseDue',
            'totalSale',
            'saleIncludingTax',
            'saleReturn',
            'saleDue',
            'cogs',
            'grossProfit',
            'expensesTotal',
            'disposalLosses',
            'netProfit',
            'overallDue',
            'profitMargin',
            'totalPurchaseCount',
            'totalSaleCount'
        );
    }

    public function index(Request $request)
    {
        $fromDate = $request->get('from_date', now()->startOfMonth()->format('Y-m-d'));
        $toDate   = $request->get('to_date', now()->format('Y-m-d'));
        $range    = [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'];

        $summary = $this->buildSummary($fromDate, $toDate);

        $recentPurchases = $this->scopedTable('supplier_purchases')
            ->leftJoin('suppliers', 'supplier_purchases.supplier_id', '=', 'suppliers.id')
            ->whereBetween('supplier_purchases.purchase_date', $range)
            ->select('supplier_purchases.*', 'suppliers.name as supplier_name')
            ->orderBy('supplier_purchases.purchase_date', 'desc')
            ->limit(5)
            ->get();

        $recentSales = $this->scopedTable('orders')
            ->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
            ->whereBetween('orders.created_at', $range)
            ->select('orders.*', 'customers.name as customer_name')
            ->orderBy('orders.created_at', 'desc')
            ->limit(5)
            ->get();

        $monthlyTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $month      = now()->subMonths($i);
            $monthRange = [
                $month->copy()->startOfMonth()->format('Y-m-d') . ' 00:00:00',
                $month->copy()->endOfMonth()->format('Y-m-d') . ' 23:59:59',
            ];

            $monthlySales     = $this->scopedTable('orders')->where('status', 'completed')->whereBetween('created_at', $monthRange)->sum('total_amount') ?? 0;
            $monthlyPurchases = $this->scopedTable('supplier_purchases')->where('status', '!=', 'cancelled')->whereBetween('purchase_date', $monthRange)->sum('grand_total') ?? 0;

            // Trend profit is COGS-based too (same calculator as summary).
            $monthProfit = app(\App\Services\ProfitCalculator::class)->forPeriod(
                auth()->user()?->tenant_id,
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth()
            );

            $monthlyTrend[] = [
                'month'      => $month->format('M'),
                'month_full' => $month->format('M Y'),
                'sales'      => $monthlySales,
                'purchases'  => $monthlyPurchases,
                'profit'     => $monthProfit['net_profit'],
            ];
        }

        $topSuppliers = $this->scopedTable('supplier_purchases')
            ->leftJoin('suppliers', 'supplier_purchases.supplier_id', '=', 'suppliers.id')
            ->whereBetween('supplier_purchases.purchase_date', $range)
            ->where('supplier_purchases.status', '!=', 'cancelled')
            ->select('suppliers.name', DB::raw('SUM(supplier_purchases.grand_total) as total'))
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderBy('total', 'DESC')
            ->limit(5)
            ->get();

        $topCustomers = $this->scopedTable('orders')
            ->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
            ->whereBetween('orders.created_at', $range)
            ->where('orders.status', 'completed')
            ->whereNotNull('orders.customer_id')
            ->select('customers.name', DB::raw('SUM(orders.total_amount) as total'))
            ->groupBy('customers.id', 'customers.name')
            ->orderBy('total', 'DESC')
            ->limit(5)
            ->get();

        return view('trading-report', array_merge($summary, compact(
            'recentPurchases',
            'recentSales',
            'monthlyTrend',
            'topSuppliers',
            'topCustomers'
        )));
    }

    public function pdf(Request $request)
    {
        $fromDate = $request->get('from_date', now()->startOfMonth()->format('Y-m-d'));
        $toDate   = $request->get('to_date', now()->format('Y-m-d'));

        $data = $this->buildSummary($fromDate, $toDate);

        $pdf = Pdf::loadView('trading-report-pdf', $data)
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'DejaVu Sans',
                'dpi'                  => 150,
            ]);

        return $pdf->download('trading-report-' . now()->format('Y-m-d') . '.pdf');
    }

    public function print(Request $request)
    {
        $fromDate = $request->get('from_date', now()->startOfMonth()->format('Y-m-d'));
        $toDate   = $request->get('to_date', now()->format('Y-m-d'));

        return view('trading-report-print', $this->buildSummary($fromDate, $toDate));
    }
}
