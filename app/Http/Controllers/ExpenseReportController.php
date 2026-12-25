<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseReportController extends Controller
{
    public function index()
    {
        $categories = ExpenseCategory::where('status', true)->get();
        return view('reports.expenses.index', compact('categories'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date'   => 'required|date|after_or_equal:from_date',
        ]);

        $totalExpense = Expense::whereBetween('expense_date', [
            $request->from_date,
            $request->to_date
        ])->sum('amount');

        $categoryReport = Expense::select(
                'expense_category_id',
                DB::raw('SUM(amount) as total')
            )
            ->whereBetween('expense_date', [$request->from_date, $request->to_date])
            ->groupBy('expense_category_id')
            ->with('category')
            ->get();

        $paymentReport = Expense::select(
                'payment_method',
                DB::raw('SUM(amount) as total')
            )
            ->whereBetween('expense_date', [$request->from_date, $request->to_date])
            ->groupBy('payment_method')
            ->get();

        return view('reports.expenses.result', compact(
            'totalExpense',
            'categoryReport',
            'paymentReport'
        ));
    }

    // ✅ Profit Report with Range (Month / Year / Lifetime) + Live Search
    public function profitReport(Request $request)
    {
        // ✅ Read all filter parameters including range
        $range  = $request->get('range', 'month');
        $month  = (int) $request->get('month', now()->month);
        $year   = (int) $request->get('year', now()->year);
        $search = $request->get('search', '');
        $status = $request->get('status', '');

        // ✅ Shared range filter closure — applies to any query
        $applyRange = function ($query, $column) use ($range, $month, $year) {
            return match ($range) {
                'lifetime' => $query,   // no date filter = all-time
                'year'     => $query->whereYear($column, $year),
                default    => $query->whereMonth($column, $month)->whereYear($column, $year),
            };
        };

        // ============ SUMMARY NUMBERS (asal profit — COGS-based) ============
        [$fromBound, $toBound] = match ($range) {
            'lifetime' => [null, null],
            'year'     => [\Carbon\Carbon::create($year, 1, 1)->startOfYear(), \Carbon\Carbon::create($year, 1, 1)->endOfYear()],
            default    => [\Carbon\Carbon::create($year, $month, 1)->startOfMonth(), \Carbon\Carbon::create($year, $month, 1)->endOfMonth()],
        };

        $calculator = app(\App\Services\ProfitCalculator::class);
        $breakdown  = $calculator->forPeriod(auth()->user()?->tenant_id, $fromBound, $toBound);

        $totalSales       = $breakdown['gross_sales'];
        $saleReturnsTotal = $breakdown['sale_returns'];
        $netSales         = $breakdown['net_sales'];
        $cogs             = $breakdown['cogs'];
        $grossProfit      = $breakdown['gross_profit'];
        $totalExpenses    = $breakdown['expenses'];
        $disposalLosses   = $breakdown['disposal_losses'];
        $netProfit        = $breakdown['net_profit'];
        $profitMargin     = $breakdown['profit_margin'];
        $totalOrders      = $breakdown['orders_count'];
        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        // ============ MONTHLY CHART DATA ============
        // Always last 12 months regardless of selected range (chart needs month-by-month data)
        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthBreakdown = $calculator->forPeriod(
                auth()->user()?->tenant_id,
                $m->copy()->startOfMonth(),
                $m->copy()->endOfMonth()
            );

            $monthlyData[] = [
                'month'       => $m->format('M Y'),
                'month_short' => $m->format('M'),
                'sales'       => $monthBreakdown['net_sales'],
                'cogs'        => $monthBreakdown['cogs'],
                'expenses'    => $monthBreakdown['expenses'],
                'profit'      => $monthBreakdown['net_profit'],
            ];
        }

        // ============ ORDERS TABLE (filtered + paginated) ============
        // Profit context: completed sales only, matching the summary.
        $ordersQuery = Order::with(['customer', 'items'])->where('status', 'completed');
        $applyRange($ordersQuery, 'created_at');

        if (!empty($search)) {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                  ->orWhere('total_amount', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'LIKE', "%{$search}%")
                         ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($status)) {
            if ($status === 'high') {
                $ordersQuery->where('total_amount', '>', 5000);
            } elseif ($status === 'medium') {
                $ordersQuery->whereBetween('total_amount', [1000, 5000]);
            } elseif ($status === 'low') {
                $ordersQuery->where('total_amount', '<', 1000);
            }
        }

        $orders = $ordersQuery->latest()->paginate(100);

        // ============ TOP CUSTOMERS ============
        $topCustomersQuery = Customer::select('customers.*', DB::raw('SUM(orders.total_amount) as total_spent'))
            ->join('orders', 'customers.id', '=', 'orders.customer_id')
            ->where('orders.status', 'completed');

        $applyRange($topCustomersQuery, 'orders.created_at');

        $topCustomers = $topCustomersQuery
            ->groupBy('customers.id')
            ->orderBy('total_spent', 'DESC')
            ->limit(5)
            ->get();

        // ============ EXPENSE BREAKDOWN BY CATEGORY ============
        $expenseBreakdownQuery = Expense::select(
                'expense_category_id',
                DB::raw('SUM(amount) as total')
            );

        $applyRange($expenseBreakdownQuery, 'expense_date');

        $expenseBreakdown = $expenseBreakdownQuery
            ->groupBy('expense_category_id')
            ->with('category')
            ->get();

        // ============ AVAILABLE MONTHS (for the dropdown) ============
        $availableMonths = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->subMonths($i);
            $availableMonths[] = [
                'value' => $m->month,
                'label' => $m->format('F Y'),
                'year'  => $m->year,
            ];
        }

        return view('reports.profit', compact(
            'totalSales',
            'saleReturnsTotal',
            'netSales',
            'cogs',
            'grossProfit',
            'totalExpenses',
            'disposalLosses',
            'netProfit',
            'profitMargin',
            'totalOrders',
            'averageOrderValue',
            'monthlyData',
            'orders',
            'topCustomers',
            'expenseBreakdown',
            'availableMonths',
            'month',
            'year',
            'range',
            'search',
            'status'
        ));
    }

    // ✅ AJAX endpoint for live search (range-aware)
    public function searchProfitOrders(Request $request)
    {
        $range  = $request->get('range', 'month');
        $month  = (int) $request->get('month', now()->month);
        $year   = (int) $request->get('year', now()->year);
        $search = $request->get('search', '');
        $status = $request->get('status', '');

        $applyRange = function ($query, $column) use ($range, $month, $year) {
            return match ($range) {
                'lifetime' => $query,
                'year'     => $query->whereYear($column, $year),
                default    => $query->whereMonth($column, $month)->whereYear($column, $year),
            };
        };

        $ordersQuery = Order::with(['customer', 'items'])->where('status', 'completed');
        $applyRange($ordersQuery, 'created_at');

        if (!empty($search)) {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                  ->orWhere('total_amount', 'LIKE', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'LIKE', "%{$search}%")
                         ->orWhere('phone', 'LIKE', "%{$search}%");
                  });
            });
        }

        if (!empty($status)) {
            if ($status === 'high') {
                $ordersQuery->where('total_amount', '>', 5000);
            } elseif ($status === 'medium') {
                $ordersQuery->whereBetween('total_amount', [1000, 5000]);
            } elseif ($status === 'low') {
                $ordersQuery->where('total_amount', '<', 1000);
            }
        }

        $orders = $ordersQuery->latest()->paginate(100);

        return response()->json([
            'html' => view('reports.partials.orders_table', compact('orders'))->render(),
            'pagination' => $orders->links()->render()
        ]);
    }
}