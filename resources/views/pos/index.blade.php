@extends('layouts.pos')

@section('content')

<style>
    /* ===== POS DESIGN SYSTEM (deep navy + emerald, compact) ===== */
    [x-cloak] { display: none !important; }
    .pos-panel-head { background: linear-gradient(90deg, #0B1F3A 0%, #0E2A4A 100%); }
    .pos-btn { border: none; cursor: pointer; transition: all .18s ease; }
    .pos-btn:active { transform: scale(.96); }
    .pos-btn:disabled { opacity: .6; cursor: wait; }
    /* Small, text-only action buttons: Draft / Cash / Complete */
    .pos-btn-complete {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        box-shadow: 0 6px 14px rgba(16,185,129,.35) !important;
        border-radius: 9px !important; font-size: 12.5px !important; padding: .5rem .4rem !important;
    }
    .pos-btn-complete:hover { background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; box-shadow: 0 8px 18px rgba(16,185,129,.42) !important; }
    .pos-btn-cash {
        background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%) !important;
        box-shadow: 0 5px 12px rgba(20,184,166,.3) !important;
        border-radius: 9px !important; font-size: 12.5px !important; padding: .5rem .4rem !important;
    }
    .pos-btn-cash:hover { background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%) !important; }
    .pos-btn-draft {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
        box-shadow: 0 5px 12px rgba(245,158,11,.3) !important;
        border-radius: 9px !important; font-size: 12.5px !important; padding: .5rem .4rem !important;
    }
    .pos-btn-draft:hover { background: linear-gradient(135deg, #d97706 0%, #b45309 100%) !important; }
    .pos-btn-return { background: linear-gradient(135deg, #f43f5e, #e11d48) !important; box-shadow: 0 4px 10px rgba(244,63,94,.3) !important; border-radius: 8px !important; }
    .pos-btn-return:hover { background: linear-gradient(135deg, #e11d48, #be123c) !important; }
    .pos-btn-clear {
        background: rgba(255,255,255,.08); color: #fda4af; border: 1px solid rgba(244,63,94,.45);
        border-radius: 8px; font-size: 11px; font-weight: 700; padding: .25rem .55rem;
    }
    .pos-btn-clear:hover { background: rgba(244,63,94,.2); color: #fff; }
    .pos-qty-btn {
        width: 1.7rem; height: 1.7rem; border-radius: 9999px; font-size: 14px; font-weight: 800; line-height: 1;
        display: inline-flex; align-items: center; justify-content: center; transition: all .15s ease; cursor: pointer;
    }
    .pos-qty-btn:active { transform: scale(.88); }
    .pos-qty-minus { background: #fff1f2; color: #e11d48; border: 1.5px solid #fecdd3; }
    .pos-qty-minus:hover { background: #ffe4e6; border-color: #fda4af; }
    .pos-qty-plus { background: #ecfdf5; color: #059669; border: 1.5px solid #a7e8cd; }
    .pos-qty-plus:hover { background: #d1fae5; border-color: #6ee7b7; }
    .pos-add-pill {
        display: inline-flex; align-items: center; gap: 3px; margin-top: 3px;
        background: linear-gradient(135deg, #10b981, #059669); color: #fff;
        font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 9999px;
        box-shadow: 0 3px 8px rgba(16,185,129,.3); transition: all .15s ease;
    }
    .group:hover .pos-add-pill { box-shadow: 0 5px 11px rgba(16,185,129,.42); }
    .pos-chip-btn { border-radius: 9999px; font-weight: 700; transition: all .15s ease; cursor: pointer; }
    .pos-chip-btn:active { transform: scale(.94); }
    .pos-quick {
        flex: 1; padding: .28rem 0; border-radius: 8px; font-size: 11px; font-weight: 800;
        background: #ecfdf5; color: #047857; border: 1.5px solid #a7e8cd; transition: all .15s ease; cursor: pointer;
    }
    .pos-quick:hover { background: #d1fae5; border-color: #10b981; }
    .pos-quick:active { transform: scale(.95); }
    .pos-card { border-radius: 10px !important; }
    .pos-card:hover { border-color: #6ee7b7 !important; box-shadow: 0 8px 16px rgba(11,31,58,.12) !important; }
    .pos-search-add { background: linear-gradient(135deg,#10b981,#059669) !important; font-weight: 700; box-shadow: 0 4px 10px rgba(16,185,129,.3); }
    .pos-search-add:hover { background: linear-gradient(135deg,#059669,#047857) !important; }

    /* ===== Bottom payment bar (Design 5) ===== */
    .pos-paybar {
        background: linear-gradient(90deg, #0B1F3A 0%, #0E2A4A 100%);
        border-radius: 16px; padding: 12px 16px; color: #ffffff;
        display: flex; flex-wrap: wrap; align-items: center; gap: 12px 22px;
        box-shadow: 0 10px 26px rgba(11, 31, 58, 0.22);
    }
    .pos-bb-label {
        font-size: 10px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase;
        color: #94a3b8; margin-bottom: 2px;
    }
    .pos-bb-amount { font-size: 26px; font-weight: 800; line-height: 1.15; color: #ffffff; white-space: nowrap; }
    .pos-bb-sub { font-size: 11px; font-weight: 600; color: #cbd5e1; margin-top: 2px; }
    /* Due/Change sit on white mini-cards: the payment script paints the
       inner row light red/green, which stays readable on white. */
    .pos-bb-card { background: #ffffff; border-radius: 12px; min-width: 158px; }
    .pos-bb-card-inner { padding: 7px 12px; border-radius: 12px; }
    .pos-bb-card-label {
        font-size: 10px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; color: #64748b;
    }
    .pos-bb-card-amount { font-size: 22px; font-weight: 800; line-height: 1.15; white-space: nowrap; }
    .pos-bb-card-sub { font-size: 11px; font-weight: 600; color: #64748b; }
    .pos-bb-actions { margin-left: auto; }
    .pos-paybar .pos-btn-complete, .pos-paybar .pos-btn-cash, .pos-paybar .pos-btn-draft {
        padding: .65rem 1.5rem !important; font-size: 14px !important; border-radius: 11px !important;
    }
    .pos-paybar #completeBtn { padding: .65rem 2.4rem !important; font-size: 15px !important; }
    /* Status line keeps a stable height so the bar never grows/shrinks
       and pushes cart items out of view. */
    #paymentStatusRow { min-height: 30px; display: flex; align-items: center; justify-content: center; }
    @media (max-width: 1023px) {
        .pos-bb-actions { margin-left: 0; width: 100%; }
        .pos-paybar .pos-btn-complete, .pos-paybar .pos-btn-cash, .pos-paybar .pos-btn-draft { flex: 1; }
    }

    /* ===== Cart layout: items must always stay visible =====
       Customer + barcode stack on tall screens; on short screens they sit
       side by side so the items list keeps every spare pixel. */
    .pos-custbar { display: flex; flex-direction: column; gap: 8px; }
    .pos-item-row { padding: 5px 8px; margin-bottom: 5px; }
    .pos-item-img { width: 30px; height: 30px; }

    /* Short desktop screens (e.g. 1366x768): tighten everything so at
       least 10 cart items stay visible without scrolling the list. */
    @media (min-width: 1024px) and (max-height: 880px) {
        .pos-custbar { flex-direction: row; align-items: flex-start; }
        .pos-custbar > .pos-custbar-customer { flex: 1 1 0; min-width: 0; }
        .pos-custbar > .pos-custbar-barcode { flex: 1.15 1 0; min-width: 0; }
        .pos-custbar-wrap { padding: 7px 10px; }
        #customerTrigger { padding-top: 6px; padding-bottom: 6px; }
        .pos-item-row { padding: 3px 8px; margin-bottom: 3px; }
        .pos-item-img { width: 24px; height: 24px; }
        /* Name + price on one line so each row stays short */
        .pos-item-texts { display: flex; align-items: baseline; gap: 6px; }
        .pos-item-texts p { white-space: nowrap; }
        .pos-qty-btn { width: 1.5rem; height: 1.5rem; font-size: 13px; }
        .pos-paybar { padding: 8px 12px; gap: 8px 16px; }
        .pos-bb-amount { font-size: 20px; }
        .pos-bb-card-amount { font-size: 18px; }
        .pos-bb-card-inner { padding: 5px 10px; }
        #discountInput, #cashReceivedInput { padding-top: 4px; padding-bottom: 4px; font-size: 16px; }
        .pos-quick { padding: 2px 0; font-size: 10.5px; }
        .pos-recv-caption { display: none; }
        #paymentStatusRow { min-height: 22px; font-size: 10px; }
        .pos-panel-head { padding-top: 5px; padding-bottom: 5px; }
        .pos-items-area { padding: 7px; }
        .pos-paybar .pos-btn-complete, .pos-paybar .pos-btn-cash, .pos-paybar .pos-btn-draft { padding: .45rem 1.1rem !important; font-size: 13px !important; }
        .pos-paybar #completeBtn { padding: .45rem 1.8rem !important; }
        .pos-hint { display: none; }
    }
</style>

<div class="flex flex-col gap-3 h-full min-h-0" x-data="pos()" x-init="init">

    <div class="flex flex-col lg:flex-row gap-3 flex-1 min-h-0">

    <!-- LEFT PANEL — Products Catalog (Design 5) -->
    <div class="flex-1 min-w-0 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden min-h-0">

        <!-- Header -->
        <div class="pos-panel-head px-4 py-2 flex justify-between items-center shrink-0">
            <h2 class="text-white font-bold text-base flex items-center gap-2">
                <svg class="w-5 h-5" style="color: #34d399;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                Products Catalog
            </h2>
            <div class="flex items-center gap-2">
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold flex items-center gap-1" style="background: rgba(16,185,129,.22); color: #6ee7b7; border: 1px solid rgba(16,185,129,.45);">
                    {{ $products->count() }} Items
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold" style="background: rgba(255,255,255,.1); color: #dbe7f3; border: 1px solid rgba(255,255,255,.25);">Click to add</span>
            </div>
        </div>

        {{-- ✅ SEARCHABLE CATEGORY DROPDOWN --}}
        <div class="p-2 border-b border-gray-100 bg-gray-50/50 flex items-center gap-3 shrink-0">
            <div class="flex-1 relative" id="categoryDropdown">
                <button type="button" onclick="toggleCategoryDropdown()" id="categoryTrigger"
                    class="w-full flex items-center justify-between border border-gray-200 rounded-xl px-4 py-2 bg-white text-sm font-semibold text-left shadow-sm focus:ring-2 focus:ring-emerald-400 focus:border-transparent transition">
                    <span id="categoryLabel" class="text-gray-900">
                        @php
                            $selectedCategoryName = 'All Categories';
                            if (request('category_id')) {
                                $sel = $categories->firstWhere('id', request('category_id'));
                                if ($sel) $selectedCategoryName = $sel->name;
                            }
                        @endphp
                        {{ $selectedCategoryName }}
                    </span>
                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" id="categoryChevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </button>

                <div id="categoryPanel" class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-xl overflow-hidden">
                    <div class="p-2 border-b border-gray-100">
                        <div class="relative">
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <input type="text" id="categorySearch" placeholder="Search category..." autocomplete="off"
                                class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-400 focus:border-transparent placeholder:text-gray-400">
                        </div>
                    </div>
                    <ul id="categoryList" class="max-h-56 overflow-y-auto py-1">
                        <li data-id="" data-name="All Categories" class="category-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition">
                            All Categories
                        </li>
                        @foreach($categories as $category)
                        <li data-id="{{ $category->id }}" data-name="{{ $category->name }}" class="category-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition {{ request('category_id') == $category->id ? 'bg-emerald-50 font-semibold' : '' }}">
                            {{ $category->name }}
                        </li>
                        @endforeach
                        <li id="categoryNoResult" class="hidden px-4 py-2 text-sm text-gray-400 italic text-center">No categories found</li>
                    </ul>
                </div>
            </div>
            <div class="text-xs text-gray-600 flex-shrink-0">
                <span class="font-semibold">{{ $products->count() }}</span> products
            </div>
        </div>

        <!-- Products Grid -->
        <div class="flex-1 min-h-0 overflow-y-auto p-3 bg-gradient-to-b from-gray-50/50 to-white">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-2">
                @foreach($products as $product)
                <div @click="addProduct({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price }}, '{{ $product->image ? asset('storage/'.$product->image) : '' }}', {{ $product->stock->current_stock ?? 0 }})"
                    class="group pos-card bg-white border border-gray-200 overflow-hidden cursor-pointer hover:-translate-y-1 transition-all duration-200 {{ ($product->stock->current_stock ?? 0) <= 0 ? 'opacity-60' : '' }}">

                    <div class="h-14 bg-gradient-to-br from-gray-100 to-gray-200 relative overflow-hidden">
                        @if($product->image && file_exists(storage_path('app/public/'.$product->image)))
                        <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        @else
                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
                            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        @endif

                        @if($product->stock && $product->stock->current_stock <= 0)
                            <div class="absolute top-1.5 right-1.5 bg-red-500 text-white text-[8px] px-1.5 py-0.5 rounded-full font-medium shadow-md">Out of Stock</div>
                        @elseif($product->stock && $product->stock->current_stock <= $product->min_stock)
                            <div class="absolute top-1.5 right-1.5 bg-amber-500 text-white text-[8px] px-1.5 py-0.5 rounded-full font-medium shadow-md">Low Stock</div>
                        @endif
                    </div>

                    <div class="p-1.5">
                        <h3 class="font-semibold text-gray-900 text-[11px] line-clamp-1 group-hover:text-emerald-700 transition-colors">{{ $product->name }}</h3>
                        <p class="text-[9px] text-gray-500 font-mono">Barcode: {{ $product->barcode ?? 'N/A' }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-xs font-extrabold" style="color: #059669;">Rs {{ number_format($product->price) }}</span>
                            <span class="text-[9px] {{ ($product->stock->current_stock ?? 0) <= 0 ? 'text-red-600' : 'text-emerald-600' }} font-semibold">
                                <span class="inline-block w-1.5 h-1.5 rounded-full mr-1 {{ ($product->stock->current_stock ?? 0) <= 0 ? 'bg-red-500' : 'bg-emerald-500' }}"></span>
                                {{ $product->stock->current_stock ?? 0 }}
                            </span>
                        </div>
                        <span class="pos-add-pill">+ Add</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL — Current Order (cart) (Design 5) -->
    <div class="w-full lg:w-[45%] shrink-0 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden min-h-0">

        <!-- Header - Current Order with Actions -->
        <div class="pos-panel-head px-4 py-2.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="rounded-full p-1" style="background: rgba(16,185,129,.22); border: 1px solid rgba(16,185,129,.45);">
                    <svg class="w-4 h-4" style="color: #34d399;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6M17 13l1.5 6M9 21h6"></path>
                    </svg>
                </div>
                <h2 class="text-white font-semibold text-sm whitespace-nowrap">Current Order</h2>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(16,185,129,.22); color: #6ee7b7; border: 1px solid rgba(16,185,129,.45);" x-text="items + ' items'"></span>
                <button type="button" x-show="cart.length > 0" x-cloak
                    @click="if (confirm('Clear the whole cart?')) { cart = []; discountValue = 0; recalculate(); saveCart(); }"
                    class="pos-btn pos-btn-clear">Clear Cart</button>
                <a href="{{ route('sale-returns.create') }}"
                    class="pos-btn pos-btn-return px-2.5 py-1 text-white text-[11px] font-semibold">Sales Return</a>
            </div>
        </div>

        <div class="pos-custbar-wrap p-2.5 border-b border-gray-100 bg-gray-50/50 shrink-0">
            <div class="pos-custbar">
            {{-- ✅ SEARCHABLE CUSTOMER DROPDOWN --}}
            <div class="pos-custbar-customer">
            <div class="flex items-center gap-2">
                <div class="bg-emerald-50 rounded-full p-1.5 flex-shrink-0 border border-emerald-100">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>

                <div class="flex-1 relative" id="customerDropdown">
                    <button type="button" onclick="toggleCustomerDropdown()" id="customerTrigger"
                        class="w-full flex items-center justify-between border border-gray-200 rounded-xl px-3 py-2 bg-white text-sm text-left shadow-sm focus:ring-2 focus:ring-emerald-400 focus:border-transparent transition">
                        <span id="customerLabel" class="text-gray-400">Walk-In Customer</span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" id="customerChevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <div id="customerPanel" class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-xl overflow-hidden">
                        <div class="p-2 border-b border-gray-100">
                            <div class="relative">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <input type="text" id="customerSearch" placeholder="Search customer..." autocomplete="off"
                                    class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-400 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>
                        <ul id="customerList" class="max-h-56 overflow-y-auto py-1">
                            <li data-id="" data-name="Walk-In Customer" class="customer-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition">
                                Walk-In Customer
                            </li>
                            @foreach($customers as $customer)
                            <li data-id="{{ $customer->id }}" data-name="{{ $customer->name }}" class="customer-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition">
                                {{ $customer->name }}
                            </li>
                            @endforeach
                            <li id="customerNoResult" class="hidden px-4 py-2 text-sm text-gray-400 italic text-center">No customers found</li>
                        </ul>
                    </div>
                </div>

                <a href="{{ route('customers.create') }}?redirect=pos"
                    class="bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold transition shadow-md hover:shadow-lg">+ Add</a>
            </div>

            {{-- Hidden input that Alpine uses --}}
            <input type="hidden" x-model="customerId" id="customerIdHidden">
            </div>

            <!-- Barcode Search -->
            <div class="pos-custbar-barcode">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                    </svg>
                </div>
                <input x-ref="barcode"
                    @keydown.enter.prevent="scanBarcode"
                    @input.debounce.300ms="searchProduct"
                    @focus="if(searchResults.length > 0) showSearchDropdown = true"
                    type="text"
                    placeholder="Scan or search barcode..."
                    class="w-full pl-8 pr-3 py-2 bg-white border border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-emerald-400 focus:border-transparent text-sm text-gray-900 placeholder:text-gray-400">

                <!-- Search Results Dropdown -->
                <div x-show="searchResults.length > 0 && showSearchDropdown"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform -translate-y-2"
                    x-transition:enter-end="opacity-100 transform translate-y-0"
                    class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                    <template x-for="product in searchResults" :key="product.id">
                        <div @click="selectSearchResult(product)"
                            class="flex items-center gap-2 px-3 py-1.5 hover:bg-emerald-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition">
                            <img :src="product.image" class="w-8 h-8 rounded-lg object-cover bg-gray-100">
                            <div class="flex-1">
                                <p class="font-medium text-gray-900 text-sm" x-text="product.name"></p>
                                <p class="text-xs text-gray-500" x-text="'Barcode: ' + product.barcode + ' | Stock: ' + product.current_stock"></p>
                            </div>
                            <div class="text-right">
                                <p class="font-extrabold text-sm" style="color: #059669;" x-text="'Rs ' + product.price"></p>
                                <button @click.stop="addProduct(product.id, product.name, product.price, product.image, product.current_stock)"
                                    class="pos-search-add text-xs text-white px-3 py-1.5 rounded-full transition">
                                    + Add
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            </div>
            </div>
        </div>

        <!-- Cart Items Area: takes all remaining height so items never hide
             behind the totals; only this list scrolls when items exceed it. -->
        <div class="pos-items-area flex-1 min-h-0 overflow-y-auto p-2.5 bg-gray-50/30 max-h-[380px] lg:max-h-none">
            <template x-for="(item, index) in cart" :key="item.id">
                <div class="pos-item-row bg-white rounded-lg shadow-sm hover:shadow-md transition border border-gray-200">
                    <div class="flex items-center gap-2">
                        <img :src="item.image" class="pos-item-img rounded-lg object-cover bg-gray-100">
                        <div class="pos-item-texts flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-[13px] leading-tight truncate" x-text="item.name"></p>
                            <p class="text-[11px] leading-tight text-gray-500" x-text="'Rs ' + item.price.toLocaleString()"></p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button @click="updateQty(item.id, item.qty - 1)" class="pos-qty-btn pos-qty-minus">−</button>
                            <span class="w-7 text-center font-bold text-sm" style="color: #0B1F3A;" x-text="item.qty"></span>
                            <button @click="updateQty(item.id, item.qty + 1)" class="pos-qty-btn pos-qty-plus">+</button>
                        </div>
                        <div class="text-right min-w-[65px]">
                            <p class="font-bold text-sm" style="color: #059669;" x-text="'Rs ' + (item.qty * item.price).toLocaleString()"></p>
                        </div>
                        <button @click="remove(index)" class="text-red-500 hover:text-red-600 transition flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>

            <div x-show="cart.length === 0" class="text-center py-4">
                <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                <p class="text-gray-500 text-sm">Cart is empty</p>
            </div>
        </div>

    </div>

    </div>

    {{-- ===== BOTTOM PAYMENT BAR (Design 5): Total / Discount / Received / Due / Change + actions ===== --}}
    <div class="pos-paybar shrink-0">
        <div id="dueCustomerWarning" class="hidden w-full rounded-lg px-3 py-1.5 text-[11px] font-semibold" style="background: #fff7ed; border: 1.5px solid #fed7aa; color: #9a3412;">
            Due (baqaya) ke liye pehle customer select karen — Walk-In ka due nahi rakha ja sakta.
        </div>

        {{-- Total Bill --}}
        <div class="min-w-0">
            <div class="pos-bb-label">Total Bill</div>
            <div class="pos-bb-amount" id="inlineTotal" style="color: #34d399;">Rs 0</div>
            <div class="pos-bb-sub">Subtotal <span id="inlineSubtotal">Rs 0</span>@if($discountEnabled ?? true)<span id="discountRow" style="display: none;"> · <span id="discountLabel">Discount</span> <span id="inlineDiscount" style="color: #fda4af; font-weight: 800;">− Rs 0</span></span>@endif</div>
        </div>

        {{-- Bill discount (Phase 4): Rs ya % — amount server khud ginta hai.
             Super Admin ne account ka 'pos_discount' module off kiya ho to
             ye poora hissa nazar hi nahi aata (server bhi reject karta hai). --}}
        @if($discountEnabled ?? true)
        <div class="min-w-0">
            <label for="discountInput" class="pos-bb-label block">Discount (Riaayat)</label>
            <div class="flex items-center gap-2">
                <div class="flex rounded-lg overflow-hidden border-2 border-gray-200 flex-shrink-0">
                    <button type="button" @click="discountType = 'amount'; recalculate()" class="px-2.5 py-1.5 text-xs font-extrabold" :style="discountType === 'amount' ? 'background: #10b981; color: #fff;' : 'background: #fff; color: #64748b;'">Rs</button>
                    <button type="button" @click="discountType = 'percent'; recalculate()" class="px-2.5 py-1.5 text-xs font-extrabold" :style="discountType === 'percent' ? 'background: #10b981; color: #fff;' : 'background: #fff; color: #64748b;'">%</button>
                </div>
                <div class="relative w-[110px]">
                    <span class="absolute left-2.5 top-1/2 -translate-y-1/2 font-bold text-sm" style="color: #dc2626;" x-text="discountType === 'percent' ? '%' : 'Rs'"></span>
                    <input type="number" id="discountInput" min="0" step="any" placeholder="0" x-model.number="discountValue" @input="recalculate()"
                        class="w-full pl-9 pr-2 py-1.5 text-lg font-extrabold border-2 border-gray-200 bg-white text-gray-900 rounded-lg focus:ring-2 focus:ring-rose-400 focus:border-transparent placeholder:text-gray-300">
                </div>
            </div>
            <div class="pos-bb-sub" x-show="discountAmount > 0" x-cloak x-text="'Discount Rs ' + discountAmount.toLocaleString() + ' lag gaya'"></div>
            <div class="pos-bb-sub" x-show="discountAmount <= 0">Koi discount nahi</div>
        </div>
        @endif

        {{-- Received (Wasool) — inline; walk-in change shows in the Change card --}}
        <div class="min-w-0">
            <label for="cashReceivedInput" class="pos-bb-label block">Received (Wasool)</label>
            <div class="relative w-[170px] max-w-full">
                <span class="absolute left-2.5 top-1/2 -translate-y-1/2 font-bold text-sm" style="color: #059669;">Rs</span>
                <input type="number" id="cashReceivedInput" min="0" step="10" placeholder="0"
                    class="w-full pl-9 pr-2 py-1.5 text-lg font-extrabold border-2 border-gray-200 bg-white text-gray-900 rounded-lg focus:ring-2 focus:ring-emerald-400 focus:border-transparent placeholder:text-gray-300">
            </div>
            <div class="flex gap-1.5 mt-1.5">
                <button type="button" class="pos-quick" onclick="posQuickCash('exact')">Exact</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(500)">+500</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(1000)">+1000</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(5000)">+5000</button>
            </div>
            <div class="pos-bb-sub pos-recv-caption">Received: <span id="inlineReceived" class="font-extrabold" style="color: #34d399;">Rs 0</span></div>
        </div>

        {{-- Due (Baqaya) --}}
        <div class="pos-bb-card">
            <div id="dueRow" class="pos-bb-card-inner">
                <div class="pos-bb-card-label" id="dueLabel">Due (Baqaya)</div>
                <div class="pos-bb-card-amount" id="dueAmount" style="color: #94a3b8;">Rs 0</div>
                <div class="pos-bb-card-sub">Customer se lene wali rakam</div>
            </div>
        </div>

        {{-- Change (Wapas) + one clear status line for the cashier --}}
        <div class="pos-bb-card">
            <div id="changeRow" class="pos-bb-card-inner">
                <div class="pos-bb-card-label" id="changeLabel">Change (Wapas)</div>
                <div class="pos-bb-card-amount" id="changeAmount" style="color: #94a3b8;">Rs 0</div>
                <div id="paymentStatusRow" class="mt-1 rounded-lg px-2 py-1 text-center text-[11px] font-bold leading-tight" style="background: #f1f5f9; color: #64748b;">Items add karen, phir payment karen</div>
            </div>
        </div>

        {{-- Action buttons: small, text only --}}
        <div class="pos-bb-actions">
            <div class="flex gap-1.5">
                <button @click="saveDraft()" class="pos-btn pos-btn-draft text-white font-bold">
                    <span x-show="!savingDraft">Draft</span>
                    <span x-show="savingDraft">Saving…</span>
                </button>
                <button @click="processCashPayment()" class="pos-btn pos-btn-cash text-white font-bold">
                    <span x-show="!processingCash">Cash</span>
                    <span x-show="processingCash">Processing…</span>
                </button>
                <button id="completeBtn" @click="completeOrder()" class="pos-btn pos-btn-complete text-white font-bold">
                    <span x-show="!placingOrder">Complete</span>
                    <span x-show="placingOrder">Processing…</span>
                </button>
            </div>
            <div class="pos-hint mt-1.5 text-center text-[10px]" style="color: #94a3b8;">Received likh kar Cash ya Complete dabayen · Enter do dafa = Complete · Draft baad ke liye save hota hai</div>
        </div>
    </div>
</div>

{{-- Alpine comes from the Vite bundle; SweetAlert2 is vendored locally. --}}
<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

@include('pos.partials.invoice-dialog')

<script>
    // ✅ Quick cash chips (inline payment): set amount + trigger calculation
    function posQuickCash(amount) {
        const input = document.getElementById('cashReceivedInput');
        if (!input) return;
        if (amount === 'exact') {
            input.value = posTotal;
        } else {
            input.value = (parseFloat(input.value) || 0) + amount;
        }
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
    }

    // ✅ Small toast messages (no big popups for success/info/errors)
    const posToastMixin = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2600,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    });

    function posToast(icon, title) {
        posToastMixin.fire({ icon: icon, title: title });
    }

    function posMoney(amount) {
        return 'Rs ' + Number(amount || 0).toLocaleString(undefined, {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
    }

    // Super Admin per-account switch: false ho to discount hamesha 0
    // rahega (box bhi render nahi hota, server bhi reject karta hai).
    const POS_DISCOUNT_ENABLED = @json($discountEnabled ?? true);

    // ✅ Global variables
    let posCart = [];
    let posTotal = 0;
    let posSubtotal = 0;
    let posDiscountAmount = 0;
    let posDiscountType = 'amount';
    let posDiscountValue = 0;
    let posItems = 0;
    let posCustomerId = '';
    let isProcessingPayment = false;
    let draftId = null;

    /* ============================================================ */
    /* ✅ SEARCHABLE CUSTOMER DROPDOWN                              */
    /* ============================================================ */
    const customerPanel = document.getElementById('customerPanel');
    const customerSearch = document.getElementById('customerSearch');
    const customerList = document.getElementById('customerList');
    const customerLabel = document.getElementById('customerLabel');
    const customerChevron = document.getElementById('customerChevron');
    const customerNoResult = document.getElementById('customerNoResult');
    const customerIdHidden = document.getElementById('customerIdHidden');

    function toggleCustomerDropdown() {
        const isOpen = !customerPanel.classList.contains('hidden');
        isOpen ? closeCustomerDropdown() : openCustomerDropdown();
    }

    function openCustomerDropdown() {
        customerPanel.classList.remove('hidden');
        customerChevron.classList.add('rotate-180');
        customerSearch.value = '';
        filterCustomers('');
        setTimeout(() => customerSearch.focus(), 50);
    }

    function closeCustomerDropdown() {
        customerPanel.classList.add('hidden');
        customerChevron.classList.remove('rotate-180');
    }

    function filterCustomers(query) {
        const q = query.toLowerCase().trim();
        const options = customerList.querySelectorAll('.customer-option');
        let visibleCount = 0;
        options.forEach(opt => {
            opt.classList.remove('bg-emerald-50');
            const name = (opt.dataset.name || '').toLowerCase();
            if (name.includes(q)) {
                opt.classList.remove('hidden');
                visibleCount++;
            } else {
                opt.classList.add('hidden');
            }
        });
        customerNoResult.classList.toggle('hidden', visibleCount > 0);
    }

    customerList.addEventListener('click', (e) => {
        const option = e.target.closest('.customer-option');
        if (!option) return;
        const id = option.dataset.id || '';
        const name = option.dataset.name || 'Walk-In Customer';

        customerIdHidden.value = id;
        customerLabel.textContent = name;
        customerLabel.classList.toggle('text-gray-400', !id);
        customerLabel.classList.toggle('text-gray-900', !!id);

        // Sync with Alpine's customerId (the POS component root, not the
        // first [x-data] on the page — the layout has its own Alpine roots)
        const alpineRoot = customerIdHidden.closest('[x-data]');
        if (alpineRoot && window.Alpine) {
            const data = Alpine.$data(alpineRoot);
            if (data) data.customerId = id;
        }
        window.posCustomerId = id;

        // Refresh the payment summary so the due warning updates immediately
        if (typeof calculateChangeGlobal === 'function') calculateChangeGlobal();

        closeCustomerDropdown();
    });

    customerSearch.addEventListener('input', (e) => filterCustomers(e.target.value));
    customerSearch.addEventListener('keydown', (e) => {
        const visible = Array.from(customerList.querySelectorAll('.customer-option:not(.hidden)'));
        if (!visible.length) return;
        let idx = visible.findIndex(o => o.classList.contains('bg-emerald-50'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-emerald-50');
            idx = (idx + 1) % visible.length;
            visible[idx].classList.add('bg-emerald-50');
            visible[idx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-emerald-50');
            idx = (idx - 1 + visible.length) % visible.length;
            visible[idx].classList.add('bg-emerald-50');
            visible[idx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (idx > -1) visible[idx].click();
        } else if (e.key === 'Escape') {
            closeCustomerDropdown();
        }
    });

    document.addEventListener('click', (e) => {
        const dropdown = document.getElementById('customerDropdown');
        if (dropdown && !dropdown.contains(e.target)) closeCustomerDropdown();
    });

    /* ============================================================ */
    /* ✅ SEARCHABLE CATEGORY DROPDOWN                              */
    /* ============================================================ */
    const categoryPanel = document.getElementById('categoryPanel');
    const categorySearch = document.getElementById('categorySearch');
    const categoryList = document.getElementById('categoryList');
    const categoryLabel = document.getElementById('categoryLabel');
    const categoryChevron = document.getElementById('categoryChevron');
    const categoryNoResult = document.getElementById('categoryNoResult');

    function toggleCategoryDropdown() {
        const isOpen = !categoryPanel.classList.contains('hidden');
        isOpen ? closeCategoryDropdown() : openCategoryDropdown();
    }

    function openCategoryDropdown() {
        categoryPanel.classList.remove('hidden');
        categoryChevron.classList.add('rotate-180');
        categorySearch.value = '';
        filterCategories('');
        setTimeout(() => categorySearch.focus(), 50);
    }

    function closeCategoryDropdown() {
        categoryPanel.classList.add('hidden');
        categoryChevron.classList.remove('rotate-180');
    }

    function filterCategories(query) {
        const q = query.toLowerCase().trim();
        const options = categoryList.querySelectorAll('.category-option');
        let visibleCount = 0;
        options.forEach(opt => {
            opt.classList.remove('bg-amber-50');
            const name = (opt.dataset.name || '').toLowerCase();
            if (name.includes(q)) {
                opt.classList.remove('hidden');
                visibleCount++;
            } else {
                opt.classList.add('hidden');
            }
        });
        categoryNoResult.classList.toggle('hidden', visibleCount > 0);
    }

    categoryList.addEventListener('click', (e) => {
        const option = e.target.closest('.category-option');
        if (!option) return;
        const id = option.dataset.id || '';
        const name = option.dataset.name || 'All Categories';

        categoryLabel.textContent = name;

        // Reload POS with the selected category
        const url = new URL('{{ route("pos.index") }}', window.location.origin);
        if (id) {
            url.searchParams.set('category_id', id);
        }
        window.location.href = url.toString();
    });

    categorySearch.addEventListener('input', (e) => filterCategories(e.target.value));
    categorySearch.addEventListener('keydown', (e) => {
        const visible = Array.from(categoryList.querySelectorAll('.category-option:not(.hidden)'));
        if (!visible.length) return;
        let idx = visible.findIndex(o => o.classList.contains('bg-amber-50'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-amber-50');
            idx = (idx + 1) % visible.length;
            visible[idx].classList.add('bg-amber-50');
            visible[idx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-amber-50');
            idx = (idx - 1 + visible.length) % visible.length;
            visible[idx].classList.add('bg-amber-50');
            visible[idx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (idx > -1) visible[idx].click();
        } else if (e.key === 'Escape') {
            closeCategoryDropdown();
        }
    });

    document.addEventListener('click', (e) => {
        const dropdown = document.getElementById('categoryDropdown');
        if (dropdown && !dropdown.contains(e.target)) closeCategoryDropdown();
    });

    /* ============================================================ */
    /* ✅ Alpine.js component                                       */
    /* ============================================================ */
    function pos() {
        return {
            cart: [],
            total: 0,
            subtotal: 0,
            discountType: 'amount',
            discountValue: 0,
            discountAmount: 0,
            items: 0,
            searchResults: [],
            showSearchDropdown: false,
            customerId: '',
            placingOrder: false,
            savingDraft: false,
            processingCash: false,
            enterPressCount: 0,
            enterTimer: null,
            receivedTouched: false,

            showSuccessToast(message) {
                posToast('success', message);
            },

            showErrorToast(message) {
                posToast('error', message);
            },

            showWarningToast(message) {
                posToast('warning', message);
            },

            playBeep(type) {
                try {
                    const audioContext = new(window.AudioContext || window.webkitAudioContext)();
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();
                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);
                    if (type === 'error') {
                        oscillator.frequency.value = 440;
                        gainNode.gain.value = 0.5;
                        oscillator.type = 'sine';
                        oscillator.start();
                        gainNode.gain.exponentialRampToValueAtTime(0.00001, audioContext.currentTime + 0.5);
                        oscillator.stop(audioContext.currentTime + 0.5);
                    } else {
                        oscillator.frequency.value = 880;
                        gainNode.gain.value = 0.3;
                        oscillator.type = 'sine';
                        oscillator.start();
                        gainNode.gain.exponentialRampToValueAtTime(0.00001, audioContext.currentTime + 0.2);
                        oscillator.stop(audioContext.currentTime + 0.2);
                    }
                    setTimeout(() => {
                        audioContext.close();
                    }, 500);
                } catch (e) {
                }
            },

            init() {
                const savedDiscount = POS_DISCOUNT_ENABLED ? localStorage.getItem('pos_discount') : null;
                if (savedDiscount) {
                    try {
                        const d = JSON.parse(savedDiscount);
                        this.discountType = d.type === 'percent' ? 'percent' : 'amount';
                        this.discountValue = parseFloat(d.value) || 0;
                    } catch (e) {}
                }

                const savedCart = localStorage.getItem('pos_cart');
                if (savedCart) {
                    this.cart = JSON.parse(savedCart);
                    this.recalculate();
                    updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
                }

                @if(isset($selectedCustomerId) && $selectedCustomerId)
                    this.customerId = '{{ $selectedCustomerId }}';
                    const opt = customerList.querySelector(`.customer-option[data-id="{{ $selectedCustomerId }}"]`);
                    if (opt) {
                        customerLabel.textContent = opt.dataset.name;
                        customerLabel.classList.remove('text-gray-400');
                        customerLabel.classList.add('text-gray-900');
                        customerIdHidden.value = '{{ $selectedCustomerId }}';
                    }
                @endif

                @if(isset($draftData) && $draftData)
                    const draftData = @json($draftData);
                    this.cart = draftData.items;
                    this.customerId = draftData.customer_id || '';
                    this.discountType = draftData.discount_type === 'percent' ? 'percent' : 'amount';
                    this.discountValue = POS_DISCOUNT_ENABLED ? (parseFloat(draftData.discount_value) || 0) : 0;
                    this.recalculate();
                    this.saveCart();

                    if (draftData.customer_id) {
                        const opt = customerList.querySelector(`.customer-option[data-id="${draftData.customer_id}"]`);
                        if (opt) {
                            customerLabel.textContent = opt.dataset.name;
                            customerLabel.classList.remove('text-gray-400');
                            customerLabel.classList.add('text-gray-900');
                            customerIdHidden.value = draftData.customer_id;
                        }
                    }

                    posToast('info', 'Draft order loaded successfully. You can continue or complete the order.');
                @endif

                document.addEventListener('keydown', (e) => {
                    const invoiceOpen = document.getElementById('invoiceModal')?.classList.contains('open');
                    if (invoiceOpen) return;

                    // Enter inside the Received box completes the sale inline.
                    if (e.key === 'Enter' && e.target && e.target.id === 'cashReceivedInput') {
                        e.preventDefault();
                        this.completeOrder();
                        return;
                    }

                    // Enter inside the Discount box just moves to Received.
                    if (e.key === 'Enter' && e.target && e.target.id === 'discountInput') {
                        e.preventDefault();
                        this.recalculate();
                        document.getElementById('cashReceivedInput')?.focus();
                        return;
                    }

                    if (e.key === 'Enter' && this.cart.length > 0) {
                        this.enterPressCount++;
                        if (this.enterPressCount === 1) {
                            this.enterTimer = setTimeout(() => {
                                this.enterPressCount = 0;
                            }, 500);
                        } else if (this.enterPressCount >= 2) {
                            clearTimeout(this.enterTimer);
                            this.enterPressCount = 0;
                            e.preventDefault();
                            this.completeOrder();
                        }
                    }
                });

                document.addEventListener('click', (e) => {
                    if (!e.target.closest('.relative.mt-2')) {
                        this.showSearchDropdown = false;
                    }
                });

                document.getElementById('cashReceivedInput').addEventListener('input', () => {
                    this.receivedTouched = true;
                    calculateChangeGlobal();
                });

                calculateChangeGlobal();

                // After a completed sale: clear the cart in place — no page
                // reload, cashier stays on the POS.
                document.addEventListener('pos-order-completed', () => {
                    this.resetCart();
                    resetCustomerSelection();
                });
            },

            saveCart() {
                localStorage.setItem('pos_cart', JSON.stringify(this.cart));
                localStorage.setItem('pos_discount', JSON.stringify({
                    type: this.discountType,
                    value: parseFloat(this.discountValue) || 0
                }));
                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
            },

            resetCart() {
                this.cart = [];
                this.total = 0;
                this.subtotal = 0;
                this.discountType = 'amount';
                this.discountValue = 0;
                this.discountAmount = 0;
                this.items = 0;
                this.customerId = '';
                localStorage.removeItem('pos_cart');
                localStorage.removeItem('pos_discount');
                updateGlobalVariables(this.cart, 0, 0, '');
                this.receivedTouched = false;
                resetInlinePayment();
                draftId = null;
            },

            addProduct(id, name, price, image, currentStock) {
                if (currentStock <= 0) {
                    this.playBeep('error');
                    posToast('warning', `"${name}" is currently out of stock.`);
                    return false;
                }

                this.playBeep('success');
                const existingItem = this.cart.find(p => p.id === id);

                if (existingItem) {
                    if (currentStock && existingItem.qty + 1 > currentStock) {
                        this.playBeep('error');
                        posToast('warning', `Only ${currentStock} items available in stock for "${name}".`);
                        return false;
                    }
                    existingItem.qty++;
                } else {
                    this.cart.push({
                        id: id,
                        name: name,
                        price: price,
                        qty: 1,
                        image: image || '{{ asset('images/product-placeholder.svg') }}',
                        maxStock: currentStock || 999
                    });
                }

                this.cart = [...this.cart];
                this.recalculate();
                this.saveCart();
                this.showSuccessToast(`${name} added to cart`);
                this.showSearchDropdown = false;
                this.searchResults = [];
                this.$refs.barcode.value = '';
                return true;
            },

            searchProduct() {
                const query = this.$refs.barcode.value.trim();
                if (!query || query.length < 2) {
                    this.searchResults = [];
                    this.showSearchDropdown = false;
                    return;
                }
                fetch(`/pos/search?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(res => {
                        if (res && res.length > 0) {
                            this.searchResults = res.map(p => ({
                                id: p.id,
                                name: p.name,
                                barcode: p.barcode || 'N/A',
                                sku: p.sku,
                                price: p.price,
                                current_stock: p.current_stock || 0,
                                image: p.image || '{{ asset('images/product-placeholder.svg') }}'
                            }));
                            this.showSearchDropdown = true;
                        } else {
                            this.searchResults = [];
                            this.showSearchDropdown = false;
                            this.showWarningToast('Product not found!');
                        }
                    })
                    .catch(error => {
                        console.error('Search error:', error);
                        this.searchResults = [];
                        this.showSearchDropdown = false;
                        this.showErrorToast('Error searching for product');
                    });
            },

            scanBarcode() {
                const query = this.$refs.barcode.value.trim();
                if (!query) {
                    this.playBeep('error');
                    return;
                }
                fetch(`/pos/search?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(res => {
                        if (!res || res.length === 0) {
                            this.playBeep('error');
                            posToast('error', `No product found with barcode: ${query}`);
                            this.$refs.barcode.value = '';
                            this.searchResults = [];
                            this.showSearchDropdown = false;
                            return;
                        }
                        if (res.length === 1) {
                            const product = res[0];
                            if (product.current_stock <= 0) {
                                this.playBeep('error');
                                posToast('warning', `"${product.name}" is currently out of stock.`);
                                this.$refs.barcode.value = '';
                                this.searchResults = [];
                                this.showSearchDropdown = false;
                                return;
                            }
                            this.addProduct(product.id, product.name, product.price, product.image, product.current_stock);
                            this.$refs.barcode.value = '';
                            this.searchResults = [];
                            this.showSearchDropdown = false;
                        } else {
                            this.searchResults = res.map(p => ({
                                id: p.id,
                                name: p.name,
                                barcode: p.barcode || 'N/A',
                                sku: p.sku,
                                price: p.price,
                                current_stock: p.current_stock || 0,
                                image: p.image || '{{ asset('images/product-placeholder.svg') }}'
                            }));
                            this.showSearchDropdown = true;
                        }
                    })
                    .catch(error => {
                        console.error('Scan error:', error);
                        this.playBeep('error');
                        posToast('error', 'Error scanning product. Please try again.');
                        this.$refs.barcode.value = '';
                    });
            },

            selectSearchResult(product) {
                if (product.current_stock <= 0) {
                    this.playBeep('error');
                    posToast('warning', `"${product.name}" is currently out of stock.`);
                    this.$refs.barcode.value = '';
                    this.searchResults = [];
                    this.showSearchDropdown = false;
                    return;
                }
                this.addProduct(product.id, product.name, product.price, product.image, product.current_stock);
                this.$refs.barcode.value = '';
                this.searchResults = [];
                this.showSearchDropdown = false;
            },

            updateQty(id, newQty) {
                if (newQty <= 0) {
                    this.cart = this.cart.filter(item => item.id !== id);
                } else {
                    const item = this.cart.find(item => item.id === id);
                    if (item) {
                        if (item.maxStock && newQty > item.maxStock) {
                            this.playBeep('error');
                            posToast('warning', `Only ${item.maxStock} items available in stock for "${item.name}".`);
                            return false;
                        }
                        item.qty = newQty;
                    }
                }
                this.cart = [...this.cart];
                this.recalculate();
                this.saveCart();
            },

            remove(index) {
                this.cart.splice(index, 1);
                this.cart = [...this.cart];
                this.recalculate();
                this.saveCart();
            },

            recalculate() {
                this.subtotal = 0;
                this.items = 0;
                if (this.cart && this.cart.length > 0) {
                    this.cart.forEach(i => {
                        this.subtotal += (i.qty || 0) * (i.price || 0);
                        this.items += (i.qty || 0);
                    });
                }
                this.subtotal = Math.round(this.subtotal * 100) / 100;

                // Bill discount (Phase 4): % capped at 100, amount capped
                // at the subtotal — the server recomputes the same way.
                // Discount module off ho to discount hamesha 0.
                let dv = parseFloat(this.discountValue) || 0;
                if (dv < 0 || !POS_DISCOUNT_ENABLED) { dv = 0; this.discountValue = 0; }
                let da = this.discountType === 'percent'
                    ? this.subtotal * Math.min(dv, 100) / 100
                    : dv;
                this.discountAmount = Math.round(Math.min(Math.max(da, 0), this.subtotal) * 100) / 100;
                this.total = Math.round((this.subtotal - this.discountAmount) * 100) / 100;

                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
                this.syncReceivedInput();
                calculateChangeGlobal();
            },

            // Until the cashier types an amount, Received follows the bill
            // total (full payment). Once typed, the entered amount stays.
            syncReceivedInput() {
                const input = document.getElementById('cashReceivedInput');
                if (!input || this.receivedTouched) return;
                input.value = this.total > 0 ? this.total : '';
            },

            async saveDraft() {
                if (this.cart.length === 0) {
                    posToast('warning', 'Add items to cart before saving as draft.');
                    return;
                }

                this.savingDraft = true;

                try {
                    const response = await fetch('{{ route("pos.draft.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            items: this.cart,
                            customer_id: this.customerId,
                            total: this.total,
                            discount_type: this.discountType,
                            discount_value: parseFloat(this.discountValue) || 0
                        })
                    });

                    const data = await response.json();

                    if (data.success) {
                        draftId = data.draft_id;
                        this.resetCart();
                        localStorage.removeItem('pos_cart');
                        customerIdHidden.value = '';
                        customerLabel.textContent = 'Walk-In Customer';
                        customerLabel.classList.add('text-gray-400');
                        customerLabel.classList.remove('text-gray-900');

                        posToast('success', 'Order saved as draft and removed from POS. You can view it in Drafts.');
                    } else {
                        posToast('error', data.message || 'Error saving draft.');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    posToast('error', 'Error saving draft. Please try again.');
                } finally {
                    this.savingDraft = false;
                }
            },

            async processCashPayment() {
                if (this.cart.length === 0) {
                    posToast('warning', 'Add items to cart before payment.');
                    return;
                }

                if (this.processingCash || isProcessingPayment) {
                    return;
                }

                // Cash = full payment. If a received amount is entered it is
                // used (change/wapas shows inline); otherwise the bill total
                // is taken as received.
                const entered = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
                const received = entered > 0 ? entered : this.total;

                if (received < this.total) {
                    calculateChangeGlobal();
                    posToast('warning', 'Cash ke liye poori rakam chahiye — due ke liye customer select karke Complete dabayen');
                    return;
                }

                const change = received - this.total;

                // No loading popup — the Cash button itself shows progress.
                this.processingCash = true;
                isProcessingPayment = true;

                try {
                    const response = await fetch('{{ route("pos.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            total: this.total,
                            items: JSON.stringify(this.cart),
                            customer_id: this.customerId,
                            // Send the amount actually received; the server
                            // caps paid at the bill total and reports change.
                            paid_amount: received,
                            remaining_balance: 0,
                            payment_type: 'cash',
                            discount_type: this.discountType,
                            discount_value: parseFloat(this.discountValue) || 0,
                            draft_id: draftId || null
                        })
                    });

                    const data = await response.json();

                    if (data.success) {
                        this.resetCart();
                        draftId = null;
                        localStorage.removeItem('pos_cart');
                        resetCustomerSelection();

                        // Invoice dialog (in-page, no new tab) + small success toast.
                        openInvoiceDialog(data.order_id, { change: parseFloat(data.change) || change });
                        const discountAmt = parseFloat(data.discount_amount) || 0;
                        let cashMessage = `Order #${data.order_id} completed`;
                        if (discountAmt > 0) cashMessage += ` — Discount ${posMoney(discountAmt)}`;
                        cashMessage += change > 0
                            ? ` — Change (Wapas) ${posMoney(change)}`
                            : ' — Full payment received';
                        posToast('success', cashMessage);
                        this.processingCash = false;
                        isProcessingPayment = false;
                    } else {
                        posToast('error', data.message || 'Error processing payment.');
                        this.processingCash = false;
                        isProcessingPayment = false;
                    }
                } catch (error) {
                    console.error('Error:', error);
                    posToast('error', 'Error processing payment. Please try again.');
                    this.processingCash = false;
                    isProcessingPayment = false;
                }
            },

            completeOrder() {
                if (this.cart.length === 0) {
                    posToast('warning', 'Add items to cart before completing order.');
                    return;
                }
                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
                processPayment();
            }
        }
    }

    function updateGlobalVariables(cart, total, items, customerId) {
        window.posCart = cart;
        window.posTotal = total;
        window.posItems = items;
        window.posCustomerId = customerId;
        const data = posAlpineData();
        window.posSubtotal = data ? data.subtotal : total;
        window.posDiscountAmount = data ? data.discountAmount : 0;
        window.posDiscountType = data ? data.discountType : 'amount';
        window.posDiscountValue = data ? (parseFloat(data.discountValue) || 0) : 0;
    }

    // ✅ Back to Walk-In after a completed sale / draft save
    function resetCustomerSelection() {
        if (customerIdHidden) customerIdHidden.value = '';
        if (customerLabel) {
            customerLabel.textContent = 'Walk-In Customer';
            customerLabel.classList.add('text-gray-400');
            customerLabel.classList.remove('text-gray-900');
        }
        window.posCustomerId = '';
    }

    // ✅ Clear the inline Received box after a completed sale / draft
    function resetInlinePayment() {
        const input = document.getElementById('cashReceivedInput');
        if (input) input.value = '';
        calculateChangeGlobal();
    }

    function posAlpineData() {
        const root = document.querySelector('[x-data="pos()"]');
        return (root && window.Alpine) ? Alpine.$data(root) : null;
    }

    // ✅ Live inline payment summary: Total / Received / Due (Baqaya) /
    // Change (Wapas) — always visible in the cart panel.
    function calculateChangeGlobal() {
        const input = document.getElementById('cashReceivedInput');
        if (!input) return;
        const received = parseFloat(input.value) || 0;
        const total = window.posTotal || 0;
        const due = Math.max(total - received, 0);
        const change = Math.max(received - total, 0);
        const hasCustomer = !!(window.posCustomerId);

        const totalEl = document.getElementById('inlineTotal');
        const subtotalEl = document.getElementById('inlineSubtotal');
        const discountRow = document.getElementById('discountRow');
        const discountLabel = document.getElementById('discountLabel');
        const discountEl = document.getElementById('inlineDiscount');
        const receivedEl = document.getElementById('inlineReceived');
        const dueRow = document.getElementById('dueRow');
        const dueLabel = document.getElementById('dueLabel');
        const dueAmountEl = document.getElementById('dueAmount');
        const changeRow = document.getElementById('changeRow');
        const changeLabel = document.getElementById('changeLabel');
        const changeAmountEl = document.getElementById('changeAmount');
        const statusRow = document.getElementById('paymentStatusRow');
        const dueWarning = document.getElementById('dueCustomerWarning');

        if (totalEl) totalEl.textContent = posMoney(total);
        if (subtotalEl) subtotalEl.textContent = posMoney(window.posSubtotal ?? total);

        // Discount row: visible only when a discount is applied
        const discount = window.posDiscountAmount || 0;
        if (discountRow) discountRow.style.display = discount > 0 ? '' : 'none';
        if (discountEl) discountEl.textContent = '− ' + posMoney(discount);
        if (discountLabel) {
            discountLabel.textContent = (window.posDiscountType === 'percent' && discount > 0)
                ? `Discount (${window.posDiscountValue}%)`
                : 'Discount';
        }

        if (receivedEl) receivedEl.textContent = posMoney(received);

        // Due (Baqaya): red + highlighted when money is still to collect
        if (dueAmountEl) {
            dueAmountEl.textContent = posMoney(due);
            dueAmountEl.style.color = due > 0 ? '#dc2626' : '#94a3b8';
        }
        if (dueLabel) dueLabel.style.color = due > 0 ? '#b91c1c' : '#64748b';
        if (dueRow) dueRow.style.background = due > 0 ? '#fef2f2' : 'transparent';

        // Change (Wapas): green + highlighted when money goes back
        if (changeAmountEl) {
            changeAmountEl.textContent = posMoney(change);
            changeAmountEl.style.color = change > 0 ? '#047857' : '#94a3b8';
        }
        if (changeLabel) changeLabel.style.color = change > 0 ? '#047857' : '#64748b';
        if (changeRow) changeRow.style.background = change > 0 ? '#ecfdf5' : 'transparent';

        // One clear status line for the cashier
        if (statusRow) {
            if (total <= 0) {
                statusRow.style.background = '#f1f5f9';
                statusRow.style.color = '#64748b';
                statusRow.textContent = 'Items add karen, phir payment karen';
            } else if (due > 0) {
                statusRow.style.background = '#fef2f2';
                statusRow.style.color = '#b91c1c';
                statusRow.textContent = hasCustomer
                    ? `⚠️ Due (Baqaya): ${posMoney(due)} — customer ke ledger mein chala jayega`
                    : `⚠️ Due (Baqaya): ${posMoney(due)} — pehle customer select karen`;
            } else if (change > 0) {
                statusRow.style.background = '#ecfdf5';
                statusRow.style.color = '#047857';
                statusRow.textContent = `🔄 Customer ko ${posMoney(change)} wapas karen`;
            } else {
                statusRow.style.background = '#ecfdf5';
                statusRow.style.color = '#047857';
                statusRow.textContent = '✅ Full Payment — koi baqaya nahi';
            }
        }

        if (dueWarning) {
            dueWarning.classList.toggle('hidden', !(total > 0 && due > 0 && !hasCustomer));
        }
    }

    function processPayment() {
        if (isProcessingPayment) return;

        const total = window.posTotal || 0;
        const cart = window.posCart || [];
        const customerId = window.posCustomerId || '';

        if (cart.length === 0) {
            posToast('error', 'Please add items to cart before payment.');
            return;
        }

        // Empty Received box = full payment (the box auto-follows the total
        // until the cashier types an amount).
        let received = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
        if (received <= 0) received = total;

        const paidAmount = received > total ? total : received;
        const remainingBalance = received < total ? total - received : 0;
        const changeAmount = received > total ? received - total : 0;

        // ✅ Due (baqaya) needs a customer — Walk-In must pay in full.
        if (remainingBalance > 0 && !customerId) {
            calculateChangeGlobal();
            posToast('warning', 'Due ke liye pehle customer select karen');
            return;
        }

        isProcessingPayment = true;
        const data = posAlpineData();
        if (data) data.placingOrder = true;
        const completeBtn = document.getElementById('completeBtn');
        if (completeBtn) completeBtn.disabled = true;

        fetch('{{ route("pos.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    total: total,
                    items: JSON.stringify(cart),
                    customer_id: customerId,
                    // Send the amount actually received; the server caps
                    // paid at the bill total and reports the change.
                    paid_amount: received,
                    remaining_balance: remainingBalance,
                    payment_type: 'cash',
                    discount_type: window.posDiscountType || 'amount',
                    discount_value: window.posDiscountValue || 0,
                    draft_id: draftId || null
                })
            })
            .then(response => response.json())
            .then(result => {
                isProcessingPayment = false;
                if (data) data.placingOrder = false;
                if (completeBtn) completeBtn.disabled = false;
                if (result.success) {
                    // Invoice opens as an in-page dialog (no new tab). After
                    // printing, the dialog closes and the cashier is back on
                    // the sale create screen for the next sale.
                    openInvoiceDialog(result.order_id, { change: parseFloat(result.change) || 0 });

                    // Small success toast only — no popup, no page reload.
                    const due = parseFloat(result.remaining_balance) || 0;
                    const discountAmt = parseFloat(result.discount_amount) || 0;
                    let message = `Order #${result.order_id} completed`;
                    if (discountAmt > 0) {
                        message += ` — Discount ${posMoney(discountAmt)}`;
                    }
                    const serverChange = parseFloat(result.change) || 0;
                    if (due > 0) {
                        message += ` — Due (Baqaya) ${posMoney(due)}`;
                    } else if (serverChange > 0) {
                        message += ` — Change (Wapas) ${posMoney(serverChange)}`;
                    } else {
                        message += ' — Full payment received';
                    }
                    posToast('success', message);

                    localStorage.removeItem('pos_cart');
                    document.dispatchEvent(new CustomEvent('pos-order-completed'));
                } else {
                    posToast('error', result.message || 'Error placing order. Please try again.');
                }
            })
            .catch(error => {
                isProcessingPayment = false;
                if (data) data.placingOrder = false;
                if (completeBtn) completeBtn.disabled = false;
                console.error('Error:', error);
                posToast('error', 'Error placing order. Please try again.');
            });
    }

</script>

<style>
    [x-cloak] { display: none; }
    .transition { transition: all 0.2s ease-in-out; }

    ::-webkit-scrollbar { width: 6px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] { -moz-appearance: textfield; }

    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .flex-1.overflow-y-auto::-webkit-scrollbar { width: 4px; }
    .flex-1.overflow-y-auto::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb { background: #c3d2e0; border-radius: 10px; }
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb:hover { background: #9db4c8; }
</style>

@endsection