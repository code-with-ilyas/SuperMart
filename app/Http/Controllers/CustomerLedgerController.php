<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerLedgerController extends Controller
{
    /**
     * Customer Ledger overview: every customer of the current tenant with
     * sales / received / baqaya totals, searchable live on the page.
     */
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;

        $tenantOrders = fn ($q) => $q->where('tenant_id', $tenantId);

        $customers = Customer::query()
            ->withCount(['orders as orders_count' => $tenantOrders])
            ->withSum(['orders as total_sales' => $tenantOrders], 'total_amount')
            ->withSum(['orders as total_received' => $tenantOrders], 'paid_amount')
            ->withSum(['orders as baqaya' => $tenantOrders], 'remaining_balance')
            ->withMax(['orders as last_order_date' => $tenantOrders], 'order_date')
            ->orderByDesc('baqaya')
            ->orderBy('name')
            ->get();

        $rows = $customers->map(fn (Customer $c) => [
            'id'             => $c->id,
            'name'           => $c->name,
            'phone'          => $c->phone ?? '',
            'total_sales'    => round((float) ($c->total_sales ?? 0), 2),
            'total_received' => round((float) ($c->total_received ?? 0), 2),
            'baqaya'         => round((float) ($c->baqaya ?? 0), 2),
            'orders_count'   => (int) $c->orders_count,
            'last_order'     => $c->last_order_date
                ? \Illuminate\Support\Carbon::parse($c->last_order_date)->format('d M Y')
                : null,
            'ledger_url'     => route('customers.ledger', $c),
        ])->values();

        return view('customers.ledger-index', [
            'rows'             => $rows,
            'totalBaqaya'      => round($rows->sum('baqaya'), 2),
            'baqayaCount'      => $rows->where('baqaya', '>', 0)->count(),
            'totalCustomers'   => $rows->count(),
        ]);
    }

    /**
     * Customer ledger (baqaya) page: sales, receipts and running balance.
     */
    public function ledger(Customer $customer)
    {
        $this->ensureTenantCustomer($customer);

        $customer->load(['orders' => fn ($q) => $q->orderBy('order_date')->orderBy('id'), 'payments.receiver']);

        return view('customers.ledger', [
            'customer' => $customer,
            'entries'  => $this->buildEntries($customer),
            'summary'  => $this->summary($customer),
        ]);
    }

    public function ledgerPrint(Customer $customer)
    {
        $this->ensureTenantCustomer($customer);

        $customer->load(['orders' => fn ($q) => $q->orderBy('order_date')->orderBy('id'), 'payments.receiver']);

        return view('customers.ledger-print', [
            'customer' => $customer,
            'entries'  => $this->buildEntries($customer),
            'summary'  => $this->summary($customer),
            'brand'    => SiteSetting::brandContext($customer->tenant_id),
        ]);
    }

    /**
     * Receive a payment against the customer's baqaya and allocate it
     * FIFO across open orders (oldest first).
     */
    public function storePayment(Request $request, Customer $customer): RedirectResponse
    {
        $this->ensureTenantCustomer($customer);

        $data = $request->validate([
            'amount'         => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank,card,other'],
            'reference'      => ['nullable', 'string', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:500'],
            'paid_at'        => ['nullable', 'date'],
        ]);

        $amount = round((float) $data['amount'], 2);

        // The baqaya check runs INSIDE the transaction, after the open
        // orders are locked: checking before the transaction let two
        // concurrent payments both pass and leave one payment partially
        // (or never) allocated while the ledger credited it in full.
        try {
            $payment = DB::transaction(function () use ($customer, $data, $amount) {
                $openOrders = Order::where('customer_id', $customer->id)
                    ->where('remaining_balance', '>', 0)
                    ->orderBy('order_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $baqaya = round($openOrders->sum(fn ($o) => (float) $o->remaining_balance), 2);

                if ($baqaya <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'This customer has no outstanding baqaya.',
                    ]);
                }

                if ($amount > $baqaya + 0.001) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Amount exceeds the outstanding baqaya of Rs ' . number_format($baqaya, 2) . '.',
                    ]);
                }

                $payment = CustomerPayment::create([
                    'tenant_id'      => $customer->tenant_id,
                    'customer_id'    => $customer->id,
                    'amount'         => $amount,
                    'payment_method' => $data['payment_method'],
                    'reference'      => $data['reference'] ?? null,
                    'notes'          => $data['notes'] ?? null,
                    'received_by'    => auth()->id(),
                    'paid_at'        => $data['paid_at'] ?? now(),
                ]);

                $remaining = $amount;
                $allocations = [];

                foreach ($openOrders as $order) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $applied = round(min($remaining, (float) $order->remaining_balance), 2);

                    $order->paid_amount = round((float) $order->paid_amount + $applied, 2);
                    $order->remaining_balance = round((float) $order->remaining_balance - $applied, 2);
                    $order->save();

                    $allocations[] = ['order_id' => $order->id, 'amount' => $applied];
                    $remaining = round($remaining - $applied, 2);
                }

                if ($remaining > 0.001) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Payment could not be fully allocated against open orders. Please refresh and try again.',
                    ]);
                }

                $payment->allocations = $allocations;
                $payment->order_id = count($allocations) === 1 ? $allocations[0]['order_id'] : null;
                $payment->save();

                return $payment;
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        $newBaqaya = round($customer->fresh()->baqayaBalance(), 2);

        return redirect()
            ->route('customers.ledger', $customer)
            ->with('success', 'Payment of Rs ' . number_format($amount, 2) . ' received. Remaining baqaya: Rs ' . number_format($newBaqaya, 2) . '.');
    }

    /**
     * Reverse a ledger payment: unwind its FIFO allocations back onto the
     * orders (paid decreases, baqaya increases) and delete the payment.
     * Without this, a wrong entry permanently distorted order balances.
     */
    public function destroyPayment(Customer $customer, CustomerPayment $payment): RedirectResponse
    {
        $this->ensureTenantCustomer($customer);

        if ($payment->customer_id !== $customer->id || $payment->tenant_id !== $customer->tenant_id) {
            abort(404);
        }

        DB::transaction(function () use ($payment) {
            foreach ((array) $payment->allocations as $allocation) {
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

            $payment->delete();
        });

        return redirect()
            ->route('customers.ledger', $customer)
            ->with('success', 'Payment of Rs ' . number_format((float) $payment->amount, 2) . ' reversed. Baqaya restored.');
    }

    protected function ensureTenantCustomer(Customer $customer): void
    {
        if ($customer->tenant_id !== auth()->user()->tenant_id) {
            abort(404);
        }
    }

    protected function summary(Customer $customer): array
    {
        return [
            'total_sales'    => $customer->totalSales(),
            'total_received' => $customer->totalPaid(),
            'baqaya'         => $customer->baqayaBalance(),
        ];
    }

    /**
     * Chronological ledger rows with a running balance.
     * Sales add to the balance; money received at sale and later
     * ledger payments reduce it. The final balance always equals
     * the sum of orders.remaining_balance.
     */
    protected function buildEntries(Customer $customer): array
    {
        $events = [];

        foreach ($customer->orders as $order) {
            $date = $order->order_date ?? $order->created_at;
            $paidAtSale = $customer->paidAtSaleFor($order);

            $events[] = [
                'sort'        => $date->timestamp . '-0-' . $order->id,
                'date'        => $date,
                'type'        => 'sale',
                'description' => 'Sale #' . $order->id,
                'debit'       => (float) $order->total_amount,
                'credit'      => 0.0,
                'order'       => $order,
            ];

            if ($paidAtSale > 0) {
                $events[] = [
                    'sort'        => $date->timestamp . '-1-' . $order->id,
                    'date'        => $date,
                    'type'        => 'sale_payment',
                    'description' => 'Received at sale #' . $order->id,
                    'debit'       => 0.0,
                    'credit'      => $paidAtSale,
                    'order'       => $order,
                ];
            }
        }

        foreach ($customer->payments as $payment) {
            $events[] = [
                'sort'        => $payment->paid_at->timestamp . '-2-' . $payment->id,
                'date'        => $payment->paid_at,
                'type'        => 'payment',
                'description' => 'Payment received (' . ucfirst($payment->payment_method) . ')'
                    . ($payment->reference ? ' — ' . $payment->reference : ''),
                'debit'       => 0.0,
                'credit'      => (float) $payment->amount,
                'payment'     => $payment,
            ];
        }

        usort($events, fn ($a, $b) => strcmp($a['sort'], $b['sort']));

        $balance = 0.0;
        foreach ($events as &$event) {
            $balance = round($balance + $event['debit'] - $event['credit'], 2);
            $event['balance'] = $balance;
        }

        return $events;
    }
}
