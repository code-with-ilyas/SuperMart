<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\SaleReturn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — sale return → baqaya linkage.
 *
 * Design: a completed, order-linked sale return creates a
 * "return credit" CustomerPayment (type = return_credit) for the
 * return amount. The credit is allocated exactly like a cash
 * payment — first against the linked order's remaining_balance,
 * then FIFO across the customer's other open orders. Allocations
 * raise orders.paid_amount and lower orders.remaining_balance, so
 * every existing baqaya computation stays truthful.
 *
 * Whatever cannot be allocated (customer had already paid) stays
 * as the customer's advance credit: it is derived from the credit
 * rows (amount − allocations) and is applied FIFO to open orders
 * the next time a payment is received. Net baqaya everywhere is
 * sum(remaining_balance) − unallocated credit, which always equals
 * gross sales − sale returns − cash received.
 *
 * Rejecting/deleting a return unwinds its credit allocations and
 * deletes the credit row — the exact mirror of applying it, and
 * consistent with ledger payment reversal.
 *
 * All methods assume they run inside a DB transaction.
 */
class SaleReturnBaqayaService
{
    /**
     * Apply the baqaya effect of a completed return.
     * Returns the credit payment, or null when the return has no
     * customer order to adjust (walk-in / unlinked return).
     */
    public function applyReturnCredit(SaleReturn $return): ?CustomerPayment
    {
        if ($return->status !== 'completed' || ! $return->order_id || ! $return->customer_id) {
            return null;
        }

        $this->ensureMigrated();

        // Idempotent: never create a second credit for the same return.
        $existing = CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)
            ->where('sale_return_id', $return->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        $order = Order::where('id', $return->order_id)->lockForUpdate()->first();

        if (! $order || (int) $order->customer_id !== (int) $return->customer_id) {
            return null;
        }

        $amount = round((float) $return->total_amount, 2);

        if ($amount <= 0) {
            return null;
        }

        $credit = CustomerPayment::create([
            'tenant_id'      => $return->tenant_id,
            'customer_id'    => $return->customer_id,
            'order_id'       => $order->id,
            'type'           => CustomerPayment::TYPE_RETURN_CREDIT,
            'sale_return_id' => $return->id,
            'amount'         => $amount,
            'payment_method' => 'sale_return',
            'reference'      => 'Sale Return #' . $return->id,
            'notes'          => 'Sale return credit — Order #' . $order->id,
            'received_by'    => auth()->id(),
            'paid_at'        => $return->created_at ?? now(),
        ]);

        // Linked order first, then the customer's other open orders FIFO.
        $others = Order::where('customer_id', $return->customer_id)
            ->where('id', '!=', $order->id)
            ->where('remaining_balance', '>', 0)
            ->orderBy('order_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $targets = collect([$order])->concat($others);

        $this->allocate($credit, $targets, $amount);

        return $credit;
    }

    /**
     * Reverse a return's baqaya effect: unwind its credit
     * allocations back onto the orders and delete the credit row.
     */
    public function reverseReturnCredit(SaleReturn $return): void
    {
        $this->ensureMigrated();

        $credit = CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)
            ->where('sale_return_id', $return->id)
            ->lockForUpdate()
            ->first();

        if (! $credit) {
            return;
        }

        foreach ((array) $credit->allocations as $allocation) {
            $order = Order::where('id', $allocation['order_id'] ?? 0)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                continue;
            }

            $applied = round((float) ($allocation['amount'] ?? 0), 2);
            $order->paid_amount = round(max((float) $order->paid_amount - $applied, 0), 2);
            $order->remaining_balance = round((float) $order->remaining_balance + $applied, 2);
            $order->save();
        }

        $credit->delete();
    }

    /**
     * Apply a customer's outstanding advance credit FIFO to their
     * open orders. Called when a cash payment is received so the
     * credit is consumed before new money is allocated.
     * Returns the amount of credit applied.
     */
    public function applyOutstandingCredit(Customer $customer): float
    {
        $this->ensureMigrated();

        $credits = CustomerPayment::where('customer_id', $customer->id)
            ->where('type', CustomerPayment::TYPE_RETURN_CREDIT)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->filter(fn (CustomerPayment $c) => $c->unallocatedAmount() > 0.001);

        if ($credits->isEmpty()) {
            return 0.0;
        }

        $openOrders = Order::where('customer_id', $customer->id)
            ->where('remaining_balance', '>', 0)
            ->orderBy('order_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $appliedTotal = 0.0;

        foreach ($credits as $credit) {
            $available = $credit->unallocatedAmount();

            if ($available <= 0.001) {
                continue;
            }

            $appliedTotal += $this->allocate($credit, $openOrders, $available, append: true);

            // Refresh remaining balances for the next credit row.
            $openOrders = $openOrders->filter(fn (Order $o) => (float) $o->remaining_balance > 0.001)->values();
        }

        return round($appliedTotal, 2);
    }

    /**
     * Money adjustments must never silently skip: if the Phase 2
     * migration has not run yet, fail loudly so the transaction
     * rolls back instead of leaving baqaya wrong.
     */
    protected function ensureMigrated(): void
    {
        if (! Schema::hasColumn('customer_payments', 'type')) {
            throw new \RuntimeException('Sale return baqaya columns missing — run: php artisan migrate');
        }
    }

    /**
     * Allocate up to $amount of a payment/credit across orders,
     * updating paid_amount / remaining_balance and the payment's
     * allocations JSON. Returns the amount actually allocated.
     */
    protected function allocate(CustomerPayment $payment, Collection $orders, float $amount, bool $append = false): float
    {
        $remaining = round($amount, 2);
        $allocations = $append ? (array) $payment->allocations : [];

        foreach ($orders as $order) {
            if ($remaining <= 0.001) {
                break;
            }

            $due = round((float) $order->remaining_balance, 2);

            if ($due <= 0.001) {
                continue;
            }

            $applied = round(min($remaining, $due), 2);

            $order->paid_amount = round((float) $order->paid_amount + $applied, 2);
            $order->remaining_balance = round($due - $applied, 2);
            $order->save();

            $merged = false;
            foreach ($allocations as &$existing) {
                if ((int) ($existing['order_id'] ?? 0) === (int) $order->id) {
                    $existing['amount'] = round((float) $existing['amount'] + $applied, 2);
                    $merged = true;
                    break;
                }
            }
            unset($existing);

            if (! $merged) {
                $allocations[] = ['order_id' => $order->id, 'amount' => $applied];
            }

            $remaining = round($remaining - $applied, 2);
        }

        $payment->allocations = $allocations;
        $payment->save();

        return round($amount - $remaining, 2);
    }
}
