<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MartRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class MartRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = MartRecord::query();

        // Search
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Year filter
        if ($request->filled('year')) {
            $query->year($request->year);
        }

        // Month filter
        if ($request->filled('month')) {
            $query->month($request->month);
        }

        // Custom date range — from
        if ($request->filled('from')) {
            [$fromYear, $fromMonth] = explode('-', $request->from);
            $query->where(function ($q) use ($fromYear, $fromMonth) {
                $q->where('year', '>', $fromYear)
                  ->orWhere(function ($q2) use ($fromYear, $fromMonth) {
                      $q2->where('year', $fromYear)
                         ->where('month', '>=', $fromMonth);
                  });
            });
        }

        // Custom date range — to
        if ($request->filled('to')) {
            [$toYear, $toMonth] = explode('-', $request->to);
            $query->where(function ($q) use ($toYear, $toMonth) {
                $q->where('year', '<', $toYear)
                  ->orWhere(function ($q2) use ($toYear, $toMonth) {
                      $q2->where('year', $toYear)
                         ->where('month', '<=', $toMonth);
                  });
            });
        }

        // Stats — based on same filters
        $statsQuery = clone $query;

        $stats = [
            'total_records' => $statsQuery->count(),
            'total_sale'    => $statsQuery->sum('total_sale'),
            'total_expense' => $statsQuery->sum('total_expense'),
            'total_net'     => $statsQuery->sum('net_cash'),
        ];

        // Paginated records — 12 per page
        $records = $query->orderBy('year', 'desc')
                         ->orderBy('month', 'desc')
                         ->paginate(12)
                         ->withQueryString();

        // Years dropdown
        $years = MartRecord::select('year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year');

        $months = MartRecord::monthNames();

        return view('mart-records.index', compact('records', 'stats', 'years', 'months'));
    }

    public function create()
    {
        $months = MartRecord::monthNames();
        $years  = range(date('Y') - 5, date('Y') + 1);

        return view('mart-records.create', compact('months', 'years'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year'          => 'required|integer|min:2000|max:2100',
            'month'         => 'required|integer|min:1|max:12',
            'total_sale'    => 'required|numeric|min:0',
            'total_expense' => 'required|numeric|min:0',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $exists = MartRecord::where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors(['month' => 'A record for this month and year already exists.']);
        }

        MartRecord::create($validated);

        return redirect()
            ->route('mart-records.index')
            ->with('success', 'Record created successfully.');
    }

    public function show(MartRecord $martRecord)
    {
        return view('mart-records.show', compact('martRecord'));
    }

    public function edit(MartRecord $martRecord)
    {
        $months = MartRecord::monthNames();
        $years  = range(date('Y') - 5, date('Y') + 1);

        return view('mart-records.edit', compact('martRecord', 'months', 'years'));
    }

    public function update(Request $request, MartRecord $martRecord)
    {
        $validated = $request->validate([
            'year'          => 'required|integer|min:2000|max:2100',
            'month'         => 'required|integer|min:1|max:12',
            'total_sale'    => 'required|numeric|min:0',
            'total_expense' => 'required|numeric|min:0',
            'notes'         => 'nullable|string|max:1000',
        ]);

        $exists = MartRecord::where('year', $validated['year'])
            ->where('month', $validated['month'])
            ->where('id', '!=', $martRecord->id)
            ->exists();

        if ($exists) {
            return back()
                ->withInput()
                ->withErrors(['month' => 'A record for this month and year already exists.']);
        }

        $martRecord->update($validated);

        return redirect()
            ->route('mart-records.index')
            ->with('success', 'Record updated successfully.');
    }

    public function destroy(MartRecord $martRecord)
    {
        $martRecord->delete();

        return redirect()
            ->route('mart-records.index')
            ->with('success', 'Record deleted successfully.');
    }

    public function pdf(Request $request)
    {
        $query = MartRecord::query();

        if ($request->filled('search')) $query->search($request->search);
        if ($request->filled('year'))   $query->year($request->year);
        if ($request->filled('month'))  $query->month($request->month);

        if ($request->filled('from')) {
            [$fromYear, $fromMonth] = explode('-', $request->from);
            $query->where(function ($q) use ($fromYear, $fromMonth) {
                $q->where('year', '>', $fromYear)
                  ->orWhere(function ($q2) use ($fromYear, $fromMonth) {
                      $q2->where('year', $fromYear)
                         ->where('month', '>=', $fromMonth);
                  });
            });
        }

        if ($request->filled('to')) {
            [$toYear, $toMonth] = explode('-', $request->to);
            $query->where(function ($q) use ($toYear, $toMonth) {
                $q->where('year', '<', $toYear)
                  ->orWhere(function ($q2) use ($toYear, $toMonth) {
                      $q2->where('year', $toYear)
                         ->where('month', '<=', $toMonth);
                  });
            });
        }

        $records = $query->orderBy('year', 'desc')
                         ->orderBy('month', 'desc')
                         ->get();

        $stats = [
            'total_sale'    => $records->sum('total_sale'),
            'total_expense' => $records->sum('total_expense'),
            'total_net'     => $records->sum('net_cash'),
        ];

        $months = MartRecord::monthNames();

        $pdf = Pdf::loadView('mart-records.pdf', compact('records', 'stats', 'months'))
            ->setPaper('a4', 'portrait');

        $filename = 'mart-records-' . now()->format('Y-m-d-His') . '.pdf';

        return $pdf->download($filename);
    }

    public function print(Request $request)
    {
        $query = MartRecord::query();

        if ($request->filled('search')) $query->search($request->search);
        if ($request->filled('year'))   $query->year($request->year);
        if ($request->filled('month'))  $query->month($request->month);

        if ($request->filled('from')) {
            [$fromYear, $fromMonth] = explode('-', $request->from);
            $query->where(function ($q) use ($fromYear, $fromMonth) {
                $q->where('year', '>', $fromYear)
                  ->orWhere(function ($q2) use ($fromYear, $fromMonth) {
                      $q2->where('year', $fromYear)
                         ->where('month', '>=', $fromMonth);
                  });
            });
        }

        if ($request->filled('to')) {
            [$toYear, $toMonth] = explode('-', $request->to);
            $query->where(function ($q) use ($toYear, $toMonth) {
                $q->where('year', '<', $toYear)
                  ->orWhere(function ($q2) use ($toYear, $toMonth) {
                      $q2->where('year', $toYear)
                         ->where('month', '<=', $toMonth);
                  });
            });
        }

        $records = $query->orderBy('year', 'desc')
                         ->orderBy('month', 'desc')
                         ->get();

        $stats = [
            'total_sale'    => $records->sum('total_sale'),
            'total_expense' => $records->sum('total_expense'),
            'total_net'     => $records->sum('net_cash'),
        ];

        $months = MartRecord::monthNames();

        return view('mart-records.print', compact('records', 'stats', 'months'));
    }
}