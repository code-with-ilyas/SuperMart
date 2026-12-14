<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'order_id',
        'amount',
        'payment_method',
        'reference',
        'notes',
        'allocations',
        'received_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'      => 'decimal:2',
            'allocations' => 'array',
            'paid_at'     => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Amount of this payment that was allocated to a given order.
     */
    public function allocatedTo(int $orderId): float
    {
        foreach ((array) ($this->allocations ?? []) as $allocation) {
            if ((int) ($allocation['order_id'] ?? 0) === $orderId) {
                return (float) ($allocation['amount'] ?? 0);
            }
        }

        return 0.0;
    }
}
