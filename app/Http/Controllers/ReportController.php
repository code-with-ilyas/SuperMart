<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Stock;

class ReportController extends Controller
{
    // 📌 SALES REPORT
    public function sales(Request $request)
    {
        $from = $request->from;
        $to   = $request->to;

        // Base query (shared between total and paginated rows)
        $base = Order::query();

        if ($from && $to) {
            $base->whereBetween('created_at', [$from, $to]);
        }

        // Total sales across the WHOLE filtered range (not just current page)
        $totalSales = (clone $base)->sum('total_amount');

        // Paginated orders for the table
        $orders = (clone $base)
            ->with('items.product')
            ->latest()
            ->paginate(20);

        return view('reports.sales', compact(
            'orders',
            'totalSales',
            'from',
            'to'
        ));
    }

    // 📌 STOCK REPORT
    public function stock()
    {
        $stocks = Stock::with('product')->paginate(25);
        return view('reports.stock', compact('stocks'));
    }
}