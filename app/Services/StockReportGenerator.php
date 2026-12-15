<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\StockDisposal;
use App\Models\SaleReturn;
use App\Models\StockOut;
use App\Models\StockReport;
use App\Models\StockReportItem;
use App\Models\SupplierPurchaseItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds a monthly stock report for one tenant.
 *
 * Shared by StockReportController (manual generation) and the
 * stock-reports:generate-monthly command (automatic generation).
 *
 * Every query is explicitly filtered by tenant_id: the BelongsToTenant
 * global scope only applies when a tenant user is authenticated, so in
 * console/scheduler context it would otherwise read every tenant's data.
 */
class StockReportGenerator
{
    public const STATUS_CREATED = 'created';
    public const STATUS_EXISTS = 'exists';
    public const STATUS_NO_DATA = 'no_data';

    /**
     * Generate (and save) the stock report for a tenant + month.
     *
     * @return array{status: string, report: ?StockReport}
     */
    public function generate(int $tenantId, int $year, int $month, ?int $createdBy = null, bool $force = false, ?string $notes = null): array
    {
        $fromDate = Carbon::create($year, $month, 1)->startOfDay();
        $toDate = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();

        $existing = StockReport::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereYear('from_date', $year)
            ->whereMonth('from_date', $month)
            ->first();

        if ($existing && ! $force) {
            return ['status' => self::STATUS_EXISTS, 'report' => $existing];
        }

        if (! $this->monthHasStockData($tenantId, $fromDate, $toDate)) {
            return ['status' => self::STATUS_NO_DATA, 'report' => null];
        }

        return DB::transaction(function () use ($tenantId, $year, $month, $fromDate, $toDate, $createdBy, $existing, $notes) {
            if ($existing) {
                $existing->items()->delete();
                $existing->delete();
            }

            $items = $this->calculateReportData($tenantId, $fromDate->format('Y-m-d'), $toDate->format('Y-m-d'));
            $totals = $this->calculateTotals($items);

            // forceFill: tenant_id is not mass-assignable (by design), and in
            // console context the BelongsToTenant creating hook cannot set it.
            $report = (new StockReport())->forceFill([
                'tenant_id' => $tenantId,
                'title' => date('F Y', mktime(0, 0, 0, $month, 1, $year)) . ' Stock Report',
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
                'notes' => $notes ?? ($createdBy === null ? 'Auto-generated monthly report' : null),
                'created_by' => $createdBy,
            ]);
            $report->save();

            foreach ($items as $item) {
                (new StockReportItem())->forceFill([
                    'tenant_id' => $tenantId,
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
                ])->save();
            }

            return ['status' => self::STATUS_CREATED, 'report' => $report];
        });
    }

    /**
     * Invoice numbers of purchases that actually hold stock batches.
     * Used to count legacy purchases (synced before the receipt rule)
     * as stock-in while excluding new pending orders.
     */
    private function syncedPurchaseInvoiceNos(int $tenantId): array
    {
        return StockBatch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('supplier_reference')
            ->distinct()
            ->pluck('supplier_reference')
            ->filter()
            ->all();
    }

    /**
     * Check if there is any stock movement data in the given month.
     */
    public function monthHasStockData(int $tenantId, Carbon $fromDate, Carbon $toDate): bool
    {
        $from = $fromDate->format('Y-m-d');
        $to = $toDate->format('Y-m-d');
        $fromDatetime = $from . ' 00:00:00';
        $toDatetime = $to . ' 23:59:59';

        $hasSales = OrderItem::withoutGlobalScope('tenant')
            ->whereHas('order', function ($q) use ($tenantId, $fromDatetime, $toDatetime) {
                $q->withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [$fromDatetime, $toDatetime]);
            })->exists();

        if ($hasSales) return true;

        // Only purchases whose stock actually entered inventory count as
        // stock-in: received purchases, plus legacy purchases that already
        // hold batches. Pending orders add no stock.
        $syncedInvoiceNos = $this->syncedPurchaseInvoiceNos($tenantId);

        $hasPurchases = SupplierPurchaseItem::withoutGlobalScope('tenant')
            ->whereHas('purchase', function ($q) use ($tenantId, $fromDatetime, $toDatetime, $syncedInvoiceNos) {
                $q->withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where(function ($w) use ($syncedInvoiceNos) {
                        $w->where('status', 'received')
                            ->orWhereIn('invoice_no', $syncedInvoiceNos ?: ['__none__']);
                    })
                    ->whereRaw('COALESCE(received_date, purchase_date) BETWEEN ? AND ?', [$fromDatetime, $toDatetime]);
            })->exists();

        if ($hasPurchases) return true;

        $hasPurchaseReturns = PurchaseReturn::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereBetween('return_date', [$fromDatetime, $toDatetime])->exists();
        if ($hasPurchaseReturns) return true;

        $hasAdjustments = StockAdjustment::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$fromDatetime, $toDatetime])->exists();
        if ($hasAdjustments) return true;

        $hasDisposals = StockDisposal::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereBetween('disposed_at', [$fromDatetime, $toDatetime])->exists();
        if ($hasDisposals) return true;

        $hasStockOuts = StockOut::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$fromDatetime, $toDatetime])->exists();

        if ($hasStockOuts) return true;

        $hasReturns = SaleReturn::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->whereBetween('return_date', [$fromDatetime, $toDatetime])
            ->exists();

        return $hasReturns;
    }

    /**
     * Calculate per-product stock movement data for a date range.
     */
    public function calculateReportData(int $tenantId, string $fromDate, string $toDate): array
    {
        $products = Product::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->with(['category', 'unit', 'stock'])
            ->orderBy('name')
            ->get();

        $purchaseInvoiceNos = \App\Models\SupplierPurchase::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->pluck('invoice_no')
            ->filter()
            ->all();

        // Purchases whose stock actually entered inventory (received, or
        // legacy purchases already holding batches). Pending orders are
        // paper only and must not appear as stock-in movements.
        $syncedInvoiceNos = $this->syncedPurchaseInvoiceNos($tenantId);

        $items = [];

        foreach ($products as $product) {
            $purchaseItems = SupplierPurchaseItem::withoutGlobalScope('tenant')
                ->where('product_id', $product->id)
                ->whereHas('purchase', function ($q) use ($tenantId, $fromDate, $toDate, $syncedInvoiceNos) {
                    $q->withoutGlobalScope('tenant')
                        ->where('tenant_id', $tenantId)
                        ->where(function ($w) use ($syncedInvoiceNos) {
                            $w->where('status', 'received')
                                ->orWhereIn('invoice_no', $syncedInvoiceNos ?: ['__none__']);
                        })
                        // Stock arrives on the received date, not the order date.
                        ->whereRaw('COALESCE(received_date, purchase_date) BETWEEN ? AND ?', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
                })
                ->get(['quantity', 'subtotal']);

            $purchasedIn = (float) $purchaseItems->sum('quantity');
            $purchaseValueActual = (float) $purchaseItems->sum('subtotal');

            $returnedIn = (float) (SaleReturn::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->where('status', 'completed')
                ->whereBetween('return_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('quantity') ?? 0);

            $adjustmentIn = (float) (StockAdjustment::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->where('adjusted_quantity', '>', 0)
                ->whereBetween('date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('adjusted_quantity') ?? 0);

            $adjustmentOut = (float) abs(StockAdjustment::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->where('adjusted_quantity', '<', 0)
                ->whereBetween('date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('adjusted_quantity') ?? 0);

            // Manual stock-ins create batches outside purchases. Exclude
            // purchase batches and sale-return restore batches (counted above).
            $manualIn = (float) (StockBatch::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->where('batch_number', 'not like', 'RET-%')
                ->where(function ($q) use ($purchaseInvoiceNos) {
                    $q->whereNull('supplier_reference')
                        ->orWhere('supplier_reference', '')
                        ->orWhereNotIn('supplier_reference', $purchaseInvoiceNos ?: ['__none__']);
                })
                ->sum('quantity') ?? 0);

            $stockIn = $purchasedIn + $returnedIn + $adjustmentIn + $manualIn;

            $orderItems = OrderItem::withoutGlobalScope('tenant')
                ->where('product_id', $product->id)
                ->whereHas('order', function ($q) use ($tenantId, $fromDate, $toDate) {
                    $q->withoutGlobalScope('tenant')
                        ->where('tenant_id', $tenantId)
                        ->where('status', 'completed')
                        ->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
                })
                ->get(['quantity', 'total']);

            $soldOut = (float) $orderItems->sum('quantity');
            $saleValueActual = (float) $orderItems->sum('total');

            $stockOutsManual = (float) (StockOut::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->whereBetween('date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('quantity') ?? 0);

            $purchaseReturnsOut = (float) (PurchaseReturn::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->where('status', 'completed')
                ->whereBetween('return_date', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('quantity') ?? 0);

            $disposalsOut = (float) (StockDisposal::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $product->id)
                ->whereBetween('disposed_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
                ->sum('quantity') ?? 0);

            $stockOut = $soldOut + $stockOutsManual + $purchaseReturnsOut + $disposalsOut + $adjustmentOut;

            $currentStock = (float) ($product->stock->current_stock ?? 0);
            $closingStock = $this->calculateClosingStockAtDate($tenantId, $product->id, $toDate, $currentStock);
            $openingStock = $closingStock - $stockIn + $stockOut;

            $costPrice = $purchasedIn > 0
                ? round($purchaseValueActual / $purchasedIn, 2)
                : (float) ($product->cost_price ?? 0);
            $salePrice = $soldOut > 0
                ? round($saleValueActual / $soldOut, 2)
                : (float) ($product->price ?? 0);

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
                // Stock-in valued at historical purchase cost; sale value
                // counts actual sales only (manual outs are not sales).
                'purchase_value' => round($purchaseValueActual + (($returnedIn + $adjustmentIn + $manualIn) * $costPrice), 2),
                'sale_value' => round($saleValueActual, 2),
            ];
        }

        return $items;
    }

    /**
     * Calculate the closing stock of a product at a specific date.
     */
    public function calculateClosingStockAtDate(int $tenantId, int $productId, string $toDate, $currentStock): float
    {
        $today = now()->format('Y-m-d');

        if ($toDate >= $today) {
            return (float) $currentStock;
        }

        $afterDate = date('Y-m-d', strtotime($toDate . ' +1 day'));

        $salesAfter = OrderItem::withoutGlobalScope('tenant')
            ->where('product_id', $productId)
            ->whereHas('order', function ($q) use ($tenantId, $afterDate, $today) {
                $q->withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [$afterDate . ' 00:00:00', $today . ' 23:59:59']);
            })
            ->sum('quantity') ?? 0;

        $manualOutAfter = StockOut::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->whereBetween('date', [$afterDate . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('quantity') ?? 0;

        $purchasesAfter = SupplierPurchaseItem::withoutGlobalScope('tenant')
            ->where('product_id', $productId)
            ->whereHas('purchase', function ($q) use ($tenantId, $afterDate, $today) {
                $q->withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where('status', '!=', 'cancelled')
                    ->whereBetween('purchase_date', [$afterDate . ' 00:00:00', $today . ' 23:59:59']);
            })
            ->sum('quantity') ?? 0;

        $returnsAfter = SaleReturn::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->where('status', 'completed')
            ->whereBetween('return_date', [$afterDate . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('quantity') ?? 0;

        $purchaseReturnsAfter = PurchaseReturn::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->where('status', 'completed')
            ->whereBetween('return_date', [$afterDate . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('quantity') ?? 0;

        $disposalsAfter = StockDisposal::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->whereBetween('disposed_at', [$afterDate . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('quantity') ?? 0;

        $adjustmentNetAfter = StockAdjustment::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->whereBetween('date', [$afterDate . ' 00:00:00', $today . ' 23:59:59'])
            ->sum('adjusted_quantity') ?? 0;

        return (float) ($currentStock + $salesAfter + $manualOutAfter + $purchaseReturnsAfter + $disposalsAfter - $purchasesAfter - $returnsAfter - $adjustmentNetAfter);
    }

    /**
     * Calculate totals from items.
     */
    public function calculateTotals(array $items): array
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
