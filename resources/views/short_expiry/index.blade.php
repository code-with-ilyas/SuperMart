@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">

    {{-- ============================================================ --}}
    {{-- HEADER --}}
    {{-- ============================================================ --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-red-50 rounded-xl p-2.5 border border-red-100">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Short Expiry Items</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Items close to expiry — act fast</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('short-expiry.pdf', request()->only('tab','search')) }}"
               class="flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition text-xs font-semibold border border-gray-200 shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                </svg>
                PDF
            </a>
            <button onclick="window.print()"
                class="flex items-center gap-1.5 px-3.5 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition text-xs font-semibold shadow-md border border-emerald-400/20">
                Print
            </button>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- FLASH MESSAGES --}}
    {{-- ============================================================ --}}
    @if(session('success'))
    <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
        </svg>
        {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 flex items-center gap-2 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- ============================================================ --}}
    {{-- SUMMARY CARDS --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-5">
        <div class="bg-white rounded-xl p-4 border border-amber-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] text-amber-700 font-bold uppercase tracking-wider">Expiring soon</p>
                    <p class="text-2xl font-bold text-amber-600 mt-1 leading-none">{{ $expiringCount }}</p>
                    <p class="text-[10px] text-gray-500 mt-1">within next 30 days</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 border border-red-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] text-red-700 font-bold uppercase tracking-wider">Already expired</p>
                    <p class="text-2xl font-bold text-red-600 mt-1 leading-none">{{ $expiredCount }}</p>
                    <p class="text-[10px] text-gray-500 mt-1">needs disposal</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 border border-orange-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] text-orange-700 font-bold uppercase tracking-wider">Value at risk</p>
                    <p class="text-2xl font-bold text-orange-600 mt-1 leading-none">PKR {{ number_format($valueAtRisk, 0) }}</p>
                    <p class="text-[10px] text-gray-500 mt-1">could be lost</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-orange-50 flex items-center justify-center">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-[10px] text-gray-700 font-bold uppercase tracking-wider">Expired loss</p>
                    <p class="text-2xl font-bold text-gray-900 mt-1 leading-none">PKR {{ number_format($lossAlreadyExpired, 0) }}</p>
                    <p class="text-[10px] text-gray-500 mt-1">already lost</p>
                </div>
                <div class="w-10 h-10 rounded-full bg-gray-100 flex items-center justify-center">
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v1m0 8c-1.11 0-2.08-.402-2.599-1M12 17v1m0-1v-1m0 0c1.657 0 3-.895 3-2s-1.343-2-3-2-3-.895-3-2 1.343-2 3-2"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- FILTERS + TABS --}}
    {{-- ============================================================ --}}
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-4">

        {{-- Tabs --}}
        <div class="flex border-b border-gray-200">
            <a href="{{ route('short-expiry.index', ['tab' => 'expiring', 'search' => $search]) }}"
               class="flex-1 sm:flex-initial px-5 py-3 text-sm font-semibold border-b-2 transition flex items-center justify-center gap-2
                      {{ $tab === 'expiring' ? 'border-amber-500 text-amber-600 bg-amber-50/30' : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Expiring Soon
                <span class="px-2 py-0.5 text-xs rounded-full {{ $tab === 'expiring' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $expiringCount }}
                </span>
            </a>
            <a href="{{ route('short-expiry.index', ['tab' => 'expired', 'search' => $search]) }}"
               class="flex-1 sm:flex-initial px-5 py-3 text-sm font-semibold border-b-2 transition flex items-center justify-center gap-2
                      {{ $tab === 'expired' ? 'border-red-500 text-red-600 bg-red-50/30' : 'border-transparent text-gray-500 hover:text-gray-700 hover:bg-gray-50' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                Already Expired
                <span class="px-2 py-0.5 text-xs rounded-full {{ $tab === 'expired' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $expiredCount }}
                </span>
            </a>
        </div>

        {{-- Search only (no window filter) --}}
        <form method="GET" class="p-3 flex flex-wrap gap-2 items-center bg-gray-50/50">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="flex-1 min-w-[200px] relative">
                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search product, SKU, barcode…"
                    class="w-full bg-white border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <button class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold rounded-lg transition">
                Search
            </button>
            @if($search !== '')
            <a href="{{ route('short-expiry.index', ['tab' => $tab]) }}"
               class="px-3 py-1.5 bg-white hover:bg-gray-100 text-gray-600 text-xs font-semibold rounded-lg border border-gray-200 transition">
                Clear
            </a>
            @endif
        </form>
    </div>

    {{-- ============================================================ --}}
    {{-- TABLE --}}
    {{-- ============================================================ --}}
    <div class="bg-white shadow-sm rounded-xl overflow-hidden border border-gray-200">

        {{-- Table header bar --}}
        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/60 flex items-center justify-between">
            <div class="text-xs text-gray-600">
                @if($batches->total() > 0)
                    Showing <b>{{ $batches->firstItem() }}</b>–<b>{{ $batches->lastItem() }}</b> of <b>{{ $batches->total() }}</b> batches
                @else
                    No batches to show
                @endif
            </div>
            <div class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold">
                @if($tab === 'expired')
                    Most recently expired first
                @else
                    Soonest expiry first
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100">
                <thead class="bg-white">
                    <tr>
                        <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider">Product</th>
                        <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider hidden md:table-cell">Batch</th>
                        <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider">Expiry</th>
                        <th class="px-3 py-3 text-left text-[10px] font-bold text-gray-500 uppercase tracking-wider">Days</th>
                        <th class="px-3 py-3 text-right text-[10px] font-bold text-gray-500 uppercase tracking-wider">Qty</th>
                        <th class="px-3 py-3 text-right text-[10px] font-bold text-gray-500 uppercase tracking-wider hidden sm:table-cell">Value</th>
                        <th class="px-3 py-3 text-center text-[10px] font-bold text-gray-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($batches as $batch)
                    @php
                        $daysLeft = $batch->daysUntilExpiry();
                        if ($daysLeft === null) {
                            $rowAccent = 'border-l-gray-300';
                            $badgeClass = 'bg-gray-50 text-gray-600 border-gray-200';
                            $badgeText = 'No expiry';
                        } elseif ($daysLeft < 0) {
                            $rowAccent = 'border-l-red-500';
                            $badgeClass = 'bg-red-100 text-red-700 border-red-300';
                            $badgeText = 'EXPIRED ' . abs($daysLeft) . 'd ago';
                        } elseif ($daysLeft <= 7) {
                            $rowAccent = 'border-l-red-500';
                            $badgeClass = 'bg-red-50 text-red-700 border-red-200';
                            $badgeText = $daysLeft . 'd left';
                        } elseif ($daysLeft <= 15) {
                            $rowAccent = 'border-l-orange-400';
                            $badgeClass = 'bg-orange-50 text-orange-700 border-orange-200';
                            $badgeText = $daysLeft . 'd left';
                        } else {
                            $rowAccent = 'border-l-amber-400';
                            $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                            $badgeText = $daysLeft . 'd left';
                        }
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition border-l-4 {{ $rowAccent }}">
                        <td class="px-3 py-3 text-xs text-gray-400 font-mono">{{ $batches->firstItem() + $loop->index }}</td>

                        <td class="px-3 py-3">
                            <div class="font-semibold text-gray-900 text-sm leading-tight">{{ $batch->product->name ?? '—' }}</div>
                            @if($batch->product->sku ?? false)
                                <div class="text-[11px] text-gray-400 font-mono mt-0.5">{{ $batch->product->sku }}</div>
                            @endif
                        </td>

                        <td class="px-3 py-3 hidden md:table-cell">
                            @if($batch->batch_number)
                                <span class="inline-block px-2 py-0.5 text-[10px] font-mono font-semibold bg-gray-100 text-gray-600 rounded">
                                    {{ $batch->batch_number }}
                                </span>
                            @else
                                <span class="text-gray-300 text-xs">—</span>
                            @endif
                        </td>

                        <td class="px-3 py-3">
                            <div class="text-sm font-medium text-gray-900">
                                {{ $batch->expiry_date?->format('d M Y') ?? '—' }}
                            </div>
                            @if($batch->expiry_date)
                                <div class="text-[10px] text-gray-400">
                                    {{ $batch->expiry_date->format('D') }}
                                </div>
                            @endif
                        </td>

                        <td class="px-3 py-3">
                            <span class="inline-flex items-center px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $badgeClass }} whitespace-nowrap">
                                {{ $badgeText }}
                            </span>
                        </td>

                        <td class="px-3 py-3 text-right">
                            <div class="text-sm font-bold text-gray-900">{{ number_format($batch->remaining_quantity, 2) }}</div>
                            @if($batch->location && $batch->location !== 'Main Store')
                                <div class="text-[10px] text-gray-400">{{ $batch->location }}</div>
                            @endif
                        </td>

                        <td class="px-3 py-3 text-right hidden sm:table-cell">
                            <div class="text-sm font-medium text-gray-700">
                                PKR {{ number_format($batch->remaining_quantity * $batch->cost_per_unit, 0) }}
                            </div>
                        </td>

                        <td class="px-3 py-3 text-center">
                            <button type="button"
                                onclick="openDisposeModal({{ $batch->id }}, '{{ addslashes($batch->product->name ?? '') }}', {{ $batch->remaining_quantity }}, '{{ addslashes($batch->batch_number ?? '') }}')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-lg text-xs font-semibold border border-red-200 hover:border-red-300 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                Dispose
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-16 text-center">
                            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-emerald-50 mb-3">
                                <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-gray-700">All clear! 🎉</p>
                            <p class="text-xs text-gray-400 mt-1">No items found in this list</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($batches->hasPages())
        <div class="px-4 py-3 border-t border-gray-100 bg-gray-50/40">
            {{ $batches->appends(request()->query())->links('pagination::tailwind') }}
        </div>
        @endif
    </div>

    {{-- ============================================================ --}}
    {{-- LEGEND --}}
    {{-- ============================================================ --}}
    <div class="mt-4 flex flex-wrap items-center gap-4 text-[11px] text-gray-500">
        <div class="flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-full bg-red-500"></span>
            <span>Critical (≤ 7 days or expired)</span>
        </div>
        <div class="flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-full bg-orange-400"></span>
            <span>Warning (8–15 days)</span>
        </div>
        <div class="flex items-center gap-1.5">
            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
            <span>Notice (16–30 days)</span>
        </div>
    </div>

</div>

{{-- ============================================================ --}}
{{-- DISPOSE MODAL --}}
{{-- ============================================================ --}}
<div id="disposeModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">

        <div class="px-6 pt-5 pb-4 border-b border-gray-100 flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-900 leading-tight">Dispose Stock</h3>
                    <p id="disposeProductName" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
            </div>
            <button type="button" onclick="closeDisposeModal()" class="text-gray-400 hover:text-gray-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="disposeForm" method="POST">
            @csrf

            <div class="px-6 py-4 space-y-4">

                <div>
                    <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Quantity to dispose <span class="text-red-500">*</span>
                    </label>
                    <input type="number" step="0.01" name="quantity" id="disposeQty" required min="0.01"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
                    <p id="disposeMaxHint" class="text-[10px] text-gray-400 mt-1"></p>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Reason <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="flex items-center gap-2 p-2.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:bg-red-50 has-[:checked]:border-red-300 transition">
                            <input type="radio" name="reason" value="expired" checked class="accent-red-600">
                            <span class="text-xs font-medium">Expired</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:bg-red-50 has-[:checked]:border-red-300 transition">
                            <input type="radio" name="reason" value="damaged" class="accent-red-600">
                            <span class="text-xs font-medium">Damaged</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:bg-red-50 has-[:checked]:border-red-300 transition">
                            <input type="radio" name="reason" value="spoiled" class="accent-red-600">
                            <span class="text-xs font-medium">Spoiled</span>
                        </label>
                        <label class="flex items-center gap-2 p-2.5 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 has-[:checked]:bg-red-50 has-[:checked]:border-red-300 transition">
                            <input type="radio" name="reason" value="other" class="accent-red-600">
                            <span class="text-xs font-medium">Other</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Notes <span class="text-gray-400 font-normal normal-case">(optional)</span>
                    </label>
                    <textarea name="notes" rows="2"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500"
                        placeholder="Any additional details…"></textarea>
                </div>

            </div>

            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
                <button type="button" onclick="closeDisposeModal()"
                    class="px-4 py-2 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg border border-gray-200 transition">
                    Cancel
                </button>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-red-600 hover:bg-red-500 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Confirm Dispose
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDisposeModal(batchId, productName, maxQty, batchNumber) {
    const modal = document.getElementById('disposeModal');
    modal.classList.remove('hidden');

    const nameEl = document.getElementById('disposeProductName');
    nameEl.innerText = productName + (batchNumber ? '  •  Batch ' + batchNumber : '');

    const qtyInput = document.getElementById('disposeQty');
    qtyInput.value = maxQty;
    qtyInput.max = maxQty;
    qtyInput.focus();
    qtyInput.select();

    document.getElementById('disposeMaxHint').innerText = 'Max available: ' + maxQty;

    document.getElementById('disposeForm').action = '{{ url("short-expiry") }}/' + batchId + '/dispose';
}

function closeDisposeModal() {
    document.getElementById('disposeModal').classList.add('hidden');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDisposeModal();
    }
});

document.getElementById('disposeModal').addEventListener('click', function(e) {
    if (e.target === this) closeDisposeModal();
});
</script>
@endsection