<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class LowStockController extends Controller
{
    public function index()
    {
        // current_stock is the sellable balance maintained by POS/purchases;
        // the legacy quantity column can be stale and must not drive alerts.
        $lowStocks = Product::with('stock')
            ->get()
            ->filter(function ($product) {
                $current = (float) ($product->stock->current_stock ?? 0);
                return $current <= (float) ($product->min_stock ?? 0);
            });

        return view('low_stock.index', compact('lowStocks'));
    }
}
