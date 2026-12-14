@extends('layouts.app')

@section('content')

<style>
    /* ===== POS BUTTON DESIGN SYSTEM (deep navy + emerald) ===== */
    [x-cloak] { display: none !important; }
    .pos-panel-head { background: linear-gradient(90deg, #0B1F3A 0%, #0E2A4A 100%); }
    .pos-btn { border: none; cursor: pointer; transition: all .18s ease; }
    .pos-btn:active { transform: scale(.96); }
    .pos-btn-complete {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        box-shadow: 0 10px 22px rgba(16,185,129,.38) !important;
        border-radius: 12px !important; font-size: 15px !important; padding-top: .8rem !important; padding-bottom: .8rem !important;
    }
    .pos-btn-complete:hover { background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; box-shadow: 0 14px 28px rgba(16,185,129,.45) !important; transform: translateY(-1px); }
    .pos-btn-cash {
        background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%) !important;
        box-shadow: 0 8px 18px rgba(20,184,166,.32) !important;
        border-radius: 12px !important; padding-top: .8rem !important; padding-bottom: .8rem !important;
    }
    .pos-btn-cash:hover { background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%) !important; transform: translateY(-1px); }
    .pos-btn-draft {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
        box-shadow: 0 8px 18px rgba(245,158,11,.32) !important;
        border-radius: 12px !important; padding-top: .8rem !important; padding-bottom: .8rem !important;
    }
    .pos-btn-draft:hover { background: linear-gradient(135deg, #d97706 0%, #b45309 100%) !important; transform: translateY(-1px); }
    .pos-btn-return { background: linear-gradient(135deg, #f43f5e, #e11d48) !important; box-shadow: 0 6px 14px rgba(244,63,94,.35) !important; border-radius: 10px !important; }
    .pos-btn-return:hover { background: linear-gradient(135deg, #e11d48, #be123c) !important; }
    .pos-btn-clear {
        background: rgba(255,255,255,.08); color: #fda4af; border: 1px solid rgba(244,63,94,.45);
        border-radius: 10px; font-size: 11px; font-weight: 700; padding: .3rem .6rem;
    }
    .pos-btn-clear:hover { background: rgba(244,63,94,.2); color: #fff; }
    .pos-qty-btn {
        width: 2rem; height: 2rem; border-radius: 9999px; font-size: 15px; font-weight: 800; line-height: 1;
        display: inline-flex; align-items: center; justify-content: center; transition: all .15s ease; cursor: pointer;
    }
    .pos-qty-btn:active { transform: scale(.88); }
    .pos-qty-minus { background: #fff1f2; color: #e11d48; border: 1.5px solid #fecdd3; }
    .pos-qty-minus:hover { background: #ffe4e6; border-color: #fda4af; }
    .pos-qty-plus { background: #ecfdf5; color: #059669; border: 1.5px solid #a7e8cd; }
    .pos-qty-plus:hover { background: #d1fae5; border-color: #6ee7b7; }
    .pos-add-pill {
        display: inline-flex; align-items: center; gap: 4px; margin-top: 6px;
        background: linear-gradient(135deg, #10b981, #059669); color: #fff;
        font-size: 11px; font-weight: 800; padding: 4px 12px; border-radius: 9999px;
        box-shadow: 0 5px 12px rgba(16,185,129,.3); transition: all .15s ease;
    }
    .group:hover .pos-add-pill { box-shadow: 0 8px 16px rgba(16,185,129,.42); transform: translateY(-1px); }
    .pos-chip-btn {
        border-radius: 9999px; font-weight: 700; transition: all .15s ease; cursor: pointer;
    }
    .pos-chip-btn:active { transform: scale(.94); }
    .pos-quick {
        flex: 1; padding: .55rem 0; border-radius: 10px; font-size: 13px; font-weight: 800;
        background: #ecfdf5; color: #047857; border: 1.5px solid #a7e8cd; transition: all .15s ease; cursor: pointer;
    }
    .pos-quick:hover { background: #d1fae5; border-color: #10b981; }
    .pos-quick:active { transform: scale(.95); }
    .pos-pay-btn {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        box-shadow: 0 12px 26px rgba(16,185,129,.4) !important; border-radius: 14px !important; font-size: 16px !important;
    }
    .pos-pay-btn:hover { background: linear-gradient(135deg, #059669 0%, #047857 100%) !important; transform: translateY(-1px); }
    .pos-card { border-radius: 14px !important; }
    .pos-card:hover { border-color: #6ee7b7 !important; box-shadow: 0 12px 24px rgba(11,31,58,.12) !important; }
    .pos-search-add { background: linear-gradient(135deg,#10b981,#059669) !important; font-weight: 700; box-shadow: 0 4px 10px rgba(16,185,129,.3); }
    .pos-search-add:hover { background: linear-gradient(135deg,#059669,#047857) !important; }
</style>

<div class="flex gap-5 p-5 h-screen" style="background: #F6F8FB;" x-data="pos()" x-init="init">

    <!-- LEFT PANEL -->
    <div class="w-2/5 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden">

        <!-- Header - Current Order with Actions -->
        <div class="pos-panel-head px-4 py-2.5 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="rounded-full p-1" style="background: rgba(16,185,129,.22); border: 1px solid rgba(16,185,129,.45);">
                    <svg class="w-4 h-4" style="color: #34d399;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6M17 13l1.5 6M9 21h6"></path>
                    </svg>
                </div>
                <h2 class="text-white font-semibold text-sm">Current Order</h2>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" style="background: rgba(16,185,129,.22); color: #6ee7b7; border: 1px solid rgba(16,185,129,.45);" x-text="items + ' items'"></span>
                <button type="button" x-show="cart.length > 0" x-cloak
                    @click="if (confirm('Clear the whole cart?')) { cart = []; }"
                    class="pos-btn pos-btn-clear flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    Clear
                </button>
                <a href="{{ route('sale-returns.create') }}"
                    class="pos-btn pos-btn-return group flex items-center gap-1.5 px-2.5 py-1 text-white text-[11px] font-semibold transition-all duration-200 hover:scale-105">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                    <span>Sales Return</span>
                </a>
            </div>
        </div>

        {{-- ✅ SEARCHABLE CUSTOMER DROPDOWN --}}
        <div class="p-2.5 border-b border-gray-100 bg-gray-50/50">
            <div class="flex items-center gap-2">
                <div class="bg-blue-50 rounded-full p-1.5 flex-shrink-0 border border-blue-100">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                    class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-blue-400 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>
                        <ul id="customerList" class="max-h-56 overflow-y-auto py-1">
                            <li data-id="" data-name="Walk-In Customer" class="customer-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-blue-50 transition">
                                Walk-In Customer
                            </li>
                            @foreach($customers as $customer)
                            <li data-id="{{ $customer->id }}" data-name="{{ $customer->name }}" class="customer-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-blue-50 transition">
                                {{ $customer->name }}
                            </li>
                            @endforeach
                            <li id="customerNoResult" class="hidden px-4 py-2 text-sm text-gray-400 italic text-center">No customers found</li>
                        </ul>
                    </div>
                </div>

                <a href="{{ route('customers.create') }}?redirect=pos" 
                    class="bg-gradient-to-r from-emerald-600 to-emerald-700 hover:from-emerald-700 hover:to-emerald-800 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition flex items-center gap-1 shadow-md hover:shadow-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Add
                </a>
            </div>

            {{-- Hidden input that Alpine uses --}}
            <input type="hidden" x-model="customerId" id="customerIdHidden">
        </div>

        <!-- Barcode Search -->
        <div class="p-2.5 border-b border-gray-100 bg-gray-50/50">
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
                            class="flex items-center gap-3 px-4 py-2 hover:bg-emerald-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition">
                            <img :src="product.image" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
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

        <!-- Cart Items Area -->
        <div class="flex-1 overflow-y-auto p-3 bg-gray-50/30">
            <template x-for="(item, index) in cart" :key="item.id">
                <div class="bg-white rounded-lg p-2 mb-1.5 shadow-sm hover:shadow-md transition border border-gray-200">
                    <div class="flex items-center gap-2">
                        <img :src="item.image" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm truncate" x-text="item.name"></p>
                            <p class="text-xs text-gray-500" x-text="'Rs ' + item.price.toLocaleString()"></p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button @click="updateQty(item.id, item.qty - 1)" class="pos-qty-btn pos-qty-minus">−</button>
                            <span class="w-8 text-center font-bold text-sm" style="color: #0B1F3A;" x-text="item.qty"></span>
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

            <div x-show="cart.length === 0" class="text-center py-8">
                <svg class="w-16 h-16 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
                <p class="text-gray-500 text-sm">Cart is empty</p>
            </div>
        </div>

        <!-- Totals & Action Buttons -->
        <div class="border-t border-gray-200 p-3 bg-white">
            <!-- Total -->
            <div class="flex justify-between items-center mb-3 px-1">
                <span class="font-semibold text-sm" style="color: #0B1F3A;">Total Amount</span>
                <span class="text-2xl font-extrabold" style="color: #059669;" x-text="'Rs ' + total.toLocaleString()"></span>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-2">
                <!-- Draft Button -->
                <button @click="saveDraft()"
                    class="pos-btn pos-btn-draft flex-1 text-white py-2 px-2 font-semibold flex items-center justify-center gap-2 text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    <span x-show="!savingDraft">Draft</span>
                    <span x-show="savingDraft">
                        <svg class="animate-spin h-4 w-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>

                <!-- Cash Button -->
                <button @click="processCashPayment()"
                    class="pos-btn pos-btn-cash flex-1 text-white py-2 px-2 font-semibold flex items-center justify-center gap-2 text-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span x-show="!processingCash">Cash</span>
                    <span x-show="processingCash">
                        <svg class="animate-spin h-4 w-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>

                <!-- Complete Order Button -->
                <button @click="completeOrder"
                    class="pos-btn pos-btn-complete flex-1 text-white py-2 font-bold flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span x-show="!placingOrder">Complete</span>
                    <span x-show="placingOrder">
                        <svg class="animate-spin h-4 w-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </span>
                </button>
            </div>

            <!-- Keyboard Shortcut Hint -->
            <div class="mt-1.5 text-center text-[10px] text-gray-500">Press Enter Twice To Complete Orders | Draft saves for later</div>
        </div>
    </div>

    <!-- RIGHT PANEL - Products Catalog -->
    <div class="w-3/5 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden">

        <!-- Header -->
        <div class="pos-panel-head px-5 py-3 flex justify-between items-center">
            <h2 class="text-white font-bold text-base flex items-center gap-2">
                <svg class="w-5 h-5" style="color: #34d399;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                Products Catalog
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('pos.history') }}"
                    class="pos-chip-btn flex items-center gap-1.5 px-3 py-1.5 text-xs" style="background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.3);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                    </svg>
                    Transactions
                </a>
                <a href="{{ route('pos.drafts') }}"
                    class="pos-chip-btn flex items-center gap-1.5 px-3 py-1.5 text-xs" style="background: rgba(245,158,11,.18); color: #fcd34d; border: 1px solid rgba(245,158,11,.45);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    Drafts
                </a>
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold flex items-center gap-1" style="background: rgba(16,185,129,.22); color: #6ee7b7; border: 1px solid rgba(16,185,129,.45);">
                    {{ $products->count() }} Items
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold" style="background: rgba(255,255,255,.1); color: #dbe7f3; border: 1px solid rgba(255,255,255,.25);">Click to add</span>
            </div>
        </div>

        {{-- ✅ SEARCHABLE CATEGORY DROPDOWN --}}
        <div class="p-3 border-b border-gray-100 bg-gray-50/50 flex items-center gap-3">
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
        <div class="flex-1 overflow-y-auto p-3 bg-gradient-to-b from-gray-50/50 to-white">
            <div class="grid grid-cols-3 gap-3">
                @foreach($products as $product)
                <div @click="addProduct({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price }}, '{{ $product->image ? asset('storage/'.$product->image) : '' }}', {{ $product->stock->current_stock ?? 0 }})"
                    class="group pos-card bg-white border border-gray-200 overflow-hidden cursor-pointer hover:-translate-y-1 transition-all duration-200 {{ ($product->stock->current_stock ?? 0) <= 0 ? 'opacity-60' : '' }}">

                    <div class="h-24 bg-gradient-to-br from-gray-100 to-gray-200 relative overflow-hidden">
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

                    <div class="p-2.5">
                        <h3 class="font-semibold text-gray-900 text-xs line-clamp-1 group-hover:text-emerald-700 transition-colors">{{ $product->name }}</h3>
                        <p class="text-[10px] text-gray-500 font-mono">Barcode: {{ $product->barcode ?? 'N/A' }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-sm font-extrabold" style="color: #059669;">Rs {{ number_format($product->price) }}</span>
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
</div>

<!-- ✅ PAYMENT MODAL -->
<div id="paymentModal"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden border border-gray-200">
        <div class="pos-panel-head px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-white font-bold text-lg">💵 Cash Payment</h3>
                    <p class="text-xs font-medium" style="color: #7dd3b8;">Enter the amount received from customer</p>
                </div>
                <button onclick="closePaymentModal()" class="transition text-2xl" style="color: rgba(255,255,255,.65);">✕</button>
            </div>
        </div>

        <div class="p-6">
            <div class="rounded-xl p-4 mb-6" style="background: linear-gradient(135deg,#ecfdf5,#f0fdf9); border: 1.5px solid #a7e8cd;">
                <div class="flex justify-between items-center">
                    <span class="font-medium" style="color: #0B1F3A;">Total Amount</span>
                    <span class="text-2xl font-extrabold" style="color: #059669;" id="modalTotal">Rs 0</span>
                </div>
                <div class="flex justify-between items-center mt-2" id="remainingBalanceRow">
                    <span class="font-medium" style="color: #0B1F3A;">Remaining</span>
                    <span class="text-xl font-bold text-red-500" id="modalRemaining">Rs 0</span>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Amount Received</label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2 font-bold text-xl" style="color: #059669;">Rs</span>
                    <input type="number" id="cashReceivedInput"
                        min="0"
                        step="100"
                        class="w-full pl-14 pr-4 py-4 text-2xl font-bold border-2 border-gray-200 bg-white text-gray-900 rounded-xl focus:ring-2 focus:ring-emerald-400 focus:border-transparent placeholder:text-gray-300"
                        placeholder="0.00">
                </div>
                <div class="mt-2 text-xs text-gray-500">Minimum: Rs 0 | Maximum: Unlimited</div>
            </div>

            <!-- Quick cash chips -->
            <div class="flex gap-2 mb-6">
                <button type="button" class="pos-quick" onclick="posQuickCash('exact')">Exact</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(500)">+500</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(1000)">+1000</button>
                <button type="button" class="pos-quick" onclick="posQuickCash(5000)">+5000</button>
            </div>

            <div class="space-y-3 mb-6" id="calculationResults">
                <div id="changeRow" class="bg-emerald-50 border-2 border-emerald-200 rounded-xl p-4 flex justify-between items-center hidden">
                    <span class="text-emerald-700 font-medium">🔄 Change</span>
                    <span class="text-2xl font-bold text-emerald-700" id="changeAmount">Rs 0</span>
                </div>
                <div id="remainingRow" class="bg-red-50 border-2 border-red-200 rounded-xl p-4 flex justify-between items-center hidden">
                    <span class="text-red-700 font-medium">⚠️ Remaining</span>
                    <span class="text-2xl font-bold text-red-700" id="remainingAmount">Rs 0</span>
                </div>
                <div id="exactPaymentRow" class="bg-blue-50 border-2 border-blue-200 rounded-xl p-4 text-center hidden">
                    <span class="text-blue-700 font-medium text-lg">✅ Exact Payment</span>
                </div>
            </div>

            <div class="flex gap-3">
                <button onclick="closePaymentModal()" class="flex-1 px-4 py-3 border-2 border-gray-200 rounded-xl hover:bg-gray-50 transition font-semibold text-gray-700">Cancel</button>
                <button onclick="processPayment()" class="pos-btn pos-pay-btn flex-1 text-white py-3 font-bold transition">
                    ✅ Pay Now
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Alpine comes from the Vite bundle; SweetAlert2 is vendored locally. --}}
<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

<script>
    // ✅ Quick cash chips (payment modal): set amount + trigger existing calculation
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

    // ✅ Global variables
    let posCart = [];
    let posTotal = 0;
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
            opt.classList.remove('bg-blue-50');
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

        // Sync with Alpine's customerId
        const alpineRoot = document.querySelector('[x-data]');
        if (alpineRoot && window.Alpine) {
            const data = Alpine.$data(alpineRoot);
            if (data) data.customerId = id;
        }

        closeCustomerDropdown();
    });

    customerSearch.addEventListener('input', (e) => filterCustomers(e.target.value));
    customerSearch.addEventListener('keydown', (e) => {
        const visible = Array.from(customerList.querySelectorAll('.customer-option:not(.hidden)'));
        if (!visible.length) return;
        let idx = visible.findIndex(o => o.classList.contains('bg-blue-50'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-blue-50');
            idx = (idx + 1) % visible.length;
            visible[idx].classList.add('bg-blue-50');
            visible[idx].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (idx > -1) visible[idx].classList.remove('bg-blue-50');
            idx = (idx - 1 + visible.length) % visible.length;
            visible[idx].classList.add('bg-blue-50');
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
            items: 0,
            searchResults: [],
            showSearchDropdown: false,
            customerId: '',
            placingOrder: false,
            savingDraft: false,
            processingCash: false,
            enterPressCount: 0,
            enterTimer: null,
            isModalOpen: false,

            showSuccessToast(message) {
                Swal.fire({
                    icon: 'success',
                    title: '✅ Success!',
                    text: message,
                    confirmButtonColor: '#eab308',
                    background: '#ffffff',
                    color: '#111827',
                    timer: 3000,
                    timerProgressBar: true
                });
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
                    console.log('Audio not supported');
                }
            },

            init() {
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

                    Swal.fire({
                        icon: 'info',
                        title: '📝 Draft Loaded!',
                        text: 'Draft order loaded successfully. You can continue or complete the order.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827',
                        timer: 3000,
                        timerProgressBar: true
                    });
                @endif

                document.addEventListener('keydown', (e) => {
                    const modal = document.getElementById('paymentModal');
                    const isModalVisible = modal && !modal.classList.contains('hidden');

                    if (e.key === 'Enter' && isModalVisible) {
                        e.preventDefault();
                        processPayment();
                        return;
                    }

                    if (e.key === 'Enter' && !isModalVisible && this.cart.length > 0) {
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

                document.getElementById('cashReceivedInput').addEventListener('input', function() {
                    calculateChangeGlobal();
                });
            },

            saveCart() {
                localStorage.setItem('pos_cart', JSON.stringify(this.cart));
                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
            },

            resetCart() {
                this.cart = [];
                this.total = 0;
                this.items = 0;
                localStorage.removeItem('pos_cart');
                updateGlobalVariables(this.cart, 0, 0, '');
                draftId = null;
            },

            addProduct(id, name, price, image, currentStock) {
                if (currentStock <= 0) {
                    this.playBeep('error');
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Out of Stock!',
                        text: `"${name}" is currently out of stock.`,
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    return false;
                }

                this.playBeep('success');
                const existingItem = this.cart.find(p => p.id === id);

                if (existingItem) {
                    if (currentStock && existingItem.qty + 1 > currentStock) {
                        this.playBeep('error');
                        Swal.fire({
                            icon: 'warning',
                            title: '⚠️ Stock Limit Reached!',
                            text: `Only ${currentStock} items available in stock for "${name}".`,
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827'
                        });
                        return false;
                    }
                    existingItem.qty++;
                } else {
                    this.cart.push({
                        id: id,
                        name: name,
                        price: price,
                        qty: 1,
                        image: image || 'https://via.placeholder.com/48',
                        maxStock: currentStock || 999
                    });
                }

                this.cart = [...this.cart];
                this.recalculate();
                this.saveCart();
                this.showSuccessToast(`✅ ${name} added to cart!`);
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
                                image: p.image || 'https://via.placeholder.com/40'
                            }));
                            this.showSearchDropdown = true;
                        } else {
                            this.searchResults = [];
                            this.showSearchDropdown = false;
                            this.showSuccessToast('❌ Product not found!');
                        }
                    })
                    .catch(error => {
                        console.error('Search error:', error);
                        this.searchResults = [];
                        this.showSearchDropdown = false;
                        this.showSuccessToast('❌ Error searching for product');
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
                            Swal.fire({
                                icon: 'error',
                                title: '❌ Product Not Found!',
                                text: `No product found with barcode: ${query}`,
                                confirmButtonColor: '#eab308',
                                background: '#ffffff',
                                color: '#111827'
                            });
                            this.$refs.barcode.value = '';
                            this.searchResults = [];
                            this.showSearchDropdown = false;
                            return;
                        }
                        if (res.length === 1) {
                            const product = res[0];
                            if (product.current_stock <= 0) {
                                this.playBeep('error');
                                Swal.fire({
                                    icon: 'warning',
                                    title: '⚠️ Out of Stock!',
                                    text: `"${product.name}" is currently out of stock.`,
                                    confirmButtonColor: '#eab308',
                                    background: '#ffffff',
                                    color: '#111827'
                                });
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
                                image: p.image || 'https://via.placeholder.com/40'
                            }));
                            this.showSearchDropdown = true;
                        }
                    })
                    .catch(error => {
                        console.error('Scan error:', error);
                        this.playBeep('error');
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'Error scanning product. Please try again.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827'
                        });
                        this.$refs.barcode.value = '';
                    });
            },

            selectSearchResult(product) {
                if (product.current_stock <= 0) {
                    this.playBeep('error');
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Out of Stock!',
                        text: `"${product.name}" is currently out of stock.`,
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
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
                            Swal.fire({
                                icon: 'warning',
                                title: '⚠️ Stock Limit Reached!',
                                text: `Only ${item.maxStock} items available in stock for "${item.name}".`,
                                confirmButtonColor: '#eab308',
                                background: '#ffffff',
                                color: '#111827'
                            });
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
                this.total = 0;
                this.items = 0;
                if (this.cart && this.cart.length > 0) {
                    this.cart.forEach(i => {
                        this.total += (i.qty || 0) * (i.price || 0);
                        this.items += (i.qty || 0);
                    });
                }
                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
            },

            async saveDraft() {
                if (this.cart.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Cart is empty!',
                        text: 'Add items to cart before saving as draft.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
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
                            total: this.total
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

                        Swal.fire({
                            icon: 'success',
                            title: '✅ Draft Saved!',
                            text: 'Order saved as draft and removed from POS. You can view it in Drafts.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827',
                            timer: 3000,
                            timerProgressBar: true
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '❌ Error!',
                            text: data.message || 'Error saving draft.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827'
                        });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: '❌ Error!',
                        text: 'Error saving draft. Please try again.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                } finally {
                    this.savingDraft = false;
                }
            },

            async processCashPayment() {
                if (this.cart.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Cart is empty!',
                        text: 'Add items to cart before payment.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    return;
                }

                if (this.processingCash || isProcessingPayment) {
                    return;
                }

                this.processingCash = true;
                isProcessingPayment = true;

                Swal.fire({
                    title: '⏳ Processing Payment...',
                    text: 'Please wait while we process your payment.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    background: '#ffffff',
                    color: '#111827',
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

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
                            paid_amount: this.total,
                            remaining_balance: 0,
                            payment_type: 'cash',
                            draft_id: draftId || null
                        })
                    });

                    const data = await response.json();

                    if (data.success) {
                        this.resetCart();
                        draftId = null;
                        localStorage.removeItem('pos_cart');

                        Swal.fire({
                            icon: 'success',
                            title: '✅ Payment Successful!',
                            text: `Order #${data.order_id} completed successfully.`,
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827',
                            timer: 3000,
                            timerProgressBar: true
                        });

                        setTimeout(() => {
                            window.location.reload();
                        }, 3000);
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: '❌ Error!',
                            text: data.message || 'Error processing payment.',
                            confirmButtonColor: '#eab308',
                            background: '#ffffff',
                            color: '#111827'
                        });
                        this.processingCash = false;
                        isProcessingPayment = false;
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: '❌ Error!',
                        text: 'Error processing payment. Please try again.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    this.processingCash = false;
                    isProcessingPayment = false;
                }
            },

            completeOrder() {
                if (this.cart.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Cart is empty!',
                        text: 'Add items to cart before completing order.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    return;
                }
                const modal = document.getElementById('paymentModal');
                if (modal && !modal.classList.contains('hidden')) {
                    return;
                }
                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
                this.openPaymentModal();
            },

            openPaymentModal() {
                if (this.cart.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: '⚠️ Cart is empty!',
                        text: 'Add items to cart before payment.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    return;
                }

                updateGlobalVariables(this.cart, this.total, this.items, this.customerId);
                document.getElementById('paymentModal').classList.remove('hidden');
                document.getElementById('modalTotal').textContent = 'Rs ' + this.total.toLocaleString();
                document.getElementById('cashReceivedInput').value = this.total;
                calculateChangeGlobal();
                document.getElementById('cashReceivedInput').focus();
                this.isModalOpen = true;
            },

            closePaymentModal() {
                document.getElementById('paymentModal').classList.add('hidden');
                document.getElementById('cashReceivedInput').value = 0;
                this.isModalOpen = false;
            }
        }
    }

    function updateGlobalVariables(cart, total, items, customerId) {
        window.posCart = cart;
        window.posTotal = total;
        window.posItems = items;
        window.posCustomerId = customerId;
    }

    function closePaymentModal() {
        document.getElementById('paymentModal').classList.add('hidden');
        document.getElementById('cashReceivedInput').value = 0;
        isProcessingPayment = false;
    }

    function calculateChangeGlobal() {
        const received = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
        const total = window.posTotal || 0;

        const changeRow = document.getElementById('changeRow');
        const remainingRow = document.getElementById('remainingRow');
        const exactRow = document.getElementById('exactPaymentRow');
        const changeAmountEl = document.getElementById('changeAmount');
        const remainingAmountEl = document.getElementById('remainingAmount');
        const modalRemainingEl = document.getElementById('modalRemaining');
        const remainingBalanceRow = document.getElementById('remainingBalanceRow');

        changeRow.classList.add('hidden');
        remainingRow.classList.add('hidden');
        exactRow.classList.add('hidden');

        if (received > 0) {
            if (received > total) {
                changeRow.classList.remove('hidden');
                changeAmountEl.textContent = 'Rs ' + (received - total).toLocaleString();
                modalRemainingEl.textContent = 'Rs 0';
                remainingBalanceRow.style.display = 'none';
            } else if (received < total) {
                remainingRow.classList.remove('hidden');
                remainingAmountEl.textContent = 'Rs ' + (total - received).toLocaleString();
                modalRemainingEl.textContent = 'Rs ' + (total - received).toLocaleString();
                remainingBalanceRow.style.display = 'flex';
            } else {
                exactRow.classList.remove('hidden');
                modalRemainingEl.textContent = 'Rs 0';
                remainingBalanceRow.style.display = 'none';
            }
        } else {
            remainingBalanceRow.style.display = 'none';
        }
    }

    function processPayment() {
        if (isProcessingPayment) return;
        isProcessingPayment = true;

        const received = parseFloat(document.getElementById('cashReceivedInput').value) || 0;
        const total = window.posTotal || 0;
        const cart = window.posCart || [];
        const customerId = window.posCustomerId || '';

        if (cart.length === 0) {
            isProcessingPayment = false;
            Swal.fire({
                icon: 'error',
                title: '❌ Cart is empty!',
                text: 'Please add items to cart before payment.',
                confirmButtonColor: '#eab308',
                background: '#ffffff',
                color: '#111827'
            });
            return;
        }

        if (received <= 0) {
            isProcessingPayment = false;
            Swal.fire({
                icon: 'error',
                title: '❌ Invalid Amount!',
                text: 'Please enter a valid payment amount.',
                confirmButtonColor: '#eab308',
                background: '#ffffff',
                color: '#111827'
            });
            return;
        }

        const paidAmount = received > total ? total : received;
        const remainingBalance = received < total ? total - received : 0;

        closePaymentModal();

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
                    paid_amount: paidAmount,
                    remaining_balance: remainingBalance,
                    payment_type: 'cash',
                    draft_id: draftId || null
                })
            })
            .then(response => response.json())
            .then(data => {
                isProcessingPayment = false;
                if (data.success) {
                    const printWindow = window.open(`/pos/print/${data.order_id}`, '_blank');
                    if (printWindow) {
                        printWindow.onload = function() {
                            setTimeout(function() {
                                printWindow.print();
                                setTimeout(function() {
                                    printWindow.close();
                                }, 1000);
                            }, 500);
                        };
                    }

                    Swal.fire({
                        icon: 'success',
                        title: '✅ Payment Successful!',
                        text: `Order #${data.order_id} completed successfully.`,
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827',
                        timer: 3000,
                        timerProgressBar: true
                    });

                    localStorage.removeItem('pos_cart');
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: '❌ Error!',
                        text: data.message || 'Error placing order. Please try again.',
                        confirmButtonColor: '#eab308',
                        background: '#ffffff',
                        color: '#111827'
                    });
                }
            })
            .catch(error => {
                isProcessingPayment = false;
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: '❌ Error!',
                    text: 'Error placing order. Please try again.',
                    confirmButtonColor: '#eab308',
                    background: '#ffffff',
                    color: '#111827'
                });
            });
    }

    document.addEventListener('click', function(e) {
        const paymentModal = document.getElementById('paymentModal');
        if (paymentModal && !paymentModal.classList.contains('hidden')) {
            if (e.target === paymentModal) {
                closePaymentModal();
            }
        }
    });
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
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb { background: #eab308; border-radius: 10px; }
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb:hover { background: #ca8a04; }
</style>

@endsection