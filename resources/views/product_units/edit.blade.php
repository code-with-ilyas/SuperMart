@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200">

        <!-- Header with Update Button -->
        <div class="flex items-center justify-between pb-4 mb-6 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="bg-amber-50 rounded-xl p-2.5 border border-amber-100">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Product Unit</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update product unit</p>
                </div>
            </div>
            <button type="submit" form="unit-form"
                class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
                Update Unit
            </button>
        </div>

        <form id="unit-form" method="POST" action="{{ route('product-units.update', $product_unit->id) }}">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Name -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Unit Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $product_unit->name) }}" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Enter unit name">
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Short Name -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Short Name</label>
                    <input type="text" name="short" value="{{ old('short', $product_unit->short) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="e.g., KG, L, M">
                    @error('short')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Conversion Factor -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Conversion Factor</label>
                    <input type="number" name="conversion_factor" value="{{ old('conversion_factor', $product_unit->conversion_factor) }}" step="0.01" min="0"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                    @error('conversion_factor')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div class="flex items-center mt-6 md:mt-0">
                    <input type="hidden" name="status" value="0">
                    <label for="status" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input id="status"
                            type="checkbox"
                            name="status"
                            value="1"
                            {{ old('status', $product_unit->status) ? 'checked' : '' }}
                            class="hidden-checkbox" />
                        <span class="custom-checkbox">
                            <svg class="check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span class="text-gray-700 font-medium text-sm">Active</span>
                    </label>
                    @error('status')
                        <p class="text-red-500 text-xs mt-1 ml-2">{{ $message }}</p>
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

    /* ===== CUSTOM CHECKBOX ===== */
    .hidden-checkbox {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        pointer-events: none;
    }

    .custom-checkbox {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        min-width: 20px;
        border: 2px solid #d1d5db;
        border-radius: 6px;
        background: #ffffff;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .custom-checkbox .check-icon {
        width: 14px;
        height: 14px;
        color: #ffffff;
        opacity: 0;
        transition: opacity 0.15s ease;
    }

    label:hover .custom-checkbox {
        border-color: #60a5fa;
    }

    .hidden-checkbox:checked + .custom-checkbox {
        background: #2563eb;
        border-color: #2563eb;
    }

    .hidden-checkbox:checked + .custom-checkbox .check-icon {
        opacity: 1;
    }

    .hidden-checkbox:focus-visible + .custom-checkbox {
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.3);
    }
</style>
@endsection