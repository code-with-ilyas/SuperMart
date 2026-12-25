@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-red-50 rounded-xl p-2.5 border border-red-100">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Low Stock Alerts</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Products below minimum stock level</p>
            </div>
        </div>

        @if(!$lowStocks->isEmpty())
        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-700 border border-red-200 rounded-full text-xs font-bold">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ $lowStocks->total() }} {{ Str::plural('item', $lowStocks->total()) }} need restocking
        </span>
        @endif
    </div>

    {{-- Empty State --}}
    @if($lowStocks->isEmpty())
        <div class="bg-white rounded-2xl shadow-lg border border-gray-200 p-10 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-emerald-50 border border-emerald-100 mb-4">
                <svg class="w-8 h-8 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 mb-1">All products have sufficient stock</h3>
            <p class="text-sm text-gray-500">No products are currently below their minimum stock level.</p>
        </div>
    @else

        {{-- Table --}}
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">#</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Product</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">SKU</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-red-600 uppercase tracking-wider">Current Qty</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Minimum Stock</th>
                            <th class="px-6 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @foreach($lowStocks as $product)
                            @php
                                $current = $product->stock->current_stock ?? 0;
                                $min = $product->min_stock ?? 0;
                                $severity = $current <= 0 ? 'out' : ($current <= ($min / 2) ? 'critical' : 'low');
                            @endphp
                            <tr class="hover:bg-red-50/40 transition duration-200">
                                <td class="px-6 py-3 text-sm text-gray-500">{{ $lowStocks->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-3">
                                    <span class="font-semibold text-gray-900">{{ $product->name }}</span>
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-500 font-mono">{{ $product->sku ?? 'N/A' }}</td>
                                <td class="px-6 py-3 text-right font-bold text-red-600">{{ number_format($current, 2) }}</td>
                                <td class="px-6 py-3 text-right text-gray-700 font-medium">{{ number_format($min, 2) }}</td>
                                <td class="px-6 py-3 text-center">
                                    @if($severity === 'out')
                                        <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full bg-red-50 text-red-700 border border-red-200">
                                            Out of Stock
                                        </span>
                                    @elseif($severity === 'critical')
                                        <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full bg-orange-50 text-orange-700 border border-orange-200">
                                            Critical
                                        </span>
                                    @else
                                        <span class="inline-flex px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            Low Stock
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>


    <div class="mt-4">{{ $lowStocks->links('pagination::tailwind') }}</div>
        {{-- Footer note --}}
        <p class="text-xs text-gray-400 text-center mt-4">
            Showing {{ $lowStocks->firstItem() ?? 0 }}–{{ $lowStocks->lastItem() ?? 0 }} of {{ $lowStocks->total() }} {{ Str::plural('product', $lowStocks->count()) }} below minimum stock level.
        </p>
    @endif
</div>
@endsection