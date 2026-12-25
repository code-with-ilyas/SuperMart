<?php

namespace App\Http\Controllers;

use App\Models\StockBatch;
use App\Services\StockBatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Barryvdh\DomPDF\Facade\Pdf;

class ShortExpiryController extends Controller
{
    public function __construct(private StockBatchService $service) {}

    /**
     * Fixed 30-day window — no user control.
     */
    private const EXPIRY_WINDOW_DAYS = 30;

    public function index(Request $request)
    {
        $days   = self::EXPIRY_WINDOW_DAYS;
        $tab    = $request->get('tab', 'expiring');
        $search = trim($request->get('search', ''));

        $base = StockBatch::with('product')
            ->where('remaining_quantity', '>', 0)
            ->whereIn('status', ['active', 'expired']);

        if ($search !== '') {
            $base->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $expiringCount = (clone $base)->expiringWithin($days)->count();
        $expiredCount  = (clone $base)->expired()->count();

        if ($tab === 'expired') {
            $batches = (clone $base)
                ->expired()
                ->orderBy('expiry_date', 'desc')  // most recently expired first
                ->paginate(100)
                ->withQueryString();
        } else {
            $batches = (clone $base)
                ->expiringWithin($days)
                ->orderBy('expiry_date', 'asc')   // soonest first
                ->paginate(100)
                ->withQueryString();
        }

        $valueAtRisk = (clone $base)->expiringWithin($days)
            ->selectRaw('COALESCE(SUM(remaining_quantity * cost_per_unit), 0) as total')
            ->value('total');

        $lossAlreadyExpired = (clone $base)->expired()
            ->selectRaw('COALESCE(SUM(remaining_quantity * cost_per_unit), 0) as total')
            ->value('total');

        return view('short_expiry.index', compact(
            'batches', 'days', 'tab', 'search',
            'expiringCount', 'expiredCount',
            'valueAtRisk', 'lossAlreadyExpired'
        ));
    }

    public function dispose(Request $request, StockBatch $short_expiry)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:0.01',
            'reason'   => 'required|in:expired,damaged,spoiled,other',
            'notes'    => 'nullable|string|max:500',
        ]);

        try {
            $this->service->dispose(
                $short_expiry,
                (float) $request->quantity,
                $request->reason,
                $request->notes
            );

            Cache::forget('short_expiry_badge_count');

            return redirect()
                ->route('short-expiry.index', $request->only('tab'))
                ->with('success', 'Item disposed successfully. Loss recorded.');
        } catch (\Exception $e) {
            return back()->with('error', 'Disposal failed: ' . $e->getMessage());
        }
    }

    public function pdf(Request $request)
    {
        $days = self::EXPIRY_WINDOW_DAYS;
        $tab  = $request->get('tab', 'expiring');

        $query = StockBatch::with('product')
            ->where('remaining_quantity', '>', 0)
            ->whereIn('status', ['active', 'expired']);

        if ($tab === 'expired') {
            $query->expired()->orderBy('expiry_date', 'desc');
        } else {
            $query->expiringWithin($days)->orderBy('expiry_date', 'asc');
        }

        $batches = $query->get();

        $pdf = Pdf::loadView('short_expiry.pdf', compact('batches', 'days', 'tab'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('short-expiry-' . $tab . '-' . now()->format('Y-m-d') . '.pdf');
    }
}