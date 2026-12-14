<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockReport;
use App\Models\StockReportItem;
use App\Models\OrderItem;
use App\Models\StockOut;
use App\Models\SupplierPurchaseItem;
use App\Models\SaleReturn;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StockReportController extends Controller
{
    /**
     * List all saved reports
     */
    public function index(Request $request)
    {
        $query = StockReport::with('creator')->latest();

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('year')) {
            $query->whereYear('from_date', $request->year);
        }
        if ($request->filled('month')) {
            $query->whereMonth('from_date', $request->month);
        }

        $reports = $query->paginate(12)->withQueryString();

        $stats = [
            'total_reports' => StockReport::count(),
            'total_purchase' => StockReport::sum('total_purchase_value'),
            'total_sale' => StockReport::sum('total_sale_value'),
        ];

        $years = StockReport::selectRaw('YEAR(from_date) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        if ($years->isEmpty()) {
            $years = collect([now()->year]);
        }

        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        return view('stock-reports.index', compact('reports', 'stats', 'years', 'months'));
    }

    /**
     * Show generate form (Month + Year only)
     */
    public function create()
    {
        $months = [
            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
        ];

        $years = range(date('Y') - 5, date('Y') + 1);
        $defaultMonth = (int) now()->month;
        $defaultYear = (int) now()->year;

        $usedMonthsByYear = [];

        try {
            $usedMonthsByYear = StockReport::select('from_date')
                ->get()
                ->groupBy(function ($r) {
                    return $r->from_date ? $r->from_date->format('Y') : date('Y');
                })
                ->map(function ($items) {
                    return $items->map(function ($r) {
                        return $r->from_date ? (int) $r->from_date->format('n') : 0;
                    })->filter()->toArray();
                })
                ->toArray();
        } catch (\Exception $e) {
            $usedMonthsByYear = [];
        }

        return view('stock-reports.create', [
            'months' => $months,
            'years' => $years,
            'defaultMonth' => $defaultMonth,
            'defaultYear' => $defaultYear,
            'usedMonthsByYear' => $usedMonthsByYear,
        ]);
    }

    /**
     * Generate & save report (Month + Year)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'notes' => 'nullable|string|max:1000',
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];

        // Check duplicate
        $existing = StockReport::whereYear('from_date', $year)
            ->whereMonth('from_date', $month)
            ->first();

        if ($existing) {
            return back()
                ->withInput()
                ->with('error', "A report for " . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . " already exists. Only one report per month is allowed.");
        }

        // Date range
        $fromDate = Carbon::create($year, $month, 1)->startOfDay();
        $toDate = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        // Check if any data exists
        $hasData = $this->monthHasStockData($fromDate, $toDate);

        if (!$hasData) {
            return back()
                ->withInput()
                ->with('error', "No stock data available for " . date('F Y', mktime(0, 0, 0, $month, 1, $year)) . ". Please select a different month.");
        }

        DB::beginTransaction();

        try {
            $items = $this->calculateReportData(
                $fromDate->format('Y-m-d'),
                $toDate->format('Y-m-d')
            );

            $totals = $this->calculateTotals($items);

            $title = date('F Y', mktime(0, 0, 0, $month, 1, $year)) . ' Stock Report';

            $report = StockReport::create([
                'title' => $title,
                'from_date' => $fromDate->format('Y-m-d'),
                'to_date' => $toDate->format('Y-m-d'),
                'total_products' => count($items),
                'total_stock_in' => $totals['stock_in'],
                'total_stock_out' => $totals['stock_out'],
                'total_opening' => $totals['opening'],
                'total_closing' => $totals['closing'],
                'total_current_stock' => $totals['current_stock'],
                'total_difference' => $totals['difference'],
                'total_purchase_value' => $totals['purchase_value'],
                'total_sale_value' => $totals['sale_value'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                StockReportItem::create([
                    'stock_report_id' => $report->id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'product_sku' => $item['sku'],
                    'category_name' => $item['category'],
                    'unit_name' => $item['unit'],
                    'opening_stock' => $item['opening'],
                    'stock_in' => $item['stock_in'],
                    'stock_out' => $item['stock_out'],
                    'closing_stock' => $item['closing'],
                    'current_stock' => $item['current_stock'],
                    'stock_difference' => $item['stock_difference'],
                    'cost_price' => $item['cost_price'],
                    'sale_price' => $item['sale_price'],
                    'purchase_value' => $item['purchase_value'],
                    'sale_value' => $item['sale_value'],
                ]);
            }

            DB::commit();

            return redirect()
                ->route('stock-reports.show', $report)
                ->with('success', 'Report generated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Check if there is any stock movement data in the given month
     */
    private function monthHasStockData(Carbon $fromDate, Carbon $toDate): bool
    {
        $from = $fromDate->format('Y-m-d');
        $to = $toDate->format('Y-m-d');
        $fromDatetime = $from . ' 00:00:00';
        $toDatetime = $to . ' 23:59:59';

        // Sales
        $hasSales = OrderItem::whereHas('order', function ($q) use ($fromDatetime, $toDatetime) {
            $q->where('status', 'completed')
              ->whereBetween('created_at', [$fromDatetime, $toDatetime]);
        })->exists();

        if ($hasSales) return true;

        // Purchases — using purchase_date
        $hasPurchases = SupplierPurchaseItem::whereHas('purchase', function ($q) use ($from, $to) {
            $q->whereBetween('purchase_date', [$from, $to]);
        })->exists();

        if ($hasPurchases) return true;

        // Manual stock outs
        $hasStockOuts = StockOut::whereBetween('date', [$from, $to])->exists();

        if ($hasStockOuts) return true;

        // Sale returns
        $hasReturns = SaleReturn::where('status', 'completed')
            ->whereBetween('return_date', [$from, $to])
            ->exists();

        if ($hasReturns) return true;

        return false;
    }

    /**
     * Show a saved report
     */
    public function show(StockReport $stockReport)
    {
        $stockReport->load('items', 'creator');
        return view('stock-reports.show', compact('stockReport'));
    }

    /**
     * Delete a report
     */
    public function destroy(StockReport $stockReport)
    {
        $stockReport->delete();

        return redirect()
            ->route('stock-reports.index')
            ->with('success', 'Report deleted successfully.');
    }

    /**
     * Download PDF
     */
    public function pdf(StockReport $stockReport)
    {
        $stockReport->load('items', 'creator');

        $pdf = Pdf::loadView('stock-reports.pdf', compact('stockReport'))
            ->setPaper('a4', 'landscape');

        $filename = 'stock-report-' . $stockReport->id . '-' . now()->format('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Print view
     */
    public function print(StockReport $stockReport)
    {
        $stockReport->load('items', 'creator');
        return view('stock-reports.print', compact('stockReport'));
    }

    /**
     * Calculate per-product stock movement data for a date range
     */
    private function calculateReportData(string $fromDate, string $toDate): array
    {
        $products = Product::with(['category', 'unit', 'stock'])->orderBy('name')->get();

        $items = [];

        foreach ($products as $product) {
            // ========================
            // STOCK IN during period
            // ========================
            $purchasedIn = SupplierPurchaseItem::where('product_id', $product->id)
                ->whereHas('purchase', function ($q) use ($fromDate, $toDate) {
                    $q->whereBetween('purchase_date', [$fromDate, $toDate]);
                })
                ->sum('quantity') ?? 0;

            $returnedIn = SaleReturn::where('product_id', $product->id)
                ->where('status', 'completed')
                ->whereBetween('return_date', [$fromDate, $toDate])
                ->sum('quantity') ?? 0;

            $stockIn = $purchasedIn + $returnedIn;

            // ========================
            // STOCK OUT during period
            // ========================
            $soldOut = OrderItem::where('product_id', $product->id)
                ->whereHas('order', function ($q) use ($fromDate, $toDate) {
                    $q->where('status', 'completed')
                      ->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
                })
                ->sum('quantity') ?? 0;

            $stockOutsManual = StockOut::where('product_id', $product->id)
                ->whereBetween('date', [$fromDate, $toDate])
                ->sum('quantity') ?? 0;

            $stockOut = $soldOut + $stockOutsManual;

            // ========================
            // CURRENT & CLOSING STOCK
            // ========================
            $currentStock = (float) ($product->stock->current_stock ?? 0);

            $closingStock = $this->calculateClosingStockAtDate($product->id, $toDate, $currentStock);

            $openingStock = $closingStock - $stockIn + $stockOut;

            $costPrice = (float) ($product->cost_price ?? 0);
            $salePrice = (float) ($product->price ?? 0);

            $items[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'category' => $product->category->name ?? '-',
                'unit' => $product->unit->name ?? '-',
                'opening' => round($openingStock, 2),
                'stock_in' => round($stockIn, 2),
                'stock_out' => round($stockOut, 2),
                'closing' => round($closingStock, 2),
                'current_stock' => round($currentStock, 2),
                'stock_difference' => round($currentStock - $closingStock, 2),
                'cost_price' => $costPrice,
                'sale_price' => $salePrice,
                'purchase_value' => round($stockIn * $costPrice, 2),
                'sale_value' => round($stockOut * $salePrice, 2),
            ];
        }

        return $items;
    }

    /**
     * Calculate the closing stock of a product at a specific date
     */
    private function calculateClosingStockAtDate(int $productId, string $toDate, $currentStock): float
    {
        $today = now()->format('Y-m-d');

        if ($toDate >= $today) {
            return (float) $currentStock;
        }

        $afterDate = date('Y-m-d', strtotime($toDate . ' +1 day'));

        $salesAfter = OrderItem::where('product_id', $productId)
            ->whereHas('order', function ($q) use ($afterDate, $today) {
                $q->where('status', 'completed')
                  ->whereBetween('created_at', [$afterDate . ' 00:00:00', $today . ' 23:59:59']);
            })
            ->sum('quantity') ?? 0;

        $manualOutAfter = StockOut::where('product_id', $productId)
            ->whereBetween('date', [$afterDate, $today])
            ->sum('quantity') ?? 0;

        $purchasesAfter = SupplierPurchaseItem::where('product_id', $productId)
            ->whereHas('purchase', function ($q) use ($afterDate, $today) {
                $q->whereBetween('purchase_date', [$afterDate, $today]);
            })
            ->sum('quantity') ?? 0;

        $returnsAfter = SaleReturn::where('product_id', $productId)
            ->where('status', 'completed')
            ->whereBetween('return_date', [$afterDate, $today])
            ->sum('quantity') ?? 0;

        return (float) ($currentStock + $salesAfter + $manualOutAfter - $purchasesAfter - $returnsAfter);
    }

    /**
     * Calculate totals from items
     */
    private function calculateTotals(array $items): array
    {
        return [
            'opening' => collect($items)->sum('opening'),
            'stock_in' => collect($items)->sum('stock_in'),
            'stock_out' => collect($items)->sum('stock_out'),
            'closing' => collect($items)->sum('closing'),
            'current_stock' => collect($items)->sum('current_stock'),
            'difference' => collect($items)->sum('stock_difference'),
            'purchase_value' => collect($items)->sum('purchase_value'),
            'sale_value' => collect($items)->sum('sale_value'),
        ];
    }
}