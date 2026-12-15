@extends('layouts.app')

@section('content')
<div class="container-fluid px-4 py-4">

    <!-- ============================================================ -->
    <!-- HEADER -->
    <!-- ============================================================ -->
    <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-rose-50 rounded-xl p-2.5 border border-rose-100">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Sale Returns List</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Manage product returns and refunds</p>
            </div>
        </div>
        <a href="{{ route('sale-returns.create') }}"
            class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-rose-600 to-rose-500 hover:from-rose-500 hover:to-rose-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-rose-500/30 border border-rose-400/20 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            New Return
        </a>
    </div>

    <!-- ============================================================ -->
    <!-- STATISTICS -->
    <!-- ============================================================ -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-gradient-to-br from-white to-rose-50/40 rounded-xl shadow-sm border border-rose-100 p-4 hover:shadow-md hover:border-rose-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-rose-700 text-[10px] font-bold uppercase tracking-wider">Total Returns</span>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ $totalReturns ?? 0 }}</h3>
                </div>
                <div class="bg-rose-100 p-3 rounded-xl border border-rose-200 group-hover:bg-rose-200 transition">
                    <svg class="w-5 h-5 text-rose-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl shadow-sm border border-emerald-100 p-4 hover:shadow-md hover:border-emerald-300 transition-all duration-200 group">
            <div class="flex justify-between items-start">
                <div>
                    <span class="text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Total Refunds</span>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">Rs {{ number_format($totalRefund ?? 0, 2) }}</h3>
                </div>
                <div class="bg-emerald-100 p-3 rounded-xl border border-emerald-200 group-hover:bg-emerald-200 transition">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- FILTERS - CUSTOM DATE & MONTH WISE -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="p-4">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
                <!-- Custom Date Range -->
                <div>
                    <input type="date" name="from_date"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm placeholder:text-gray-400"
                        value="{{ request('from_date') }}" placeholder="From Date">
                </div>
                <div>
                    <input type="date" name="to_date"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm placeholder:text-gray-400"
                        value="{{ request('to_date') }}" placeholder="To Date">
                </div>

                <!-- Month Wise Filter -->
                <div>
                    <select name="month"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm">
                        <option value="">Select Month</option>
                        @foreach($months as $key => $month)
                            <option value="{{ $key }}" {{ request('month') == $key ? 'selected' : '' }}>
                                {{ $month }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select name="year"
                        class="w-full px-4 py-2.5 border border-gray-200 rounded-xl bg-white text-gray-900 focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm">
                        <option value="">Select Year</option>
                        @foreach($years as $year)
                            <option value="{{ $year }}" {{ request('year') == $year ? 'selected' : '' }}>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter & Reset Buttons -->
                <div class="flex gap-2">
                    <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-gradient-to-r from-rose-600 to-rose-500 hover:from-rose-500 hover:to-rose-400 text-white rounded-xl transition-all duration-200 text-sm font-semibold shadow-md hover:shadow-rose-500/30 border border-rose-400/20 hover:scale-105">
                        Filter
                    </button>
                    <a href="{{ route('sale-returns.index') }}"
                        class="flex-1 px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 rounded-xl transition-all duration-200 text-sm font-medium border border-gray-200 hover:border-gray-300 shadow-sm text-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- RETURNS TABLE -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">S.No</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Product</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Order / Customer</th>
                        <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Qty</th>
                        <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Price</th>
                        <th class="px-4 py-3.5 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Total</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Reason</th>
                        <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Status</th>
                        <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Date</th>
                        <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($returns as $index => $return)
                    <tr class="hover:bg-emerald-50/40 transition duration-200">
                        <td class="px-4 py-3 text-sm text-gray-500 whitespace-nowrap">{{ $returns->firstItem() + $index }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="font-semibold text-gray-900 text-sm">{{ $return->product->name ?? 'N/A' }}</span>
                            @if($return->product)
                            <br><small class="text-gray-500 text-xs">SKU: {{ $return->product->sku ?? 'N/A' }}</small>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if($return->order_id)
                                <span class="font-semibold text-gray-900 text-sm">Order #{{ $return->order_id }}</span>
                                <br><small class="text-gray-500 text-xs">{{ $return->customer->name ?? 'Walk-In' }}</small>
                            @else
                                <span class="text-gray-400 text-sm">Manual</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center text-sm text-gray-700 whitespace-nowrap">{{ $return->quantity }}</td>
                        <td class="px-4 py-3 text-right text-sm text-gray-700 whitespace-nowrap">Rs {{ number_format($return->price, 2) }}</td>
                        <td class="px-4 py-3 text-right text-sm font-bold text-rose-600 whitespace-nowrap">Rs {{ number_format($return->total_amount, 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="text-gray-600 text-sm">{{ Str::limit($return->reason ?? '-', 20) }}</span>
                        </td>
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full whitespace-nowrap
                                {{ $return->status == 'pending' ? 'bg-yellow-50 text-yellow-700 border border-yellow-200' : 
                                   ($return->status == 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 
                                   ($return->status == 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 
                                   'bg-red-50 text-red-700 border border-red-200')) }}">
                                {{ $return->status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">{{ $return->return_date->format('d-m-Y') }}</td>
                        <td class="px-4 py-3">
                            <div class="flex justify-center items-center gap-1.5 whitespace-nowrap">
                                <a href="{{ route('sale-returns.show', $return->id) }}"
                                    class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-600 hover:text-emerald-700 border border-emerald-200 hover:border-emerald-300 transition-all duration-200 hover:scale-110"
                                    title="View">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                </a>
                                <a href="{{ route('sale-returns.print', $return->id) }}"
                                    class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-50 hover:bg-gray-100 text-gray-600 hover:text-gray-700 border border-gray-200 hover:border-gray-300 transition-all duration-200 hover:scale-110"
                                    title="Print">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                    </svg>
                                </a>
                                @if($return->status === 'completed')
                                    <form method="POST" action="{{ route('sale-returns.update-status', $return->id) }}" class="inline" onsubmit="return confirm('Return reject kar dein? Stock aur baqaya wapas pehle jaisay ho jayenge.');">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" title="Reject return"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 transition-all duration-200 hover:scale-110">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </button>
                                    </form>
                                @elseif($return->status === 'rejected')
                                    <form method="POST" action="{{ route('sale-returns.update-status', $return->id) }}" class="inline" onsubmit="return confirm('Return dobara complete kar dein? Stock aur baqaya dobara adjust ho jayenge.');">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" title="Complete return again"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200 transition-all duration-200 hover:scale-110">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                        </button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('sale-returns.destroy', $return->id) }}" class="inline" onsubmit="return confirm('Return delete kar dein? Stock aur baqaya wapas pehle jaisay ho jayenge.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete return"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-50 hover:bg-red-100 text-gray-500 hover:text-red-600 border border-gray-200 transition-all duration-200 hover:scale-110">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-10 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <p class="text-sm font-medium">No sale returns found</p>
                            <p class="text-xs text-gray-400 mt-1">Start by creating your first return</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 bg-white">
            {{ $returns->links('pagination::tailwind') }}
        </div>
    </div>
</div>

<!-- Pagination Styles - Pure White with Rose Active -->
<style>
    .pagination {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: center;
        padding: 0;
        margin: 0;
        background: #ffffff;
    }

    .pagination li {
        list-style: none;
        margin: 0;
        background: #ffffff;
    }

    .pagination li a,
    .pagination li span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 38px;
        height: 38px;
        padding: 0 13px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        text-decoration: none;
        transition: all 0.2s ease;
        border: 1px solid #fecdd3;
        box-shadow: 0 1px 2px rgba(244, 63, 94, 0.05);
        font-family: 'Inter', sans-serif;
    }

    .pagination li a:hover {
        background: #fff1f2;
        color: #e11d48;
        border-color: #fda4af;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(244, 63, 94, 0.15);
    }

    .pagination li.active span {
        background: #f43f5e;
        color: #ffffff;
        border-color: #f43f5e;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(244, 63, 94, 0.35);
    }

    .pagination li.disabled span {
        opacity: 0.4;
        cursor: not-allowed;
        background: #ffffff;
        color: #fda4af;
        border-color: #fff1f2;
        box-shadow: none;
    }

    .pagination svg {
        width: 14px;
        height: 14px;
        color: currentColor;
    }

    /* Custom scrollbar */
    .overflow-x-auto::-webkit-scrollbar {
        height: 4px;
    }

    .overflow-x-auto::-webkit-scrollbar-track {
        background: #f9fafb;
        border-radius: 10px;
    }

    .overflow-x-auto::-webkit-scrollbar-thumb {
        background: #f43f5e;
        border-radius: 10px;
    }

    select option {
        background: #ffffff;
        color: #111827;
    }

    select option:hover {
        background: #fff1f2;
    }
</style>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@endsection