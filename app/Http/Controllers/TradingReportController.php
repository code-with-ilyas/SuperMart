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

        $hasPurchaseReturns  = Schema::hasTable('purchase_returns');
        $hasSaleReturns      = Schema::hasTable('sale_returns');
        $hasRemainingAmount  = Schema::hasColumn('supplier_purchases', 'remaining_amount');
        $hasRemainingBalance = Schema::hasColumn('orders', 'remaining_balance');

        $totalPurchase = $this->scopedTable('supplier_purchases')
            ->whereBetween('created_at', $range)
            ->sum('total_amount') ?? 0;

        $purchaseIncludingTax = $totalPurchase;

        $purchaseReturn = $hasPurchaseReturns
            ? ($this->scopedTable('purchase_returns')->whereBetween('created_at', $range)->sum('total_amount') ?? 0)
            : 0;

        $purchaseDue = $hasRemainingAmount
            ? ($this->scopedTable('supplier_purchases')->whereBetween('created_at', $range)->where('remaining_amount', '>', 0)->sum('remaining_amount') ?? 0)
            : 0;

        $totalSale = $this->scopedTable('orders')
            ->whereBetween('created_at', $range)
            ->sum('total_amount') ?? 0;

        $saleIncludingTax = $totalSale;

        $saleReturn = $hasSaleReturns
            ? ($this->scopedTable('sale_returns')->whereBetween('created_at', $range)->sum('total_amount') ?? 0)
            : 0;

        $saleDue = $hasRemainingBalance
            ? ($this->scopedTable('orders')->whereBetween('created_at', $range)->where('remaining_balance', '>', 0)->sum('remaining_balance') ?? 0)
            : 0;

        $saleMinusPurchase  = $totalSale - $totalPurchase;
        $overallDue         = $saleDue + $purchaseDue;
        $profitMargin       = $totalSale > 0 ? ($saleMinusPurchase / $totalSale) * 100 : 0;
        $totalPurchaseCount = $this->scopedTable('supplier_purchases')->whereBetween('created_at', $range)->count();
        $totalSaleCount     = $this->scopedTable('orders')->whereBetween('created_at', $range)->count();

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
            'saleMinusPurchase',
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
            ->whereBetween('supplier_purchases.created_at', $range)
            ->select('supplier_purchases.*', 'suppliers.name as supplier_name')
            ->orderBy('supplier_purchases.created_at', 'desc')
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

            $monthlySales     = $this->scopedTable('orders')->whereBetween('created_at', $monthRange)->sum('total_amount') ?? 0;
            $monthlyPurchases = $this->scopedTable('supplier_purchases')->whereBetween('created_at', $monthRange)->sum('total_amount') ?? 0;

            $monthlyTrend[] = [
                'month'      => $month->format('M'),
                'month_full' => $month->format('M Y'),
                'sales'      => $monthlySales,
                'purchases'  => $monthlyPurchases,
                'profit'     => $monthlySales - $monthlyPurchases,
            ];
        }

        $topSuppliers = $this->scopedTable('supplier_purchases')
            ->leftJoin('suppliers', 'supplier_purchases.supplier_id', '=', 'suppliers.id')
            ->whereBetween('supplier_purchases.created_at', $range)
            ->select('suppliers.name', DB::raw('SUM(supplier_purchases.total_amount) as total'))
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderBy('total', 'DESC')
            ->limit(5)
            ->get();

        $topCustomers = $this->scopedTable('orders')
            ->leftJoin('customers', 'orders.customer_id', '=', 'customers.id')
            ->whereBetween('orders.created_at', $range)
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
