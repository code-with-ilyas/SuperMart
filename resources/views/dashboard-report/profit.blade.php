@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-6 py-10">

    <!-- Card -->
    <div class="bg-white shadow-2xl rounded-2xl p-6">

        <!-- Header -->
        <div class="mb-6 text-center">
            <h2 class="text-2xl font-bold text-gray-800 flex items-center justify-center gap-2">
                📊 Profit Report
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                View profit summary by selected date range
            </p>
        </div>

        <!-- Filter -->
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">
                    From Date
                </label>
                <input
                    type="date"
                    name="from"
                    value="{{ request('from') }}"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-600 mb-1">
                    To Date
                </label>
                <input
                    type="date"
                    name="to"
                    value="{{ request('to') }}"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <button
                    type="submit"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium py-2 rounded-lg transition flex items-center justify-center gap-2">
                    🔍 Filter Report
                </button>
            </div>

        </form>

        <!-- Stats -->
        <div class="space-y-4">

            <!-- Sales -->
            <div class="flex justify-between items-center bg-gray-50 p-4 rounded-xl">
                <span class="text-gray-600 flex items-center gap-2">
                    🧾 Total Sales
                </span>
                <span class="text-lg font-semibold text-gray-800">
                    PKR {{ number_format($sales, 2) }}
                </span>
            </div>

            <!-- Sale Returns -->
            <div class="flex justify-between items-center bg-orange-50 p-4 rounded-xl">
                <span class="text-orange-600 flex items-center gap-2">
                    ↩️ Less: Sale Returns
                </span>
                <span class="text-lg font-semibold text-orange-700">
                    PKR {{ number_format($saleReturns ?? 0, 2) }}
                </span>
            </div>

            <!-- Net Sales -->
            <div class="flex justify-between items-center bg-gray-100 p-4 rounded-xl">
                <span class="text-gray-700 font-semibold flex items-center gap-2">
                    💰 Net Sales
                </span>
                <span class="text-lg font-bold text-gray-900">
                    PKR {{ number_format($netSales ?? $sales, 2) }}
                </span>
            </div>

            <!-- Cost of Goods Sold -->
            <div class="flex justify-between items-center bg-red-50 p-4 rounded-xl">
                <span class="text-red-600 flex items-center gap-2">
                    📦 Cost of Goods Sold (maal ki cost)
                </span>
                <span class="text-lg font-semibold text-red-700">
                    PKR {{ number_format($cogs ?? 0, 2) }}
                </span>
            </div>

            <!-- Gross Profit -->
            <div class="flex justify-between items-center bg-emerald-50 p-4 rounded-xl">
                <span class="text-emerald-700 font-semibold flex items-center gap-2">
                    📈 Gross Profit
                </span>
                <span class="text-lg font-bold text-emerald-800">
                    PKR {{ number_format($grossProfit ?? 0, 2) }}
                </span>
            </div>

            <!-- Expenses -->
            <div class="flex justify-between items-center bg-red-50 p-4 rounded-xl">
                <span class="text-red-600 flex items-center gap-2">
                    💸 Total Expenses
                </span>
                <span class="text-lg font-semibold text-red-700">
                    PKR {{ number_format($expenses, 2) }}
                </span>
            </div>

            <!-- Disposal Loss -->
            <div class="flex justify-between items-center bg-red-50 p-4 rounded-xl">
                <span class="text-red-600 flex items-center gap-2">
                    🗑️ Disposal Loss (expired/kharab maal)
                </span>
                <span class="text-lg font-semibold text-red-700">
                    PKR {{ number_format($disposalLosses ?? 0, 2) }}
                </span>
            </div>

            <!-- Divider -->
            <div class="border-t my-2"></div>

            <!-- Profit -->
            <div class="flex justify-between items-center bg-green-50 p-5 rounded-xl">
                <span class="text-green-700 text-lg font-semibold flex items-center gap-2">
                    ✅ Net Profit
                </span>
                <span class="text-2xl font-bold text-green-800">
                    PKR {{ number_format($profit, 2) }}
                </span>
            </div>

            <p class="text-center text-sm text-gray-500">
                Profit Margin: {{ number_format($profitMargin ?? 0, 2) }}% — asal profit: sales − maal ki cost (FEFO) − expenses − disposal loss
            </p>

        </div>

    </div>

</div>
@endsection
