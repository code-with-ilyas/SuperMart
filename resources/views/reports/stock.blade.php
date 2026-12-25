@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex items-center gap-3 mb-6">
        <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-bold text-gray-900 tracking-tight">Stock Report</h2>
            <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Overview of current inventory levels</p>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">S.No</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Product</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Quantity</th>
                        <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($stocks as $stock)
                    <tr class="hover:bg-emerald-50/40 transition duration-200">
                        <td class="px-6 py-3 text-sm text-gray-500">{{ $stocks->firstItem() + $loop->index }}</td>
                        <td class="px-6 py-3">
                            <span class="font-semibold text-gray-900 text-sm">{{ $stock->product->name ?? 'N/A' }}</span>
                        </td>
                        <td class="px-6 py-3 text-right font-bold text-gray-900 text-sm">
                            {{ number_format($stock->quantity, 2) }}
                        </td>
                        <td class="px-6 py-3 text-center">
                            @if($stock->quantity <= 5)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-red-50 text-red-700 border border-red-200 text-xs font-semibold">
                                    ⚠ Low Stock
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-semibold">
                                    ✅ OK
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                            </svg>
                            <p class="text-sm font-medium">No stock records found</p>
                            <p class="text-xs text-gray-400 mt-1">Add products to see them here</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if(method_exists($stocks, 'hasPages') && $stocks->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 bg-white flex justify-end">
            {{ $stocks->appends(request()->query())->links('pagination::tailwind') }}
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