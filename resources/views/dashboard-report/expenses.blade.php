@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-6 py-6">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            💸 Expense Report
        </h2>
    </div>

    <!-- Filter Card -->
    <div class="bg-white shadow rounded-xl p-4 mb-6">
        <form class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="text-sm text-gray-600">From</label>
                <input type="date" name="from" class="border p-2 rounded w-full">
            </div>

            <div>
                <label class="text-sm text-gray-600">To</label>
                <input type="date" name="to" class="border p-2 rounded w-full">
            </div>

            <button class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2 rounded flex items-center gap-2">
                🔍 Filter
            </button>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white shadow rounded-xl overflow-x-auto">
        <table class="w-full border-collapse">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th class="p-3 text-left">📅 Date</th>
                    <th class="p-3 text-left">📂 Category</th>
                    <th class="p-3 text-right">💰 Amount</th>
                    <th class="p-3 text-left">👤 Added By</th>
                </tr>
            </thead>

            <tbody>
                @forelse($expenses as $expense)
                <tr class="border-t hover:bg-gray-50 transition">
                    <td class="p-3">
                        {{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}
                    </td>

                    <td class="p-3 font-medium text-emerald-600">
                        {{ $expense->category->name ?? 'N/A' }}
                    </td>

                    <td class="p-3 text-right font-bold text-red-600">
                        PKR {{ number_format($expense->amount) }}
                    </td>

                    <td class="p-3">
                        {{ $expense->user->name ?? 'System' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="p-6 text-center text-gray-500">
                        ❌ No expenses found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Total -->
    <div class="mt-6 text-right">
        <span class="text-lg font-semibold text-gray-700">Total Expense:</span>
        <span class="text-2xl font-bold text-red-700">
            PKR {{ number_format($total) }}
        </span>
    </div>

</div>
@endsection
