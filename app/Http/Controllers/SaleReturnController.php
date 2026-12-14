<?php

namespace App\Http\Controllers;

use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = SaleReturn::with(['product']);

        // ============================================================
        // ✅ SEARCH BY ID OR PRODUCT NAME
        // ============================================================
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        // ============================================================
        // ✅ CUSTOM DATE RANGE FILTER
        // ============================================================
        if ($request->has('from_date') && !empty($request->from_date)) {
            $query->whereDate('return_date', '>=', $request->from_date);
        }
        if ($request->has('to_date') && !empty($request->to_date)) {
            $query->whereDate('return_date', '<=', $request->to_date);
        }

        // ============================================================
        // ✅ MONTH WISE FILTER
        // ============================================================
        if ($request->has('month') && !empty($request->month)) {
            $month = $request->month;
            $year = $request->has('year') ? $request->year : date('Y');
            $query->whereMonth('return_date', $month)
                ->whereYear('return_date', $year);
        }

        // ============================================================
        // ✅ STATUS FILTER
        // ============================================================
        if ($request->has('status') && !empty($request->status)) {
            $query->where('status', $request->status);
        }

        // ✅ Get results with pagination
        $perPage = $request->get('per_page', 4);
        $returns = $query->latest()->paginate($perPage);

        // ✅ Statistics
        $totalReturns = SaleReturn::count();
        $totalRefund = SaleReturn::sum('total_amount');

        // ✅ Get current month and year for dropdowns
        $currentMonth = $request->month ?? date('m');
        $currentYear = $request->year ?? date('Y');

        // ✅ Available months
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
        ];

        // ✅ Available years (last 5 years)
        $years = range(date('Y'), date('Y') - 5);

        return view('sale-returns.index', compact(
            'returns',
            'totalReturns',
            'totalRefund',
            'months',
            'years',
            'currentMonth',
            'currentYear',
            'perPage'
        ));
    }

    public function create()
    {
        $products = Product::with('stock')->orderBy('name')->get();
        return view('sale-returns.create', compact('products'));
    }

    // ✅ SEARCH PRODUCTS (exactly like POS)
    public function searchProducts(Request $request)
    {
        $q = $request->query('query');

        // If no query or less than 2 characters, return empty
        if (!$q || strlen($q) < 2) {
            return response()->json([]);
        }

        try {
            $products = Product::with('stock')
                ->where('barcode', 'LIKE', "%{$q}%")
                ->orWhere('sku', 'LIKE', "%{$q}%")
                ->orWhere('name', 'LIKE', "%{$q}%")
                ->limit(10)
                ->get();

            if ($products->isEmpty()) {
                return response()->json([]);
            }

            return response()->json($products->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'price' => $p->price,
                    'barcode' => $p->barcode,
                    'image' => $p->image ? asset('storage/' . $p->image) : null,
                    'current_stock' => $p->stock->current_stock ?? 0,
                ];
            }));
        } catch (\Exception $e) {
            Log::error('Search Products Error:', ['message' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ✅ PROCESS RETURN
    public function store(Request $request)
    {
        $request->validate([
            'items' => 'required|json',
            'reason' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $items = json_decode($request->items, true);
            $reason = $request->reason ?? 'Customer return';
            $totalReturnAmount = 0;

            // ✅ Process each item
            foreach ($items as $item) {
                $productId = $item['id'];
                $quantity = $item['qty'];
                $price = $item['price'];
                $total = $quantity * $price;
                $totalReturnAmount += $total;

                // ✅ CREATE SALE RETURN
                SaleReturn::create([
                    'order_id' => null,
                    'customer_id' => null,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => $price,
                    'total_amount' => $total,
                    'reason' => $reason,
                    'return_date' => now(),
                    'status' => 'completed'
                ]);

                // ✅ ADD STOCK BACK
                $this->addStockBack($productId, $quantity);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Return processed successfully!',
                'total_return' => $totalReturnAmount
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale Return Error:', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // ✅ ADD STOCK BACK
    private function addStockBack($productId, $quantity)
    {
        try {
            $stock = Stock::where('product_id', $productId)->first();

            if ($stock) {
                $oldStock = $stock->current_stock;
                $newStock = $oldStock + $quantity;
                $stock->current_stock = $newStock;
                $stock->save();

                Log::info('Stock Added Back:', [
                    'product_id' => $productId,
                    'old_stock' => $oldStock,
                    'added' => $quantity,
                    'new_stock' => $newStock
                ]);
            } else {
                // Create stock if doesn't exist
                Stock::create([
                    'product_id' => $productId,
                    'current_stock' => $quantity,
                    'min_stock_level' => 10,
                    'location' => 'Main Store',
                    'stock_type' => 'in',
                    'quantity' => $quantity,
                    'cost_per_unit' => 0,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Stock Add Back Error:', ['message' => $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $return = SaleReturn::with(['product'])->findOrFail($id);
        return view('sale-returns.show', compact('return'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,completed,rejected'
        ]);

        $return = SaleReturn::findOrFail($id);
        $oldStatus = $return->status;
        $return->update(['status' => $request->status]);

        // If rejected, deduct stock back
        if ($request->status == 'rejected' && $oldStatus != 'rejected') {
            $stock = Stock::where('product_id', $return->product_id)->first();
            if ($stock) {
                $stock->current_stock = max(0, $stock->current_stock - $return->quantity);
                $stock->save();
            }
        }

        return redirect()->back()
            ->with('success', 'Return status updated successfully!');
    }

    // ✅ Get Return Stats for Dashboard
    public function getReturnStats()
    {
        $totalReturnAmount = SaleReturn::where('status', 'completed')->sum('total_amount');
        $totalReturnCount = SaleReturn::where('status', 'completed')->count();

        return response()->json([
            'total_return_amount' => $totalReturnAmount ?? 0,
            'total_return_count' => $totalReturnCount ?? 0
        ]);
    }

    // ✅ PRINT - Loads print view with auto-print
    public function print($id)
    {
        $return = SaleReturn::with(['product'])->findOrFail($id);
        return view('sale-returns.print', compact('return'));
    }
}