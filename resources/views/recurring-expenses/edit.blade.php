@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6">
    <div class="bg-white shadow-lg rounded-2xl border border-gray-200">

        <!-- Header with Update Button -->
        <div class="flex items-center justify-between px-6 pt-6 pb-4 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="bg-amber-50 rounded-xl p-2.5 border border-amber-100">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Recurring Expense</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update recurring expense</p>
                </div>
            </div>
            <button type="submit" form="recurring-edit-form"
                class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
                Update Recurring Expense
            </button>
        </div>

        <!-- Form -->
        <form id="recurring-edit-form" action="{{ route('recurring-expenses.update', $recurring->id) }}" method="POST" class="p-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <!-- Category -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Category <span class="text-red-500">*</span></label>
                    <select name="expense_category_id" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <option value="">-- Select Category --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ $recurring->expense_category_id==$cat->id?'selected':'' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('expense_category_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Amount -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Amount (PKR) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $recurring->amount) }}" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                    @error('amount')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Frequency -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Frequency <span class="text-red-500">*</span></label>
                    <select name="frequency" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <option value="daily" {{ $recurring->frequency=='daily'?'selected':'' }}>Daily</option>
                        <option value="weekly" {{ $recurring->frequency=='weekly'?'selected':'' }}>Weekly</option>
                        <option value="monthly" {{ $recurring->frequency=='monthly'?'selected':'' }}>Monthly</option>
                        <option value="yearly" {{ $recurring->frequency=='yearly'?'selected':'' }}>Yearly</option>
                    </select>
                    @error('frequency')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Start Date -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Start Date <span class="text-red-500">*</span></label>
                    <input type="date" name="start_date" value="{{ old('start_date', optional($recurring->start_date)->format('Y-m-d')) }}" required
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                    @error('start_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">End Date</label>
                    <input type="date" name="end_date" value="{{ old('end_date', optional($recurring->end_date)->format('Y-m-d')) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                    @error('end_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Vendor Name -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Vendor Name</label>
                    <input type="text" name="vendor_name" value="{{ old('vendor_name', $recurring->vendor_name) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Payment Method</label>
                    <input type="text" name="payment_method" value="{{ old('payment_method', $recurring->payment_method) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Cash, Bank, Card">
                </div>

                <!-- Reference No -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Reference No</label>
                    <input type="text" name="reference_no" value="{{ old('reference_no', $recurring->reference_no) }}"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                </div>

                <!-- Description (full width) -->
                <div class="md:col-span-2">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Description</label>
                    <textarea name="description" rows="3"
                        class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                        placeholder="Optional notes...">{{ old('description', $recurring->description) }}</textarea>
                </div>

                <!-- Status -->
                <div class="flex items-center mt-2 md:mt-0">
                    <input type="hidden" name="status" value="0">
                    <label for="status" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input id="status"
                            type="checkbox"
                            name="status"
                            value="1"
                            {{ old('status', $recurring->status) ? 'checked' : '' }}
                            class="hidden-checkbox" />
                        <span class="custom-checkbox">
                            <svg class="check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 13l4 4L19 7" />
                            </svg>
                        </span>
                        <span class="text-gray-700 font-medium text-sm">Active</span>
                    </label>
                </div>

            </div>
        </form>
    </div>
</div>

<style>
    select option { background: #ffffff; color: #111827; }
    select option:hover { background: #eff6ff; }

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