<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'name',
        'sku',
        'barcode',
        'category_id',
        'unit_id',
        'price',
        'cost_price',
        'selling_price',    // ✅ ADDED — needed so ProductController can save the selling price
        'profit_margin',    // ✅ ADDED — needed so ProductController can save the computed margin
        'min_stock',
        'expiry_applicable',
        'tax_rate',
        'status',
        'image',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'unit_id');
    }

    public function stock()
    {
        return $this->hasOne(Stock::class);
    }
}