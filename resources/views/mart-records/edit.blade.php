@extends('layouts.app')

@section('content')

<div class="max-w-3xl mx-auto px-4 py-6">

    <div class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 tracking-tight">✏️ Edit Monthly Record</h2>
        <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">{{ $martRecord->label }} — Save Par System Se Refresh Hoga</p>
    </div>

    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6">
        <form action="{{ route('mart-records.update', $martRecord) }}" method="POST" x-data="{
                year: '{{ old('year', $martRecord->year) }}',
                month: '{{ old('month', $martRecord->month) }}',
                preview: null,
                loading: false,
                fmt(v) { return Number(v || 0).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
                async loadPreview() {
                    this.loading = true;
                    try {
                        const res = await fetch(this.$el.dataset.previewUrl + '?year=' + this.year + '&month=' + this.month + '&exclude_id={{ $martRecord->id }}', { headers: { 'Accept': 'application/json' } });
                        this.preview = await res.json();
                    } catch (e) { this.preview = null; }
                    this.loading = false;
                },
                init() { this.loadPreview(); }
            }" data-preview-url="{{ route('mart-records.preview') }}">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Year <span class="text-rose-500">*</span>
                    </label>
                    <select name="year" required x-model="year" @change="loadPreview()"
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($years as $y)
                            <option value="{{ $y }}" {{ old('year', $martRecord->year) == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                    @error('year')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Month <span class="text-rose-500">*</span>
                    </label>
                    <select name="month" required x-model="month" @change="loadPreview()"
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($months as $num => $names)
                            <option value="{{ $num }}" {{ old('month', $martRecord->month) == $num ? 'selected' : '' }}>
                                {{ $names['en'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('month')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>


                <div class="md:col-span-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Abhi Save Shuda:</span>
                        <span>Sale <strong>Rs {{ number_format($martRecord->total_sale, 2) }}</strong></span>
                        <span>Expense <strong>Rs {{ number_format($martRecord->total_expense, 2) }}</strong></span>
                        <span>Net <strong>Rs {{ number_format($martRecord->net_cash, 2) }}</strong></span>
                        @if($martRecord->source === 'auto')
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-600 text-white">AUTO</span>
                        @else
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-500 text-white">MANUAL (PURANA)</span>
                        @endif
                    </div>
                </div>

                <div class="md:col-span-2">
                    <div class="rounded-xl border-2 border-emerald-200 bg-emerald-50/60 p-4">
                        <div class="flex items-center justify-between mb-3">
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">
                                <i class="fas fa-robot mr-1"></i> System Se Hisaab (Auto)
                            </p>
                            <span x-show="loading" class="text-xs text-slate-500">Hisaab ho raha hai…</span>
                            <span x-show="!loading && preview" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-600 text-white">AUTO</span>
                        </div>

                        <template x-if="preview">
                            <div>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-center">
                                    <div class="bg-white rounded-lg border border-emerald-100 py-2">
                                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Total Sale</p>
                                        <p class="font-bold text-slate-900">Rs <span x-text="fmt(preview.total_sale)"></span></p>
                                    </div>
                                    <div class="bg-white rounded-lg border border-emerald-100 py-2">
                                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Sale Returns</p>
                                        <p class="font-bold text-rose-600">− Rs <span x-text="fmt(preview.sale_returns)"></span></p>
                                    </div>
                                    <div class="bg-white rounded-lg border border-emerald-100 py-2">
                                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Total Expense</p>
                                        <p class="font-bold text-slate-900">Rs <span x-text="fmt(preview.total_expense)"></span></p>
                                    </div>
                                    <div class="bg-white rounded-lg border border-emerald-100 py-2">
                                        <p class="text-[10px] uppercase tracking-wider text-slate-500">Orders</p>
                                        <p class="font-bold text-slate-900" x-text="preview.orders_count"></p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between mt-3 px-1">
                                    <p class="text-sm font-semibold text-slate-600">Net Cash (Sale − Expense)</p>
                                    <p class="text-2xl font-bold text-emerald-700">Rs <span x-text="fmt(preview.net_cash)"></span></p>
                                </div>
                                <p x-show="preview.exists" class="mt-2 text-xs font-semibold text-rose-600">
                                    ⚠️ Is month ka record pehle se maujood hai — usay edit karke refresh karen.
                                </p>
                                <p class="mt-2 text-[11px] text-slate-500">
                                    Rakam haath se nahi likhni — save karne par system ka yehi hisaab record mein jayega.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Notes
                    </label>
                    <textarea name="notes" rows="3"
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"
                        placeholder="Optional notes for this month...">{{ old('notes', $martRecord->notes) }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-6 border-t border-slate-100">
                <a href="{{ route('mart-records.index') }}"
                   class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
                    Cancel
                </a>
                <button type="submit" :disabled="preview && preview.exists"
                    class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-600 hover:from-emerald-500 hover:to-emerald-500 text-white rounded-xl text-sm font-bold shadow-md transition hover:scale-[1.02] disabled:opacity-50">
                    Update Record (System Se Refresh)
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

