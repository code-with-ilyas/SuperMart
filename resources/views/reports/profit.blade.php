@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-6">

    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Profit &amp; Loss Report</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Real-time profit analysis and order tracking</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()"
                class="flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-xs font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zM7 7h10M7 3h10v4H7V3z"></path>
                </svg>
                Print Report
            </button>
            <button onclick="exportReport()"
                class="flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 mb-6">
        <form method="GET" action="{{ route('reports.profit') }}" id="filterForm" class="p-4">

            <!-- Range Selector Row -->
            <div class="flex flex-wrap items-center gap-2 mb-4 pb-4 border-b border-gray-100">
                <span class="text-xs font-bold text-gray-600 uppercase tracking-wider mr-1">Range:</span>

                {{-- Month --}}
                <a href="{{ route('reports.profit', ['range' => 'month', 'month' => $month ?? now()->month, 'year' => $year ?? now()->year]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition
                          {{ ($range ?? 'month') === 'month'
                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-md'
                                : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    📅 Month
                </a>

                {{-- Year --}}
                <a href="{{ route('reports.profit', ['range' => 'year', 'year' => $year ?? now()->year]) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition
                          {{ ($range ?? '') === 'year'
                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-md'
                                : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    📆 Year
                </a>

                {{-- Lifetime --}}
                <a href="{{ route('reports.profit', ['range' => 'lifetime']) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition
                          {{ ($range ?? '') === 'lifetime'
                                ? 'bg-emerald-600 text-white border-emerald-600 shadow-md'
                                : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                    ♾️ Lifetime
                </a>

                @if(($range ?? '') === 'lifetime')
                <span class="ml-auto px-3 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-xs font-bold">
                    Showing all-time data
                </span>
                @endif
            </div>

            <input type="hidden" name="range" value="{{ $range ?? 'month' }}">

            <!-- Filters Row -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">

                {{-- Month Dropdown --}}
                <div class="{{ in_array(($range ?? 'month'), ['year', 'lifetime']) ? 'opacity-50 pointer-events-none' : '' }}">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">📅 Month</label>
                    <select name="month" onchange="document.getElementById('filterForm').submit()"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ ($month ?? now()->month) == $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->format('F') }}
                        </option>
                        @endfor
                    </select>
                </div>

                {{-- Year Dropdown --}}
                <div class="{{ ($range ?? '') === 'lifetime' ? 'opacity-50 pointer-events-none' : '' }}">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">📆 Year</label>
                    <select name="year" onchange="document.getElementById('filterForm').submit()"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ ($year ?? now()->year) == $y ? 'selected' : '' }}>
                            {{ $y }}
                        </option>
                        @endfor
                    </select>
                </div>

                {{-- Live Search --}}
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">🔍 Live Search</label>
                    <input type="text" id="liveSearch"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Order #, customer, amount..."
                        value="{{ $search }}">
                </div>

                {{-- Order Value --}}
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">💰 Order Value</label>
                    <select id="statusFilter"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <option value="">All Orders</option>
                        <option value="high" {{ $status == 'high' ? 'selected' : '' }}>High (&gt; Rs 5,000)</option>
                        <option value="medium" {{ $status == 'medium' ? 'selected' : '' }}>Medium (Rs 1,000 - 5,000)</option>
                        <option value="low" {{ $status == 'low' ? 'selected' : '' }}>Low (&lt; Rs 1,000)</option>
                    </select>
                </div>

                {{-- Reset --}}
                <div>
                    <button type="button" onclick="resetFilters()"
                        class="w-full flex items-center justify-center gap-1.5 px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 rounded-xl transition-all duration-200 text-xs font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                        <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        Reset Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

        <!-- Total Revenue -->
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Revenue</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($totalSales, 0) }}</p>
                </div>
                <div class="bg-emerald-100 p-2.5 rounded-xl border border-emerald-200">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Total Expenses -->
        <div class="bg-gradient-to-br from-white to-red-50/40 rounded-2xl border border-red-100 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-red-700 font-bold uppercase tracking-wider">Total Expenses</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($totalExpenses, 0) }}</p>
                </div>
                <div class="bg-red-100 p-2.5 rounded-xl border border-red-200">
                    <svg class="w-5 h-5 text-red-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Net Profit -->
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Net Profit</p>
                    <p class="text-2xl font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-orange-600' }} mt-1">
                        Rs {{ number_format($netProfit, 0) }}
                    </p>
                </div>
                <div class="{{ $netProfit >= 0 ? 'bg-emerald-100 border-emerald-200' : 'bg-orange-100 border-orange-200' }} p-2.5 rounded-xl border">
                    <svg class="w-5 h-5 {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-orange-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        @if($netProfit >= 0)
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        @else
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6"></path>
                        @endif
                    </svg>
                </div>
            </div>
            <p class="text-xs {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }} font-semibold mt-2">
                Profit Margin: {{ number_format($profitMargin, 2) }}%
            </p>
        </div>

        <!-- Total Orders -->
        <div class="bg-gradient-to-br from-white to-cyan-50/40 rounded-2xl border border-cyan-100 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-cyan-700 font-bold uppercase tracking-wider">Total Orders</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalOrders) }}</p>
                </div>
                <div class="bg-cyan-100 p-2.5 rounded-xl border border-cyan-200">
                    <svg class="w-5 h-5 text-cyan-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6M17 13l1.5 6M9 21h6"></path>
                    </svg>
                </div>
            </div>
            <p class="text-xs text-gray-500 font-semibold mt-2">
                Avg Order: Rs {{ number_format($averageOrderValue, 0) }}
            </p>
        </div>
    </div>

    <!-- Profit Breakdown (asal profit — COGS-based) -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 mb-6">
        <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center gap-2">
            <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-gray-900">🧮 Profit Breakdown — asal profit (maal ki cost ke saath)</h3>
        </div>
        <div class="p-5">
            <div class="space-y-2 text-sm">
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Total Sales</span>
                    <span class="font-semibold text-gray-900">Rs {{ number_format($totalSales, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Less: Sale Returns</span>
                    <span class="font-semibold text-orange-700">Rs {{ number_format($saleReturnsTotal ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-800 font-semibold">Net Sales</span>
                    <span class="font-bold text-gray-900">Rs {{ number_format($netSales ?? $totalSales, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Less: Cost of Goods Sold (FEFO maal ki cost)</span>
                    <span class="font-semibold text-red-700">Rs {{ number_format($cogs ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-emerald-700 font-semibold">Gross Profit</span>
                    <span class="font-bold text-emerald-800">Rs {{ number_format($grossProfit ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Less: Expenses</span>
                    <span class="font-semibold text-red-700">Rs {{ number_format($totalExpenses, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-1.5 border-b border-gray-100">
                    <span class="text-gray-600">Less: Disposal Loss (expired/kharab maal)</span>
                    <span class="font-semibold text-red-700">Rs {{ number_format($disposalLosses ?? 0, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 bg-emerald-50 rounded-xl px-3 border border-emerald-100">
                    <span class="text-emerald-800 font-bold">Net Profit</span>
                    <span class="text-lg font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-orange-600' }}">Rs {{ number_format($netProfit, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <!-- Chart -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg border border-gray-200">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center gap-2">
                <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">📊 Monthly Performance</h3>
            </div>
            <div class="p-5">
                <div style="height: 300px;">
                    <canvas id="profitChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Customers -->
        <div class="bg-white rounded-2xl shadow-lg border border-gray-200">
            <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center gap-2">
                <div class="bg-amber-50 rounded-xl p-2 border border-amber-100">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path>
                    </svg>
                </div>
                <h3 class="text-sm font-bold text-gray-900">🏆 Top Customers</h3>
            </div>
            <div class="p-5">
                @forelse($topCustomers as $customer)
                <div class="flex justify-between items-center py-2.5 border-b border-gray-100 last:border-b-0">
                    <div>
                        <p class="font-semibold text-gray-900 text-sm">{{ $customer->name }}</p>
                        <p class="text-xs text-gray-500">{{ $customer->phone ?? 'No phone' }}</p>
                    </div>
                    <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-xs font-bold">
                        Rs {{ number_format($customer->total_spent, 0) }}
                    </span>
                </div>
                @empty
                <p class="text-gray-400 text-center py-4 text-sm">No customer data available</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Expense Breakdown -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 mb-6">
        <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center gap-2">
            <div class="bg-rose-50 rounded-xl p-2 border border-rose-100">
                <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <h3 class="text-sm font-bold text-gray-900">🧾 Expense Breakdown</h3>
        </div>
        <div class="p-5">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @forelse($expenseBreakdown as $expense)
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs text-gray-600 font-medium">{{ $expense->category->name ?? 'Uncategorized' }}</span>
                        <span class="text-xs font-bold text-gray-900">Rs {{ number_format($expense->total, 0) }}</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-1.5">
                        <div class="bg-rose-500 h-1.5 rounded-full transition-all duration-500"
                             style="width: {{ $totalExpenses > 0 ? ($expense->total / $totalExpenses) * 100 : 0 }}%">
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-span-full text-center text-gray-400 py-4 text-sm">No expense data available</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Orders Table with Live Search -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200">
        <div class="px-5 pt-5 pb-3 border-b border-gray-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900">🕐 Recent Orders</h3>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold" id="orderCount">
                        Total: {{ $orders->total() }} orders
                    </p>
                </div>
            </div>
            <span class="px-2.5 py-1 bg-cyan-50 text-cyan-700 border border-cyan-200 rounded-full text-xs font-bold">
                Live Search Active
            </span>
        </div>
        <div class="p-5">
            <div id="ordersTableContainer">
                @include('reports.partials.orders_table', ['orders' => $orders])
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>

<script>
    // ============================================
    // CHART
    // ============================================
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('profitChart').getContext('2d');
        const monthlyData = @json($monthlyData);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthlyData.map(d => d.month_short),
                datasets: [
                    {
                        label: 'Revenue',
                        data: monthlyData.map(d => d.sales),
                        backgroundColor: 'rgba(16, 185, 129, 0.75)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 0,
                        borderRadius: 6
                    },
                    {
                        label: 'COGS (maal ki cost)',
                        data: monthlyData.map(d => d.cogs ?? 0),
                        backgroundColor: 'rgba(245, 158, 11, 0.75)',
                        borderColor: 'rgba(245, 158, 11, 1)',
                        borderWidth: 0,
                        borderRadius: 6
                    },
                    {
                        label: 'Expenses',
                        data: monthlyData.map(d => d.expenses),
                        backgroundColor: 'rgba(239, 68, 68, 0.75)',
                        borderColor: 'rgba(239, 68, 68, 1)',
                        borderWidth: 0,
                        borderRadius: 6
                    },
                    {
                        label: 'Profit',
                        data: monthlyData.map(d => d.profit),
                        backgroundColor: 'rgba(16, 185, 129, 0.15)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 3,
                        borderRadius: 6,
                        type: 'line',
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(16, 185, 129, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            color: '#4b5563',
                            font: { size: 12, weight: '600' }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(17, 24, 39, 0.95)',
                        titleColor: '#ffffff',
                        bodyColor: '#e5e7eb',
                        borderColor: '#059669',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': Rs ' +
                                    context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0, 0, 0, 0.06)' },
                        ticks: {
                            color: '#4b5563',
                            callback: function(value) {
                                return 'Rs ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#4b5563' }
                    }
                }
            }
        });
    });

    // ============================================
    // LIVE SEARCH
    // ============================================
    let searchTimeout;

    document.getElementById('liveSearch').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const search = this.value;
        const month = document.querySelector('[name="month"]').value;
        const year = document.querySelector('[name="year"]').value;
        const range = document.querySelector('[name="range"]').value;
        const status = document.getElementById('statusFilter').value;

        searchTimeout = setTimeout(() => {
            performSearch(search, month, year, range, status);
        }, 300);
    });

    document.getElementById('statusFilter').addEventListener('change', function() {
        const search = document.getElementById('liveSearch').value;
        const month = document.querySelector('[name="month"]').value;
        const year = document.querySelector('[name="year"]').value;
        const range = document.querySelector('[name="range"]').value;
        const status = this.value;
        performSearch(search, month, year, range, status);
    });

    function performSearch(search, month, year, range, status) {
        const container = document.getElementById('ordersTableContainer');

        container.innerHTML = `
            <div class="text-center py-6">
                <div class="inline-block w-8 h-8 border-4 border-emerald-200 border-t-emerald-600 rounded-full animate-spin"></div>
                <p class="text-gray-500 text-sm mt-3">Searching orders...</p>
            </div>
        `;

        const params = new URLSearchParams({ search, month, year, range, status });

        fetch(`{{ route('reports.profit.search') }}?${params.toString()}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            container.innerHTML = data.html;
            const count = container.querySelector('.order-count');
            if (count) {
                document.getElementById('orderCount').textContent = count.textContent;
            }
        })
        .catch(error => {
            console.error('Search error:', error);
            container.innerHTML = `
                <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    Error performing search. Please try again.
                </div>
            `;
        });
    }

    function resetFilters() {
        window.location.href = '{{ route("reports.profit") }}';
    }

    function exportReport() {
        alert('Export functionality coming soon!');
    }

    // ============================================
    // PRINT OPTIMIZATION
    // ============================================
    window.onbeforeprint = function() {
        document.querySelectorAll('.card').forEach(card => {
            card.style.border = '1px solid #ddd';
        });
    };

    window.onafterprint = function() {
        document.querySelectorAll('.card').forEach(card => {
            card.style.border = 'none';
        });
    };
</script>

<style>
    /* Print Styles */
    @media print {
        .btn, .form-control, .form-select, #liveSearch, #statusFilter, button {
            display: none !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
            page-break-inside: avoid;
        }
        .container-fluid {
            padding: 0 !important;
        }
    }

    /* Pagination Styles */
    .pagination { display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; padding: 0; margin: 0; }
    .pagination li { list-style: none; margin: 0; }
    .pagination li a,
    .pagination li span {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 38px; height: 38px; padding: 0 13px;
        font-size: 12.5px; font-weight: 600; border-radius: 10px;
        background: #fff; color: #1e293b; text-decoration: none;
        transition: all 0.2s ease; border: 1px solid #dbeafe;
    }
    .pagination li a:hover { background: #eff6ff; color: #059669; border-color: #93c5fd; }
    .pagination li.active span { background: #059669; color: #fff; border-color: #059669; font-weight: 700; }
    .pagination li.disabled span { opacity: 0.4; cursor: not-allowed; background: #fff; color: #93c5fd; border-color: #eff6ff; }
    .pagination svg { width: 14px; height: 14px; color: currentColor; }
</style>
@endsection