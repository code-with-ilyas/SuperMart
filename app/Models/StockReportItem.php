<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class StockReportItem extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'stock_report_id',
        'product_id',
        'product_name',
        'product_sku',
        'category_name',
        'unit_name',
        'opening_stock',
        'stock_in',
        'stock_out',
        'closing_stock',
        'current_stock',
        'stock_difference',
        'cost_price',
        'sale_price',
        'purchase_value',
        'sale_value',
    ];

    protected $casts = [
        'opening_stock' => 'decimal:2',
        'stock_in' => 'decimal:2',
        'stock_out' => 'decimal:2',
        'closing_stock' => 'decimal:2',
        'current_stock' => 'decimal:2',
        'stock_difference' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'purchase_value' => 'decimal:2',
        'sale_value' => 'decimal:2',
    ];

    public function report()
    {
        return $this->belongsTo(StockReport::class, 'stock_report_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}