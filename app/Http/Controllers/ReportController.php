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
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('id', 'like', '%'.$request->search.'%')
                ->orWhereHas('customer', fn ($c) => $c
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%'))
                ->orWhereHas('items.product', fn ($p) => $p
                    ->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('barcode', 'like', '%'.$request->search.'%'))))
            ->latest()
            ->paginate(100)->withQueryString();

        return view('reports.sales', compact(
            'orders',
            'totalSales',
            'from',
            'to'
        ));
    }

    // 📌 STOCK REPORT
    public function stock(Request $request)
    {
        $stocks = Stock::with('product')
            ->when($request->filled('search'), fn ($q) => $q->whereHas('product', fn ($p) => $p
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('sku', 'like', '%'.$request->search.'%')
                ->orWhere('barcode', 'like', '%'.$request->search.'%')))
            ->paginate(100)->withQueryString();
        return view('reports.stock', compact('stocks'));
    }
}
