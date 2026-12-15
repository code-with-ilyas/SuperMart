<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Expense;
use App\Models\SupplierPurchase;
use App\Models\Product;
use App\Models\Stock;
use App\Models\SaleReturn;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardReportController extends Controller
{
    // 📊 DASHBOARD
    public function dashboard(Request $request)
    {
        // Get pagination per page value from request (default: 10)
        $perPage = $request->get('per_page', 10);

        // ✅ Get total returns amount
        $totalReturns = SaleReturn::where('status', 'completed')->sum('total_amount') ?? 0;
        $totalReturnCount = SaleReturn::where('status', 'completed')->count() ?? 0;

        // ✅ CURRENT MONTH CALCULATIONS (instead of total)
        $currentMonthSales = Order::where('status', 'completed')->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('total_amount');
        
        $currentMonthReturns = SaleReturn::whereMonth('return_date', Carbon::now()->month)
            ->whereYear('return_date', Carbon::now()->year)
            ->where('status', 'completed')
            ->sum('total_amount');
        
        $currentMonthSales = $currentMonthSales - $currentMonthReturns;

        $currentMonthPurchases = SupplierPurchase::where('status', '!=', 'cancelled')
            ->whereMonth('purchase_date', Carbon::now()->month)
            ->whereYear('purchase_date', Carbon::now()->year)
            ->sum('grand_total') ?? 0;

        $currentMonthExpenses = Expense::whereMonth('expense_date', Carbon::now()->month)
            ->whereYear('expense_date', Carbon::now()->year)
            ->sum('amount') ?? 0;

        // Asal profit (Phase 1): COGS-based via the shared calculator —
        // net sales − FEFO cost − expenses − disposal losses.
        $monthlyProfit = app(\App\Services\ProfitCalculator::class)->forPeriod(
            auth()->user()?->tenant_id,
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        )['net_profit'];

        // Previous month sales for growth calculation
        $previousMonthSales = Order::where('status', 'completed')->whereMonth('created_at', Carbon::now()->subMonth()->month)
            ->whereYear('created_at', Carbon::now()->subMonth()->year)
            ->sum('total_amount');
        
        $previousMonthReturns = SaleReturn::whereMonth('return_date', Carbon::now()->subMonth()->month)
            ->whereYear('return_date', Carbon::now()->subMonth()->year)
            ->where('status', 'completed')
            ->sum('total_amount');
        
        $previousMonthSales = $previousMonthSales - $previousMonthReturns;

        $salesGrowth = $previousMonthSales > 0
            ? (($currentMonthSales - $previousMonthSales) / $previousMonthSales) * 100
            : 0;

        // Daily sales (last 30 days) - ✅ Subtract returns for each day
        $dailySales = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $daySales = Order::where('status', 'completed')->whereDate('created_at', $date)->sum('total_amount');
            $dayReturns = SaleReturn::whereDate('return_date', $date)->where('status', 'completed')->sum('total_amount');

            $dailySales[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $date->format('M d'),
                'sales' => $daySales - $dayReturns
            ];
        }

        // Weekly sales (last 12 weeks) - ✅ Subtract returns for each week
        $weeklySales = [];
        for ($i = 11; $i >= 0; $i--) {
            $startOfWeek = Carbon::now()->subWeeks($i)->startOfWeek();
            $endOfWeek = Carbon::now()->subWeeks($i)->endOfWeek();

            $weekSales = Order::where('status', 'completed')->whereBetween('created_at', [$startOfWeek, $endOfWeek])->sum('total_amount');
            $weekReturns = SaleReturn::whereBetween('return_date', [$startOfWeek, $endOfWeek])->where('status', 'completed')->sum('total_amount');

            $weeklySales[] = [
                'label' => 'Week ' . (12 - $i),
                'week_range' => $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d'),
                'sales' => $weekSales - $weekReturns
            ];
        }

        // Monthly sales (last 12 months) - ✅ Subtract returns for each month
        $monthlySales = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);

            $monthSales = Order::where('status', 'completed')->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->sum('total_amount');
            $monthReturns = SaleReturn::whereMonth('return_date', $date->month)
                ->whereYear('return_date', $date->year)
                ->where('status', 'completed')
                ->sum('total_amount');

            $monthlySales[] = [
                'label' => $date->format('M Y'),
                'sales' => $monthSales - $monthReturns
            ];
        }

        // Yearly sales (last 5 years) - ✅ Subtract returns for each year
        $yearlySales = [];
        for ($i = 4; $i >= 0; $i--) {
            $year = Carbon::now()->subYears($i)->year;

            $yearSales = Order::where('status', 'completed')->whereYear('created_at', $year)->sum('total_amount');
            $yearReturns = SaleReturn::whereYear('return_date', $year)->where('status', 'completed')->sum('total_amount');

            $yearlySales[] = [
                'label' => (string)$year,
                'sales' => $yearSales - $yearReturns
            ];
        }

        // Stock Alerts with Pagination
        $stockAlertsQuery = Stock::with('product')
            ->where(function ($query) {
                if (Schema::hasColumn('stocks', 'current_stock') && Schema::hasColumn('stocks', 'min_stock_level')) {
                    $query->whereColumn('current_stock', '<=', 'min_stock_level')
                        ->orWhere('current_stock', '<=', 10);
                } elseif (Schema::hasColumn('stocks', 'quantity')) {
                    $query->where('quantity', '<=', 10);
                } else {
                    $query->where('id', '>', 0);
                }
            });

        $stockAlertsPaginated = $stockAlertsQuery->paginate($perPage);

        $stockAlerts = $stockAlertsPaginated->getCollection()->map(function ($stock) {
            $currentStock = $stock->current_stock ?? $stock->quantity ?? 0;
            $minLevel = $stock->min_stock_level ?? 10;

            return [
                'product_name' => $stock->product->name ?? 'N/A',
                'location' => $stock->location ?? 'Main Store',
                'current_stock' => $currentStock,
                'min_level' => $minLevel,
                'status' => $currentStock <= 0 ? 'Out of Stock' : ($currentStock <= 5 ? 'Critical' : 'Low')
            ];
        });

        $stockAlertsPaginated->setCollection($stockAlerts);

        // Stock Expiry Alerts (batch-based: each batch has its own expiry;
        // already-expired batches are included so they can be disposed)
        $expiryAlertsPaginated = \App\Models\StockBatch::with('product')
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', Carbon::now()->addDays(30))
            ->orderBy('expiry_date', 'asc')
            ->paginate($perPage);

        $expiryAlerts = $expiryAlertsPaginated->getCollection()->map(function ($batch) {
            $daysUntilExpiry = Carbon::now()->startOfDay()->diffInDays(Carbon::parse($batch->expiry_date)->startOfDay(), false);

            return [
                'product_name' => $batch->product->name ?? 'N/A',
                'location' => $batch->batch_number ?? 'Main Store',
                'current_stock' => $batch->remaining_quantity,
                'expiry_date' => $batch->expiry_date,
                'days_left' => $daysUntilExpiry,
                'status' => $daysUntilExpiry < 0 ? 'Expired' : ($daysUntilExpiry <= 7 ? 'Urgent' : ($daysUntilExpiry <= 15 ? 'Warning' : 'Notice'))
            ];
        });

        $expiryAlertsPaginated->setCollection($expiryAlerts);

        // ✅ Customer baqaya (outstanding credit) — net of advance
        // sale-return credit (Phase 2): a customer whose returns
        // exceed their dues owes nothing collectable.
        $remainingByCustomer = Order::whereNotNull('customer_id')
            ->selectRaw('customer_id, SUM(remaining_balance) as remaining')
            ->groupBy('customer_id')
            ->pluck('remaining', 'customer_id');

        $creditByCustomer = [];
        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_payments', 'type')) {
            $credits = \App\Models\CustomerPayment::where('type', \App\Models\CustomerPayment::TYPE_RETURN_CREDIT)
                ->whereIn('customer_id', $remainingByCustomer->keys())
                ->get();

            foreach ($credits as $credit) {
                $creditByCustomer[$credit->customer_id] = round(
                    ($creditByCustomer[$credit->customer_id] ?? 0) + $credit->unallocatedAmount(),
                    2
                );
            }
        }

        $totalBaqaya = 0.0;
        $baqayaCustomerCount = 0;
        foreach ($remainingByCustomer as $customerId => $remaining) {
            $net = round((float) $remaining - (float) ($creditByCustomer[$customerId] ?? 0), 2);
            if ($net > 0) {
                $totalBaqaya += $net;
                $baqayaCustomerCount++;
            }
        }
        $totalBaqaya = round($totalBaqaya, 2);

        // Financial aggregates are owner-level data: only users with the
        // reports permission see them. Others still land on the dashboard
        // (stock alerts etc.) with financial figures withheld.
        $canSeeFinancials = auth()->user()->hasPermission('reports');
        if (! $canSeeFinancials) {
            $currentMonthSales = 0;
            $currentMonthPurchases = 0;
            $currentMonthExpenses = 0;
            $monthlyProfit = 0;
            $salesGrowth = 0;
            $previousMonthSales = 0;
            $totalReturns = 0;
            $totalReturnCount = 0;
            $totalBaqaya = 0;
            $baqayaCustomerCount = 0;
            $dailySales = collect($dailySales)->map(fn ($d) => array_merge($d, ['sales' => 0]))->all();
            $weeklySales = collect($weeklySales)->map(fn ($d) => array_merge($d, ['sales' => 0]))->all();
            $monthlySales = collect($monthlySales)->map(fn ($d) => array_merge($d, ['sales' => 0]))->all();
            $yearlySales = collect($yearlySales)->map(fn ($d) => array_merge($d, ['sales' => 0]))->all();
        }

        // ✅ Return the correct view path
        return view('dashboard-report.dashboard', compact(
            'canSeeFinancials',
            'currentMonthSales',
            'currentMonthPurchases',
            'currentMonthExpenses',
            'monthlyProfit',
            'dailySales',
            'weeklySales',
            'monthlySales',
            'yearlySales',
            'salesGrowth',
            'previousMonthSales',
            'stockAlertsPaginated',
            'expiryAlertsPaginated',
            'perPage',
            'totalReturns',
            'totalReturnCount',
            'totalBaqaya',
            'baqayaCustomerCount'
        ));
    }

    // 📉 EXPENSE REPORT
    public function expenseReport(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $expenses = Expense::with(['category', 'user'])
            ->when($request->from, fn($q) =>
            $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->to, fn($q) =>
            $q->whereDate('expense_date', '<=', $request->to))
            ->latest()
            ->paginate($perPage);

        $total = Expense::when($request->from, fn($q) =>
        $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->to, fn($q) =>
            $q->whereDate('expense_date', '<=', $request->to))
            ->sum('amount');

        return view('dashboard-report.expenses', compact('expenses', 'total', 'perPage'));
    }

    // 📈 PROFIT REPORT — asal profit (COGS-based, Phase 1)
    public function profitReport(Request $request)
    {
        $breakdown = app(\App\Services\ProfitCalculator::class)->forPeriod(
            auth()->user()?->tenant_id,
            $request->from,
            $request->to
        );

        return view('dashboard-report.profit', [
            'sales'           => $breakdown['gross_sales'],
            'saleReturns'     => $breakdown['sale_returns'],
            'netSales'        => $breakdown['net_sales'],
            'cogs'            => $breakdown['cogs'],
            'grossProfit'     => $breakdown['gross_profit'],
            'expenses'        => $breakdown['expenses'],
            'disposalLosses'  => $breakdown['disposal_losses'],
            'profit'          => $breakdown['net_profit'],
            'profitMargin'    => $breakdown['profit_margin'],
        ]);
    }

    // ✅ Get Return Stats for Dashboard
    public function getReturnStats()
    {
        $totalReturnAmount = SaleReturn::where('status', 'completed')->sum('total_amount') ?? 0;
        $totalReturnCount = SaleReturn::where('status', 'completed')->count() ?? 0;

        return response()->json([
            'total_return_amount' => $totalReturnAmount,
            'total_return_count' => $totalReturnCount
        ]);
    }
}