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
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Sale Return Details</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Return #{{ $return->id }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('sale-returns.index') }}" 
               class="group flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-xs font-medium border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back
            </a>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- DETAILS CARD -->
    <!-- ============================================================ -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
        <div class="p-6">
            <!-- Row 1: Return ID, Order, Customer, Status -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Return ID</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">#{{ $return->id }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Order</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">#{{ str_pad($return->order_id, 6, '0', STR_PAD_LEFT) }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Customer</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">{{ $return->customer->name ?? 'N/A' }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Status</span>
                    <h6 class="mt-1">
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full whitespace-nowrap
                            {{ $return->status == 'pending' ? 'bg-yellow-50 text-yellow-700 border border-yellow-200' : 
                               ($return->status == 'approved' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 
                               ($return->status == 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 
                               'bg-red-50 text-red-700 border border-red-200')) }}">
                            {{ $return->status_label }}
                        </span>
                    </h6>
                </div>
            </div>

            <!-- Divider -->
            <div class="border-b border-gray-100 my-4"></div>

            <!-- Row 2: Product, Quantity, Price, Total, Date -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Product</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">{{ $return->product->name ?? 'N/A' }}</h6>
                    @if($return->product)
                    <small class="text-gray-400 text-xs">SKU: {{ $return->product->sku ?? 'N/A' }}</small>
                    @endif
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Quantity</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">{{ $return->quantity }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Price</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">Rs {{ number_format($return->price, 2) }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Total Amount</span>
                    <h6 class="text-rose-600 font-bold text-sm mt-1">Rs {{ number_format($return->total_amount, 2) }}</h6>
                </div>
                <div>
                    <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Return Date</span>
                    <h6 class="text-gray-900 font-bold text-sm mt-1">{{ $return->return_date->format('d-m-Y') }}</h6>
                </div>
            </div>

            <!-- Reason (if exists) -->
            @if($return->reason)
            <div class="border-b border-gray-100 my-4"></div>
            <div>
                <span class="text-gray-500 text-[10px] font-bold uppercase tracking-wider">Reason</span>
                <p class="text-gray-700 text-sm mt-1">{{ $return->reason }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- BACK BUTTON (Mobile) -->
    <!-- ============================================================ -->
    <div class="md:hidden">
        <a href="{{ route('sale-returns.index') }}" 
           class="group flex items-center justify-center gap-1.5 px-4 py-2.5 bg-white hover:bg-gray-50 text-gray-700 rounded-xl transition-all duration-200 text-sm font-medium border border-gray-200 hover:border-gray-300 shadow-sm w-full">
            <svg class="w-4 h-4 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Returns
        </a>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    /* Custom scrollbar */
    ::-webkit-scrollbar {
        width: 4px;
        height: 4px;
    }
    ::-webkit-scrollbar-track {
        background: #f9fafb;
        border-radius: 10px;
    }
    ::-webkit-scrollbar-thumb {
        background: #f43f5e;
        border-radius: 10px;
    }
</style>
@endpush
@endsection