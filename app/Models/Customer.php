<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'loyalty_points',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /**
     * Total value of all sales made to this customer.
     */
    public function totalSales(): float
    {
        return (float) $this->orders()->sum('total_amount');
    }

    /**
     * Total received from this customer (paid at sale + ledger payments).
     */
    public function totalPaid(): float
    {
        return (float) $this->orders()->sum('paid_amount');
    }

    /**
     * Outstanding baqaya — sum of unpaid order balances.
     * orders.remaining_balance is the single source of truth; ledger
     * payments reduce it through FIFO allocation.
     */
    public function baqayaBalance(): float
    {
        return (float) $this->orders()->sum('remaining_balance');
    }

    /**
     * Amount that was paid at the time of sale for an order
     * (order.paid_amount minus later ledger allocations).
     */
    public function paidAtSaleFor(Order $order): float
    {
        $allocated = 0.0;

        foreach ($this->payments as $payment) {
            $allocated += $payment->allocatedTo($order->id);
        }

        return max(0.0, round((float) $order->paid_amount - $allocated, 2));
    }
}
