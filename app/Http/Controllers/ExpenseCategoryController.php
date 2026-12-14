<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use Illuminate\Http\Request;

class ExpenseCategoryController extends Controller
{
    public function index()
    {
        $categories = ExpenseCategory::latest()->get();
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
            'code' => 'nullable|string|max:50|unique:expense_categories,code',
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
            'code' => 'nullable|string|max:50|unique:expense_categories,code,' . $expenseCategory->id,
            'status' => 'required|boolean',
        ]);

        $expenseCategory->update($request->only('name', 'code', 'status'));

        return redirect()->route('expense-categories.index')->with('success', 'Category updated');
    }

    public function destroy(ExpenseCategory $expenseCategory)
    {
        $expenseCategory->delete();

        return redirect()->route('expense-categories.index')->with('success', 'Category deleted');
    }
}
