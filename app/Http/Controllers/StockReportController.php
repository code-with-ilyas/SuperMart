<?php

namespace App\Http\Controllers;

use App\Models\StockReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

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

        $reports = $query->paginate(100)->withQueryString();

        $stats = [
            'total_reports' => StockReport::count(),
            'total_purchase' => StockReport::sum('total_purchase_value'),
            'total_sale' => StockReport::sum('total_sale_value'),
        ];

        // Portable year list (YEAR() is MySQL-only and breaks SQLite).
        $years = StockReport::query()
            ->select('from_date')
            ->orderByDesc('from_date')
            ->pluck('from_date')
            ->map(fn ($date) => (int) \Carbon\Carbon::parse($date)->format('Y'))
            ->unique()
            ->values();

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
     *
     * Generation logic lives in App\Services\StockReportGenerator, shared
     * with the automatic monthly command (stock-reports:generate-monthly).
     */
    public function store(Request $request, \App\Services\StockReportGenerator $generator)
    {
        $validated = $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'notes' => 'nullable|string|max:1000',
        ]);

        $month = (int) $validated['month'];
        $year = (int) $validated['year'];
        $label = date('F Y', mktime(0, 0, 0, $month, 1, $year));

        try {
            $result = $generator->generate(
                tenantId: (int) auth()->user()->tenant_id,
                year: $year,
                month: $month,
                createdBy: auth()->id(),
                notes: $validated['notes'] ?? null,
            );
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Error: ' . $e->getMessage());
        }

        if ($result['status'] === \App\Services\StockReportGenerator::STATUS_EXISTS) {
            return back()
                ->withInput()
                ->with('error', "A report for {$label} already exists. Only one report per month is allowed.");
        }

        if ($result['status'] === \App\Services\StockReportGenerator::STATUS_NO_DATA) {
            return back()
                ->withInput()
                ->with('error', "No stock data available for {$label}. Please select a different month.");
        }

        return redirect()
            ->route('stock-reports.show', $result['report'])
            ->with('success', 'Report generated successfully!');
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

}
