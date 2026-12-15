@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-6">

    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200">

        <!-- Header with Update Button -->
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="bg-amber-50 rounded-xl p-2.5 border border-amber-100">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 tracking-tight">Edit Product</h2>
                    <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Update product details</p>
                </div>
            </div>
            <button type="submit" form="product-form"
                    class="group flex items-center justify-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
                <svg class="w-3.5 h-3.5 group-hover:rotate-12 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                </svg>
                Update Product
            </button>
        </div>

        {{-- ✅ Validation errors --}}
        @if($errors->any())
        <div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs">
            <div class="flex items-center gap-2 font-semibold mb-1">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Please fix:
            </div>
            <ul class="list-disc list-inside ml-1 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form id="product-form"
              action="{{ route('products.update', $product->id) }}"
              method="POST"
              enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- ✅ COMPACT BARCODE SCAN BAR --}}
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
                               autocomplete="off"
                               spellcheck="false"
                               placeholder="📷 Scan barcode to change this product's barcode (leave blank to keep current)..."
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

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                <!-- Name -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Product Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="Enter product name">
                    @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- SKU -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">SKU <span class="text-red-500">*</span></label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="Enter SKU">
                    @error('sku')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Barcode (now editable) -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">
                        Barcode
                        <span class="ml-1 text-[10px] text-emerald-600 normal-case font-normal">(scan or type to change)</span>
                    </label>
                    <input type="text" name="barcode" id="barcodeField" value="{{ old('barcode', $product->barcode) }}" oninput="onBarcodeManualInput()"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm font-mono"
                           placeholder="Optional — or scan above">
                    @error('barcode')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    <p id="barcodeFeedback" class="text-[10px] mt-1 hidden"></p>
                </div>

                <!-- Selling Price -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Selling Price <span class="text-red-500">*</span></label>
                    <input type="number" name="price" value="{{ old('price', $product->price) }}" step="0.01" required
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="0.00">
                    @error('price')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Cost Price -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Cost Price</label>
                    <input type="number" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}" step="0.01"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="0.00">
                    @error('cost_price')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Minimum Stock Level -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Minimum Stock Level</label>
                    <input type="number" name="min_stock"
                           value="{{ old('min_stock', intval($product->min_stock ?? 0)) }}"
                           step="1" min="0"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="0">
                    @error('min_stock')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Tax Rate -->
                <div>
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Tax Rate (%)</label>
                    <input type="number" name="tax_rate" value="{{ old('tax_rate', $product->tax_rate ?? 0) }}" step="0.01"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="0.00">
                    @error('tax_rate')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Category (Searchable Dropdown) -->
                <div x-data="searchableSelect({
                        options: {{ Js::from($categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name])) }},
                        selected: '{{ old('category_id', $product->category_id) }}',
                        placeholder: 'Search category...'
                    })"
                     @click.outside="close()"
                     class="relative">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Category <span class="text-red-500">*</span></label>
                    <input type="hidden" name="category_id" x-model="selected" required>

                    <button type="button"
                            @click="toggle()"
                            class="w-full flex items-center justify-between border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-left focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <span :class="selectedName ? 'text-gray-900' : 'text-gray-400'" x-text="selectedName || 'Select Category'"></span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden">
                        <div class="p-2 border-b border-gray-100">
                            <div class="relative">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <input type="text"
                                       x-ref="search"
                                       x-model="query"
                                       @keydown.escape="close()"
                                       placeholder="Search..."
                                       class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-2 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>

                        <ul class="max-h-56 overflow-y-auto py-1">
                            <template x-for="opt in filtered" :key="opt.id">
                                <li @click="choose(opt)"
                                    class="px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition-colors"
                                    :class="{ 'bg-emerald-50 text-emerald-700 font-semibold': String(opt.id) === String(selected) }"
                                    x-text="opt.name"></li>
                            </template>
                            <li x-show="filtered.length === 0" class="px-4 py-2 text-sm text-gray-400 italic">
                                No matches found
                            </li>
                        </ul>
                    </div>
                    @error('category_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Unit (Searchable Dropdown) -->
                <div x-data="searchableSelect({
                        options: {{ Js::from($units->map(fn($u) => ['id' => $u->id, 'name' => $u->name])) }},
                        selected: '{{ old('unit_id', $product->unit_id) }}',
                        placeholder: 'Search unit...'
                    })"
                     @click.outside="close()"
                     class="relative">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Unit <span class="text-red-500">*</span></label>
                    <input type="hidden" name="unit_id" x-model="selected" required>

                    <button type="button"
                            @click="toggle()"
                            class="w-full flex items-center justify-between border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-left focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all duration-200 text-sm">
                        <span :class="selectedName ? 'text-gray-900' : 'text-gray-400'" x-text="selectedName || 'Select Unit'"></span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <div x-show="open"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-cloak
                         class="absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded-xl shadow-xl overflow-hidden">
                        <div class="p-2 border-b border-gray-100">
                            <div class="relative">
                                <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                                <input type="text"
                                       x-ref="search"
                                       x-model="query"
                                       @keydown.escape="close()"
                                       placeholder="Search..."
                                       class="w-full border border-gray-200 rounded-lg pl-9 pr-3 py-2 bg-white text-gray-900 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400">
                            </div>
                        </div>

                        <ul class="max-h-56 overflow-y-auto py-1">
                            <template x-for="opt in filtered" :key="opt.id">
                                <li @click="choose(opt)"
                                    class="px-4 py-2 text-sm text-gray-900 cursor-pointer hover:bg-emerald-50 transition-colors"
                                    :class="{ 'bg-emerald-50 text-emerald-700 font-semibold': String(opt.id) === String(selected) }"
                                    x-text="opt.name"></li>
                            </template>
                            <li x-show="filtered.length === 0" class="px-4 py-2 text-sm text-gray-400 italic">
                                No matches found
                            </li>
                        </ul>
                    </div>
                    @error('unit_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <!-- Checkboxes Row -->
                <div class="flex flex-wrap gap-6 items-center">
                    <!-- Expiry Applicable -->
                    <div class="flex items-center">
                        <input type="hidden" name="expiry_applicable" value="0">
                        <label for="expiry_applicable" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                            <input id="expiry_applicable"
                                   type="checkbox"
                                   name="expiry_applicable"
                                   value="1"
                                   {{ old('expiry_applicable', $product->expiry_applicable) ? 'checked' : '' }}
                                   class="hidden-checkbox" />
                            <span class="custom-checkbox">
                                <svg class="check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-gray-700 font-medium text-sm">Expiry Applicable</span>
                        </label>
                    </div>

                    <!-- Status -->
                    <div class="flex items-center">
                        <input type="hidden" name="status" value="0">
                        <label for="status" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                            <input id="status"
                                   type="checkbox"
                                   name="status"
                                   value="1"
                                   {{ old('status', $product->status) ? 'checked' : '' }}
                                   class="hidden-checkbox" />
                            <span class="custom-checkbox">
                                <svg class="check-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <span class="text-gray-700 font-medium text-sm">Active</span>
                        </label>
                    </div>
                </div>

                <!-- Image -->
                <div class="md:col-span-3">
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">Product Image</label>
                    <input type="file" name="image" accept="image/*"
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700">
                    @if($product->image)
                        <div class="mt-2 flex items-center gap-3">
                            <p class="text-xs text-gray-500">Current Image:</p>
                            <img src="{{ asset('storage/'.$product->image) }}" class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                        </div>
                    @endif
                    <p class="text-xs text-gray-500 mt-1">Max size: 2MB. Supported: JPG, PNG, GIF</p>
                    @error('image')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

            </div>

        </form>

    </div>
</div>

{{-- ✅ BARCODE IN USE MODAL --}}
<div id="conflictModal" class="hidden fixed inset-0 bg-black/40 z-[10000] flex items-center justify-center p-4 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-gray-100 flex items-start gap-3">
            <div class="w-10 h-10 rounded-full bg-red-50 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div class="flex-1">
                <h3 class="text-base font-bold text-gray-900 leading-tight">Barcode Already In Use</h3>
                <p class="text-xs text-gray-500 mt-0.5">Another product already has this barcode.</p>
            </div>
        </div>

        <div class="px-6 py-4">
            <div class="bg-gray-50 rounded-lg p-3 mb-3">
                <p class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold mb-1">Scanned barcode</p>
                <p class="text-sm font-mono font-bold text-gray-900" id="conflictBarcode"></p>
            </div>

            <div class="bg-red-50 border border-red-200 rounded-lg p-3 mb-4">
                <p class="text-xs text-red-700 mb-1 font-semibold">Owned by:</p>
                <p class="text-sm text-red-800" id="conflictProductInfo"></p>
            </div>

            <p class="text-sm text-gray-700 mb-3">You can't change this product's barcode to that one.</p>

            <div class="space-y-2">
                <a id="editConflictBtn" href="#"
                    class="w-full block text-left p-3 rounded-lg border-2 border-gray-200 hover:border-emerald-400 hover:bg-emerald-50 transition">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">Go to that product</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Edit the other product instead</p>
                        </div>
                    </div>
                </a>

                <button type="button" onclick="closeConflictModal()"
                    class="w-full text-left p-3 rounded-lg border-2 border-gray-200 hover:border-gray-300 hover:bg-gray-50 transition">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">Keep current barcode</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Restore this product's original barcode</p>
                        </div>
                    </div>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Alpine.js (if not already loaded in layouts/app.blade.php) -->
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    function searchableSelect({ options, selected, placeholder }) {
        return {
            options: options || [],
            selected: selected || '',
            query: '',
            open: false,
            placeholder: placeholder || 'Search...',

            get filtered() {
                const q = this.query.toLowerCase().trim();
                if (!q) return this.options;
                return this.options.filter(o => o.name.toLowerCase().includes(q));
            },

            get selectedName() {
                const found = this.options.find(o => String(o.id) === String(this.selected));
                return found ? found.name : '';
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.query = '';
                    this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
                }
            },

            close() {
                this.open = false;
                this.query = '';
            },

            choose(opt) {
                this.selected = opt.id;
                this.close();
            }
        }
    }

    /* ============================================================ */
    /* BARCODE SCAN                                                 */
    /* ============================================================ */
    const LOOKUP_URL = '{{ route("products.lookup") }}';
    const SELF_PRODUCT_ID = {{ $product->id }};
    const ORIGINAL_BARCODE = @json($product->barcode);

    const scanInput = document.getElementById('barcodeScanInput');
    const scanStatus = document.getElementById('scanStatus');
    const scanCounter = document.getElementById('scanCounter');
    const barcodeField = document.getElementById('barcodeField');
    const barcodeFeedback = document.getElementById('barcodeFeedback');

    let scanCount = 0;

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
        const icons = { loading: '⏳', success: '✅', error: '❌' };
        const colors = { loading: 'text-gray-500', success: 'text-emerald-600', error: 'text-red-600' };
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
            // ✅ Pass self_product_id so the current product's own barcode is allowed
            const res = await fetch(`${LOOKUP_URL}?barcode=${encodeURIComponent(barcode)}&self_product_id=${SELF_PRODUCT_ID}`, {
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

        if (status === 'not_found') {
            // ✅ Free barcode — fill the field
            barcodeField.value = scannedBarcode;
            markBarcodeValid('✓ Barcode is available');

            setScanStatus('success');
            beep('success');
            flashInput('success');
            incrementScanCounter();
            scanInput.value = '';
            setTimeout(() => clearScanStatus(), 1500);
            scanInput.focus();
            return;
        }

        if (status === 'found') {
            // 🛑 Barcode already belongs to another product
            barcodeField.value = scannedBarcode;
            markBarcodeInvalid(`✕ Barcode already used by "${data.product.name}"`);

            document.getElementById('conflictBarcode').textContent = scannedBarcode;
            document.getElementById('conflictProductInfo').innerHTML =
                `<b>${data.product.name}</b> (ID #${data.product.id})${data.product.sku ? ' · SKU ' + data.product.sku : ''}`;
            document.getElementById('editConflictBtn').href = '{{ url("products") }}/' + data.product.id + '/edit';

            document.getElementById('conflictModal').classList.remove('hidden');

            setScanStatus('error');
            beep('error');
            flashInput('error');
            scanInput.value = '';
            return;
        }

        setScanStatus('error');
        beep('error');
        flashInput('error');
        setTimeout(() => clearScanStatus(), 2000);
        scanInput.focus();
    }

    function markBarcodeValid(msg) {
        barcodeField.classList.remove('border-red-500', 'bg-red-50');
        barcodeField.classList.add('border-emerald-500', 'bg-emerald-50');
        barcodeFeedback.textContent = msg;
        barcodeFeedback.className = 'text-[10px] mt-1 text-emerald-600 font-semibold';
        setTimeout(() => {
            barcodeField.classList.remove('border-emerald-500', 'bg-emerald-50');
        }, 2000);
    }

    function markBarcodeInvalid(msg) {
        barcodeField.classList.remove('border-emerald-500', 'bg-emerald-50');
        barcodeField.classList.add('border-red-500', 'bg-red-50');
        barcodeFeedback.textContent = msg;
        barcodeFeedback.className = 'text-[10px] mt-1 text-red-600 font-semibold';
    }

    function onBarcodeManualInput() {
        barcodeFeedback.textContent = '';
        barcodeFeedback.className = 'text-[10px] mt-1 hidden';
        barcodeField.classList.remove('border-red-500', 'bg-red-50', 'border-emerald-500', 'bg-emerald-50');
    }

    function closeConflictModal() {
        document.getElementById('conflictModal').classList.add('hidden');
        // Restore original barcode
        barcodeField.value = ORIGINAL_BARCODE || '';
        onBarcodeManualInput();
        scanInput.focus();
    }

    /* INIT */
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => scanInput.focus(), 300);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const cm = document.getElementById('conflictModal');
            if (!cm.classList.contains('hidden')) {
                closeConflictModal();
            }
        }
    });
</script>

<style>
    [x-cloak] { display: none !important; }

    select option {
        background: #ffffff;
        color: #111827;
    }
    select option:hover {
        background: #eff6ff;
    }
    input[type="file"]::file-selector-button {
        cursor: pointer;
    }
    input[type="file"]:hover::file-selector-button {
        background: #2563eb !important;
    }

    /* ===== CUSTOM CHECKBOX ===== */
    .hidden-checkbox {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
        pointer-events: none;
    }

    .custom-checkbox {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        min-width: 20px;
        border: 2px solid #d1d5db;
        border-radius: 6px;
        background: #ffffff;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .custom-checkbox .check-icon {
        width: 14px;
        height: 14px;
        color: #ffffff;
        opacity: 0;
        transition: opacity 0.15s ease;
    }

    label:hover .custom-checkbox {
        border-color: #60a5fa;
    }

    .hidden-checkbox:checked + .custom-checkbox {
        background: #2563eb;
        border-color: #2563eb;
    }

    .hidden-checkbox:checked + .custom-checkbox .check-icon {
        opacity: 1;
    }

    .hidden-checkbox:focus-visible + .custom-checkbox {
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.3);
    }

    #barcodeScanInput:focus {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
</style>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@endsection