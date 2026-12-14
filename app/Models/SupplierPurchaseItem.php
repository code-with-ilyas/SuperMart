<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class SupplierPurchaseItem extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'supplier_purchase_id',
        'product_id',
        'quantity',
        'cost_price',
        'subtotal',
        'profit_margin',
        'selling_price',
        'barcode',
        'expiry_date'
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'quantity' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'selling_price' => 'decimal:2'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function purchase()
    {
        return $this->belongsTo(SupplierPurchase::class, 'supplier_purchase_id');
    }

    public function getFormattedSubtotalAttribute()
    {
        return 'Rs ' . number_format($this->subtotal, 2);
    }

    public function getFormattedCostAttribute()
    {
        return 'Rs ' . number_format($this->cost_price, 2);
    }

    public function getFormattedSellingPriceAttribute()
    {
        return 'Rs ' . number_format($this->selling_price, 2);
    }
}