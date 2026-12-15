@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-4">

    <!-- Header with Buttons -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-amber-50 rounded-xl p-2 border border-amber-100">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">Stock Adjustment #{{ $stockAdjustment->id }}</h2>
                <p class="text-[9px] text-gray-500 tracking-wider uppercase font-semibold">Adjustment ki tafseel</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stock_adjustments.index') }}"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-[11px] font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back
            </a>
            <a href="{{ route('stock_adjustments.edit', $stockAdjustment->id) }}"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-[11px] font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
                Edit Adjustment
            </a>
        </div>
    </div>

    <!-- Quantity summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
        <div class="bg-white shadow rounded-2xl border border-gray-200 p-4">
            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">System Quantity</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ number_format($stockAdjustment->system_quantity, 2) }}</p>
            <p class="text-[10px] text-gray-400 mt-0.5">Adjustment se pehle system mein itna stock tha</p>
        </div>
        <div class="bg-white shadow rounded-2xl border border-gray-200 p-4">
            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Actual Quantity</p>
            <p class="text-xl font-bold text-gray-900 mt-1">{{ number_format($stockAdjustment->actual_quantity, 2) }}</p>
            <p class="text-[10px] text-gray-400 mt-0.5">Ginti ke mutabiq asal stock</p>
        </div>
        <div class="bg-white shadow rounded-2xl border border-gray-200 p-4">
            <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Difference</p>
            <p class="text-xl font-bold mt-1 {{ $stockAdjustment->adjusted_quantity >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                {{ $stockAdjustment->adjusted_quantity >= 0 ? '+' : '' }}{{ number_format($stockAdjustment->adjusted_quantity, 2) }}
            </p>
            <p class="text-[10px] text-gray-400 mt-0.5">{{ $stockAdjustment->adjusted_quantity >= 0 ? 'Stock barhaya gaya' : 'Stock kam kiya gaya' }}</p>
        </div>
    </div>

    <!-- Details -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Product</p>
                <p class="text-sm font-semibold text-gray-900 mt-0.5">{{ $stockAdjustment->product->name ?? 'N/A' }}</p>
                @if($stockAdjustment->product?->sku)
                    <p class="text-[11px] text-gray-400">SKU: {{ $stockAdjustment->product->sku }}</p>
                @endif
            </div>
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Current Stock (ab)</p>
                <p class="text-sm font-semibold text-gray-900 mt-0.5">{{ number_format($stockAdjustment->product->stock->current_stock ?? 0, 2) }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Reason</p>
                <p class="mt-1">
                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700 border border-gray-200">{{ $stockAdjustment->reason }}</span>
                </p>
            </div>
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Date</p>
                <p class="text-sm text-gray-900 mt-0.5">{{ \Carbon\Carbon::parse($stockAdjustment->date)->format('d M Y') }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Adjusted By</p>
                <p class="text-sm text-gray-900 mt-0.5">{{ $stockAdjustment->user->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wider">Recorded At</p>
                <p class="text-sm text-gray-900 mt-0.5">{{ $stockAdjustment->created_at?->format('d M Y, h:i A') ?? '—' }}</p>
            </div>
        </div>
    </div>

</div>
@endsection
