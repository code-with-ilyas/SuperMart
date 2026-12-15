@extends('layouts.app')

@section('content')

<div class="max-w-7xl mx-auto px-4 py-6">

    {{-- ============================== --}}
    {{-- PAGE HEADER                    --}}
    {{-- ============================== --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Monthly Records</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Month-wise Sales &amp; Expense Summary</p>
            </div>
        </div>

        <a href="{{ route('mart-records.create') }}"
           class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-600 hover:from-emerald-500 hover:to-emerald-500 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Add New Record
        </a>
    </div>

    {{-- ============================== --}}
    {{-- SUCCESS ALERT                  --}}
    {{-- ============================== --}}
    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    {{-- ============================== --}}
    {{-- STATS CARDS                    --}}
    {{-- ============================== --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Total Records</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_records']) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 p-5">
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Sale</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">Rs {{ number_format($stats['total_sale'], 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-rose-50/40 rounded-2xl border border-rose-100 p-5">
            <p class="text-xs text-rose-700 font-bold uppercase tracking-wider">Total Expense</p>
            <p class="text-2xl font-bold text-rose-600 mt-1">Rs {{ number_format($stats['total_expense'], 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 p-5">
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Net Cash</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">Rs {{ number_format($stats['total_net'], 2) }}</p>
        </div>
    </div>

    {{-- ============================== --}}
    {{-- FILTERS + ACTIONS               --}}
    {{-- ============================== --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6">

        {{-- Main Filter Row --}}
        <form method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3">

            {{-- Search --}}
            <div class="md:col-span-4">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by year, month or notes..."
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
            </div>

            {{-- Year --}}
            <div class="md:col-span-2">
                <select name="year"
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Years</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Month --}}
            <div class="md:col-span-2">
                <select name="month"
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Months</option>
                    @foreach($months as $num => $names)
                        <option value="{{ $num }}" {{ request('month') == $num ? 'selected' : '' }}>
                            {{ $names['en'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter + Reset --}}
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                    class="flex-1 px-3 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition whitespace-nowrap">
                    Filter
                </button>
                <a href="{{ route('mart-records.index') }}"
                   class="flex-1 px-3 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-semibold text-slate-700 text-center transition whitespace-nowrap">
                    Reset
                </a>
            </div>

            {{-- PDF + Print --}}
            <div class="md:col-span-2 flex items-center gap-2">
                <a href="{{ route('mart-records.pdf', request()->query()) }}"
                   class="flex-1 flex items-center justify-center gap-1 px-2 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-sm transition whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    PDF
                </a>
                <a href="{{ route('mart-records.print', request()->query()) }}" target="_blank"
                   class="flex-1 flex items-center justify-center gap-1 px-2 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold shadow-sm transition whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                    </svg>
                    Print
                </a>
            </div>
        </form>

        {{-- Advanced Date Range --}}
        <div class="mt-3 pt-3 border-t border-slate-100">
            <details class="group" {{ request('from') || request('to') ? 'open' : '' }}>
                <summary class="cursor-pointer text-xs font-semibold text-slate-500 hover:text-slate-700 flex items-center gap-1">
                    <svg class="w-3 h-3 transition group-open:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                    Custom Date Range
                </summary>

                <form method="GET" class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">From</label>
                        <input type="month" name="from" value="{{ request('from') }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">To</label>
                        <input type="month" name="to" value="{{ request('to') }}"
                            class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    </div>
                    <div class="flex items-end gap-2 md:col-span-2">
                        <button type="submit"
                            class="flex-1 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-sm font-semibold transition">
                            Apply Filter
                        </button>
                        <a href="{{ route('mart-records.index') }}"
                           class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-sm font-semibold text-slate-700 transition">
                            Clear
                        </a>
                    </div>
                </form>
            </details>
        </div>
    </div>

    {{-- ============================== --}}
    {{-- RECORDS COUNT                  --}}
    {{-- ============================== --}}


    {{-- ============================== --}}
    {{-- TABLE                          --}}
    {{-- ============================== --}}
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-slate-200">
        <table class="min-w-full divide-y divide-slate-100">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">S.NO</th>
                    <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-600 uppercase tracking-wider">Month</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Total Sale</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Total Expense</th>
                    <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-600 uppercase tracking-wider">Net Cash</th>
                    <th class="px-6 py-3.5 text-center text-xs font-semibold text-slate-600 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($records as $record)
                <tr class="hover:bg-emerald-50/40 transition">
                    <td class="px-6 py-4 text-sm text-slate-500">{{ $records->firstItem() + $loop->index }}</td>
                    <td class="px-6 py-4">
                        <p class="font-semibold text-slate-900 text-sm">{{ $record->month_name }}
                            @if($record->source === 'auto')
                                <span class="ml-1 align-middle text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-600 text-white">AUTO</span>
                            @else
                                <span class="ml-1 align-middle text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-500 text-white">MANUAL</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-500">{{ $record->year }}</p>
                    </td>
                    <td class="px-6 py-4 text-sm text-right text-emerald-600 font-semibold">
                        Rs {{ number_format($record->total_sale, 2) }}
                    </td>
                    <td class="px-6 py-4 text-sm text-right text-rose-600 font-semibold">
                        Rs {{ number_format($record->total_expense, 2) }}
                    </td>
                    <td class="px-6 py-4 text-sm text-right font-bold {{ $record->net_cash >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                        Rs {{ number_format($record->net_cash, 2) }}
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex justify-center gap-2">
                            <a href="{{ route('mart-records.show', $record) }}"
                               class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-emerald-50 hover:bg-emerald-100 text-emerald-600 border border-emerald-200 transition hover:scale-110"
                               title="View">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                            </a>
                            <a href="{{ route('mart-records.edit', $record) }}"
                               class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-600 border border-amber-200 transition hover:scale-110"
                               title="Edit">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </a>
                            <form action="{{ route('mart-records.destroy', $record) }}" method="POST" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" onclick="return confirm('Are you sure you want to delete this record?')"
                                    class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 transition hover:scale-110"
                                    title="Delete">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-slate-500">
                        @if(request()->hasAny(['search', 'year', 'month', 'from', 'to']))
                            <p class="text-sm font-medium">No records match your filters</p>
                            <p class="text-xs text-slate-400 mt-1">
                                Try changing the filters or
                                <a href="{{ route('mart-records.index') }}" class="text-emerald-600 hover:underline font-semibold">reset all</a>
                            </p>
                        @else
                            <p class="text-sm font-medium">No records yet</p>
                            <p class="text-xs text-slate-400 mt-1">
                                <a href="{{ route('mart-records.create') }}" class="text-emerald-600 hover:underline font-semibold">Add your first record</a>
                            </p>
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>

            @if($records->count() > 0)
            <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                <tr>
                    <td colspan="2" class="px-6 py-4 text-sm font-bold text-slate-700 uppercase tracking-wider">
                        Page Total
                    </td>
                    <td class="px-6 py-4 text-sm text-right font-bold text-emerald-700">
                        Rs {{ number_format($records->sum('total_sale'), 2) }}
                    </td>
                    <td class="px-6 py-4 text-sm text-right font-bold text-rose-700">
                        Rs {{ number_format($records->sum('total_expense'), 2) }}
                    </td>
                    <td class="px-6 py-4 text-sm text-right font-bold text-emerald-700">
                        Rs {{ number_format($records->sum('net_cash'), 2) }}
                    </td>
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>

        @if($records->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 flex justify-end">
            {{ $records->appends(request()->query())->links('pagination::tailwind') }}
        </div>
        @endif
    </div>
</div>

@endsection