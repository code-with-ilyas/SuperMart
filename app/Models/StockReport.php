<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class StockReport extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'title',
        'from_date',
        'to_date',
        'total_products',
        'total_stock_in',
        'total_stock_out',
        'total_opening',
        'total_closing',
        'total_current_stock',
        'total_difference',
        'total_purchase_value',
        'total_sale_value',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'total_stock_in' => 'decimal:2',
        'total_stock_out' => 'decimal:2',
        'total_opening' => 'decimal:2',
        'total_closing' => 'decimal:2',
        'total_current_stock' => 'decimal:2',
        'total_difference' => 'decimal:2',
        'total_purchase_value' => 'decimal:2',
        'total_sale_value' => 'decimal:2',
    ];

    public function items()
    {
        return $this->hasMany(StockReportItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getDateRangeAttribute(): string
    {
        return $this->from_date->format('d M Y') . ' → ' . $this->to_date->format('d M Y');
    }

    public function getDaysCountAttribute(): int
    {
        return $this->from_date->diffInDays($this->to_date) + 1;
    }
}