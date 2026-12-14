<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockBatch extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'product_id',
        'stock_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'remaining_quantity',
        'cost_per_unit',
        'location',
        'supplier_reference',
        'remarks',
        'status',
    ];

    protected $casts = [
        'expiry_date'        => 'date',
        'quantity'           => 'decimal:2',
        'remaining_quantity' => 'decimal:2',
        'cost_per_unit'      => 'decimal:2',
    ];

    /* ---------- Relations ---------- */

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function disposals(): HasMany
    {
        return $this->hasMany(StockDisposal::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeActive($q)
    {
        return $q->where('status', 'active')
                 ->where('remaining_quantity', '>', 0);
    }

    /**
     * Expiring between today (inclusive) and today + $days (inclusive).
     */
    public function scopeExpiringWithin($q, int $days)
    {
        $today   = Carbon::today()->toDateString();
        $endDate = Carbon::today()->addDays($days)->toDateString();

        return $q->whereNotNull('expiry_date')
                 ->whereRaw('DATE(expiry_date) >= ?', [$today])
                 ->whereRaw('DATE(expiry_date) <= ?', [$endDate]);
    }

    /**
     * All expired items (before today).
     */
    public function scopeExpired($q)
    {
        $today = Carbon::today()->toDateString();

        return $q->whereNotNull('expiry_date')
                 ->whereRaw('DATE(expiry_date) < ?', [$today]);
    }

    /* ---------- Helpers ---------- */

    public function daysUntilExpiry(): ?int
    {
        if (!$this->expiry_date) {
            return null;
        }

        $today  = Carbon::today()->startOfDay();
        $expiry = Carbon::parse($this->expiry_date)->startOfDay();

        return (int) $today->diffInDays($expiry, false);
    }

    public function isExpired(): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        return Carbon::parse($this->expiry_date)->startOfDay()
            ->lt(Carbon::today()->startOfDay());
    }

    public function isExpiringWithin(int $days): bool
    {
        if (!$this->expiry_date) {
            return false;
        }

        $d = $this->daysUntilExpiry();

        return $d !== null && $d >= 0 && $d <= $days;
    }

    public function getLossValueAttribute(): float
    {
        return (float) ($this->remaining_quantity * $this->cost_per_unit);
    }
}