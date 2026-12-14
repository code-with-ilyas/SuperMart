<?php

namespace App\Http\Controllers;

use App\Models\RecurringExpense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class RecurringExpenseController extends Controller
{
    // List all recurring expenses
    public function index()
    {
        $recurringExpenses = RecurringExpense::with('category')->orderBy('start_date', 'desc')->get();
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
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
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

        RecurringExpense::create($request->all());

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
        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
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

        $recurring->update($request->all());

        return redirect()->route('recurring-expenses.index')->with('success', 'Recurring expense updated successfully!');
    }

    // Delete recurring expense
    public function destroy(RecurringExpense $recurring)
    {
        $recurring->delete();
        return redirect()->route('recurring-expenses.index')->with('success', 'Recurring expense deleted successfully!');
    }
}
