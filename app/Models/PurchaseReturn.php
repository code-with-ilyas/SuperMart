<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'supplier_purchase_id',
        'supplier_id',
        'product_id',
        'quantity',
        'price',
        'total_amount',
        'reason',
        'return_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'return_date'  => 'date',
            'price'        => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplierPurchase()
    {
        return $this->belongsTo(SupplierPurchase::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
