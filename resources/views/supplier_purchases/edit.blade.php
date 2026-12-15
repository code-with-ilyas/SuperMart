@extends('layouts.app')

@section('content')

<div class="max-w-7xl mx-auto px-6 py-4">

    <div class="bg-white shadow-lg rounded-2xl p-5 border border-gray-200">

        <!-- Header -->
        <div class="flex items-center justify-between mb-0">
            <div class="flex items-center gap-3">
                <div class="bg-amber-50 rounded-xl p-2.5 border border-amber-100">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Supplier Purchase</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update purchase order</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('supplier-purchases.index') }}"
                    class="group flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-xs font-medium border border-gray-200 hover:border-gray-300 shadow-sm">
                    <svg class="w-3.5 h-3.5 text-gray-500 group-hover:text-gray-700 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Back
                </a>
                <button type="submit" form="purchaseForm"
                    class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                    <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Update Purchase
                </button>
            </div>
        </div>

        <div class="border-b border-gray-100 my-3"></div>

        {{-- Validation errors --}}
        @if($errors->any())
        <div class="mb-3 p-2.5 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
            <p class="font-semibold mb-0.5">Please fix:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form id="purchaseForm" action="{{ route('supplier-purchases.update', $purchase->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Top Fields -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">

                <!-- Supplier -->
                <div>
                    <label class="block text-gray-700 mb-1 text-[11px] font-semibold uppercase tracking-wider">Supplier</label>
                    <div class="flex gap-2">
                        <div class="relative flex-1" id="supplierDropdown">
                            <input type="hidden" name="supplier_id" id="supplier_id" value="{{ old('supplier_id', $purchase->supplier_id) }}">

                            <button type="button" onclick="toggleSupplierDropdown()" id="supplierTrigger"
                                class="w-full flex items-center justify-between border border-gray-200 rounded-lg px-3 py-2 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm text-left">
                                <span id="supplierLabel" class="text-gray-900">{{ $purchase->supplier->name ?? 'Select Supplier' }}</span>
                                <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" id="supplierChevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>

                            <div id="supplierPanel" class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden">
                                <div class="p-2 border-b border-gray-100 bg-white">
                                    <div class="relative">
                                        <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                        </svg>
                                        <input type="text" id="supplierSearch" placeholder="Search supplier..." autocomplete="off"
                                            class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-2 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                                    </div>
                                </div>
                                <ul id="supplierList" class="max-h-60 overflow-y-auto py-1">
                                    @foreach($suppliers as $supplier)
                                        <li data-id="{{ $supplier->id }}" data-name="{{ $supplier->name }}"
                                            class="supplier-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition-colors">
                                            {{ $supplier->name }}
                                        </li>
                                    @endforeach
                                    <li id="supplierNoResult" class="hidden px-4 py-2 text-sm text-gray-400 italic">No suppliers found</li>
                                </ul>
                            </div>
                        </div>

                        <a href="{{ route('suppliers.create') }}"
                           class="group flex items-center justify-center px-3 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105 whitespace-nowrap"
                           title="Add New Supplier">
                            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                            </svg>
                        </a>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 mb-1 text-[11px] font-semibold uppercase tracking-wider">Invoice No</label>
                    <input type="text" name="invoice_no" value="{{ old('invoice_no', $purchase->invoice_no) }}"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm">
                </div>

                <div>
                    <label class="block text-gray-700 mb-1 text-[11px] font-semibold uppercase tracking-wider">Purchase Date</label>
                    <input type="date" name="purchase_date" value="{{ old('purchase_date', $purchase->purchase_date) }}"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                </div>

                <div>
                    <label class="block text-gray-700 mb-1 text-[11px] font-semibold uppercase tracking-wider">Status</label>
                    <select name="status" class="w-full border border-gray-200 rounded-lg px-3 py-2 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <option value="received" {{ old('status', $purchase->status) == 'received' ? 'selected' : '' }}>Received — maal mil gaya, stock add ho jayega</option>
                        <option value="pending" {{ old('status', $purchase->status) == 'pending' ? 'selected' : '' }}>Pending — stock abhi nahi aayega</option>
                        <option value="approved" {{ old('status', $purchase->status) == 'approved' ? 'selected' : '' }}>Approved — stock abhi nahi aayega</option>
                        <option value="cancelled" {{ old('status', $purchase->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    </select>
                    <p class="text-[10px] text-gray-400 mt-1">Stock sirf <b>Received</b> par add hota hai. Received se Pending/Cancelled karne par stock wapas chala jayega (agar bik chuka ho to change block ho jayega).</p>
                </div>
            </div>

            {{-- COMPACT BARCODE SCAN BAR --}}
            <div class="mb-4 p-2.5 rounded-lg bg-gradient-to-r from-emerald-50 to-emerald-50 border border-emerald-200">
                <div class="flex items-center gap-2">
                    <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-emerald-600 flex items-center justify-center shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path>
                        </svg>
                    </div>

                    <div class="flex-1 relative">
                        <input type="text"
                               id="barcodeScanInput"
                               name="__scan_only"
                               autocomplete="off"
                               spellcheck="false"
                               placeholder="📷 Scan barcode to add item to this purchase..."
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
            </div>

            <!-- Products Table -->
            <div class="rounded-xl border border-gray-200 overflow-hidden">
                <table class="min-w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Product</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Stock</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Barcode</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Qty</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Cost/Unit</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Subtotal</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Profit %</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Sell Price</th>
                            <th class="p-2 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Expiry</th>
                            <th class="p-2"></th>
                        </tr>
                    </thead>
                    <tbody id="product-table" class="divide-y divide-gray-100 bg-white">
                        @foreach($purchase->items as $index => $item)
                        <tr class="border-t border-gray-100 product-row">
                            <td class="p-2 min-w-[180px]">
                                <div class="searchable-product-dropdown relative">
                                    <input type="hidden" name="products[{{ $index }}][product_id]" class="product-id-input" value="{{ $item->product_id }}">

                                    <button type="button"
                                            class="product-trigger w-full flex items-center justify-between border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 text-xs text-left focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200">
                                        <span class="product-label text-gray-900">{{ $item->product->name ?? 'Select Product' }}</span>
                                        <svg class="w-3 h-3 text-gray-400 product-chevron transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>

                                    <div class="product-panel hidden bg-white border border-gray-200 rounded-lg shadow-2xl">
                                        <div class="p-2 border-b border-gray-100">
                                            <div class="relative">
                                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                </svg>
                                                <input type="text" placeholder="Search product..."
                                                    class="product-search w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                                            </div>
                                        </div>
                                        <ul class="product-list max-h-56 overflow-y-auto py-1"></ul>
                                    </div>
                                </div>
                            </td>

                            <td class="p-2 text-center">
                                <span class="current-stock-value text-xs font-semibold text-gray-400" data-initial-stock="{{ $item->product->stock->current_stock ?? 0 }}">
                                    {{ number_format($item->product->stock->current_stock ?? 0, 2) }}
                                </span>
                            </td>

                            <td class="p-2">
                                <input type="text" name="products[{{ $index }}][barcode]"
                                    value="{{ old('products.' . $index . '.barcode', $item->barcode ?? ($item->product->barcode ?? '')) }}"
                                    class="barcode-input w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs font-mono"
                                    placeholder="Scan/type"
                                    oninput="checkBarcodeConflict(this)">
                            </td>

                            <td class="p-2">
                                <input type="number" step="0.01" name="products[{{ $index }}][quantity]"
                                    value="{{ $item->quantity }}"
                                    class="qty w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                                    oninput="calculateTotal()">
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" name="products[{{ $index }}][cost_price]"
                                    value="{{ $item->cost_price }}"
                                    class="cost w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                                    oninput="onCostChange(this)">
                            </td>
                            <td class="p-2 subtotal text-center text-xs font-semibold text-emerald-600">
                                {{ number_format($item->quantity * $item->cost_price, 2) }}
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" name="products[{{ $index }}][profit_margin]"
                                    value="{{ $item->profit_margin ?? 0 }}"
                                    class="margin w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                                    oninput="onMarginChange(this)">
                            </td>
                            <td class="p-2">
                                <input type="number" step="0.01" name="products[{{ $index }}][selling_price]"
                                    value="{{ $item->selling_price ?? 0 }}"
                                    class="price w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                                    oninput="onPriceChange(this)">
                            </td>
                            <td class="p-2">
                                <input type="date" name="products[{{ $index }}][expiry_date]"
                                    value="{{ $item->expiry_date ? \Carbon\Carbon::parse($item->expiry_date)->format('Y-m-d') : '' }}"
                                    class="expiry w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-xs">
                            </td>
                            <td class="p-2 text-center">
                                <button type="button" onclick="removeRow(this)"
                                    class="text-red-500 hover:text-red-600 transition-colors font-bold text-xs">✕</button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Add Product Button -->
            <div class="mt-3">
                <button type="button" onclick="addRow()"
                    class="group flex items-center justify-center gap-1.5 px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg transition-all duration-200 text-xs font-semibold border border-gray-200 hover:border-gray-300 shadow-sm">
                    <svg class="w-3.5 h-3.5 text-gray-500 group-hover:rotate-90 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Add Manually
                </button>
            </div>

            <!-- Total -->
            <div class="mt-4 text-right">
                <span class="text-sm font-semibold text-gray-700 uppercase tracking-wider">Total:</span>
                <span id="grandTotal" class="text-2xl font-bold text-emerald-600 ml-2">
                    {{ number_format($purchase->total_amount, 2) }}
                </span>
            </div>

        </form>
    </div>
</div>

{{-- ✅ FIX: use json_encode with HEX flags — never breaks on special chars --}}
<script>
    window.__products = {!! json_encode($products->toArray(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
</script>
<div id="row-count" class="hidden">{{ isset($purchase) ? $purchase->items->count() : 0 }}</div>
<input type="hidden" id="lookup-url" value="{{ route('supplier-purchases.lookup') }}">

{{-- NOT FOUND MODAL --}}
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

                <button type="button" onclick="notFoundAction('assign')"
                    class="w-full text-left p-3 rounded-lg border-2 border-gray-200 hover:border-emerald-400 hover:bg-emerald-50 transition">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">Assign to existing product</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Set this barcode on a product from the dropdown</p>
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

{{-- ERROR MODAL --}}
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
    /* ============================================================ */
    /* GLOBALS                                                      */
    /* ============================================================ */
    // ✅ FIX: read from window.__products (safe JSON), not from a div's textContent
    let products = Array.isArray(window.__products) ? window.__products : [];

    let rowCount = parseInt(document.getElementById('row-count').textContent) || 0;
    let scanCount = 0;
    let lastNotFoundBarcode = '';
    let lastNotFoundInactiveProduct = null;

    const LOOKUP_URL = document.getElementById('lookup-url').value;
    const scanInput = document.getElementById('barcodeScanInput');
    const scanStatus = document.getElementById('scanStatus');
    const scanCounter = document.getElementById('scanCounter');

    /* ESC helper — used everywhere to prevent HTML breakage */
    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /* ============================================================ */
    /* BEEP                                                         */
    /* ============================================================ */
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

    /* ============================================================ */
    /* BARCODE SCAN                                                 */
    /* ============================================================ */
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
        if (event.key === 'Escape') { event.preventDefault(); clearScanInput(); return; }
        if (event.key === 'Enter') { event.preventDefault(); lookupBarcode(); }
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
            addOrIncrementProduct(data.product);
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
                message: `Product "${data.product.name}" is marked inactive. You can still add it, but double-check.`,
                showProceed: true,
            });
            beep('warning');
            flashInput('warning');
            scanInput.value = '';
            return;
        }

        if (status === 'not_found' || status === 'partial') {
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
                subtitle: 'Multiple products have this barcode',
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

    function addOrIncrementProduct(product) {
        const existingRow = Array.from(document.querySelectorAll('#product-table tr.product-row')).find(row => {
            const idInput = row.querySelector('.product-id-input');
            return idInput && String(idInput.value) === String(product.id);
        });

        if (existingRow) {
            const qtyInput = existingRow.querySelector('.qty');
            const currentQty = parseFloat(qtyInput.value) || 0;
            qtyInput.value = (currentQty + 1).toFixed(2);
            calculateTotal();

            existingRow.style.transition = 'background 0.3s';
            existingRow.style.background = '#d1fae5';
            setTimeout(() => { existingRow.style.background = ''; }, 600);
            return;
        }

        const newRow = createRowFromProduct(product);
        document.getElementById('product-table').appendChild(newRow);
        initProductDropdown(newRow);
        calculateTotal();
    }

    function createRowFromProduct(product) {
        const row = document.createElement('tr');
        row.classList.add('border-t', 'border-gray-100', 'product-row');
        const idx = rowCount++;

        const stock = parseFloat(product.current_stock ?? 0);
        const isLow = stock <= (parseFloat(product.min_stock) || 10);
        const stockDisplay = `<span class="current-stock-value text-xs font-bold ${isLow ? 'text-red-600' : 'text-emerald-600'}">${stock.toFixed(2)}${isLow ? ' ⚠️' : ''}</span>`;

        row.innerHTML = `
            <td class="p-2 min-w-[180px]">
                <div class="searchable-product-dropdown relative">
                    <input type="hidden" name="products[${idx}][product_id]" class="product-id-input" value="${product.id}">
                    <button type="button"
                            class="product-trigger w-full flex items-center justify-between border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 text-xs text-left focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200">
                        <span class="product-label text-gray-900">${esc(product.name)}</span>
                        <svg class="w-3 h-3 text-gray-400 product-chevron transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="product-panel hidden bg-white border border-gray-200 rounded-lg shadow-2xl">
                        <div class="p-2 border-b border-gray-100">
                            <div class="relative">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <input type="text" placeholder="Search product..."
                                    class="product-search w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>
                        <ul class="product-list max-h-56 overflow-y-auto py-1"></ul>
                    </div>
                </div>
            </td>
            <td class="p-2 text-center">${stockDisplay}</td>
            <td class="p-2">
                <input type="text" name="products[${idx}][barcode]"
                    value="${esc(product.barcode)}"
                    class="barcode-input w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs font-mono"
                    placeholder="Scan/type" oninput="checkBarcodeConflict(this)">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][quantity]"
                    value="1.00"
                    class="qty w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs font-bold"
                    oninput="calculateTotal()">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][cost_price]"
                    value="${(parseFloat(product.cost_price) || 0).toFixed(2)}"
                    class="cost w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onCostChange(this)">
            </td>
            <td class="p-2 subtotal text-center text-xs font-semibold text-emerald-600">${((parseFloat(product.cost_price) || 0) * 1).toFixed(2)}</td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][profit_margin]"
                    value="${(parseFloat(product.profit_margin) || 0).toFixed(2)}"
                    class="margin w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onMarginChange(this)">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][selling_price]"
                    value="${(parseFloat(product.selling_price) || 0).toFixed(2)}"
                    class="price w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onPriceChange(this)">
            </td>
            <td class="p-2">
                <input type="date" name="products[${idx}][expiry_date]"
                    value="${product.expiry_date || ''}"
                    class="expiry w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-xs">
            </td>
            <td class="p-2 text-center">
                <button type="button" onclick="removeRow(this)"
                    class="text-red-500 hover:text-red-600 transition-colors font-bold text-xs">✕</button>
            </td>
        `;
        return row;
    }

    function notFoundAction(action) {
        document.getElementById('notFoundModal').classList.add('hidden');
        if (action === 'cancel') { scanInput.focus(); return; }
        if (action === 'create') {
            const url = new URL('{{ route("products.create") }}', window.location.origin);
            url.searchParams.set('barcode', lastNotFoundBarcode);
            url.searchParams.set('return_to_purchase', '1');
            window.location.href = url.toString();
            return;
        }
        if (action === 'assign') {
            addRow();
            const rows = document.querySelectorAll('#product-table tr.product-row');
            const lastRow = rows[rows.length - 1];
            if (lastRow) {
                lastRow.style.background = '#fef3c7';
                const trigger = lastRow.querySelector('.product-trigger');
                if (trigger) trigger.click();
                const hidden = lastRow.querySelector('.product-id-input');
                const barcodeField = lastRow.querySelector('.barcode-input');
                if (barcodeField) barcodeField.value = lastNotFoundBarcode;
                const observer = new MutationObserver(() => {
                    if (hidden.value) {
                        if (barcodeField) {
                            barcodeField.value = lastNotFoundBarcode;
                            checkBarcodeConflict(barcodeField);
                        }
                        lastRow.style.background = '';
                        observer.disconnect();
                        scanInput.focus();
                    }
                });
                observer.observe(hidden, { attributes: true, attributeFilter: ['value'] });
            }
            return;
        }
    }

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
                    <span class="font-semibold text-gray-800 ml-1">${esc(c.name)}</span>
                    <span class="text-gray-500 ml-1">(${esc(c.barcode)})</span>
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
            addOrIncrementProduct(lastNotFoundInactiveProduct);
            incrementScanCounter();
            lastNotFoundInactiveProduct = null;
        }
        closeErrorModal();
        setTimeout(() => scanInput.focus(), 100);
    }

    /* ============================================================ */
    /* PRODUCT DROPDOWN — LIST ONLY, NO QUICK-ADD                   */
    /* ============================================================ */
    function buildProductOptions() {
        return products.map(p => {
            const stock = parseFloat(p.stock?.current_stock ?? p.current_stock ?? 0);
            const minStock = parseFloat(p.min_stock ?? 10);
            const isLow = stock <= minStock;
            const stockBadge = isLow
                ? `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded bg-red-50 text-red-600 border border-red-200">⚠️ ${stock}</span>`
                : `<span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-semibold rounded bg-emerald-50 text-emerald-600 border border-emerald-200">${stock}</span>`;
            const barcodeText = p.barcode
                ? `<span class="text-[10px] text-gray-400 font-mono">#${esc(p.barcode)}</span>`
                : `<span class="text-[10px] text-gray-300 italic">no barcode</span>`;

            return `
            <li class="product-option px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition-colors flex items-center justify-between gap-2"
                data-id="${p.id}" data-name="${esc(p.name)}"
                data-cost="${p.cost_price || 0}" data-margin="${p.profit_margin || 0}"
                data-price="${p.selling_price || 0}" data-expiry="${esc(p.expiry_date)}"
                data-stock="${stock}" data-barcode="${esc(p.barcode)}">
                <span class="font-medium truncate">${esc(p.name)}</span>
                <span class="flex items-center gap-1.5 flex-shrink-0">${stockBadge}${barcodeText}</span>
            </li>`;
        }).join('') + `<li class="product-no-result hidden px-4 py-2 text-sm text-gray-400 italic">No products found</li>`;
    }

    function initProductDropdown(row) {
        const trigger  = row.querySelector('.product-trigger');
        const panel    = row.querySelector('.product-panel');
        const search   = row.querySelector('.product-search');
        const list     = row.querySelector('.product-list');
        const label    = row.querySelector('.product-label');
        const chevron  = row.querySelector('.product-chevron');
        const hidden   = row.querySelector('.product-id-input');
        const noResult = row.querySelector('.product-no-result');

        if (!trigger) return;

        // ✅ ALWAYS rebuild the list — never rely on `children.length === 0`
        if (list) list.innerHTML = buildProductOptions();

        if (hidden.value) {
            const selectedLi = list.querySelector(`.product-option[data-id="${hidden.value}"]`);
            if (selectedLi) {
                label.textContent = selectedLi.dataset.name;
                label.classList.remove('text-gray-400');
                label.classList.add('text-gray-900');
                selectedLi.classList.add('bg-emerald-50');
            }
        }

        function openDropdown() {
            document.querySelectorAll('.product-panel').forEach(p => {
                if (p !== panel) {
                    p.classList.add('hidden');
                    p.style.position = '';
                    p.style.top = '';
                    p.style.bottom = '';
                    p.style.left = '';
                    p.style.width = '';
                    p.style.maxHeight = '';
                    p.style.overflow = '';
                    p.style.zIndex = '';
                }
            });
            document.querySelectorAll('.product-chevron').forEach(c => {
                if (c !== chevron) c.classList.remove('rotate-180');
            });

            const rect = trigger.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;
            const PANEL_MAX_HEIGHT = 420;
            const GAP = 4;
            const openUpward = spaceBelow < PANEL_MAX_HEIGHT && spaceAbove > spaceBelow;

            panel.classList.remove('hidden');
            panel.style.position = 'fixed';
            panel.style.left = rect.left + 'px';
            panel.style.width = Math.max(rect.width, 520) + 'px';
            panel.style.maxHeight = PANEL_MAX_HEIGHT + 'px';
            panel.style.overflow = 'hidden';
            panel.style.zIndex = '9999';

            if (openUpward) {
                panel.style.bottom = (window.innerHeight - rect.top + GAP) + 'px';
                panel.style.top = 'auto';
                chevron.classList.add('rotate-180');
            } else {
                panel.style.top = (rect.bottom + GAP) + 'px';
                panel.style.bottom = 'auto';
                chevron.classList.remove('rotate-180');
            }

            search.value = '';
            filterOptions('');
            setTimeout(() => search.focus(), 50);
        }

        function closeDropdown() {
            panel.classList.add('hidden');
            panel.style.position = '';
            panel.style.top = '';
            panel.style.bottom = '';
            panel.style.left = '';
            panel.style.width = '';
            panel.style.maxHeight = '';
            panel.style.overflow = '';
            panel.style.zIndex = '';
            chevron.classList.remove('rotate-180');
        }

        function filterOptions(query) {
            const q = query.toLowerCase().trim();
            const options = list.querySelectorAll('.product-option');
            let visible = 0;
            options.forEach(opt => {
                opt.classList.remove('bg-emerald-50');
                if (opt.dataset.name.toLowerCase().includes(q)) { opt.classList.remove('hidden'); visible++; }
                else opt.classList.add('hidden');
            });
            if (noResult) noResult.classList.toggle('hidden', visible > 0);
        }

        function selectOption(opt) {
            hidden.value = opt.dataset.id;
            label.textContent = opt.dataset.name;
            label.classList.remove('text-gray-400');
            label.classList.add('text-gray-900');

            const costEl    = row.querySelector('.cost');
            const marginEl  = row.querySelector('.margin');
            const priceEl   = row.querySelector('.price');
            const expiryEl  = row.querySelector('.expiry');
            const stockEl   = row.querySelector('.current-stock-value');
            const barcodeEl = row.querySelector('.barcode-input');

            if (opt.dataset.cost)   costEl.value   = parseFloat(opt.dataset.cost).toFixed(2);
            if (opt.dataset.margin) marginEl.value = parseFloat(opt.dataset.margin).toFixed(2);
            if (opt.dataset.price)  priceEl.value  = parseFloat(opt.dataset.price).toFixed(2);
            if (opt.dataset.expiry) expiryEl.value = opt.dataset.expiry;

            if (stockEl) {
                const stock = parseFloat(opt.dataset.stock ?? 0);
                const isLow = stock <= 10;
                stockEl.textContent = stock.toFixed(2) + (isLow ? ' ⚠️' : '');
                stockEl.className = 'current-stock-value text-xs font-bold ' + (isLow ? 'text-red-600' : 'text-emerald-600');
            }

            if (barcodeEl && opt.dataset.barcode) {
                barcodeEl.value = opt.dataset.barcode;
                checkBarcodeConflict(barcodeEl);
            }

            const _c = parseFloat(costEl.value) || 0;
            const _p = parseFloat(priceEl.value) || 0;
            if (_c > 0 && _p > 0) {
                marginEl.value = (((_p - _c) / _c) * 100).toFixed(2);
            }

            calculateTotal();
            closeDropdown();
        }

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            panel.classList.contains('hidden') ? openDropdown() : closeDropdown();
        });

        search.addEventListener('input', (e) => filterOptions(e.target.value));
        search.addEventListener('keydown', (e) => {
            const visibleOpts = Array.from(list.querySelectorAll('.product-option:not(.hidden)'));
            if (!visibleOpts.length) return;
            let idx = visibleOpts.findIndex(o => o.classList.contains('bg-emerald-50'));
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (idx > -1) visibleOpts[idx].classList.remove('bg-emerald-50');
                idx = (idx + 1) % visibleOpts.length;
                visibleOpts[idx].classList.add('bg-emerald-50');
                visibleOpts[idx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (idx > -1) visibleOpts[idx].classList.remove('bg-emerald-50');
                idx = (idx - 1 + visibleOpts.length) % visibleOpts.length;
                visibleOpts[idx].classList.add('bg-emerald-50');
                visibleOpts[idx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (idx > -1) visibleOpts[idx].click();
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        list.addEventListener('click', (e) => {
            const opt = e.target.closest('.product-option');
            if (opt) selectOption(opt);
        });

        panel.addEventListener('click', (e) => e.stopPropagation());
        window.addEventListener('resize', () => { if (!panel.classList.contains('hidden')) closeDropdown(); });
        window.addEventListener('scroll', () => {
            if (!panel.classList.contains('hidden')) {
                const rect = trigger.getBoundingClientRect();
                if (rect.bottom < 0 || rect.top > window.innerHeight) closeDropdown();
            }
        }, true);
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.searchable-product-dropdown') && !e.target.closest('.product-panel')) {
            document.querySelectorAll('.product-panel').forEach(p => {
                p.classList.add('hidden');
                p.style.position = '';
                p.style.top = '';
                p.style.bottom = '';
                p.style.left = '';
                p.style.width = '';
                p.style.maxHeight = '';
                p.style.overflow = '';
                p.style.zIndex = '';
            });
            document.querySelectorAll('.product-chevron').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    /* ============================================================ */
    /* ADD ROW                                                      */
    /* ============================================================ */
    function addRow() {
        let table = document.getElementById('product-table');
        let row = document.createElement('tr');
        row.classList.add('border-t', 'border-gray-100', 'product-row');
        const idx = rowCount++;

        row.innerHTML = `
            <td class="p-2 min-w-[180px]">
                <div class="searchable-product-dropdown relative">
                    <input type="hidden" name="products[${idx}][product_id]" class="product-id-input">
                    <button type="button"
                            class="product-trigger w-full flex items-center justify-between border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 text-xs text-left focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200">
                        <span class="product-label text-gray-400">Select Product</span>
                        <svg class="w-3 h-3 text-gray-400 product-chevron transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="product-panel hidden bg-white border border-gray-200 rounded-lg shadow-2xl">
                        <div class="p-2 border-b border-gray-100">
                            <div class="relative">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <input type="text" placeholder="Search product..."
                                    class="product-search w-full border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>
                        <ul class="product-list max-h-56 overflow-y-auto py-1"></ul>
                    </div>
                </div>
            </td>
            <td class="p-2 text-center"><span class="current-stock-value text-xs font-semibold text-gray-400">—</span></td>
            <td class="p-2">
                <input type="text" name="products[${idx}][barcode]"
                    class="barcode-input w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs font-mono"
                    placeholder="Scan/type" oninput="checkBarcodeConflict(this)">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][quantity]"
                    class="qty w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="calculateTotal()">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][cost_price]"
                    class="cost w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onCostChange(this)">
            </td>
            <td class="p-2 subtotal text-center text-xs font-semibold text-emerald-600">0.00</td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][profit_margin]"
                    class="margin w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onMarginChange(this)">
            </td>
            <td class="p-2">
                <input type="number" step="0.01" name="products[${idx}][selling_price]"
                    class="price w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 text-xs"
                    oninput="onPriceChange(this)">
            </td>
            <td class="p-2">
                <input type="date" name="products[${idx}][expiry_date]"
                    class="expiry w-full border border-gray-200 rounded-lg px-2 py-1.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-xs">
            </td>
            <td class="p-2 text-center">
                <button type="button" onclick="removeRow(this)"
                    class="text-red-500 hover:text-red-600 transition-colors font-bold text-xs">✕</button>
            </td>
        `;
        table.appendChild(row);
        initProductDropdown(row);
    }

    function checkBarcodeConflict(input) {
        const barcode = input.value.trim();
        const row = input.closest('tr');
        const productId = row.querySelector('.product-id-input').value;
        input.classList.remove('border-red-500', 'bg-red-50');
        input.title = '';
        if (!barcode) return;
        const conflict = products.find(p => p.barcode === barcode && String(p.id) !== String(productId));
        if (conflict) {
            input.classList.add('border-red-500', 'bg-red-50');
            input.title = `Barcode already used by "${conflict.name}"`;
        }
    }

    function onCostChange(el) {
        const row = el.closest('tr');
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const margin = parseFloat(row.querySelector('.margin').value) || 0;
        if (cost > 0) row.querySelector('.price').value = (cost * (1 + margin / 100)).toFixed(2);
        calculateTotal();
    }
    function onMarginChange(el) {
        const row = el.closest('tr');
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const margin = parseFloat(row.querySelector('.margin').value) || 0;
        if (cost > 0) row.querySelector('.price').value = (cost * (1 + margin / 100)).toFixed(2);
    }
    function onPriceChange(el) {
        const row = el.closest('tr');
        const cost = parseFloat(row.querySelector('.cost').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        if (cost > 0 && price > 0) row.querySelector('.margin').value = (((price - cost) / cost) * 100).toFixed(2);
    }
    function removeRow(btn) {
        btn.closest('tr').remove();
        calculateTotal();
        scanInput.focus();
    }
    function calculateTotal() {
        let total = 0;
        document.querySelectorAll('#product-table tr').forEach(row => {
            let qty = parseFloat(row.querySelector('.qty')?.value) || 0;
            let cost = parseFloat(row.querySelector('.cost')?.value) || 0;
            let subtotal = qty * cost;
            const subEl = row.querySelector('.subtotal');
            if (subEl) subEl.innerText = subtotal.toFixed(2);
            total += subtotal;
        });
        document.getElementById('grandTotal').innerText = total.toFixed(2);
    }

    /* ============================================================ */
    /* SUPPLIER DROPDOWN                                            */
    /* ============================================================ */
    const supplierDropdown = document.getElementById('supplierDropdown');
    const supplierPanel    = document.getElementById('supplierPanel');
    const supplierSearch   = document.getElementById('supplierSearch');
    const supplierList     = document.getElementById('supplierList');
    const supplierLabel    = document.getElementById('supplierLabel');
    const supplierInput    = document.getElementById('supplier_id');
    const supplierChevron  = document.getElementById('supplierChevron');
    const supplierNoResult = document.getElementById('supplierNoResult');

    function toggleSupplierDropdown() {
        const isOpen = !supplierPanel.classList.contains('hidden');
        isOpen ? closeSupplierDropdown() : openSupplierDropdown();
    }
    function openSupplierDropdown() {
        supplierPanel.classList.remove('hidden');
        supplierChevron.classList.add('rotate-180');
        supplierSearch.value = '';
        filterSuppliers('');
        setTimeout(() => supplierSearch.focus(), 50);
    }
    function closeSupplierDropdown() {
        supplierPanel.classList.add('hidden');
        supplierChevron.classList.remove('rotate-180');
    }
    function filterSuppliers(query) {
        const q = query.toLowerCase().trim();
        const options = supplierList.querySelectorAll('.supplier-option');
        let visibleCount = 0;
        options.forEach(opt => {
            opt.classList.remove('bg-emerald-50');
            const name = opt.dataset.name.toLowerCase();
            if (name.includes(q)) { opt.classList.remove('hidden'); visibleCount++; }
            else opt.classList.add('hidden');
        });
        if (supplierNoResult) supplierNoResult.classList.toggle('hidden', visibleCount > 0);
    }
    supplierList.addEventListener('click', (e) => {
        const option = e.target.closest('.supplier-option');
        if (!option) return;
        supplierInput.value = option.dataset.id;
        supplierLabel.textContent = option.dataset.name;
        supplierLabel.classList.remove('text-gray-400');
        supplierLabel.classList.add('text-gray-900');
        closeSupplierDropdown();
    });
    supplierSearch.addEventListener('input', (e) => filterSuppliers(e.target.value));
    supplierSearch.addEventListener('keydown', (e) => {
        const visible = Array.from(supplierList.querySelectorAll('.supplier-option:not(.hidden)'));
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
        }
    });
    supplierPanel.addEventListener('click', (e) => e.stopPropagation());
    document.addEventListener('click', (e) => {
        if (!supplierDropdown.contains(e.target)) closeSupplierDropdown();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeSupplierDropdown();
    });
    (function initSupplierLabel() {
        if (supplierInput.value) {
            const selected = supplierList.querySelector(`.supplier-option[data-id="${supplierInput.value}"]`);
            if (selected) {
                supplierLabel.textContent = selected.dataset.name;
                supplierLabel.classList.remove('text-gray-400');
                supplierLabel.classList.add('text-gray-900');
            }
        }
    })();

    /* ============================================================ */
    /* BOOT                                                         */
    /* ============================================================ */
    function initAllRows() {
        document.querySelectorAll('#product-table tr.product-row').forEach(row => {
            try {
                initProductDropdown(row);

                const costEl   = row.querySelector('.cost');
                const priceEl  = row.querySelector('.price');
                const marginEl = row.querySelector('.margin');
                if (costEl && priceEl && marginEl) {
                    const c = parseFloat(costEl.value) || 0;
                    const p = parseFloat(priceEl.value) || 0;
                    if (c > 0 && p > 0) {
                        marginEl.value = (((p - c) / c) * 100).toFixed(2);
                    }
                }

                const barcodeInput = row.querySelector('.barcode-input');
                if (barcodeInput && barcodeInput.value.trim()) {
                    checkBarcodeConflict(barcodeInput);
                }
            } catch (e) {
                console.error('Row init failed:', e, row);
            }
        });
        calculateTotal();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initAllRows();
            setTimeout(() => scanInput.focus(), 300);
        });
    } else {
        initAllRows();
        setTimeout(() => scanInput.focus(), 300);
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const nf = document.getElementById('notFoundModal');
            const em = document.getElementById('errorModal');
            if (nf && !nf.classList.contains('hidden')) { nf.classList.add('hidden'); scanInput.focus(); }
            if (em && !em.classList.contains('hidden')) closeErrorModal();
        }
    });

    /* Expose inline handlers to window */
    window.toggleSupplierDropdown = toggleSupplierDropdown;
    window.openSupplierDropdown = openSupplierDropdown;
    window.closeSupplierDropdown = closeSupplierDropdown;
    window.filterSuppliers = filterSuppliers;
    window.lookupBarcode = lookupBarcode;
    window.handleScanKeyDown = handleScanKeyDown;
    window.notFoundAction = notFoundAction;
    window.proceedInactive = proceedInactive;
    window.closeErrorModal = closeErrorModal;
    window.onCostChange = onCostChange;
    window.onMarginChange = onMarginChange;
    window.onPriceChange = onPriceChange;
    window.removeRow = removeRow;
    window.checkBarcodeConflict = checkBarcodeConflict;
    window.calculateTotal = calculateTotal;
    window.addRow = addRow;
</script>

<style>
    select option { background: #ffffff; color: #111827; }
    select option:hover { background: #eff6ff; }
    #supplierList::-webkit-scrollbar,
    .product-list::-webkit-scrollbar { width: 6px; }
    #supplierList::-webkit-scrollbar-track,
    .product-list::-webkit-scrollbar-track { background: #f9fafb; }
    #supplierList::-webkit-scrollbar-thumb,
    .product-list::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 3px; }
    #supplierList::-webkit-scrollbar-thumb:hover,
    .product-list::-webkit-scrollbar-thumb:hover { background: #9ca3af; }
    #barcodeScanInput:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
</style>

@endsection