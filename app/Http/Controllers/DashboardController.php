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

        // Low stock products (quantity <= 5)
        $lowStockProducts = Stock::where('quantity', '<=', 5)->with('product')->get();

        return view('dashboard.index', compact(
            'totalSales',
            'totalOrders',
            'totalProducts',
            'lowStockProducts'
        ));
    }
}
