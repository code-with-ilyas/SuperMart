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

        // ============ SUMMARY NUMBERS ============
        $totalSales    = $applyRange(Order::query(), 'created_at')->sum('total_amount');
        $totalExpenses = $applyRange(Expense::query(), 'expense_date')->sum('amount');
        $totalOrders   = $applyRange(Order::query(), 'created_at')->count();

        $netProfit = $totalSales - $totalExpenses;
        $profitMargin = $totalSales > 0 ? ($netProfit / $totalSales) * 100 : 0;
        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        // ============ MONTHLY CHART DATA ============
        // Always last 12 months regardless of selected range (chart needs month-by-month data)
        $monthlyData = [];
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $sales = Order::whereMonth('created_at', $m->month)
                ->whereYear('created_at', $m->year)
                ->sum('total_amount');
            $expenses = Expense::whereMonth('expense_date', $m->month)
                ->whereYear('expense_date', $m->year)
                ->sum('amount');

            $monthlyData[] = [
                'month'       => $m->format('M Y'),
                'month_short' => $m->format('M'),
                'sales'       => $sales,
                'expenses'    => $expenses,
                'profit'      => $sales - $expenses,
            ];
        }

        // ============ ORDERS TABLE (filtered + paginated) ============
        $ordersQuery = Order::with(['customer', 'items']);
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

        $orders = $ordersQuery->latest()->paginate(10);

        // ============ TOP CUSTOMERS ============
        $topCustomersQuery = Customer::select('customers.*', DB::raw('SUM(orders.total_amount) as total_spent'))
            ->join('orders', 'customers.id', '=', 'orders.customer_id');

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
            'totalExpenses',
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

        $ordersQuery = Order::with(['customer', 'items']);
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

        $orders = $ordersQuery->latest()->paginate(10);

        return response()->json([
            'html' => view('reports.partials.orders_table', compact('orders'))->render(),
            'pagination' => $orders->links()->render()
        ]);
    }
}