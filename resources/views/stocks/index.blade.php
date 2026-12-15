@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Stock Management</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Manage inventory and stock levels</p>
            </div>
        </div>
        <a href="{{ route('stocks.create') }}"
            class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Add Stock
        </a>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    <!-- Stock Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl p-4 border border-emerald-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Products</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1">{{ $stocks->total() }}</p>
                </div>
                <div class="bg-emerald-100 p-2.5 rounded-lg border border-emerald-200">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-amber-50/40 rounded-xl p-4 border border-amber-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-amber-700 font-bold uppercase tracking-wider">Low Stock Items</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stocks->filter(fn($s) => $s->isLowStock())->count() }}</p>
                </div>
                <div class="bg-amber-100 p-2.5 rounded-lg border border-amber-200">
                    <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-red-50/40 rounded-xl p-4 border border-red-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-red-700 font-bold uppercase tracking-wider">Expired/Expiring</p>
                    <p class="text-2xl font-bold text-red-600 mt-1">{{ $stocks->filter(fn($s) => $s->isExpired() || $s->isExpiringSoon())->count() }}</p>
                </div>
                <div class="bg-red-100 p-2.5 rounded-lg border border-red-200">
                    <svg class="w-5 h-5 text-red-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl p-4 border border-emerald-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Stock Value</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">PKR {{ number_format($stocks->sum(fn($s) => $s->current_stock * $s->cost_per_unit), 2) }}</p>
                </div>
                <div class="bg-emerald-100 p-2.5 rounded-lg border border-emerald-200">
                    <svg class="w-5 h-5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 8c-1.11 0-2.08-.402-2.599-1M12 17v1m0-1v-1m0 0c1.657 0 3-.895 3-2s-1.343-2-3-2-3-.895-3-2 1.343-2 3-2"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">S.No</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Product</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Current Stock</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Location</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Expiry Date</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Batch #</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($stocks as $stock)
                    <tr class="hover:bg-emerald-50/40 transition duration-200">
                        <td class="px-2 py-2 text-sm text-gray-500">{{ $stocks->firstItem() + $loop->index }}</td>
                        <td class="px-2 py-2">
                            <div class="font-semibold text-gray-900 text-sm">{{ $stock->product->name }}</div>
                            <div class="text-xs text-gray-500">Min: {{ $stock->min_stock_level }}</div>
                        </td>
                        <td class="px-2 py-2">
                            <span class="font-bold text-sm {{ $stock->current_stock <= $stock->min_stock_level ? 'text-red-600' : 'text-emerald-600' }}">
                                {{ number_format($stock->current_stock, 2) }}
                            </span>
                        </td>
                        <td class="px-2 py-2 text-sm text-gray-700">{{ $stock->location ?? 'Main Store' }}</td>
                        <td class="px-2 py-2 text-sm">
                            @if($stock->expiry_date)
                                <span class="{{ $stock->isExpired() ? 'text-red-600 font-bold' : ($stock->isExpiringSoon() ? 'text-amber-600 font-semibold' : 'text-gray-700') }}">
                                    {{ $stock->expiry_date->format('Y-m-d') }}
                                    @if($stock->isExpiringSoon() && !$stock->isExpired())
                                        <br><small class="text-xs text-gray-500">{{ Carbon\Carbon::now()->diffInDays($stock->expiry_date) }} days left</small>
                                    @endif
                                </span>
                            @else
                                <span class="text-gray-400">No expiry</span>
                            @endif
                        </td>
                        <td class="px-2 py-2 text-center">
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full 
                                @if($stock->status == 'Out of Stock') bg-red-50 text-red-700 border border-red-200
                                @elseif($stock->status == 'Expired') bg-gray-100 text-gray-600 border border-gray-200
                                @elseif($stock->status == 'Low Stock') bg-amber-50 text-amber-700 border border-amber-200
                                @elseif($stock->status == 'Expiring Soon') bg-yellow-50 text-yellow-700 border border-yellow-200
                                @else bg-emerald-50 text-emerald-700 border border-emerald-200
                                @endif">
                                {{ $stock->status }}
                            </span>
                        </td>
                        <td class="px-2 py-2 text-sm text-gray-700">{{ $stock->batch_number ?? '-' }}</td>
                        <td class="px-2 py-2 text-center">
                            <div class="flex justify-center gap-1">
                                <a href="{{ route('stocks.edit', $stock->id) }}"
                                    class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-600 hover:text-amber-700 border border-amber-200 hover:border-amber-300 transition-all duration-200 hover:scale-110"
                                    title="Edit Stock">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </a>
                                <form action="{{ route('stocks.destroy', $stock->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        onclick="return confirm('Are you sure you want to delete this stock?')"
                                        class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 border border-red-200 hover:border-red-300 transition-all duration-200 hover:scale-110"
                                        title="Delete Stock">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                            </svg>
                            <p class="text-sm font-medium">No stocks found</p>
                            <p class="text-xs text-gray-400 mt-1">Start by adding your first stock item</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-100 bg-white">
            @if($stocks->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-gray-500">
                    Showing <span class="font-semibold text-gray-900">{{ $stocks->firstItem() }}</span>
                    to <span class="font-semibold text-gray-900">{{ $stocks->lastItem() }}</span>
                    of <span class="font-semibold text-gray-900">{{ $stocks->total() }}</span> stocks
                </div>
                <div>
                    {{ $stocks->appends(request()->query())->links('pagination::tailwind') }}
                </div>
            </div>
            @else
            <div class="text-sm text-gray-500 text-center">
                Showing {{ $stocks->count() }} stocks
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Pagination Styles -->
<style>
    .pagination {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: flex-end;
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
        border: 1px solid #dbeafe;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.05);
        font-family: 'Inter', sans-serif;
    }

    .pagination li a:hover {
        background: #eff6ff;
        color: #2563eb;
        border-color: #93c5fd;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.15);
    }

    .pagination li.active span {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35);
    }

    .pagination li.disabled span {
        opacity: 0.4;
        cursor: not-allowed;
        background: #ffffff;
        color: #93c5fd;
        border-color: #eff6ff;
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
        background: #93c5fd;
        border-radius: 10px;
    }
</style>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@endsection