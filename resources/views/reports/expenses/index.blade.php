@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6">
    <div class="bg-white shadow-lg rounded-2xl border border-gray-200">

        <!-- Header with Save Button top-right -->
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Expense Reports</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Generate report by date range</p>
                </div>
            </div>

            <!-- Button moved to top-right -->
            <button type="submit" form="reportForm"
                class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Generate Report
            </button>
        </div>

        <!-- Form -->
        <form id="reportForm" method="POST" action="{{ route('reports.expenses.generate') }}" class="p-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- From Date -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">From Date <span class="text-red-500">*</span></label>
                    <input type="date" name="from_date" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                </div>

                <!-- To Date -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">To Date <span class="text-red-500">*</span></label>
                    <input type="date" name="to_date" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                </div>

            </div>
        </form>
    </div>
</div>
@endsection