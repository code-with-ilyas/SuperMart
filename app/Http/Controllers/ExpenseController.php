<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    private function defaultUserId()
    {
        return auth()->id() ?? User::where('email', 'admin@example.com')->first()->id;
    }

    public function index(Request $request)
    {
        $expenses = Expense::with(['category', 'user'])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('description', 'like', '%'.$request->search.'%')
                ->orWhere('vendor_name', 'like', '%'.$request->search.'%')
                ->orWhere('reference_no', 'like', '%'.$request->search.'%')
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$request->search.'%'))))
            ->orderBy('expense_date', 'desc')
            ->paginate(100)->withQueryString();

        return view('expenses.index', compact('expenses'));
    }

    public function create()
    {
        $categories = ExpenseCategory::where('status', true)->get();
        return view('expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'description' => 'nullable|string',
            'payment_method' => 'nullable|string|max:50',
            'vendor_name' => 'nullable|string|max:255',
            'reference_no' => 'nullable|string|max:100',
        ]);

        Expense::create([
            'expense_category_id' => $request->expense_category_id,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'description' => $request->description,
            'payment_method' => $request->payment_method,
            'vendor_name' => $request->vendor_name,
            'reference_no' => $request->reference_no,
            'status' => true,
            'user_id' => $this->defaultUserId(),
        ]);

        return redirect()->route('expenses.index')->with('success', 'Expense added successfully!');
    }

    public function edit(Expense $expense)
    {
        $categories = ExpenseCategory::where('status', true)->get();
        return view('expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'description' => 'nullable|string',
            'payment_method' => 'nullable|string|max:50',
            'vendor_name' => 'nullable|string|max:255',
            'reference_no' => 'nullable|string|max:100',
        ]);

        $expense->update([
            'expense_category_id' => $request->expense_category_id,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'description' => $request->description,
            'payment_method' => $request->payment_method,
            'vendor_name' => $request->vendor_name,
            'reference_no' => $request->reference_no,
            'user_id' => $this->defaultUserId(), // keep user_id updated
        ]);

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully!');
    }

    public function show($id)
    {
        // Optional: redirect to index, or show detail page later
        return redirect()->route('expenses.index');
    }


    public function destroy(Expense $expense)
    {
        $expense->delete();
        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully!');
    }
}
