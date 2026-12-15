<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;

class DashboardController extends Controller
{
    public function index()
    {
        // Total sales today
        $totalSales = Order::whereDate('created_at', now()->toDateString())
            ->sum('total_amount');

        // Total orders today
        $totalOrders = Order::whereDate('created_at', now()->toDateString())->count();

        // Total products
        $totalProducts = Product::count();

        // Low stock products — single rule: current_stock <= products.min_stock
        $lowStockProducts = Stock::with('product')
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->whereColumn('stocks.current_stock', '<=', 'products.min_stock')
            ->select('stocks.*')
            ->get();

        return view('dashboard.index', compact(
            'totalSales',
            'totalOrders',
            'totalProducts',
            'lowStockProducts'
        ));
    }
}
