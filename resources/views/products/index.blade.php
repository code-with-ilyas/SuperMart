@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Products List</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Manage product inventory</p>
            </div>
        </div>
        <a href="{{ route('products.create') }}"
            class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Add Product
        </a>
    </div>

    <!-- Success -->
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    <!-- Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">S.No</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Name</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">SKU</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Barcode</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                        <th class="px-2 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Unit</th>
                        <th class="px-2 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Price</th>
                        <th class="px-2 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Cost</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Min</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Tax</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Expiry</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Img</th>
                        <th class="px-2 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($products as $product)
                    <tr class="hover:bg-emerald-50/40 transition duration-200">
                        <td class="px-2 py-2 text-sm text-gray-500">{{ $products->firstItem() + $loop->index }}</td>
                        <td class="px-2 py-2 font-semibold text-gray-900 text-sm">
                            {{ \Illuminate\Support\Str::limit($product->name, 12) }}
                        </td>
                        <td class="px-2 py-2 text-sm text-gray-700">{{ $product->sku }}</td>
                        <td class="px-2 py-2 text-sm text-gray-700">{{ $product->barcode ?? '-' }}</td>
                        <td class="px-2 py-2 text-sm text-gray-700">
                            {{ \Illuminate\Support\Str::limit($product->category->name ?? '-', 10) }}
                        </td>
                        <td class="px-2 py-2 text-sm text-gray-700">{{ $product->unit->name ?? '-' }}</td>
                        <td class="px-2 py-2 text-right text-sm font-bold text-emerald-600">{{ number_format($product->price, 2) }}</td>
                        <td class="px-2 py-2 text-right text-sm text-gray-700">{{ number_format($product->cost_price, 2) }}</td>
                        <td class="px-2 py-2 text-center text-sm text-gray-700">{{ $product->min_stock }}</td>
                        <td class="px-2 py-2 text-center text-sm text-gray-700">{{ $product->tax_rate }}%</td>
                        <td class="px-2 py-2 text-center">
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full 
                                {{ $product->status ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                {{ $product->status ? 'Active' : 'Inac.' }}
                            </span>
                        </td>
                        <td class="px-2 py-2 text-center text-sm text-gray-700">{{ $product->expiry_applicable ? 'Yes' : 'No' }}</td>
                        <td class="px-2 py-2 text-center">
                            @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}"
                                class="w-8 h-8 object-cover rounded border border-gray-200"
                                alt="Product Image">
                            @else
                            <span class="text-gray-400 text-xs">-</span>
                            @endif
                        </td>
                        <td class="px-2 py-2 text-center">
                            <div class="flex justify-center gap-1">
                                <a href="{{ route('products.edit', $product->id) }}"
                                    class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-600 hover:text-amber-700 border border-amber-200 hover:border-amber-300 transition-all duration-200 hover:scale-110"
                                    title="Edit Product">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </a>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        onclick="return confirm('Are you sure?')"
                                        class="group inline-flex items-center justify-center w-7 h-7 rounded-full bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 border border-red-200 hover:border-red-300 transition-all duration-200 hover:scale-110"
                                        title="Delete Product">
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
                        <td colspan="14" class="px-6 py-10 text-center text-gray-500">
                            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                            <p class="text-sm font-medium">No products found</p>
                            <p class="text-xs text-gray-400 mt-1">Start by creating your first product</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-100 bg-white">
            @if($products->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="text-sm text-gray-500">
                    Showing <span class="font-semibold text-gray-900">{{ $products->firstItem() }}</span>
                    to <span class="font-semibold text-gray-900">{{ $products->lastItem() }}</span>
                    of <span class="font-semibold text-gray-900">{{ $products->total() }}</span> products
                </div>
                <div>
                    {{ $products->appends(request()->query())->links('pagination::tailwind') }}
                </div>
            </div>
            @else
            <div class="text-sm text-gray-500 text-center">
                Showing {{ $products->count() }} products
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

    select option {
        background: #ffffff;
        color: #111827;
    }

    select option:hover {
        background: #eff6ff;
    }
</style>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@endsection