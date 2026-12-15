<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    use BelongsToTenant;

    public const TYPE_PAYMENT = 'payment';
    public const TYPE_RETURN_CREDIT = 'return_credit';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'customer_id',
        'order_id',
        'type',
        'sale_return_id',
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

    public function saleReturn()
    {
        return $this->belongsTo(SaleReturn::class);
    }

    public function isReturnCredit(): bool
    {
        return ($this->type ?? self::TYPE_PAYMENT) === self::TYPE_RETURN_CREDIT;
    }

    /**
     * Total of this payment/credit allocated to orders so far.
     */
    public function allocatedTotal(): float
    {
        $total = 0.0;

        foreach ((array) ($this->allocations ?? []) as $allocation) {
            $total += (float) ($allocation['amount'] ?? 0);
        }

        return round($total, 2);
    }

    /**
     * Portion not yet allocated to any order. For return credits
     * this is the customer's advance credit waiting to be applied.
     */
    public function unallocatedAmount(): float
    {
        return round(max((float) $this->amount - $this->allocatedTotal(), 0), 2);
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
