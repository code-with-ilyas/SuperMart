@extends('layouts.app')

@section('content')

<div class="max-w-2xl mx-auto px-4 py-6">

    {{-- Header --}}
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('stock-reports.index') }}"
           class="p-2 hover:bg-slate-100 rounded-lg transition">
            <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </a>
        <div>
            <h2 class="text-lg font-bold text-gray-900 tracking-tight">Generate Stock Report</h2>
            <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">One report per month</p>
        </div>
    </div>

    {{-- Error alert --}}
    @if(session('error'))
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 flex items-start gap-2 text-sm">
        <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
        {{ session('success') }}
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 p-6">

        <form action="{{ route('stock-reports.store') }}" method="POST" id="generateForm">
            @csrf

            {{-- Month + Year --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Month <span class="text-rose-500">*</span>
                    </label>
                    <select name="month" id="monthSelect" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($months as $num => $name)
                            <option value="{{ $num }}" {{ old('month', $defaultMonth) == $num ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                    @error('month')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Year <span class="text-rose-500">*</span>
                    </label>
                    <select name="year" id="yearSelect" required
                        class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($years as $y)
                            <option value="{{ $y }}" {{ old('year', $defaultYear) == $y ? 'selected' : '' }}>
                                {{ $y }}
                            </option>
                        @endforeach
                    </select>
                    @error('year')<p class="text-rose-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Report title preview --}}
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-6">
                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider mb-1">Report Title (Auto)</p>
                <p class="text-sm font-bold text-slate-900" id="titlePreview">
                    {{ $months[$defaultMonth] }} {{ $defaultYear }} Stock Report
                </p>
            </div>

            {{-- Notes --}}
            <div class="mb-6">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Notes (Optional)
                </label>
                <textarea name="notes" rows="3"
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent"
                    placeholder="Add any notes about this report...">{{ old('notes') }}</textarea>
            </div>

            {{-- Info --}}
            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 mb-6 flex gap-3">
                <svg class="w-5 h-5 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="text-xs text-emerald-800 space-y-1">
                    <p><strong>Only one report per month</strong> is allowed.</p>
                    <p>The report captures the full month's stock movement (Opening → In → Out → Closing + Current Stock).</p>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100">
                <a href="{{ route('stock-reports.index') }}"
                   class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-sm font-semibold transition">
                    Cancel
                </a>
                <button type="submit" id="submitBtn"
                    class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-emerald-600 hover:from-emerald-500 hover:to-emerald-500 text-white rounded-xl text-sm font-bold shadow-md transition hover:scale-[1.02]">
                    Generate Report
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Update title preview when month or year changes
const monthNames = @json($months);
const usedMonths = @json($usedMonthsByYear);

function updateTitle() {
    const month = document.getElementById('monthSelect').value;
    const year = document.getElementById('yearSelect').value;
    document.getElementById('titlePreview').textContent = monthNames[month] + ' ' + year + ' Stock Report';

    // Check if this month already has a report
    const used = usedMonths[year] || [];
    const submitBtn = document.getElementById('submitBtn');

    if (used.includes(parseInt(month))) {
        document.getElementById('titlePreview').innerHTML +=
            ' <span class="text-rose-600 text-xs font-bold">(Already generated)</span>';
    }
}

document.getElementById('monthSelect').addEventListener('change', updateTitle);
document.getElementById('yearSelect').addEventListener('change', updateTitle);
</script>

@endsection