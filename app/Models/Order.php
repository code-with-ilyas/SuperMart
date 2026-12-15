<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'user_id',
        'total_amount',
        'paid_amount',
        'remaining_balance',
        'payment_method',
        'payment_type',
        'discount',
        'tax',
        'status',
        'order_date'
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'order_date' => 'datetime'
    ];

    // Payment types are stored normalized (lowercase) so reports and
    // filters never split 'Cash' / 'cash' / 'CASH' into separate buckets.
    public function setPaymentTypeAttribute($value): void
    {
        $this->attributes['payment_type'] = $value === null ? null : strtolower(trim((string) $value));
    }

    public function setPaymentMethodAttribute($value): void
    {
        $this->attributes['payment_method'] = $value === null ? null : strtolower(trim((string) $value));
    }

    // Relationship with Customer
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Relationship with User (Cashier)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relationship with Order Items
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    // Relationship with Stock (stock out transactions)
    public function stockTransactions()
    {
        return $this->hasMany(Stock::class, 'order_id');
    }

    // Sale returns linked to this order (Phase 2)
    public function saleReturns()
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function completedSaleReturns()
    {
        return $this->hasMany(SaleReturn::class)->where('status', 'completed');
    }

    /**
     * Total value returned against this order (completed returns).
     */
    public function returnedAmount(): float
    {
        if (isset($this->returned_amount)) {
            return round((float) $this->returned_amount, 2);
        }

        return round((float) $this->completedSaleReturns()->sum('total_amount'), 2);
    }

    // Check if order is fully paid
    public function isFullyPaid()
    {
        return $this->remaining_balance <= 0;
    }

    // Get order status badge color
    public function getStatusBadgeAttribute()
    {
        $colors = [
            'pending' => 'warning',
            'completed' => 'success',
            'cancelled' => 'danger',
            'refunded' => 'info'
        ];
        return $colors[$this->status] ?? 'secondary';
    }
}