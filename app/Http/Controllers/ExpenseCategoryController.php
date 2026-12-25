<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\RecurringExpense;
use Illuminate\Http\Request;

class ExpenseCategoryController extends Controller
{
    public function index(Request $request)
    {
        $categories = ExpenseCategory::when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->search.'%')
                ->orWhere('code', 'like', '%'.$request->search.'%')))
            ->latest()->paginate(100)->withQueryString();
        return view('expense-categories.index', compact('categories'));
    }

    public function create()
    {
        return view('expense-categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('expense_categories', 'code')->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'status' => 'required|boolean',
        ]);

        ExpenseCategory::create($request->only('name', 'code', 'status'));

        return redirect()->route('expense-categories.index')->with('success', 'Category created');
    }

    public function edit(ExpenseCategory $expenseCategory)
    {
        return view('expense-categories.edit', compact('expenseCategory'));
    }

    public function update(Request $request, ExpenseCategory $expenseCategory)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('expense_categories', 'code')->ignore($expenseCategory->id)->where(fn ($q) => $q->where('tenant_id', auth()->user()?->tenant_id))],
            'status' => 'required|boolean',
        ]);

        $expenseCategory->update($request->only('name', 'code', 'status'));

        return redirect()->route('expense-categories.index')->with('success', 'Category updated');
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $hasHistory = Expense::where('expense_category_id', $expenseCategory->id)->exists()
            || RecurringExpense::where('expense_category_id', $expenseCategory->id)->exists();

        if ($hasHistory) {
            return redirect()->route('expense-categories.index')
                ->with('error', 'This category has expenses and cannot be deleted.');
        }

        $expenseCategory->delete();

        return redirect()->route('expense-categories.index')->with('success', 'Category deleted');
    }
}
