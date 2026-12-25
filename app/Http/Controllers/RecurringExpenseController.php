<?php

namespace App\Http\Controllers;

use App\Models\RecurringExpense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringExpenseController extends Controller
{
    // List all recurring expenses
    public function index(Request $request)
    {
        $recurringExpenses = RecurringExpense::with('category')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('description', 'like', '%'.$request->search.'%')
                ->orWhere('vendor_name', 'like', '%'.$request->search.'%')
                ->orWhere('reference_no', 'like', '%'.$request->search.'%')
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$request->search.'%'))))
            ->orderBy('start_date', 'desc')->paginate(100)->withQueryString();
        return view('recurring-expenses.index', compact('recurringExpenses'));
    }

    // Show form to create a new recurring expense
    public function create()
    {
        $categories = ExpenseCategory::where('status', true)->get();
        return view('recurring-expenses.create', compact('categories'));
    }

    // Store new recurring expense
    public function store(Request $request)
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'amount' => 'required|numeric|min:0.01',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'frequency' => 'required|in:daily,weekly,monthly,yearly',
            'payment_method' => 'nullable|string|max:50',
            'vendor_name' => 'nullable|string|max:255',
            'reference_no' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $data['status'] = $request->boolean('status');
        RecurringExpense::create($data);

        return redirect()->route('recurring-expenses.index')->with('success', 'Recurring expense created successfully!');
    }

    // Show form to edit existing recurring expense
    public function edit(RecurringExpense $recurring)
    {
        $categories = ExpenseCategory::where('status', true)->get();
        return view('recurring-expenses.edit', compact('recurring', 'categories'));
    }

    // Update recurring expense
    public function update(Request $request, RecurringExpense $recurring)
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'amount' => 'required|numeric|min:0.01',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'frequency' => 'required|in:daily,weekly,monthly,yearly',
            'payment_method' => 'nullable|string|max:50',
            'vendor_name' => 'nullable|string|max:255',
            'reference_no' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);

        $data['status'] = $request->boolean('status');
        $recurring->update($data);

        return redirect()->route('recurring-expenses.index')->with('success', 'Recurring expense updated successfully!');
    }

    // Delete recurring expense
    public function destroy(RecurringExpense $recurring)
    {
        $recurring->delete();
        return redirect()->route('recurring-expenses.index')->with('success', 'Recurring expense deleted successfully!');
    }
}
