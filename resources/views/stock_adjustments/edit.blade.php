@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-4">

    <!-- Header with Buttons -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-amber-50 rounded-xl p-2 border border-amber-100">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">Edit Stock Adjustment</h2>
                <p class="text-[9px] text-gray-500 tracking-wider uppercase font-semibold">Update stock adjustment</p>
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
            <button type="submit" form="adjustmentForm" 
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-[11px] font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Update Adjustment
            </button>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
    <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-xs">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center gap-2 text-xs">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
        Please fix the errors below
    </div>
    @endif

    <!-- Form -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <form id="adjustmentForm" action="{{ route('stock_adjustments.update', $stockAdjustment->id) }}" method="POST" class="p-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                <!-- Product -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Product *</label>
                    <select name="product_id" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ $product->id == $stockAdjustment->product_id ? 'selected' : '' }}>
                                {{ $product->name }} (Current: {{ $product->stock->quantity ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Actual Quantity -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Actual Quantity *</label>
                    <input type="number" step="0.01" min="0" name="actual_quantity" value="{{ $stockAdjustment->actual_quantity }}" 
                        class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" 
                        placeholder="Enter actual quantity" required>
                    @error('actual_quantity')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Reason -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Reason *</label>
                    <select name="reason" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                        <option value="">Select Reason</option>
                        <option value="Stock Take" {{ $stockAdjustment->reason == 'Stock Take' ? 'selected' : '' }}>📊 Stock Take</option>
                        <option value="Damage" {{ $stockAdjustment->reason == 'Damage' ? 'selected' : '' }}>⚠️ Damage</option>
                        <option value="Expired" {{ $stockAdjustment->reason == 'Expired' ? 'selected' : '' }}>📅 Expired</option>
                        <option value="Return" {{ $stockAdjustment->reason == 'Return' ? 'selected' : '' }}>🔄 Return</option>
                        <option value="Transfer" {{ $stockAdjustment->reason == 'Transfer' ? 'selected' : '' }}>📦 Transfer</option>
                        <option value="Theft" {{ $stockAdjustment->reason == 'Theft' ? 'selected' : '' }}>🔒 Theft</option>
                        <option value="Correction" {{ $stockAdjustment->reason == 'Correction' ? 'selected' : '' }}>✏️ Correction</option>
                        <option value="Other" {{ $stockAdjustment->reason == 'Other' ? 'selected' : '' }}>📝 Other</option>
                    </select>
                    @error('reason')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Date *</label>
                    <input type="date" name="date" value="{{ $stockAdjustment->date }}" 
                        class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                    @error('date')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remarks (full width) -->
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Remarks</label>
                    <textarea name="remarks" rows="2" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" placeholder="Additional notes...">{{ $stockAdjustment->remarks }}</textarea>
                    @error('remarks')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </form>
    </div>
</div>

<style>
    select option {
        background: #ffffff;
        color: #111827;
    }
    
    select option:hover {
        background: #eff6ff;
    }

    input[type="date"]::-webkit-calendar-picker-indicator {
        cursor: pointer;
    }
</style>
@endsection