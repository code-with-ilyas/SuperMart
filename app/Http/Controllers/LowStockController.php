<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class LowStockController extends Controller
{
    public function index()
    {
        // Get all products where stock is below minimum
        $lowStocks = Product::with('stock')
            ->get()
            ->filter(function($product) {
                return ($product->stock->quantity ?? 0) <= $product->min_stock;
            });

        return view('low_stock.index', compact('lowStocks'));
    }
}
