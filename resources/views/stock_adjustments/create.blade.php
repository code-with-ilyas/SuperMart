@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-4">

    <!-- Header with Buttons -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">Add Stock Adjustment</h2>
                <p class="text-[9px] text-gray-500 tracking-wider uppercase font-semibold">Record stock adjustment</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stock_adjustments.index') }}"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-[11px] font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Cancel
            </a>
       <button type="submit" form="adjustmentForm" 
    class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-[11px] font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
    </svg>
    Save Adjustment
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
        <form id="adjustmentForm" action="{{ route('stock_adjustments.store') }}" method="POST" class="p-4">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                <!-- Product -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Product *</label>
                    <select name="product_id" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" {{ old('product_id') == $product->id ? 'selected' : '' }}>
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
                    <input type="number" step="0.01" min="0" name="actual_quantity" value="{{ old('actual_quantity') }}" 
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
                        <option value="Stock Take" {{ old('reason') == 'Stock Take' ? 'selected' : '' }}>📊 Stock Take</option>
                        <option value="Damage" {{ old('reason') == 'Damage' ? 'selected' : '' }}>⚠️ Damage</option>
                        <option value="Expired" {{ old('reason') == 'Expired' ? 'selected' : '' }}>📅 Expired</option>
                        <option value="Return" {{ old('reason') == 'Return' ? 'selected' : '' }}>🔄 Return</option>
                        <option value="Transfer" {{ old('reason') == 'Transfer' ? 'selected' : '' }}>📦 Transfer</option>
                        <option value="Theft" {{ old('reason') == 'Theft' ? 'selected' : '' }}>🔒 Theft</option>
                        <option value="Correction" {{ old('reason') == 'Correction' ? 'selected' : '' }}>✏️ Correction</option>
                        <option value="Other" {{ old('reason') == 'Other' ? 'selected' : '' }}>📝 Other</option>
                    </select>
                    @error('reason')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Date *</label>
                    <input type="date" name="date" value="{{ old('date', date('Y-m-d')) }}" 
                        class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                    @error('date')
                        <p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remarks (full width) -->
                <div class="md:col-span-2">
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Remarks</label>
                    <textarea name="remarks" rows="2" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" placeholder="Additional notes...">{{ old('remarks') }}</textarea>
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