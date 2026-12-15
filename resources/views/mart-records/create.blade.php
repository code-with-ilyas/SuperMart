@extends('layouts.app')

@section('content')

<div class="max-w-3xl mx-auto px-4 py-6">

    <div class="mb-6">
        <h2 class="text-lg font-bold text-gray-900 tracking-tight">➕ Add Monthly Record</h2>
        <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Month-wise Sales & Expense Summary</p>
    </div>

    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6">
        <form action="{{ route('mart-records.store') }}" method="POST" x-data="martForm()">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Year <span class="text-rose-500">*</span>
                    </label>
                    <select name="year" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($years as $y)
                            <option value="{{ $y }}" {{ old('year', date('Y')) == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                    @error('year')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Month <span class="text-rose-500">*</span>
                    </label>
                    <select name="month" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($months as $num => $names)
                            <option value="{{ $num }}" {{ old('month', date('n')) == $num ? 'selected' : '' }}>
                                {{ $names['en'] }}
                            </option>
                        @endforeach
                    </select>
                    @error('month')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Total Sale (Rs) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="total_sale"
                        x-model.number="sale" @input="calculateNet()"
                        value="{{ old('total_sale', 0) }}" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    @error('total_sale')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Total Expense (Rs) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="total_expense"
                        x-model.number="expense" @input="calculateNet()"
                        value="{{ old('total_expense', 0) }}" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    @error('total_expense')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Net Cash (Rs) — Auto-calculated
                    </label>
                    <div class="bg-emerald-50 border-2 border-emerald-200 rounded-xl px-4 py-4 flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-600">= Total Sale − Total Expense</p>
                        <p class="text-2xl font-bold text-emerald-700">Rs <span x-text="netFormatted"></span></p>
                    </div>
                    <input type="hidden" name="net_cash" :value="net">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Notes
                    </label>
                    <textarea name="notes" rows="3"
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500"
                        placeholder="Optional notes for this month...">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 mt-6 pt-6 border-t border-slate-100">
                <a href="{{ route('mart-records.index') }}"
                   class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
                    Cancel
                </a>
                <button type="submit"
                    class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-600 hover:from-emerald-500 hover:to-emerald-500 text-white rounded-xl text-sm font-bold shadow-md transition hover:scale-[1.02]">
                    Save Record
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    function martForm() {
        return {
            sale: {{ old('total_sale', 0) }},
            expense: {{ old('total_expense', 0) }},
            net: 0,
            netFormatted: '0.00',
            calculateNet() {
                this.net = (this.sale || 0) - (this.expense || 0);
                this.netFormatted = this.net.toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },
            init() { this.calculateNet(); }
        }
    }
</script>
@endpush