@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex items-center gap-3 mb-6">
        <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900">Sales Report</h2>
            <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Filter and view sales by date range</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-lg border border-gray-200 mb-6 p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">From</label>
                <input type="date" name="from" value="{{ $from }}"
                    class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">To</label>
                <input type="date" name="to" value="{{ $to }}"
                    class="w-full border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
            </div>
            <button type="submit"
                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold shadow-md transition">
                🔍 Filter Report
            </button>
        </form>
    </div>

    <!-- Total Sales -->
    <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 shadow-sm p-5 mb-6 flex items-center justify-between">
        <div>
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Sales</p>
            <p class="text-3xl font-bold text-gray-900 mt-1">PKR {{ number_format($totalSales) }}</p>
        </div>
        <div class="bg-emerald-100 p-3 rounded-xl border border-emerald-200">
            <svg class="w-6 h-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 8c-1.11 0-2.08-.402-2.599-1M12 17v1m0-1v-1m0 0c1.657 0 3-.895 3-2s-1.343-2-3-2-3-.895-3-2 1.343-2 3-2"></path>
            </svg>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">S.No</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Order ID</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($orders as $order)
                    <tr class="hover:bg-emerald-50/40 transition">
                        <td class="px-6 py-3 text-sm text-gray-500">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="px-6 py-3 text-sm font-semibold text-emerald-700">#{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</td>
                        <td class="px-6 py-3 text-sm text-gray-700">{{ $order->created_at->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-sm text-right font-bold text-emerald-600">PKR {{ number_format($order->total_amount) }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                            <p class="text-sm font-medium">No sales found</p>
                            <p class="text-xs text-gray-400 mt-1">Try adjusting the date range above</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($orders->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 bg-white flex justify-end">
            {{ $orders->appends(request()->query())->links('pagination::tailwind') }}
        </div>
        @endif
    </div>

</div>

<!-- Pagination Styles -->
<style>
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
    .pagination li a:hover { background: #eff6ff; color: #2563eb; border-color: #93c5fd; }
    .pagination li.active span { background: #2563eb; color: #fff; border-color: #2563eb; font-weight: 700; }
    .pagination li.disabled span { opacity: 0.4; cursor: not-allowed; background: #fff; color: #93c5fd; border-color: #eff6ff; }
    .pagination svg { width: 14px; height: 14px; color: currentColor; }
</style>
@endsection