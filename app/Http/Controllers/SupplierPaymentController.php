<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = SupplierPayment::with('supplier')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('reference_no', 'like', '%'.$request->search.'%')
                ->orWhere('payment_method', 'like', '%'.$request->search.'%')
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', '%'.$request->search.'%'))))
            ->latest('payment_date')->paginate(100)->withQueryString();
        $suppliers = Supplier::orderBy('name')->get();
        $totalPaid = SupplierPayment::sum('amount');

        return view('supplier_payments.index', compact('payments', 'suppliers', 'totalPaid'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id'    => ['required', 'integer', Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'amount'         => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'reference_no'   => ['nullable', 'string', 'max:100'],
            'payment_date'   => ['required', 'date'],
            'note'           => ['nullable', 'string', 'max:500'],
        ]);

        SupplierPayment::create($data);

        return back()->with('success', 'Supplier payment recorded successfully.');
    }

    public function destroy(SupplierPayment $supplierPayment): RedirectResponse
    {
        $supplierPayment->delete();

        return back()->with('success', 'Supplier payment deleted.');
    }
}
