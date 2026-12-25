<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withSum('orders as baqaya_sum', 'remaining_balance')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('phone', 'like', '%'.$request->search.'%')
                ->orWhere('email', 'like', '%'.$request->search.'%')))
            ->latest()
            ->paginate(100)->withQueryString();

        // Phase 2: net baqaya subtracts advance sale-return credit.
        if (\Illuminate\Support\Facades\Schema::hasColumn('customer_payments', 'type')) {
            $credits = \App\Models\CustomerPayment::where('type', \App\Models\CustomerPayment::TYPE_RETURN_CREDIT)
                ->whereIn('customer_id', $customers->pluck('id'))
                ->get();

            $creditByCustomer = [];
            foreach ($credits as $credit) {
                $creditByCustomer[$credit->customer_id] = round(
                    ($creditByCustomer[$credit->customer_id] ?? 0) + $credit->unallocatedAmount(),
                    2
                );
            }

            foreach ($customers as $customer) {
                $customer->baqaya_sum = round(
                    (float) ($customer->baqaya_sum ?? 0) - (float) ($creditByCustomer[$customer->id] ?? 0),
                    2
                );
            }
        }

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => ['nullable', 'email', \Illuminate\Validation\Rule::unique('customers', 'email')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'address' => 'nullable|string',
        ]);

        Customer::create($request->all());

        return redirect()->route('customers.index')->with('success', 'Customer added successfully.');
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => ['nullable', 'email', \Illuminate\Validation\Rule::unique('customers', 'email')->ignore($customer->id)->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'address' => 'nullable|string',
        ]);

        $customer->update($request->all());

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->orders()->exists() || $customer->payments()->exists()) {
            return redirect()->route('customers.index')
                ->with('error', 'This customer has sales or ledger payments and cannot be deleted.');
        }

        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }
}
