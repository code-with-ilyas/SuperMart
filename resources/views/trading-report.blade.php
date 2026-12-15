@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <!-- ============================================================ -->
    <!-- HEADER -->
    <!-- ============================================================ -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Purchase & Sale Reports</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">
                    <i class="fas fa-calendar-alt mr-1"></i>
                    {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}
                </p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('trading-report.print', ['from_date' => $fromDate, 'to_date' => $toDate]) }}"
                target="_blank"
                class="group flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-xs font-medium border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zM7 7h10M7 3h10v4H7V3z"></path>
                </svg>
                Print
            </a>
            <a href="{{ route('trading-report.pdf', ['from_date' => $fromDate, 'to_date' => $toDate]) }}"
                class="group flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                PDF
            </a>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- FILTER BAR -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="p-4">
            <form method="GET" action="{{ route('trading-report') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-gray-700 text-xs font-semibold uppercase tracking-wider mb-1.5">
                        <i class="fas fa-calendar-day mr-1 text-emerald-500"></i> From Date
                    </label>
                    <input type="date" name="from_date"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm placeholder:text-gray-400"
                        value="{{ $fromDate }}">
                </div>
                <div>
                    <label class="block text-gray-700 text-xs font-semibold uppercase tracking-wider mb-1.5">
                        <i class="fas fa-calendar-day mr-1 text-emerald-500"></i> To Date
                    </label>
                    <input type="date" name="to_date"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm placeholder:text-gray-400"
                        value="{{ $toDate }}">
                </div>
                <div class="flex items-end">
                    <button type="submit"
                        class="w-full px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-xl transition-all duration-200 text-sm font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                        <i class="fas fa-sync-alt mr-2"></i> Generate Report
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- SUMMARY CARDS -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Total Sales -->
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl shadow-sm border border-emerald-100 p-4 hover:shadow-md hover:border-emerald-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Total Sales</span>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($totalSale, 2) }}</h3>
                    <small class="text-gray-500 font-medium">{{ number_format($totalSaleCount) }} transactions</small>
                </div>
                <div class="bg-emerald-100 p-3 rounded-xl border border-emerald-200 group-hover:bg-emerald-200 transition">
                    <i class="fas fa-arrow-up text-emerald-700 text-lg"></i>
                </div>
            </div>
        </div>

        <!-- Total Purchases -->
        <div class="bg-gradient-to-br from-white to-red-50/40 rounded-xl shadow-sm border border-red-100 p-4 hover:shadow-md hover:border-red-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-red-700 text-[10px] font-bold uppercase tracking-wider">Total Purchases</span>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($totalPurchase, 2) }}</h3>
                    <small class="text-gray-500 font-medium">{{ number_format($totalPurchaseCount) }} transactions</small>
                </div>
                <div class="bg-red-100 p-3 rounded-xl border border-red-200 group-hover:bg-red-200 transition">
                    <i class="fas fa-arrow-down text-red-700 text-lg"></i>
                </div>
            </div>
        </div>

        <!-- Net Profit -->
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl shadow-sm border border-emerald-100 p-4 hover:shadow-md hover:border-emerald-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Net Profit / Loss</span>
                    <h3 class="text-2xl font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-orange-700' }} mt-1">
                        Rs {{ number_format($netProfit, 2) }}
                    </h3>
                    <small class="{{ $netProfit >= 0 ? 'text-emerald-600' : 'text-red-600' }} font-semibold">
                        <i class="fas {{ $netProfit >= 0 ? 'fa-arrow-up' : 'fa-arrow-down' }} mr-1"></i>
                        {{ number_format($profitMargin, 2) }}% margin
                    </small>
                </div>
                <div class="{{ $netProfit >= 0 ? 'bg-emerald-100 border-emerald-200' : 'bg-orange-100 border-orange-200' }} p-3 rounded-xl border group-hover:opacity-80 transition">
                    <i class="fas {{ $netProfit >= 0 ? 'fa-chart-line text-emerald-700' : 'fa-exclamation-triangle text-orange-700' }} text-lg"></i>
                </div>
            </div>
        </div>

        <!-- Total Due -->
        <div class="bg-gradient-to-br from-white to-orange-50/40 rounded-xl shadow-sm border border-orange-100 p-4 hover:shadow-md hover:border-orange-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-orange-700 text-[10px] font-bold uppercase tracking-wider">Total Outstanding</span>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($overallDue, 2) }}</h3>
                    <small class="text-gray-500 font-medium">Pending payments</small>
                </div>
                <div class="bg-orange-100 p-3 rounded-xl border border-orange-200 group-hover:bg-orange-200 transition">
                    <i class="fas fa-clock text-orange-700 text-lg"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- PROFIT BREAKDOWN (asal profit — COGS-based) -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6 overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-50 to-white px-4 py-3 border-b border-emerald-100">
            <h5 class="text-emerald-700 font-bold text-sm mb-0">
                <i class="fas fa-calculator mr-2"></i>Profit Breakdown — asal profit (maal ki cost ke saath)
            </h5>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-center">
                <div class="bg-gray-50 rounded-xl p-3 border border-gray-100">
                    <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">Net Sales</p>
                    <p class="font-bold text-gray-900 mt-1">Rs {{ number_format($totalSale - $saleReturn, 2) }}</p>
                </div>
                <div class="bg-red-50 rounded-xl p-3 border border-red-100">
                    <p class="text-[10px] text-red-600 font-bold uppercase tracking-wider">COGS (FEFO cost)</p>
                    <p class="font-bold text-red-700 mt-1">Rs {{ number_format($cogs ?? 0, 2) }}</p>
                </div>
                <div class="bg-emerald-50 rounded-xl p-3 border border-emerald-100">
                    <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Gross Profit</p>
                    <p class="font-bold text-emerald-800 mt-1">Rs {{ number_format($grossProfit ?? 0, 2) }}</p>
                </div>
                <div class="bg-red-50 rounded-xl p-3 border border-red-100">
                    <p class="text-[10px] text-red-600 font-bold uppercase tracking-wider">Expenses</p>
                    <p class="font-bold text-red-700 mt-1">Rs {{ number_format($expensesTotal ?? 0, 2) }}</p>
                </div>
                <div class="bg-red-50 rounded-xl p-3 border border-red-100">
                    <p class="text-[10px] text-red-600 font-bold uppercase tracking-wider">Disposal Loss</p>
                    <p class="font-bold text-red-700 mt-1">Rs {{ number_format($disposalLosses ?? 0, 2) }}</p>
                </div>
                <div class="bg-emerald-100 rounded-xl p-3 border border-emerald-200">
                    <p class="text-[10px] text-emerald-800 font-bold uppercase tracking-wider">Net Profit</p>
                    <p class="font-bold {{ $netProfit >= 0 ? 'text-emerald-800' : 'text-orange-700' }} mt-1">Rs {{ number_format($netProfit, 2) }}</p>
                </div>
            </div>
            <p class="text-xs text-gray-500 mt-3 mb-0">Net Profit = Net Sales − Cost of Goods Sold (batches ki asal FEFO cost) − Expenses − Disposal Loss. Purchases sirf trading maloomat hain, profit se minus nahi hoti.</p>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- PURCHASE & SALES DETAILS -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <!-- Purchases -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-red-50 to-white px-4 py-3 border-b border-red-100">
                <h5 class="text-red-700 font-bold text-sm mb-0">
                    <i class="fas fa-shopping-cart mr-2"></i>Purchases
                </h5>
            </div>
            <div class="p-4 space-y-1">
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Total Purchase</span>
                    <span class="font-bold text-red-600">Rs {{ number_format($totalPurchase, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Purchase Including Tax</span>
                    <span class="font-bold text-red-600">Rs {{ number_format($purchaseIncludingTax, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Purchase Return</span>
                    <span class="font-bold text-orange-600">Rs {{ number_format($purchaseReturn, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2">
                    <span class="text-gray-600 text-sm font-medium">Purchase Due</span>
                    <span class="font-bold text-orange-600">Rs {{ number_format($purchaseDue, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Sales -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-50 to-white px-4 py-3 border-b border-emerald-100">
                <h5 class="text-emerald-700 font-bold text-sm mb-0">
                    <i class="fas fa-dollar-sign mr-2"></i>Sales
                </h5>
            </div>
            <div class="p-4 space-y-1">
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Total Sale</span>
                    <span class="font-bold text-emerald-600">Rs {{ number_format($totalSale, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Sale Including Tax</span>
                    <span class="font-bold text-emerald-600">Rs {{ number_format($saleIncludingTax, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2 border-b border-gray-100">
                    <span class="text-gray-600 text-sm font-medium">Sale Return</span>
                    <span class="font-bold text-orange-600">Rs {{ number_format($saleReturn, 2) }}</span>
                </div>
                <div class="flex justify-between items-center py-2">
                    <span class="text-gray-600 text-sm font-medium">Sale Due</span>
                    <span class="font-bold text-orange-600">Rs {{ number_format($saleDue, 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- CHARTS SECTION -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100">
                <h6 class="font-bold text-gray-900 text-sm mb-0">
                    <i class="fas fa-chart-bar text-emerald-600 mr-2"></i>12-Month Performance Trend
                </h6>
            </div>
            <div class="p-4">
                <div style="height: 280px;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-4 py-3 border-b border-gray-100">
                <h6 class="font-bold text-gray-900 text-sm mb-0">
                    <i class="fas fa-trophy text-orange-600 mr-2"></i>Top Performers
                </h6>
            </div>
            <div class="p-4">
                @if(isset($topSuppliers) && $topSuppliers->count() > 0)
                <div class="mb-4">
                    <small class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">🏆 Top Suppliers</small>
                    @foreach($topSuppliers as $index => $supplier)
                    <div class="flex justify-between items-center mt-2">
                        <div class="flex items-center gap-2">
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold">{{ $index + 1 }}</span>
                            <span class="text-sm text-gray-700 font-medium">{{ $supplier->name ?? 'N/A' }}</span>
                        </div>
                        <span class="text-sm font-bold text-red-600">Rs {{ number_format($supplier->total, 2) }}</span>
                    </div>
                    @endforeach
                </div>
                @endif

                @if(isset($topCustomers) && $topCustomers->count() > 0)
                <div>
                    <small class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">🏅 Top Customers</small>
                    @foreach($topCustomers as $index => $customer)
                    <div class="flex justify-between items-center mt-2">
                        <div class="flex items-center gap-2">
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold">{{ $index + 1 }}</span>
                            <span class="text-sm text-gray-700 font-medium">{{ $customer->name ?? 'Walk-In' }}</span>
                        </div>
                        <span class="text-sm font-bold text-emerald-600">Rs {{ number_format($customer->total, 2) }}</span>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- RECENT TRANSACTIONS -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-red-50 to-white px-4 py-3 border-b border-red-100 flex justify-between items-center">
                <h6 class="text-red-700 font-bold text-sm mb-0">
                    <i class="fas fa-truck mr-2"></i>Recent Purchases
                </h6>
                <span class="bg-red-100 text-red-700 px-2 py-0.5 rounded-full text-xs font-bold border border-red-200">{{ $recentPurchases->count() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-gray-600 font-bold text-[10px] uppercase tracking-wider">Supplier</th>
                            <th class="px-4 py-2 text-right text-gray-600 font-bold text-[10px] uppercase tracking-wider">Amount</th>
                            <th class="px-4 py-2 text-left text-gray-600 font-bold text-[10px] uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentPurchases as $purchase)
                        <tr class="hover:bg-emerald-50/40 transition">
                            <td class="px-4 py-2 font-semibold text-gray-900">{{ $purchase->supplier_name ?? 'N/A' }}</td>
                            <td class="px-4 py-2 text-right text-red-600 font-bold">Rs {{ number_format($purchase->total_amount, 2) }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ \Carbon\Carbon::parse($purchase->created_at)->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-2xl block mb-2 text-gray-300"></i>
                                No purchases found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-50 to-white px-4 py-3 border-b border-emerald-100 flex justify-between items-center">
                <h6 class="text-emerald-700 font-bold text-sm mb-0">
                    <i class="fas fa-shopping-bag mr-2"></i>Recent Sales
                </h6>
                <span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-xs font-bold border border-emerald-200">{{ $recentSales->count() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-gray-600 font-bold text-[10px] uppercase tracking-wider">Customer</th>
                            <th class="px-4 py-2 text-right text-gray-600 font-bold text-[10px] uppercase tracking-wider">Amount</th>
                            <th class="px-4 py-2 text-left text-gray-600 font-bold text-[10px] uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($recentSales as $sale)
                        <tr class="hover:bg-emerald-50/40 transition">
                            <td class="px-4 py-2 font-semibold text-gray-900">{{ $sale->customer_name ?? 'Walk-In' }}</td>
                            <td class="px-4 py-2 text-right text-emerald-600 font-bold">Rs {{ number_format($sale->total_amount, 2) }}</td>
                            <td class="px-4 py-2 text-gray-600">{{ \Carbon\Carbon::parse($sale->created_at)->format('d M Y') }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-2xl block mb-2 text-gray-300"></i>
                                No sales found
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- FOOTER -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="p-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-center text-gray-500 text-xs">
                <div>
                    <i class="fas fa-mobile-alt text-emerald-600 mr-1"></i>
                    {{ \App\Models\SiteSetting::brandContext()['footer_title'] }} v2.0
                </div>
                <div>
                    <i class="fas fa-calendar-alt text-emerald-600 mr-1"></i>
                    {{ now()->format('d M Y, H:i') }}
                </div>
                <div>
                    <i class="fas fa-cloud-sun text-emerald-600 mr-1"></i>
                    15°C Clear
                </div>
                <div>
                    <i class="fas fa-file-alt text-emerald-600 mr-1"></i>
                    Generated: {{ now()->format('m/d/Y H:i') }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- CHARTS JAVASCRIPT -->
<!-- ============================================================ -->
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('trendChart').getContext('2d');
        const data = @json($monthlyTrend);

        // Chart colors for light theme
        const colors = {
            sales: {
                bg: 'rgba(16, 185, 129, 0.75)',
                border: 'rgba(16, 185, 129, 1)'
            },
            purchases: {
                bg: 'rgba(239, 68, 68, 0.75)',
                border: 'rgba(239, 68, 68, 1)'
            },
            profit: {
                bg: 'rgba(16, 185, 129, 0.15)',
                border: 'rgba(16, 185, 129, 1)'
            }
        };

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.map(d => d.month),
                datasets: [{
                        label: 'Sales',
                        data: data.map(d => d.sales),
                        backgroundColor: colors.sales.bg,
                        borderColor: colors.sales.border,
                        borderWidth: 0,
                        borderRadius: 6,
                        barPercentage: 0.6
                    },
                    {
                        label: 'Purchases',
                        data: data.map(d => d.purchases),
                        backgroundColor: colors.purchases.bg,
                        borderColor: colors.purchases.border,
                        borderWidth: 0,
                        borderRadius: 6,
                        barPercentage: 0.6
                    },
                    {
                        label: 'Profit',
                        data: data.map(d => d.profit),
                        backgroundColor: colors.profit.bg,
                        borderColor: colors.profit.border,
                        borderWidth: 3,
                        type: 'line',
                        fill: true,
                        tension: 0.4,
                        pointRadius: 5,
                        pointBackgroundColor: colors.profit.border,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            color: '#4b5563',
                            font: {
                                size: 12,
                                weight: '600'
                            }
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
                                    context.parsed.y.toLocaleString(undefined, {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.06)'
                        },
                        ticks: {
                            color: '#4b5563',
                            callback: function(value) {
                                return 'Rs ' + value.toLocaleString();
                            },
                            font: {
                                size: 11
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#4b5563',
                            font: {
                                size: 11,
                                weight: '500'
                            }
                        }
                    }
                }
            }
        });
    });
</script>
@endsection