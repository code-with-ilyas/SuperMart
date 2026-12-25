<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class LowStockController extends Controller
{
    public function index(Request $request)
    {
        // current_stock is the sellable balance maintained by POS/purchases;
        // the legacy quantity column can be stale and must not drive alerts.
        $lowStocks = Product::with('stock')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('sku', 'like', '%'.$request->search.'%')
                ->orWhere('barcode', 'like', '%'.$request->search.'%')))
            ->where(fn ($q) => $q
                ->whereHas('stock', fn ($s) => $s->whereColumn('stocks.current_stock', '<=', 'products.min_stock'))
                ->orWhereDoesntHave('stock'))
            ->latest()->paginate(100)->withQueryString();

        return view('low_stock.index', compact('lowStocks'));
    }
}
