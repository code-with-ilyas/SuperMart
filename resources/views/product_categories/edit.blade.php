@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6">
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
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Category</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update product category</p>
                </div>
            </div>
            <button type="submit" form="category-form"
                class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
                Update Category
            </button>
        </div>

        <form id="category-form" method="POST" action="{{ route('product-categories.update', $product_category->id) }}">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Name -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $product_category->name) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Enter category name" required>
                    @error('name')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Code -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Code</label>
                    <input type="text" name="code" value="{{ old('code', $product_category->code) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Enter category code">
                    @error('code')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Parent Category -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Parent Category</label>
                    <select name="parent_id"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <option value="">-- None --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('parent_id', $product_category->parent_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('parent_id')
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
                            {{ old('status', $product_category->status) ? 'checked' : '' }}
                            class="hidden-checkbox" />
                        <span class="custom-checkbox" id="status-box">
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

                <!-- Description (full width) -->
                <div class="md:col-span-2">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Description</label>
                    <textarea name="description" rows="4"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Enter category description">{{ old('description', $product_category->description) }}</textarea>
                    @error('description')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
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

    /* Hover */
    label:hover .custom-checkbox {
        border-color: #34d399;
    }

    /* Checked state */
    .hidden-checkbox:checked + .custom-checkbox {
        background: #10b981;
        border-color: #10b981;
    }

    .hidden-checkbox:checked + .custom-checkbox .check-icon {
        opacity: 1;
    }

    /* Focus ring (keyboard nav) */
    .hidden-checkbox:focus-visible + .custom-checkbox {
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.3);
    }
</style>
@endsection