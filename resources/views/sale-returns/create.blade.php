@extends('layouts.app')

@section('content')
<div class="flex gap-4" style="height: calc(100vh - 40px); min-height: 640px;" x-data="saleReturn()" x-init="init">

    <!-- LEFT PANEL - Return Cart -->
    <div class="w-2/5 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden">

        <!-- Header -->
        <div class="bg-gradient-to-r from-rose-50 to-white px-5 py-3 border-b border-rose-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="bg-rose-100 rounded-full p-1.5 border border-rose-200">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <h2 class="text-gray-900 font-bold text-base">Sale Return</h2>
                </div>
                <span class="bg-rose-50 text-rose-700 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-rose-100" x-text="items + ' items'"></span>
            </div>
        </div>

        <!-- Order Search (Phase 2 — order-linked return, optional) -->
        <div class="p-3 border-b border-gray-100 bg-white">
            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-1.5">Order se Return <span class="normal-case font-medium text-gray-400">(optional — baqaya khud kam hoga)</span></div>

            <div x-show="!selectedOrder" class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <input x-ref="orderSearchInput"
                    @input.debounce.300ms="searchOrders"
                    @focus="if(orderResults.length > 0) showOrderDropdown = true"
                    type="text"
                    placeholder="Order # ya customer naam / phone…"
                    class="w-full pl-8 pr-3 py-1.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm text-gray-900 placeholder:text-gray-400">

                <div x-show="orderResults.length > 0 && showOrderDropdown"
                    class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                    <template x-for="o in orderResults" :key="o.id">
                        <div @click="selectOrder(o)"
                            class="flex items-center gap-3 px-4 py-2 hover:bg-rose-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-900 text-sm" x-text="'Order #' + o.id + ' — ' + o.customer_name"></p>
                                <p class="text-xs text-gray-500" x-text="(o.phone ? o.phone + ' · ' : '') + o.date"></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-gray-900 text-sm" x-text="'Rs ' + o.total.toLocaleString()"></p>
                                <p class="text-xs font-semibold" :class="o.remaining > 0 ? 'text-rose-600' : 'text-emerald-600'" x-text="o.remaining > 0 ? 'Baqaya Rs ' + o.remaining.toLocaleString() : 'Paid'"></p>
                            </div>
                        </div>
                    </template>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">Order select karen to return usi order se link hoga aur customer ka baqaya kam ho jayega. Bina order ke manual return bhi ho sakta hai.</p>
            </div>

            <div x-show="selectedOrder" class="bg-rose-50 border border-rose-100 rounded-lg px-3 py-2">
                <div class="flex items-center justify-between">
                    <p class="font-bold text-gray-900 text-sm" x-text="'Order #' + selectedOrder?.id + ' — ' + selectedOrder?.customer_name"></p>
                    <button @click="clearOrder" class="text-xs font-semibold text-rose-600 hover:text-rose-700">✕ Clear</button>
                </div>
                <div class="flex gap-3 text-xs mt-1">
                    <span class="text-gray-600">Total <strong class="text-gray-900" x-text="'Rs ' + (selectedOrder?.total || 0).toLocaleString()"></strong></span>
                    <span class="text-gray-600">Paid <strong class="text-emerald-700" x-text="'Rs ' + (selectedOrder?.paid || 0).toLocaleString()"></strong></span>
                    <span class="text-gray-600">Baqaya <strong class="text-rose-600" x-text="'Rs ' + (selectedOrder?.remaining || 0).toLocaleString()"></strong></span>
                    <span x-show="(selectedOrder?.returned || 0) > 0" class="text-gray-600">Returned <strong class="text-amber-600" x-text="'Rs ' + (selectedOrder?.returned || 0).toLocaleString()"></strong></span>
                    <span x-show="(selectedOrder?.discount || 0) > 0" class="text-gray-600">Discount <strong class="text-rose-600" x-text="'Rs ' + (selectedOrder?.discount || 0).toLocaleString()"></strong></span>
                </div>
                <p x-show="(selectedOrder?.discount || 0) > 0" class="text-[11px] text-rose-600 mt-1">Is bill par discount laga tha — return credit discount ke baad wali price par milega.</p>
                <p x-show="!selectedOrder?.customer_id" class="text-[11px] text-amber-600 mt-1">Walk-in order hai — baqaya par asar nahi hoga.</p>
            </div>
        </div>

        <!-- Search (like POS) -->
        <div x-show="!selectedOrder" class="p-3 border-b border-gray-100 bg-gray-50/50">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input x-ref="searchInput"
                    @keydown.enter.prevent="scanBarcode"
                    @input.debounce.300ms="searchProduct"
                    @focus="if(searchResults.length > 0) showSearchDropdown = true"
                    type="text"
                    placeholder="Search by name, barcode, or SKU..."
                    class="w-full pl-8 pr-3 py-1.5 bg-white border border-gray-200 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent text-sm text-gray-900 placeholder:text-gray-400">

                <!-- Search Results Dropdown -->
                <div x-show="searchResults.length > 0 && showSearchDropdown"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform -translate-y-2"
                    x-transition:enter-end="opacity-100 transform translate-y-0"
                    class="absolute z-50 w-full mt-1 bg-white border border-gray-200 rounded-lg shadow-xl max-h-60 overflow-y-auto">
                    <template x-for="product in searchResults" :key="product.id">
                        <div @click="selectSearchResult(product)"
                            class="flex items-center gap-3 px-4 py-2 hover:bg-rose-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition">
                            <img :src="product.image" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                            <div class="flex-1">
                                <p class="font-medium text-gray-900 text-sm" x-text="product.name"></p>
                                <p class="text-xs text-gray-500" x-text="'Barcode: ' + product.barcode + ' | Stock: ' + product.current_stock"></p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-rose-600 text-sm" x-text="'Rs ' + product.price"></p>
                                <button @click.stop="addProduct(product.id, product.name, product.price, product.image, product.current_stock)"
                                    class="text-xs bg-rose-500 hover:bg-rose-600 text-white px-2 py-1 rounded-full transition">
                                    Add
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
            <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9h8"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 13h6"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17h4"></path>
                </svg>
                Scan barcode or search to add items
            </div>
        </div>

        <!-- Return Items -->
        <div class="flex-1 overflow-y-auto p-3 bg-gray-50/30">
            <template x-for="(item, index) in cart" :key="item.id">
                <div class="bg-white rounded-lg p-2 mb-1.5 shadow-sm hover:shadow-md transition border border-gray-200 border-l-4 border-l-rose-500">
                    <div class="flex items-center gap-2">
                        <img :src="item.image" class="w-10 h-10 rounded-lg object-cover bg-gray-100">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 text-sm truncate" x-text="item.name"></p>
                            <p class="text-xs text-gray-500" x-text="'Rs ' + item.price.toLocaleString()"></p>
                            <p x-show="item.returnable !== undefined" class="text-[10px] font-semibold text-rose-600" x-text="'Returnable: ' + item.returnable + ' (sold ' + item.soldQty + ', returned ' + item.returnedQty + ')'"></p>
                        </div>
                        <div class="flex items-center gap-1">
                            <button @click="updateQty(item.id, item.qty - 1)" class="w-6 h-6 rounded-full bg-gray-100 hover:bg-gray-200 border border-gray-200 transition text-xs font-bold text-gray-700">-</button>
                            <span class="w-8 text-center font-medium text-sm text-gray-900" x-text="item.qty"></span>
                            <button @click="updateQty(item.id, item.qty + 1)" class="w-6 h-6 rounded-full bg-gray-100 hover:bg-gray-200 border border-gray-200 transition text-xs font-bold text-gray-700">+</button>
                        </div>
                        <div class="text-right min-w-[65px]">
                            <p class="font-bold text-rose-600 text-sm" x-text="'Rs ' + (item.qty * item.price).toLocaleString()"></p>
                        </div>
                        <button @click="remove(index)" class="text-rose-500 hover:text-rose-600 transition flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>

            <div x-show="cart.length === 0" class="text-center py-8">
                <svg class="w-16 h-16 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <p class="text-gray-500 text-sm">No items to return</p>
                <p class="text-gray-400 text-xs">Search and add products to return</p>
            </div>
        </div>

        <!-- Reason Input & Action Buttons -->
        <div class="border-t border-gray-200 p-3 bg-white">
            <div class="mb-2">
                <input type="text" x-model="reason"
                       class="w-full px-3 py-1.5 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-rose-500 focus:border-transparent bg-white text-gray-900 placeholder:text-gray-400"
                       placeholder="Return reason (optional)">
            </div>

            <div class="flex justify-between items-center mb-2">
                <span class="text-gray-700 font-semibold text-sm">Total Return Amount</span>
                <span class="text-xl font-bold text-rose-600" x-text="'Rs ' + total.toLocaleString()"></span>
            </div>

            <a href="{{ route('sale-returns.index') }}"
                class="w-full mb-2 bg-white hover:bg-gray-50 text-gray-700 py-2 rounded-lg font-bold text-sm transition flex items-center justify-center gap-2 border border-gray-200 shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Cancel
            </a>

            <button @click="processReturn"
                class="w-full bg-gradient-to-r from-rose-600 to-rose-500 hover:from-rose-500 hover:to-rose-400 text-white py-2 rounded-lg font-bold text-sm transition flex items-center justify-center gap-2 shadow-md hover:shadow-rose-500/30 border border-rose-400/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span x-show="!processing">Process Return</span>
                <span x-show="processing">
                    <svg class="animate-spin h-4 w-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Processing...
                </span>
            </button>

            <div class="mt-1.5 text-center text-[10px] text-gray-500">Press Enter to process return</div>
        </div>
    </div>

    <!-- RIGHT PANEL - Products Catalog -->
    <div class="w-3/5 bg-white rounded-2xl shadow-lg border border-gray-200 flex flex-col overflow-hidden">

        <!-- Header -->
        <div class="bg-gradient-to-r from-rose-50 to-white px-5 py-3 flex justify-between items-center border-b border-rose-100">
            <h2 class="text-gray-900 font-bold text-base flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                Products Catalog
            </h2>
            <div class="flex items-center gap-2">
                <span x-show="!selectedOrder" class="text-rose-700 text-[10px] bg-rose-50 border border-rose-100 px-2 py-0.5 rounded-full font-semibold flex items-center gap-1">
                    {{ $products->count() }} Items
                </span>
                <span x-show="selectedOrder" class="text-rose-700 text-[10px] bg-rose-50 border border-rose-100 px-2 py-0.5 rounded-full font-semibold" x-text="'Order #' + selectedOrder?.id + ' ke items'"></span>
                <span class="text-rose-700 text-[10px] bg-rose-50 border border-rose-100 px-2 py-0.5 rounded-full font-semibold">Click to return</span>
            </div>
        </div>

        <!-- Order Items (Phase 2 — order mode) -->
        <div x-show="selectedOrder" class="flex-1 overflow-y-auto p-3 bg-gradient-to-b from-gray-50/50 to-white">
            <template x-for="oi in orderItems" :key="oi.product_id">
                <div class="bg-white rounded-lg p-3 mb-2 shadow-sm border border-gray-200" :class="oi.returnable_qty <= 0 ? 'opacity-60' : ''">
                    <div class="flex items-center gap-3">
                        <img :src="oi.image || '{{ asset('images/product-placeholder.svg') }}'" class="w-11 h-11 rounded-lg object-cover bg-gray-100">
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-gray-900 text-sm truncate" x-text="oi.name"></p>
                            <p class="text-xs text-gray-500" x-text="oi.list_price && oi.list_price !== oi.price ? 'Rs ' + oi.price.toLocaleString() + ' (discount ke baad · asal Rs ' + oi.list_price.toLocaleString() + ')' : 'Rs ' + oi.price.toLocaleString() + ' (order price)'"></p>
                            <div class="flex gap-2 mt-1">
                                <span class="text-[10px] font-semibold bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded-full" x-text="'Sold: ' + oi.sold_qty"></span>
                                <span class="text-[10px] font-semibold bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded-full" x-text="'Returned: ' + oi.returned_qty"></span>
                                <span class="text-[10px] font-semibold bg-rose-50 text-rose-700 px-1.5 py-0.5 rounded-full" x-text="'Returnable: ' + oi.returnable_qty"></span>
                            </div>
                        </div>
                        <button @click="addOrderItem(oi)" :disabled="oi.returnable_qty <= 0"
                            class="text-xs bg-rose-500 hover:bg-rose-600 disabled:bg-gray-300 text-white px-3 py-1.5 rounded-full transition font-semibold">
                            + Return
                        </button>
                    </div>
                </div>
            </template>
            <div x-show="orderItems.length === 0" class="text-center py-8 text-gray-400 text-sm">Order items load ho rahe hain…</div>
        </div>

        <!-- Products Grid -->
        <div x-show="!selectedOrder" class="flex-1 overflow-y-auto p-3 bg-gradient-to-b from-gray-50/50 to-white">
            <div class="grid grid-cols-5 2xl:grid-cols-6 gap-2">
                @foreach($products as $product)
                @php
                    $stock = $product->stock->current_stock ?? 0;
                    $isOutOfStock = $stock <= 0;
                @endphp
                <div @click="addProduct({{ $product->id }}, '{{ addslashes($product->name) }}', {{ $product->price }}, '{{ $product->image ? asset('storage/'.$product->image) : '' }}', {{ $stock }})"
                    class="group bg-white border border-gray-200 rounded-lg overflow-hidden cursor-pointer hover:shadow-lg hover:border-rose-200 hover:-translate-y-1 transition-all duration-200 {{ $isOutOfStock ? 'opacity-60 cursor-not-allowed' : '' }}">

                    <!-- Image -->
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

                        @if($isOutOfStock)
                        <div class="absolute inset-0 bg-white/70 backdrop-blur-[2px] flex items-center justify-center">
                            <span class="bg-red-500 text-white text-xs font-bold px-3 py-1.5 rounded-full shadow-lg transform -rotate-12">
                                ⛔ Out of Stock
                            </span>
                        </div>
                        @elseif($stock <= 5)
                        <div class="absolute top-1.5 right-1.5 bg-amber-500 text-white text-[8px] px-1.5 py-0.5 rounded-full font-medium shadow-md">
                            Low Stock
                        </div>
                        @endif
                    </div>

                    <!-- Content -->
                    <div class="p-1.5">
                        <h3 class="font-semibold text-gray-900 text-[11px] line-clamp-1 group-hover:text-rose-600 transition-colors">{{ $product->name }}</h3>
                        <p class="text-[9px] text-gray-500 font-mono">Barcode: {{ $product->barcode ?? 'N/A' }}</p>
                        <div class="flex items-center justify-between mt-1">
                            <span class="text-xs font-bold text-rose-600">Rs {{ number_format($product->price) }}</span>
                            <span class="text-[9px] {{ $isOutOfStock ? 'text-red-600' : 'text-emerald-600' }} font-semibold">
                                <span class="inline-block w-1.5 h-1.5 rounded-full mr-1 {{ $isOutOfStock ? 'bg-red-500' : 'bg-emerald-500' }}"></span>
                                {{ $stock }}
                            </span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

<script>
function saleReturn() {
    return {
        cart: [],
        total: 0,
        items: 0,
        searchResults: [],
        showSearchDropdown: false,
        processing: false,
        reason: '',
        orderResults: [],
        showOrderDropdown: false,
        selectedOrder: null,
        orderItems: [],

        init() {
            // ✅ Add Enter key listener for processing return
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && this.cart.length > 0) {
                    this.processReturn();
                }
            });

            // ✅ Click outside to close dropdown
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.relative')) {
                    this.showSearchDropdown = false;
                    this.showOrderDropdown = false;
                }
            });
        },

        // ✅ SEARCH ORDERS (Phase 2)
        searchOrders() {
            const query = this.$refs.orderSearchInput.value.trim();

            if (!query) {
                this.orderResults = [];
                this.showOrderDropdown = false;
                return;
            }

            fetch(`/sale-returns/search-orders?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(res => {
                    this.orderResults = res || [];
                    this.showOrderDropdown = this.orderResults.length > 0;
                })
                .catch(error => {
                    console.error('Order search error:', error);
                    this.orderResults = [];
                    this.showOrderDropdown = false;
                });
        },

        selectOrder(order) {
            fetch(`/sale-returns/order/${order.id}/items`)
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        Swal.fire({ icon: 'error', title: 'Error!', text: data.message || 'Order load nahi hua.', confirmButtonColor: '#ef4444' });
                        return;
                    }
                    this.selectedOrder = data.order;
                    this.orderItems = data.items;
                    this.cart = [];
                    this.recalculate();
                    this.orderResults = [];
                    this.showOrderDropdown = false;
                    if (this.$refs.orderSearchInput) this.$refs.orderSearchInput.value = '';
                })
                .catch(error => {
                    console.error('Order items error:', error);
                    Swal.fire({ icon: 'error', title: 'Error!', text: 'Order items load nahi hue.', confirmButtonColor: '#ef4444' });
                });
        },

        clearOrder() {
            this.selectedOrder = null;
            this.orderItems = [];
            this.cart = [];
            this.recalculate();
        },

        addOrderItem(oi) {
            if (oi.returnable_qty <= 0) return;

            const existingItem = this.cart.find(p => p.id === oi.product_id);

            if (existingItem) {
                if (existingItem.qty + 1 > oi.returnable_qty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Returnable Limit!',
                        text: `"${oi.name}" sirf ${oi.returnable_qty} wapas ho sakta hai (sold ${oi.sold_qty}, returned ${oi.returned_qty}).`,
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }
                existingItem.qty++;
            } else {
                this.cart.push({
                    id: oi.product_id,
                    name: oi.name,
                    price: oi.price,
                    qty: 1,
                    image: oi.image || '{{ asset('images/product-placeholder.svg') }}',
                    maxQty: oi.returnable_qty,
                    returnable: oi.returnable_qty,
                    soldQty: oi.sold_qty,
                    returnedQty: oi.returned_qty
                });
            }

            this.cart = [...this.cart];
            this.recalculate();

            Swal.fire({
                icon: 'success',
                title: 'Added to Return',
                text: `${oi.name} added to return list.`,
                timer: 1200,
                showConfirmButton: false
            });
        },

        // ✅ SEARCH PRODUCT - EXACTLY LIKE POS
        searchProduct() {
            const query = this.$refs.searchInput.value.trim();

            if (!query || query.length < 2) {
                this.searchResults = [];
                this.showSearchDropdown = false;
                return;
            }

            // ✅ EXACTLY LIKE POS SEARCH
            fetch(`/sale-returns/search-products?query=${encodeURIComponent(query)}`)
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
                        Swal.fire({
                            icon: 'info',
                            title: 'Product Not Found',
                            text: `No product found matching "${query}"`,
                            confirmButtonColor: '#ef4444',
                            background: '#ffffff',
                            color: '#111827',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                })
                .catch(error => {
                    console.error('Search error:', error);
                    this.searchResults = [];
                    this.showSearchDropdown = false;
                    Swal.fire({
                        icon: 'error',
                        title: 'Search Error',
                        text: 'Error searching for products. Please try again.',
                        confirmButtonColor: '#ef4444',
                        background: '#ffffff',
                        color: '#111827'
                    });
                });
        },

        scanBarcode() {
            this.searchProduct();
        },

        selectSearchResult(product) {
            this.addProduct(product.id, product.name, product.price, product.image, product.current_stock);
            this.$refs.searchInput.value = '';
            this.searchResults = [];
            this.showSearchDropdown = false;
        },

        addProduct(id, name, price, image, currentStock) {
            // ✅ Check if product is out of stock
            if (currentStock <= 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Out of Stock!',
                    text: `"${name}" is currently out of stock and cannot be returned.`,
                    confirmButtonColor: '#ef4444',
                    background: '#ffffff',
                    color: '#111827'
                });
                return;
            }

            const existingItem = this.cart.find(p => p.id === id);

            if (existingItem) {
                if (existingItem.maxQty && existingItem.qty + 1 > existingItem.maxQty) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Stock Limit Reached!',
                        text: `Only ${currentStock} items available in stock for "${name}".`,
                        confirmButtonColor: '#ef4444',
                        background: '#ffffff',
                        color: '#111827'
                    });
                    return;
                }
                existingItem.qty++;
            } else {
                this.cart.push({
                    id: id,
                    name: name,
                    price: price,
                    qty: 1,
                    image: image || '{{ asset('images/product-placeholder.svg') }}',
                    maxQty: currentStock || 999
                });
            }

            this.cart = [...this.cart];
            this.recalculate();
            this.$refs.searchInput.value = '';
            this.searchResults = [];
            this.showSearchDropdown = false;

            // ✅ Show success toast
            Swal.fire({
                icon: 'success',
                title: 'Added to Return',
                text: `${name} added to return list.`,
                timer: 1500,
                showConfirmButton: false,
                background: '#ffffff',
                color: '#111827'
            });
        },

        updateQty(id, newQty) {
            if (newQty <= 0) {
                this.cart = this.cart.filter(item => item.id !== id);
            } else {
                const item = this.cart.find(item => item.id === id);
                if (item) {
                    if (item.maxQty && newQty > item.maxQty) {
                        Swal.fire({
                            icon: 'warning',
                            title: this.selectedOrder ? 'Returnable Limit' : 'Stock Limit',
                            text: this.selectedOrder
                                ? `Sirf ${item.maxQty} wapas ho sakta hai is order se.`
                                : `Only ${item.maxQty} items available in stock.`,
                            confirmButtonColor: '#ef4444',
                            background: '#ffffff',
                            color: '#111827'
                        });
                        return;
                    }
                    item.qty = newQty;
                }
            }
            this.cart = [...this.cart];
            this.recalculate();
        },

        remove(index) {
            this.cart.splice(index, 1);
            this.cart = [...this.cart];
            this.recalculate();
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
        },

        processReturn() {
            if (this.cart.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Empty Return',
                    text: 'Please add items to return.',
                    confirmButtonColor: '#ef4444',
                    background: '#ffffff',
                    color: '#111827'
                });
                return;
            }

            Swal.fire({
                icon: 'question',
                title: 'Confirm Return',
                html: `
                    <div class="text-start">
                        <p><strong>Total Return Amount:</strong> Rs ${this.total.toLocaleString()}</p>
                        <p><strong>Items:</strong> ${this.items}</p>
                        ${this.selectedOrder ? `<p><strong>Order:</strong> #${this.selectedOrder.id} — ${this.selectedOrder.customer_name}</p>` : ''}
                        ${this.selectedOrder && this.selectedOrder.customer_id ? `<p><strong>Baqaya asar:</strong> Order baqaya Rs ${this.selectedOrder.remaining.toLocaleString()} se kam hoga${this.total > this.selectedOrder.remaining ? ', zyada hissa customer ke advance credit mein jayega' : ''}.</p>` : ''}
                        ${this.reason ? `<p><strong>Reason:</strong> ${this.reason}</p>` : ''}
                    </div>
                `,
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '✅ Process Return',
                cancelButtonText: '❌ Cancel',
                background: '#ffffff',
                color: '#111827'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.submitReturn();
                }
            });
        },

        submitReturn() {
            this.processing = true;

            const items = this.cart.map(item => ({
                id: item.id,
                name: item.name,
                qty: item.qty,
                price: item.price
            }));

            fetch('{{ route("sale-returns.store") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    items: JSON.stringify(items),
                    reason: this.reason,
                    order_id: this.selectedOrder ? this.selectedOrder.id : null
                })
            })
            .then(response => response.json())
            .then(data => {
                this.processing = false;
                if (data.success) {
                    let baqayaText = '';
                    if (data.baqaya) {
                        baqayaText = ` Order #${data.baqaya.order_id} baqaya ab Rs ${data.baqaya.order_remaining.toLocaleString()} hai.`;
                        if (data.baqaya.advance_credit > 0) {
                            baqayaText += ` Customer ke paas Rs ${data.baqaya.advance_credit.toLocaleString()} advance credit hai.`;
                        }
                    }
                    Swal.fire({
                        icon: 'success',
                        title: '✅ Return Processed!',
                        text: `Return amount: Rs ${data.total_return.toLocaleString()}.${baqayaText}`,
                        confirmButtonColor: '#22c55e',
                        background: '#ffffff',
                        color: '#111827'
                    });

                    this.cart = [];
                    this.total = 0;
                    this.items = 0;
                    this.reason = '';
                    if (this.selectedOrder) {
                        this.selectOrder(this.selectedOrder);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Error processing return.',
                        confirmButtonColor: '#ef4444',
                        background: '#ffffff',
                        color: '#111827'
                    });
                }
            })
            .catch(error => {
                this.processing = false;
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Error processing return. Please try again.',
                    confirmButtonColor: '#ef4444',
                    background: '#ffffff',
                    color: '#111827'
                });
            });
        }
    }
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
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb { background: #f43f5e; border-radius: 10px; }
    .flex-1.overflow-y-auto::-webkit-scrollbar-thumb:hover { background: #e11d48; }

    .cursor-not-allowed {
        cursor: not-allowed !important;
    }
    .opacity-60 {
        opacity: 0.6;
    }
</style>

@endsection