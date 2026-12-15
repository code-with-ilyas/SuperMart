<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Stock extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'product_id',
        'quantity',
        'stock_type',
        'reference_id',
        'order_id',       // ✅ NEW FIELD - links to order
        'cost_per_unit',
        'remarks',
        'expiry_date',
        'min_stock_level',
        'location',
        'batch_number',
        'current_stock',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'decimal:2',
        'cost_per_unit' => 'decimal:2',
        'current_stock' => 'decimal:2',
    ];

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    // Check if stock is expired
    public function isExpired()
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    // Check if expiring soon (within 30 days)
    public function isExpiringSoon()
    {
        return $this->expiry_date && 
               $this->expiry_date->isFuture() && 
               Carbon::now()->diffInDays($this->expiry_date) <= 30;
    }

    // Low-stock rule (single source of truth): a product is low when its
    // sellable stock is at or below the product's own min_stock. The legacy
    // stocks.min_stock_level column is only a mirror of products.min_stock
    // and is used solely as a fallback when the product relation is absent.
    public function lowStockThreshold(): float
    {
        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();

        return (float) ($product->min_stock ?? $this->min_stock_level ?? 0);
    }

    // Check if stock is low
    public function isLowStock()
    {
        return (float) $this->current_stock <= $this->lowStockThreshold();
    }

    // Get status
    public function getStatusAttribute()
    {
        if ($this->current_stock <= 0) return 'Out of Stock';
        if ($this->isExpired()) return 'Expired';
        if ($this->isLowStock()) return 'Low Stock';
        if ($this->isExpiringSoon()) return 'Expiring Soon';
        return 'Good';
    }

    // Get status color
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'Out of Stock' => 'red',
            'Expired' => 'gray',
            'Low Stock' => 'orange',
            'Expiring Soon' => 'yellow',
            default => 'green',
        };
    }

    // ✅ NEW: Get stock type label
    public function getStockTypeLabelAttribute()
    {
        return $this->stock_type == 'in' ? 'Stock In' : 'Stock Out';
    }

    // ✅ NEW: Get stock type color
    public function getStockTypeColorAttribute()
    {
        return $this->stock_type == 'in' ? 'green' : 'red';
    }
}