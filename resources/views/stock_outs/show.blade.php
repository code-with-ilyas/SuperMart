@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-6">

    <!-- Header -->
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Stock Out Details</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">View stock out record</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stock_outs.index') }}"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-[11px] font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back
            </a>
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

    <!-- Details Card -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <div class="p-6">
            <!-- ID Badge -->
            <div class="flex justify-between items-start mb-6">
                <div>
                    <span class="inline-flex px-3 py-1 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        #{{ $stockOut->id }}
                    </span>
                </div>
                <div class="text-xs text-gray-500">
                    Created: {{ \Carbon\Carbon::parse($stockOut->created_at)->format('d M Y h:i A') }}
                </div>
            </div>

            <!-- Details Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Product -->
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="bg-emerald-100 p-2 rounded-lg border border-emerald-200">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Product</p>
                            <p class="text-gray-900 font-semibold">{{ $stockOut->product->name }}</p>
                            <p class="text-xs text-gray-500">SKU: {{ $stockOut->product->sku ?? 'N/A' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Quantity -->
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="bg-red-100 p-2 rounded-lg border border-red-200">
                            <svg class="w-4 h-4 text-red-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Quantity</p>
                            <p class="text-red-600 font-bold text-xl">{{ number_format($stockOut->quantity) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Date -->
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="bg-emerald-100 p-2 rounded-lg border border-emerald-200">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Date</p>
                            <p class="text-gray-900 font-semibold">{{ \Carbon\Carbon::parse($stockOut->date)->format('d M Y') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Recorded By -->
                <div class="bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-center gap-3">
                        <div class="bg-emerald-100 p-2 rounded-lg border border-emerald-200">
                            <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Recorded By</p>
                            <p class="text-gray-900 font-semibold">{{ $stockOut->user?->name ?? 'System' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Reason (Full Width) -->
                <div class="md:col-span-2 bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-start gap-3">
                        <div class="bg-amber-100 p-2 rounded-lg border border-amber-200 flex-shrink-0">
                            <svg class="w-4 h-4 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Reason</p>
                            <p class="text-gray-900">{{ $stockOut->reason ?? 'No reason provided' }}</p>
                        </div>
                    </div>
                </div>

                <!-- Remarks (Full Width) -->
                @if($stockOut->remarks)
                <div class="md:col-span-2 bg-gray-50 rounded-xl p-4 border border-gray-200">
                    <div class="flex items-start gap-3">
                        <div class="bg-gray-200 p-2 rounded-lg border border-gray-300 flex-shrink-0">
                            <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-500 uppercase tracking-wider font-bold">Remarks</p>
                            <p class="text-gray-700">{{ $stockOut->remarks }}</p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection