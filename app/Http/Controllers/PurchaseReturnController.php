<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PurchaseReturnController extends Controller
{
    public function index()
    {
        $returns = PurchaseReturn::with(['supplier', 'product', 'supplierPurchase'])
            ->latest('return_date')
            ->paginate(20);
        $purchases = SupplierPurchase::with('supplier')->latest()->limit(100)->get();
        $suppliers = Supplier::orderBy('name')->get();
        $products  = Product::orderBy('name')->get();
        $totalReturned = PurchaseReturn::sum('total_amount');

        return view('purchase_returns.index', compact(
            'returns',
            'purchases',
            'suppliers',
            'products',
            'totalReturned'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier_purchase_id' => ['required', 'exists:supplier_purchases,id'],
            'supplier_id'          => ['required', 'exists:suppliers,id'],
            'product_id'           => ['required', 'exists:products,id'],
            'quantity'             => ['required', 'integer', 'min:1'],
            'price'                => ['required', 'numeric', 'min:0'],
            'return_date'          => ['required', 'date'],
            'status'               => ['required', 'in:pending,completed,cancelled'],
            'reason'               => ['nullable', 'string', 'max:500'],
        ]);

        $data['total_amount'] = (float) $data['quantity'] * (float) $data['price'];

        PurchaseReturn::create($data);

        return back()->with('success', 'Purchase return recorded successfully.');
    }

    public function destroy(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        $purchaseReturn->delete();

        return back()->with('success', 'Purchase return deleted.');
    }
}
