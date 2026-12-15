<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        $base = Order::query()->where('status', 'completed');

        if ($from) {
            $base->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }
        if ($to) {
            // Inclusive end date: sales on the last day must not be dropped.
            $base->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }

        $totalSales = (clone $base)->sum('total_amount');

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
