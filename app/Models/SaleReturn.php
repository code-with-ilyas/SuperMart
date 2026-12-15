<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class SaleReturn extends Model
{
    use BelongsToTenant;
    protected $table = 'sale_returns';

    protected $fillable = [
        'order_id',
        'customer_id',
        'product_id',
        'quantity',
        'price',
        'total_amount',
        'unit_cost',
        'cost_total',
        'reason',
        'return_date',
        'status'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'cost_total' => 'decimal:2',
        'return_date' => 'date'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getStatusBadgeAttribute()
    {
        $colors = [
            'pending' => 'warning',
            'approved' => 'info',
            'completed' => 'success',
            'rejected' => 'danger'
        ];
        return $colors[$this->status] ?? 'secondary';
    }

    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'completed' => 'Completed',
            'rejected' => 'Rejected'
        ];
        return $labels[$this->status] ?? $this->status;
    }
}