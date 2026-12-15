@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6 space-y-6">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Expense Report</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Summary by category and payment method</p>
            </div>
        </div>
    </div>

    <!-- Total Expense Card -->
    <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 shadow-sm p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Expense</p>
                <p class="text-3xl font-bold text-gray-900 mt-1">PKR {{ number_format($totalExpense, 2) }}</p>
            </div>
            <div class="bg-emerald-100 p-3 rounded-xl border border-emerald-200">
                <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 8c-1.11 0-2.08-.402-2.599-1M12 17v1m0-1v-1m0 0c1.657 0 3-.895 3-2s-1.343-2-3-2-3-.895-3-2 1.343-2 3-2"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Category-wise Expense Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="flex items-center gap-3 px-6 pt-5 pb-4 border-b border-gray-100">
            <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Category-wise Expense</h3>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Breakdown by expense category</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[400px] divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($categoryReport as $row)
                        <tr class="hover:bg-emerald-50/40 transition duration-200">
                            <td class="px-6 py-3 text-sm text-gray-900 font-medium">{{ $row->category->name ?? 'N/A' }}</td>
                            <td class="px-6 py-3 text-sm text-right font-semibold text-rose-600">PKR {{ number_format($row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-10 text-center text-gray-500">
                                <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="text-sm font-medium">No data found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Method-wise Expense Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="flex items-center gap-3 px-6 pt-5 pb-4 border-b border-gray-100">
            <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 tracking-tight">Payment Method-wise</h3>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Breakdown by payment method</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[400px] divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($paymentReport as $row)
                        <tr class="hover:bg-emerald-50/40 transition duration-200">
                            <td class="px-6 py-3 text-sm text-gray-900 font-medium">{{ $row->payment_method ?? 'Unknown' }}</td>
                            <td class="px-6 py-3 text-sm text-right font-semibold text-rose-600">PKR {{ number_format($row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-10 text-center text-gray-500">
                                <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                </svg>
                                <p class="text-sm font-medium">No data found</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection