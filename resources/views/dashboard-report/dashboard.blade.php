@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <!-- ============================================================ -->
    <!-- DASHBOARD HEADER - CORPORATE NAVY WELCOME BANNER             -->
    <!-- ============================================================ -->
    <div class="rounded-4 p-4 mb-4 text-white shadow-sm"
         style="background: linear-gradient(135deg, #0A2540 0%, #123A62 100%);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center"
                     style="width: 52px; height: 52px; background: rgba(0,166,81,0.22); border: 1px solid rgba(0,166,81,0.45); color: #4ade80;">
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
                <div>
                    <h1 class="fw-bold mb-1 text-white" style="font-size: 24px;">
                        Welcome back, {{ Auth::user()->name ?? 'Admin' }}
                    </h1>
                    <p class="mb-0" style="font-size: 13px; color: rgba(255,255,255,0.8);">
                        Real-time business overview for <strong>{{ \Carbon\Carbon::now()->format('F Y') }}</strong> • {{ \Carbon\Carbon::now()->format('l, d M Y • h:i A') }}
                    </p>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge rounded-pill px-3 py-2" style="background: rgba(0,166,81,0.22); border: 1px solid rgba(0,166,81,0.45); color: #6ee7b7;">
                    ● Live Data
                </span>
                <a href="{{ route('pos.index') }}" class="btn btn-sm fw-bold text-white px-3 py-2"
                   style="background: #00A651; border-radius: 10px;">
                    <i class="fas fa-cash-register me-1"></i> Open POS
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- STATS CARDS - MODERN WHITE THEME WITH LIGHT COLOR ACCENTS -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6 mb-8">

        <!-- Current Month Sales Card -->
        <div class="group bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl shadow-sm p-6 border border-emerald-100 hover:shadow-lg hover:border-emerald-300 hover:-translate-y-1 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Monthly Sales</h4>
                <div class="bg-emerald-100 rounded-full p-2 group-hover:bg-emerald-200 transition-colors border border-emerald-200">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">RS {{ number_format($currentMonthSales ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2 font-medium">{{ Carbon\Carbon::now()->format('F Y') }}</p>
        </div>

        <!-- Current Month Purchases Card -->
        <div class="group bg-gradient-to-br from-white to-cyan-50/40 rounded-2xl shadow-sm p-6 border border-cyan-100 hover:shadow-lg hover:border-cyan-300 hover:-translate-y-1 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-cyan-700 uppercase tracking-wider">Monthly Purchases</h4>
                <div class="bg-cyan-100 rounded-full p-2 group-hover:bg-cyan-200 transition-colors border border-cyan-200">
                    <svg class="w-5 h-5 text-cyan-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">RS {{ number_format($currentMonthPurchases ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2 font-medium">{{ Carbon\Carbon::now()->format('F Y') }}</p>
        </div>

        <!-- Current Month Expenses Card -->
        <div class="group bg-gradient-to-br from-white to-rose-50/40 rounded-2xl shadow-sm p-6 border border-rose-100 hover:shadow-lg hover:border-rose-300 hover:-translate-y-1 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-rose-700 uppercase tracking-wider">Monthly Expenses</h4>
                <div class="bg-rose-100 rounded-full p-2 group-hover:bg-rose-200 transition-colors border border-rose-200">
                    <svg class="w-5 h-5 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">RS {{ number_format($currentMonthExpenses ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2 font-medium">{{ Carbon\Carbon::now()->format('F Y') }}</p>
        </div>

        <!-- Monthly Profit Card -->
        <div class="group bg-gradient-to-br from-white to-blue-50/40 rounded-2xl shadow-sm p-6 border border-blue-100 hover:shadow-lg hover:border-blue-300 hover:-translate-y-1 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-blue-700 uppercase tracking-wider">Monthly Profit</h4>
                <div class="bg-blue-100 rounded-full p-2 group-hover:bg-blue-200 transition-colors border border-blue-200">
                    <svg class="w-5 h-5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">RS {{ number_format($monthlyProfit ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2 font-medium">Sales - (Purchases + Expenses)</p>
        </div>

        <!-- Sales Returns Card -->
        <div class="group bg-gradient-to-br from-white to-orange-50/40 rounded-2xl shadow-sm p-6 border border-orange-100 hover:shadow-lg hover:border-orange-300 hover:-translate-y-1 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-xs font-bold text-orange-700 uppercase tracking-wider">Sales Returns</h4>
                <div class="bg-orange-100 rounded-full p-2 group-hover:bg-orange-200 transition-colors border border-orange-200">
                    <svg class="w-5 h-5 text-orange-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900" id="totalReturnsDisplay">RS {{ number_format($totalReturns ?? 0, 2) }}</p>
            <p class="text-xs text-gray-500 mt-2 font-medium"><span id="returnCountDisplay">{{ $totalReturnCount ?? 0 }}</span> Returns Processed</p>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- STOCK ALERTS - MODERN WHITE THEME -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-2xl shadow-sm mb-8 overflow-hidden border border-gray-200">
        <div class="bg-gradient-to-r from-blue-50 to-white px-6 py-4 border-b border-blue-100">
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center space-x-3">
                    <div class="bg-blue-100 rounded-full p-2 border border-blue-200">
                        <svg class="w-6 h-6 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">⚠️ Products Stock Alert</h3>
                </div>
                <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold border border-blue-200">Total: {{ $stockAlertsPaginated->total() ?? 0 }} Products</span>
            </div>
        </div>
        <div class="p-6">
            @if(isset($stockAlertsPaginated) && $stockAlertsPaginated->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50">
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider rounded-tl-lg">S.No</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Product Name</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Location</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Current Stock</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Min Level</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider rounded-tr-lg">Stock %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($stockAlertsPaginated as $index => $alert)
                        <tr class="hover:bg-blue-50/40 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $stockAlertsPaginated->firstItem() + $index }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $alert['product_name'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $alert['location'] ?? 'Main Store' }}</td>
                            <td class="px-4 py-3 text-sm font-bold {{ ($alert['current_stock'] ?? 0) <= 0 ? 'text-red-600' : (($alert['current_stock'] ?? 0) <= 5 ? 'text-amber-600' : 'text-emerald-600') }}">{{ $alert['current_stock'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $alert['min_level'] ?? 10 }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full 
                                    {{ ($alert['status'] ?? '') == 'Out of Stock' ? 'bg-red-50 text-red-700 border border-red-200' : 
                                       (($alert['status'] ?? '') == 'Critical' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 
                                       'bg-blue-50 text-blue-700 border border-blue-200') }}">
                                    {{ $alert['status'] ?? 'Low' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2 min-w-[60px]">
                                        @php $percentage = (($alert['current_stock'] ?? 0) / max(($alert['min_level'] ?? 1), 1)) * 100; $percentage = min($percentage, 100); @endphp
                                        <div class="h-2 rounded-full {{ ($alert['current_stock'] ?? 0) <= 0 ? 'bg-red-500' : (($alert['current_stock'] ?? 0) <= 5 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-600 font-mono font-semibold">{{ round($percentage) }}%</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6 px-4 py-4 bg-white border-t border-gray-100 rounded-b-2xl">
                {{ $stockAlertsPaginated->links('pagination::tailwind') }}
            </div>

            @else
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-emerald-500/60 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-emerald-600 font-bold text-lg">All products have sufficient stock!</p>
                <p class="text-gray-500 text-sm">No stock alerts at this time.</p>
            </div>
            @endif
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- EXPIRY ALERTS - MODERN WHITE THEME -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-2xl shadow-sm mb-8 overflow-hidden border border-gray-200">
        <div class="bg-gradient-to-r from-amber-50 to-white px-6 py-4 border-b border-amber-100">
            <div class="flex items-center justify-between flex-wrap gap-3">
                <div class="flex items-center space-x-3">
                    <div class="bg-amber-100 rounded-full p-2 border border-amber-200">
                        <svg class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900">📅 Stock Expiry Alert</h3>
                </div>
                <span class="bg-amber-100 text-amber-700 px-3 py-1 rounded-full text-xs font-bold border border-amber-200">Total: {{ $expiryAlertsPaginated->total() ?? 0 }} Products</span>
            </div>
        </div>
        <div class="p-6">
            @if(isset($expiryAlertsPaginated) && $expiryAlertsPaginated->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead>
                        <tr class="border-b border-gray-200 bg-gray-50">
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider rounded-tl-lg">S.No</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Product</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Location</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Current Stock</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Expiry</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Days Left</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider rounded-tr-lg">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($expiryAlertsPaginated as $index => $alert)
                        <tr class="hover:bg-amber-50/40 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $expiryAlertsPaginated->firstItem() + $index }}</td>
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $alert['product_name'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $alert['location'] ?? 'Main Store' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $alert['current_stock'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-sm {{ ($alert['days_left'] ?? 0) <= 7 ? 'text-red-600 font-bold' : (($alert['days_left'] ?? 0) <= 15 ? 'text-amber-600 font-semibold' : 'text-gray-600') }}">{{ isset($alert['expiry_date']) ? \Carbon\Carbon::parse($alert['expiry_date'])->format('d M Y') : 'N/A' }}</td>
                            <td class="px-4 py-3 text-sm {{ ($alert['days_left'] ?? 0) <= 7 ? 'text-red-600 font-bold' : (($alert['days_left'] ?? 0) <= 15 ? 'text-amber-600 font-semibold' : 'text-blue-600') }}">{{ $alert['days_left'] ?? 0 }} days</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 text-xs font-semibold rounded-full 
                                    {{ ($alert['status'] ?? '') == 'Urgent' ? 'bg-red-50 text-red-700 border border-red-200' : 
                                       (($alert['status'] ?? '') == 'Warning' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 
                                       'bg-blue-50 text-blue-700 border border-blue-200') }}">
                                    {{ $alert['status'] ?? 'Notice' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2 min-w-[60px]">
                                        @php $expiryPercentage = max(0, min(100, (30 - ($alert['days_left'] ?? 0)) / 30 * 100)); @endphp
                                        <div class="h-2 rounded-full {{ ($alert['days_left'] ?? 0) <= 7 ? 'bg-red-500' : (($alert['days_left'] ?? 0) <= 15 ? 'bg-amber-500' : 'bg-blue-500') }}" style="width: {{ $expiryPercentage }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-600 font-mono font-semibold">{{ round($expiryPercentage) }}%</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-6 px-4 py-4 bg-white border-t border-gray-100 rounded-b-2xl flex justify-center">
                {{ $expiryAlertsPaginated->links('pagination::tailwind') }}
            </div>
            @else
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-emerald-500/60 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-emerald-600 font-bold text-lg">No products expiring soon!</p>
                <p class="text-gray-500 text-sm">All products have valid expiry dates.</p>
            </div>
            @endif
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- SALES GROWTH - MODERN WHITE THEME -->
    <!-- ============================================================ -->
    <div class="bg-gradient-to-r from-blue-50/60 via-white to-blue-50/60 rounded-2xl shadow-sm p-6 mb-8 border border-blue-100">
        <div class="flex items-center justify-between flex-wrap gap-4">
            <div class="flex items-center space-x-4">
                <div class="bg-amber-100 rounded-full p-2.5 border border-amber-200 shadow-sm">
                    <svg class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                </div>
                <div>
                    <p class="text-sm text-gray-500 font-medium">Sales Growth (Current vs Previous Month)</p>
                    <p class="text-3xl font-bold text-gray-900">
                        {{ number_format($salesGrowth ?? 0, 1) }}%
                        @if(($salesGrowth ?? 0) >= 0)
                        <span class="text-emerald-600 text-sm font-semibold">↑ Growth</span>
                        @else
                        <span class="text-red-600 text-sm font-semibold">↓ Decline</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-500">Current Month: <span class="text-gray-900 font-semibold">PKR {{ number_format($currentMonthSales ?? 0, 2) }}</span></p>
                <p class="text-sm text-gray-500">Previous Month: <span class="text-gray-900 font-semibold">PKR {{ number_format($previousMonthSales ?? 0, 2) }}</span></p>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- CHARTS - MODERN WHITE THEME -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">

        <!-- Daily Sales Chart -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200 hover:shadow-md hover:border-blue-200 transition-all duration-300">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3 border border-blue-200">
                        <svg class="w-5 h-5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    Daily Sales Trend
                </h3>
                <span class="text-xs text-blue-700 bg-blue-50 px-3 py-1 rounded-full font-semibold border border-blue-100">Last 30 Days</span>
            </div>
            <div class="relative h-72">
                <canvas id="dailySalesChart"></canvas>
            </div>
        </div>

        <!-- Weekly Sales Chart -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200 hover:shadow-md hover:border-emerald-200 transition-all duration-300">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <div class="w-10 h-10 bg-emerald-100 rounded-lg flex items-center justify-center mr-3 border border-emerald-200">
                        <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                        </svg>
                    </div>
                    Weekly Performance
                </h3>
                <span class="text-xs text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full font-semibold border border-emerald-100">Last 12 Weeks</span>
            </div>
            <div class="relative h-72">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>

        <!-- Monthly Sales Chart -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200 hover:shadow-md hover:border-purple-200 transition-all duration-300">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3 border border-purple-200">
                        <svg class="w-5 h-5 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                    Monthly Overview
                </h3>
                <span class="text-xs text-purple-700 bg-purple-50 px-3 py-1 rounded-full font-semibold border border-purple-100">Last 12 Months</span>
            </div>
            <div class="relative h-72">
                <canvas id="monthlySalesChart"></canvas>
            </div>
        </div>

        <!-- Yearly Sales Chart -->
        <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200 hover:shadow-md hover:border-orange-200 transition-all duration-300">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-base font-bold text-gray-900 flex items-center">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3 border border-orange-200">
                        <svg class="w-5 h-5 text-orange-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                    Yearly Analytics
                </h3>
                <span class="text-xs text-orange-700 bg-orange-50 px-3 py-1 rounded-full font-semibold border border-orange-100">Last 5 Years</span>
            </div>
            <div class="relative h-72">
                <canvas id="yearlySalesChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- QUICK ACTION BUTTONS - MODERN WHITE THEME WITH LIGHT COLORS -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-2xl shadow-sm p-6 border border-gray-200">
        <div class="flex flex-wrap gap-4 justify-center">
            <a href="{{ route('expense.report') }}"
                class="group px-6 py-3.5 bg-gradient-to-br from-blue-50 to-blue-100/70 text-gray-900 rounded-xl font-semibold hover:from-blue-100 hover:to-blue-200/70 transition-all duration-200 shadow-sm hover:shadow-md flex items-center gap-2.5 transform hover:scale-105 border border-blue-200">
                <div class="bg-white rounded-lg p-1.5 shadow-sm border border-blue-100">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <span>Expense Report</span>
            </a>
            <a href="{{ route('profit.report') }}"
                class="group px-6 py-3.5 bg-gradient-to-br from-emerald-50 to-emerald-100/70 text-gray-900 rounded-xl font-semibold hover:from-emerald-100 hover:to-emerald-200/70 transition-all duration-200 shadow-sm hover:shadow-md flex items-center gap-2.5 transform hover:scale-105 border border-emerald-200">
                <div class="bg-white rounded-lg p-1.5 shadow-sm border border-emerald-100">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                </div>
                <span>Profit Report</span>
            </a>
            <a href="{{ route('low_stock.index') }}"
                class="group px-6 py-3.5 bg-gradient-to-br from-amber-50 to-amber-100/70 text-gray-900 rounded-xl font-semibold hover:from-amber-100 hover:to-amber-200/70 transition-all duration-200 shadow-sm hover:shadow-md flex items-center gap-2.5 transform hover:scale-105 border border-amber-200">
                <div class="bg-white rounded-lg p-1.5 shadow-sm border border-amber-100">
                    <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
                <span>Stock Alerts</span>
            </a>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- CHART.JS -->
<!-- ============================================================ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // ✅ Fetch Return Statistics for Dashboard
        fetch('/sale-returns/stats')
            .then(response => response.json())
            .then(data => {
                document.getElementById('totalReturnsDisplay').textContent = 'RS ' + data.total_return_amount.toLocaleString('en-PK', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
                document.getElementById('returnCountDisplay').textContent = data.total_return_count;
            })
            .catch(error => console.error('Error fetching return stats:', error));

        // Charts Data
        const dailyLabels = @json(array_column($dailySales, 'label'));
        const dailyData = @json(array_column($dailySales, 'sales'));
        const weeklyLabels = @json(array_column($weeklySales, 'label'));
        const weeklyData = @json(array_column($weeklySales, 'sales'));
        const weeklyRanges = @json(array_column($weeklySales, 'week_range'));
        const monthlyLabels = @json(array_column($monthlySales, 'label'));
        const monthlyData = @json(array_column($monthlySales, 'sales'));
        const yearlyLabels = @json(array_column($yearlySales, 'label'));
        const yearlyData = @json(array_column($yearlySales, 'sales'));

        // Shared chart defaults for light theme
        const gridColor = 'rgba(0, 0, 0, 0.06)';
        const tickColor = '#4b5563';
        const tooltipStyle = {
            backgroundColor: 'rgba(17, 24, 39, 0.95)',
            titleColor: '#ffffff',
            bodyColor: '#e5e7eb',
            borderWidth: 1,
            padding: 10,
            cornerRadius: 8
        };

        // Daily Sales Chart
        new Chart(document.getElementById('dailySalesChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: dailyLabels,
                datasets: [{
                    label: 'Sales (PKR)',
                    data: dailyData,
                    backgroundColor: 'rgba(37, 99, 235, 0.75)',
                    borderColor: 'rgba(37, 99, 235, 1)',
                    borderWidth: 0,
                    borderRadius: 6,
                    hoverBackgroundColor: 'rgba(37, 99, 235, 1)',
                    barPercentage: 0.7,
                    categoryPercentage: 0.9
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...tooltipStyle,
                        borderColor: '#2563eb',
                        callbacks: {
                            label: context => '💰 PKR ' + context.raw.toLocaleString('en-PK', {
                                minimumFractionDigits: 2
                            })
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor
                        },
                        ticks: {
                            color: tickColor,
                            callback: value => 'PKR ' + value.toLocaleString()
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: tickColor,
                            maxRotation: 45,
                            minRotation: 45
                        }
                    }
                }
            }
        });

        // Weekly Sales Chart
        new Chart(document.getElementById('weeklySalesChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: weeklyLabels,
                datasets: [{
                    label: 'Sales (PKR)',
                    data: weeklyData,
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    borderColor: 'rgba(16, 185, 129, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: 'rgba(16, 185, 129, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        ...tooltipStyle,
                        borderColor: '#10b981',
                        callbacks: {
                            label: context => {
                                let weekRange = weeklyRanges[context.dataIndex];
                                return ['💰 PKR ' + context.raw.toLocaleString('en-PK', {
                                    minimumFractionDigits: 2
                                }), '📅 ' + weekRange];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor
                        },
                        ticks: {
                            color: tickColor,
                            callback: value => 'PKR ' + value.toLocaleString()
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: tickColor
                        }
                    }
                }
            }
        });

        // Monthly Sales Chart
        new Chart(document.getElementById('monthlySalesChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Sales (PKR)',
                    data: monthlyData,
                    backgroundColor: 'rgba(168, 85, 247, 0.75)',
                    borderColor: 'rgba(168, 85, 247, 1)',
                    borderWidth: 0,
                    borderRadius: 6,
                    hoverBackgroundColor: 'rgba(168, 85, 247, 1)',
                    barPercentage: 0.7,
                    categoryPercentage: 0.9
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        ...tooltipStyle,
                        borderColor: '#a855f7',
                        callbacks: {
                            label: context => '💰 PKR ' + context.raw.toLocaleString('en-PK', {
                                minimumFractionDigits: 2
                            })
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor
                        },
                        ticks: {
                            color: tickColor,
                            callback: value => 'PKR ' + value.toLocaleString()
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: tickColor
                        }
                    }
                }
            }
        });

        // Yearly Sales Chart
        new Chart(document.getElementById('yearlySalesChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: yearlyLabels,
                datasets: [{
                    label: 'Sales (PKR)',
                    data: yearlyData,
                    backgroundColor: 'rgba(249, 115, 22, 0.12)',
                    borderColor: 'rgba(249, 115, 22, 1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.3,
                    pointBackgroundColor: 'rgba(249, 115, 22, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 6,
                    pointHoverRadius: 9
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        ...tooltipStyle,
                        borderColor: '#f97316',
                        callbacks: {
                            label: context => '💰 PKR ' + context.raw.toLocaleString('en-PK', {
                                minimumFractionDigits: 2
                            })
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: gridColor
                        },
                        ticks: {
                            color: tickColor,
                            callback: value => 'PKR ' + value.toLocaleString()
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: tickColor
                        }
                    }
                }
            }
        });
    });
</script>

<style>
    canvas {
        max-height: 100%;
        width: 100%;
    }

    /* ============================================================ */
    /* PAGINATION - PURE WHITE BG · NO GRAY · BLUE ACTIVE           */
    /* ============================================================ */
    .pagination {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: center;
        margin: 0;
        padding: 0;
        background: #ffffff;
    }

    .pagination li {
        list-style: none;
        background: #ffffff;
    }

    .pagination li a,
    .pagination li span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 13px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        /* dark slate — reads as black, not gray */
        text-decoration: none;
        transition: all 0.2s ease;
        border: 1px solid #dbeafe;
        /* soft blue border instead of gray */
        min-width: 38px;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.05);
    }

    /* ✅ ACTIVE PAGE - SOLID BLUE NUMBER */
    .pagination li.active span {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35);
    }

    /* ✅ HOVER - LIGHT BLUE */
    .pagination li a:hover {
        background: #eff6ff;
        color: #2563eb;
        border-color: #93c5fd;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.15);
    }

    /* ✅ DISABLED - faded blue, never gray */
    .pagination li.disabled span {
        opacity: 0.4;
        cursor: not-allowed;
        background: #ffffff;
        color: #93c5fd;
        border-color: #eff6ff;
        box-shadow: none;
    }

    /* Pagination SVG icons inherit link color */
    .pagination svg {
        width: 14px;
        height: 14px;
        color: currentColor;
    }

    /* Ensure nav wrapper and "Showing X to Y" text stay pure white */
    nav[role="navigation"] {
        background: #ffffff;
    }

    nav[role="navigation"]>div:first-child p,
    nav[role="navigation"]>div:first-child span {
        background: #ffffff;
        color: #1e293b;
    }
</style>
@endsection