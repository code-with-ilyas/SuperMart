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

    public function saleReturns()
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function completedSaleReturns()
    {
        return $this->hasMany(SaleReturn::class)->where('status', 'completed');
    }

    /**
     * Total value of all sales made to this customer (gross,
     * before sale returns).
     */
    public function totalSales(): float
    {
        return (float) $this->orders()->sum('total_amount');
    }

    /**
     * Total of completed sale returns linked to this customer.
     */
    public function totalSaleReturns(): float
    {
        return (float) $this->completedSaleReturns()->sum('total_amount');
    }

    /**
     * Sum of orders.paid_amount. Since Phase 2 this includes sale
     * return credit allocations, so it is NOT pure cash received —
     * use cashReceived() for money actually received.
     */
    public function totalPaid(): float
    {
        return (float) $this->orders()->sum('paid_amount');
    }

    /**
     * Cash actually received from this customer: paid at sale plus
     * ledger cash payments (sale return credits excluded).
     */
    public function cashReceived(): float
    {
        $atSale = 0.0;

        foreach ($this->orders as $order) {
            $atSale += $this->paidAtSaleFor($order);
        }

        $ledgerCash = (float) $this->payments
            ->filter(fn (CustomerPayment $p) => ! $p->isReturnCredit())
            ->sum(fn (CustomerPayment $p) => (float) $p->amount);

        return round($atSale + $ledgerCash, 2);
    }

    /**
     * Advance credit from sale returns that has not yet been
     * allocated to any open order.
     */
    public function returnCreditBalance(): float
    {
        $credit = 0.0;

        foreach ($this->payments as $payment) {
            if ($payment->isReturnCredit()) {
                $credit += $payment->unallocatedAmount();
            }
        }

        return round($credit, 2);
    }

    /**
     * Net outstanding baqaya: unpaid order balances minus advance
     * sale-return credit. Negative means the customer has advance
     * credit with the shop. Always equals
     * gross sales − sale returns − cash received.
     */
    public function baqayaBalance(): float
    {
        return round((float) $this->orders()->sum('remaining_balance') - $this->returnCreditBalance(), 2);
    }

    /**
     * Advance credit amount (positive number) when the net baqaya
     * is negative; 0 otherwise.
     */
    public function advanceCredit(): float
    {
        return round(max(-$this->baqayaBalance(), 0), 2);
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
