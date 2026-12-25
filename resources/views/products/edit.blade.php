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
                    <label class="block text-gray-700 mb-1.5 text-xs font-semibold uppercase tracking-wider">SKU</label>
                    <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required
                           class="w-full border border-gray-200 rounded-xl px-4 py-2.5 bg-white text-gray-900 focus:ring-2 focus:ring-emerald-500 focus:border-transparent placeholder:text-gray-400 transition-all duration-200 text-sm"
                           placeholder="Khali chhoren to auto 001, 002...">
                    @error('sku')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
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
</style>

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
@endpush
@endsection