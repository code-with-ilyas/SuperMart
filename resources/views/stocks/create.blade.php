@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-4">

    <!-- Header with Buttons -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2 border border-emerald-100">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 tracking-tight">Add Stock</h2>
                <p class="text-[9px] text-gray-500 tracking-wider uppercase font-semibold">Record new stock entry</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stocks.index') }}"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-[11px] font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Cancel
            </a>
            <button type="submit" form="stockForm"
                class="group flex items-center gap-1.5 px-3.5 py-1.5 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-[11px] font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                </svg>
                Save Stock
            </button>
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

    @if($errors->any())
    <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
        <div class="flex items-center gap-2 font-semibold mb-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            Please fix the errors below
        </div>
        <ul class="list-disc list-inside ml-1 space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Form -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">
        <form id="stockForm" method="POST" action="{{ route('stocks.store') }}" class="p-4">
            @csrf

            {{-- ✅ COMPACT BARCODE SCAN BAR --}}
            <div class="mb-3 p-2.5 rounded-lg bg-gradient-to-r from-emerald-50 to-emerald-50 border border-emerald-200">
                <div class="flex items-center gap-2">
                    <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-emerald-600 flex items-center justify-center shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                        </svg>
                    </div>

                    <div class="flex-1 relative">
                        <input type="text"
                               id="barcodeScanInput"
                               autocomplete="off"
                               spellcheck="false"
                               placeholder="📷 Scan barcode or type + Enter to select product..."
                               class="w-full border-2 border-emerald-300 rounded-lg px-3 py-2 pr-24 bg-white text-gray-900 text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all duration-200 placeholder:text-gray-400 placeholder:font-sans"
                               onkeydown="handleScanKeyDown(event)">
                        <div id="scanStatus" class="absolute right-2 top-1/2 -translate-y-1/2 flex items-center gap-1 text-xs font-semibold"></div>
                    </div>

                    <button type="button"
                            onclick="lookupBarcode()"
                            class="flex-shrink-0 px-3 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg text-xs font-semibold transition shadow-sm whitespace-nowrap">
                        🔍 Lookup
                    </button>

                    <span id="scanCounter" class="flex-shrink-0 text-[10px] font-semibold uppercase tracking-wider text-emerald-600 bg-white px-2 py-1 rounded border border-emerald-200 whitespace-nowrap">
                        0 scans
                    </span>
                </div>

                {{-- ✅ Live product info card --}}
                <div id="scanProductInfo" class="hidden mt-2 pt-2 border-t border-emerald-200 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-3">
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold">Product</span>
                            <p id="infoProductName" class="font-bold text-gray-900"></p>
                        </div>
                        <div class="h-8 w-px bg-emerald-200"></div>
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold">Barcode</span>
                            <p id="infoProductBarcode" class="font-mono font-semibold text-gray-700"></p>
                        </div>
                        <div class="h-8 w-px bg-emerald-200"></div>
                        <div>
                            <span class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold">In Stock</span>
                            <p id="infoProductStock" class="font-bold"></p>
                        </div>
                    </div>
                    <button type="button" onclick="clearScannedProduct()" class="text-[10px] font-semibold text-red-600 hover:text-red-700 hover:underline">
                        ✕ Clear
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">

                <!-- ✅ Searchable Product Dropdown -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Product *</label>

                    <input type="hidden" name="product_id" id="product_id" value="{{ old('product_id', $selectedProductId ?? '') }}">

                    <div class="relative" id="productDropdown">
                        <button type="button" onclick="toggleProductDropdown()" id="productTrigger"
                            class="w-full flex items-center justify-between bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition text-left">
                            <span id="productLabel" class="text-gray-400 truncate">Select Product</span>
                            <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200" id="productChevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <div id="productPanel" class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-xl overflow-hidden">
                            <div class="p-2 border-b border-gray-100 bg-white">
                                <div class="relative">
                                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                    <input type="text" id="productSearch" placeholder="Search by name / SKU / barcode..." autocomplete="off"
                                        class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                                </div>
                            </div>
                            <ul id="productList" class="max-h-60 overflow-y-auto py-1">
                                @foreach($products as $product)
                                    <li data-id="{{ $product->id }}"
                                        data-name="{{ $product->name }}"
                                        data-sku="{{ $product->sku }}"
                                        data-barcode="{{ $product->barcode }}"
                                        data-stock="{{ $product->stock->current_stock ?? ($product->stock->quantity ?? 0) }}"
                                        data-cost="{{ $product->cost_price ?? 0 }}"
                                        class="product-option px-3 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition-colors flex items-center justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <div class="font-medium truncate">{{ $product->name }}</div>
                                            <div class="text-[10px] text-gray-500 font-mono">
                                                {{ $product->sku ?? 'N/A' }}
                                                @if($product->barcode) · {{ $product->barcode }} @endif
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-50 text-emerald-700 border border-emerald-200 flex-shrink-0">
                                            {{ number_format($product->stock->current_stock ?? ($product->stock->quantity ?? 0), 0) }} in stock
                                        </span>
                                    </li>
                                @endforeach
                                <li id="productNoResult" class="hidden px-4 py-3 text-sm text-gray-400 italic text-center">No products found</li>
                            </ul>
                        </div>
                    </div>

                    @error('product_id')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Quantity -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Quantity *</label>
                    <input type="number" step="0.01" name="quantity" id="quantityInput" value="{{ old('quantity') }}" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                    @error('quantity')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Stock Type -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Stock Type *</label>
                    <select name="stock_type" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                        <option value="in">📥 Stock In</option>
                        <option value="out">📤 Stock Out</option>
                    </select>
                </div>

                <!-- Cost per Unit -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Cost per Unit *</label>
                    <input type="number" step="0.01" name="cost_per_unit" id="costInput" value="{{ old('cost_per_unit') }}" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" required>
                    @error('cost_per_unit')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Expiry Date -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Expiry Date</label>
                    <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                    @error('expiry_date')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Min Stock Level (mirror of product Min Stock) -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Min Stock Alert</label>
                    <input type="number" name="min_stock_level" value="{{ old('min_stock_level', 0) }}" readonly class="w-full bg-gray-50 border border-gray-200 rounded-lg px-3 py-1.5 text-gray-500 text-sm cursor-not-allowed">
                    <p class="text-[10px] text-gray-400 mt-0.5">Low-stock alert product ke <b>Min Stock</b> se aata hai — Product edit se badlen.</p>
                    @error('min_stock_level')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Location -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Location</label>
                    <select name="location" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                        <option value="Main Store" {{ old('location') == 'Main Store' ? 'selected' : '' }}>🏪 Main Store</option>
                        <option value="Warehouse A" {{ old('location') == 'Warehouse A' ? 'selected' : '' }}>🏭 Warehouse A</option>
                        <option value="Warehouse B" {{ old('location') == 'Warehouse B' ? 'selected' : '' }}>🏭 Warehouse B</option>
                        <option value="Shop Floor" {{ old('location') == 'Shop Floor' ? 'selected' : '' }}>🛒 Shop Floor</option>
                        <option value="Other" {{ old('location') == 'Other' ? 'selected' : '' }}>📍 Other</option>
                    </select>
                    @error('location')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Batch Number -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Batch Number</label>
                    <input type="text" name="batch_number" value="{{ old('batch_number') }}" placeholder="BATCH-2024-001" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                    @error('batch_number')<p class="text-red-500 text-[10px] mt-0.5">{{ $message }}</p>@enderror
                </div>

                <!-- Reference ID -->
                <div>
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Reference ID</label>
                    <input type="text" name="reference_id" value="{{ old('reference_id') }}" placeholder="Invoice/P.O #" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                </div>

                <!-- Remarks (full width) -->
                <div class="md:col-span-2 lg:col-span-3">
                    <label class="block text-[10px] font-semibold text-gray-700 uppercase tracking-wider mb-1">Remarks</label>
                    <textarea name="remarks" rows="2" class="w-full bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition" placeholder="Additional notes...">{{ old('remarks') }}</textarea>
                </div>

            </div>
        </form>
    </div>
</div>

{{-- ✅ NOT FOUND MODAL --}}
<div id="notFoundModal" class="hidden fixed inset-0 bg-black/40 z-[10000] flex items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-gray-100 flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-amber-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="text-base font-bold text-gray-900 leading-tight">Barcode Not Found</h3>
                <p class="text-xs text-gray-500 mt-0.5">No product matches this barcode.</p>
            </div>
        </div>

        <div class="px-6 py-4">
            <div class="bg-gray-50 rounded-lg p-3 mb-4">
                <p class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold mb-1">Scanned barcode</p>
                <p class="text-sm font-mono font-bold text-gray-900" id="notFoundBarcodeValue"></p>
            </div>

            <p class="text-sm text-gray-700 mb-3">What would you like to do?</p>

            <div class="space-y-2">
                <button type="button" onclick="notFoundAction('create')"
                    class="w-full text-left p-3 rounded-lg border-2 border-gray-200 hover:border-emerald-400 hover:bg-emerald-50 transition">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">Create new product</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">A new product will be created with this barcode</p>
                        </div>
                    </div>
                </button>

                <button type="button" onclick="notFoundAction('cancel')"
                    class="w-full text-left p-3 rounded-lg border-2 border-gray-200 hover:border-gray-300 hover:bg-gray-50 transition">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">Cancel</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Ignore this scan</p>
                        </div>
                    </div>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ✅ ERROR MODAL --}}
<div id="errorModal" class="hidden fixed inset-0 bg-black/40 z-[10000] flex items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-gray-100 flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="text-base font-bold text-gray-900 leading-tight" id="errorModalTitle">Error</h3>
                <p class="text-xs text-gray-500 mt-0.5" id="errorModalSubtitle"></p>
            </div>
        </div>

        <div class="px-6 py-4">
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-3">
                <p class="text-sm text-red-800" id="errorModalMessage"></p>
            </div>

            <div id="errorModalCandidates" class="hidden mb-3">
                <p class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold mb-1.5">Conflicting products</p>
                <ul id="errorModalCandidateList" class="space-y-1 text-xs max-h-32 overflow-y-auto"></ul>
            </div>
        </div>

        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-end gap-2">
            <button type="button" onclick="closeErrorModal()"
                class="px-4 py-2 bg-white hover:bg-gray-100 text-gray-700 text-xs font-semibold rounded-lg border border-gray-200">
                Close
            </button>
            <button type="button" onclick="proceedInactive()" id="errorModalProceedBtn"
                class="hidden px-4 py-2 bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold rounded-lg">
                Continue anyway
            </button>
        </div>
    </div>
</div>

<script>
    /* GLOBALS */
    const LOOKUP_URL = '{{ route("stocks.lookup") }}';
    const scanInput = document.getElementById('barcodeScanInput');
    const scanStatus = document.getElementById('scanStatus');
    const scanCounter = document.getElementById('scanCounter');
    const productInput = document.getElementById('product_id');
    const productPanel = document.getElementById('productPanel');
    const productSearch = document.getElementById('productSearch');
    const productList = document.getElementById('productList');
    const productLabel = document.getElementById('productLabel');
    const productChevron = document.getElementById('productChevron');
    const productNoResult = document.getElementById('productNoResult');
    const quantityInput = document.getElementById('quantityInput');
    const costInput = document.getElementById('costInput');
    const scanProductInfo = document.getElementById('scanProductInfo');
    const infoProductName = document.getElementById('infoProductName');
    const infoProductBarcode = document.getElementById('infoProductBarcode');
    const infoProductStock = document.getElementById('infoProductStock');

    let scanCount = 0;
    let lastNotFoundBarcode = '';
    let lastNotFoundInactiveProduct = null;
    let currentProduct = null;

    /* BEEP */
    const audioCtx = (() => {
        try { return new (window.AudioContext || window.webkitAudioContext)(); }
        catch (e) { return null; }
    })();

    function beep(type = 'success') {
        if (!audioCtx) return;
        try {
            if (audioCtx.state === 'suspended') audioCtx.resume();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.type = 'sine';
            osc.frequency.value = type === 'success' ? 900 : (type === 'error' ? 300 : 600);
            gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.15);
            osc.start(audioCtx.currentTime);
            osc.stop(audioCtx.currentTime + 0.15);
        } catch (e) {}
    }

    function flashInput(type) {
        const colors = {
            success: { border: '#10b981', bg: '#ecfdf5' },
            error:   { border: '#ef4444', bg: '#fef2f2' },
            warning: { border: '#f59e0b', bg: '#fffbeb' },
        };
        const c = colors[type] || colors.success;
        scanInput.style.borderColor = c.border;
        scanInput.style.backgroundColor = c.bg;
        setTimeout(() => {
            scanInput.style.borderColor = '';
            scanInput.style.backgroundColor = '';
        }, 400);
    }

    function setScanStatus(type) {
        const icons = { loading: '⏳', success: '✅', error: '❌', warning: '⚠️' };
        const colors = { loading: 'text-gray-500', success: 'text-emerald-600', error: 'text-red-600', warning: 'text-amber-600' };
        scanStatus.innerHTML = `<span class="${colors[type] || 'text-gray-500'}">${icons[type] || '⏳'}</span>`;
    }
    function clearScanStatus() { scanStatus.innerHTML = ''; }
    function clearScanInput() { scanInput.value = ''; clearScanStatus(); scanInput.focus(); }
    function incrementScanCounter() {
        scanCount++;
        scanCounter.textContent = scanCount + ' scan' + (scanCount !== 1 ? 's' : '');
    }

    function handleScanKeyDown(event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            clearScanInput();
            return;
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            lookupBarcode();
        }
    }

    async function lookupBarcode() {
        const barcode = scanInput.value.trim();
        if (!barcode) { scanInput.focus(); return; }

        setScanStatus('loading');

        try {
            const res = await fetch(`${LOOKUP_URL}?barcode=${encodeURIComponent(barcode)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            handleLookupResponse(data, barcode);
        } catch (err) {
            console.error('Lookup failed:', err);
            setScanStatus('error');
            beep('error');
            flashInput('error');
            setTimeout(() => clearScanStatus(), 2000);
            scanInput.focus();
        }
    }

    function handleLookupResponse(data, scannedBarcode) {
        const status = data.status;

        if (status === 'found') {
            fillProductFromScan(data.product);
            setScanStatus('success');
            beep('success');
            flashInput('success');
            incrementScanCounter();
            scanInput.value = '';
            setTimeout(() => clearScanStatus(), 1500);
            scanInput.focus();
            return;
        }

        if (status === 'inactive') {
            lastNotFoundInactiveProduct = data.product;
            showErrorModal({
                title: 'Inactive Product',
                subtitle: data.message,
                message: `Product "${data.product.name}" is marked inactive. You can still use it, but double-check.`,
                showProceed: true,
            });
            beep('warning');
            flashInput('warning');
            scanInput.value = '';
            return;
        }

        if (status === 'not_found') {
            lastNotFoundBarcode = scannedBarcode;
            document.getElementById('notFoundBarcodeValue').textContent = scannedBarcode;
            document.getElementById('notFoundModal').classList.remove('hidden');
            beep('error');
            flashInput('error');
            scanInput.value = '';
            return;
        }

        if (status === 'duplicate') {
            showErrorModal({
                title: 'Duplicate Barcode',
                subtitle: 'Multiple products share this barcode',
                message: data.message,
                candidates: data.candidates || [],
            });
            beep('error');
            flashInput('error');
            scanInput.value = '';
            return;
        }

        showErrorModal({
            title: 'Unknown Error',
            subtitle: 'Unexpected response',
            message: data.message || 'Something went wrong.',
        });
        beep('error');
    }

    function fillProductFromScan(product) {
        currentProduct = product;

        productInput.value = product.id;
        productLabel.textContent = product.name;
        productLabel.classList.remove('text-gray-400');
        productLabel.classList.add('text-gray-900');

        productList.querySelectorAll('.product-option').forEach(opt => opt.classList.remove('bg-emerald-50'));
        const matchingOption = productList.querySelector(`.product-option[data-id="${product.id}"]`);
        if (matchingOption) matchingOption.classList.add('bg-emerald-50');

        infoProductName.textContent = product.name;
        infoProductBarcode.textContent = product.barcode || '—';
        infoProductStock.textContent = product.current_stock;

        const isLow = product.current_stock <= 5;
        infoProductStock.className = 'font-bold ' + (isLow ? 'text-red-600' : 'text-emerald-600');

        scanProductInfo.classList.remove('hidden');

        if (!quantityInput.value || quantityInput.value === '0') {
            quantityInput.value = '1';
        }

        if (!costInput.value && product.cost_price) {
            costInput.value = parseFloat(product.cost_price).toFixed(2);
        }
    }

    function clearScannedProduct() {
        currentProduct = null;
        scanProductInfo.classList.add('hidden');
        productInput.value = '';
        productLabel.textContent = 'Select Product';
        productLabel.classList.add('text-gray-400');
        productLabel.classList.remove('text-gray-900');
    }

    /* SEARCHABLE PRODUCT DROPDOWN */
    function toggleProductDropdown() {
        const isOpen = !productPanel.classList.contains('hidden');
        isOpen ? closeProductDropdown() : openProductDropdown();
    }

    function openProductDropdown() {
        productPanel.classList.remove('hidden');
        productChevron.classList.add('rotate-180');
        productSearch.value = '';
        filterProducts('');
        setTimeout(() => productSearch.focus(), 50);
    }

    function closeProductDropdown() {
        productPanel.classList.add('hidden');
        productChevron.classList.remove('rotate-180');
    }

    function filterProducts(query) {
        const q = query.toLowerCase().trim();
        const options = productList.querySelectorAll('.product-option');
        let visibleCount = 0;

        options.forEach(opt => {
            opt.classList.remove('bg-emerald-50');
            const name = (opt.dataset.name || '').toLowerCase();
            const sku = (opt.dataset.sku || '').toLowerCase();
            const barcode = (opt.dataset.barcode || '').toLowerCase();

            if (name.includes(q) || sku.includes(q) || barcode.includes(q)) {
                opt.classList.remove('hidden');
                visibleCount++;
            } else {
                opt.classList.add('hidden');
            }
        });

        if (productNoResult) productNoResult.classList.toggle('hidden', visibleCount > 0);
    }

    productList.addEventListener('click', (e) => {
        const opt = e.target.closest('.product-option');
        if (!opt) return;

        const product = {
            id: opt.dataset.id,
            name: opt.dataset.name,
            barcode: opt.dataset.barcode,
            current_stock: parseFloat(opt.dataset.stock || 0),
            cost_price: parseFloat(opt.dataset.cost || 0)
        };

        fillProductFromScan(product);
        closeProductDropdown();
    });

    productSearch.addEventListener('input', (e) => filterProducts(e.target.value));

    productSearch.addEventListener('keydown', (e) => {
        const visible = Array.from(productList.querySelectorAll('.product-option:not(.hidden)'));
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
            closeProductDropdown();
        }
    });

    document.addEventListener('click', (e) => {
        const dropdown = document.getElementById('productDropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            closeProductDropdown();
        }
    });

    /* NOT FOUND MODAL */
    function notFoundAction(action) {
        document.getElementById('notFoundModal').classList.add('hidden');

        if (action === 'cancel') {
            scanInput.focus();
            return;
        }

        if (action === 'create') {
            const url = new URL('{{ route("products.create") }}', window.location.origin);
            url.searchParams.set('barcode', lastNotFoundBarcode);
            url.searchParams.set('return_to_stock', '1');
            window.location.href = url.toString();
            return;
        }
    }

    /* ERROR MODAL */
    function showErrorModal({ title, subtitle, message, candidates = [], showProceed = false }) {
        document.getElementById('errorModalTitle').textContent = title;
        document.getElementById('errorModalSubtitle').textContent = subtitle || '';
        document.getElementById('errorModalMessage').textContent = message;

        const candidatesBox = document.getElementById('errorModalCandidates');
        const candidatesList = document.getElementById('errorModalCandidateList');
        if (candidates && candidates.length > 0) {
            candidatesBox.classList.remove('hidden');
            candidatesList.innerHTML = candidates.map(c =>
                `<li class="px-2 py-1 bg-gray-50 rounded border border-gray-200">
                    <span class="font-mono text-[10px] text-gray-500">#${c.id}</span>
                    <span class="font-semibold text-gray-800 ml-1">${c.name}</span>
                    <span class="text-gray-500 ml-1">(${c.barcode})</span>
                </li>`
            ).join('');
        } else {
            candidatesBox.classList.add('hidden');
        }

        document.getElementById('errorModalProceedBtn').classList.toggle('hidden', !showProceed);
        document.getElementById('errorModal').classList.remove('hidden');
    }

    function closeErrorModal() {
        document.getElementById('errorModal').classList.add('hidden');
        lastNotFoundInactiveProduct = null;
        scanInput.focus();
    }

    function proceedInactive() {
        if (lastNotFoundInactiveProduct) {
            fillProductFromScan(lastNotFoundInactiveProduct);
            incrementScanCounter();
            lastNotFoundInactiveProduct = null;
        }
        closeErrorModal();
        setTimeout(() => scanInput.focus(), 100);
    }

    /* INIT */
    document.addEventListener('DOMContentLoaded', () => {
        // Preselect if old() or query param set
        if (productInput.value) {
            const opt = productList.querySelector(`.product-option[data-id="${productInput.value}"]`);
            if (opt) {
                const product = {
                    id: opt.dataset.id,
                    name: opt.dataset.name,
                    barcode: opt.dataset.barcode,
                    current_stock: parseFloat(opt.dataset.stock || 0),
                    cost_price: parseFloat(opt.dataset.cost || 0)
                };
                currentProduct = product;
                productLabel.textContent = product.name;
                productLabel.classList.remove('text-gray-400');
                productLabel.classList.add('text-gray-900');
                infoProductName.textContent = product.name;
                infoProductBarcode.textContent = product.barcode || '—';
                infoProductStock.textContent = product.current_stock;
                infoProductStock.className = 'font-bold ' + (product.current_stock <= 5 ? 'text-red-600' : 'text-emerald-600');
                scanProductInfo.classList.remove('hidden');
            }
        }

        setTimeout(() => scanInput.focus(), 300);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const nf = document.getElementById('notFoundModal');
            const em = document.getElementById('errorModal');
            if (!nf.classList.contains('hidden')) { nf.classList.add('hidden'); scanInput.focus(); }
            if (!em.classList.contains('hidden')) closeErrorModal();
        }
    });
</script>

<style>
    select option { background: #ffffff; color: #111827; }
    select option:hover { background: #eff6ff; }
    input[type="date"]::-webkit-calendar-picker-indicator { cursor: pointer; }
    #barcodeScanInput:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
    #productList::-webkit-scrollbar { width: 6px; }
    #productList::-webkit-scrollbar-track { background: #f9fafb; }
    #productList::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
    #productList::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
</style>
@endsection