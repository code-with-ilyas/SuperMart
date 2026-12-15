@extends('layouts.app')

@section('content')

<div class="max-w-7xl mx-auto px-4 py-6">

    {{-- Page Header --}}
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Stock Reports</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Monthly stock snapshots for printing & PDF</p>
            </div>
        </div>

        <a href="{{ route('stock-reports.create') }}"
           class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-600 hover:from-emerald-500 hover:to-emerald-500 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            Generate New Report
        </a>
    </div>

    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span><strong>Auto Monthly Report:</strong> Har mahine ki 1 tareekh ko pichle mahine ki stock report khud ban jati hai — aap ko kuch karne ki zaroorat nahi. Auto bani hui report par "Auto-generated monthly report" note likha hota hai.</span>
    </div>

    @if(session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 flex items-center gap-2 text-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        {{ session('error') }}
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Total Reports</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total_reports']) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 p-5">
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Purchase Value</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">Rs {{ number_format($stats['total_purchase'], 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-2xl border border-emerald-100 p-5">
            <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider">Total Sale Value</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">Rs {{ number_format($stats['total_sale'], 2) }}</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-4">
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by report title..."
                    class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
            </div>
            <div class="md:col-span-2">
                <select name="year" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Years</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="month" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500">
                    <option value="">All Months</option>
                    @foreach($months as $num => $name)
                        <option value="{{ $num }}" {{ request('month') == $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                    class="flex-1 px-3 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-semibold transition whitespace-nowrap">
                    Filter
                </button>
                <a href="{{ route('stock-reports.index') }}"
                   class="flex-1 px-3 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-semibold text-slate-700 text-center transition whitespace-nowrap">
                    Reset
                </a>
            </div>
            <div class="md:col-span-2 text-right self-center">
                <p class="text-xs text-slate-500">
                    {{ $reports->total() }} report(s)
                </p>
            </div>
        </form>
    </div>

    {{-- Reports Grid --}}
    @if($reports->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($reports as $report)
                <div class="bg-white rounded-2xl border border-slate-200 hover:shadow-lg hover:border-emerald-300 transition-all duration-300 overflow-hidden">

                    {{-- Card Header --}}
                    <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 p-4">
                        <p class="text-white font-bold text-sm truncate">{{ $report->title }}</p>
                        <p class="text-emerald-100 text-xs mt-0.5">{{ $report->date_range }}</p>
                    </div>

                    {{-- Card Body --}}
                    <div class="p-4">
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div>
                                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Products</p>
                                <p class="text-sm font-bold text-slate-900">{{ number_format($report->total_products) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Days</p>
                                <p class="text-sm font-bold text-slate-900">{{ $report->days_count }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Stock In</p>
                                <p class="text-sm font-bold text-emerald-600">{{ number_format($report->total_stock_in, 2) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-rose-700 font-bold uppercase tracking-wider">Stock Out</p>
                                <p class="text-sm font-bold text-rose-600">{{ number_format($report->total_stock_out, 2) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Closing</p>
                                <p class="text-sm font-bold text-emerald-600">{{ number_format($report->total_closing, 2) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Current</p>
                                <p class="text-sm font-bold text-emerald-600">{{ number_format($report->total_current_stock, 2) }}</p>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-3 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-slate-500">Purchase Value</span>
                                <span class="text-xs font-semibold text-emerald-600">Rs {{ number_format($report->total_purchase_value, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-slate-500">Sale Value</span>
                                <span class="text-xs font-semibold text-emerald-600">Rs {{ number_format($report->total_sale_value, 2) }}</span>
                            </div>
                        </div>

                        {{-- Meta --}}
                        <p class="text-[10px] text-slate-400 mt-3">
                            Generated {{ $report->created_at->diffForHumans() }}
                            @if($report->creator) by {{ $report->creator->name }} @endif
                        </p>

                        {{-- Actions --}}
                        <div class="flex items-center gap-2 mt-4">
                            <a href="{{ route('stock-reports.show', $report) }}"
                               class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                View
                            </a>

                            <a href="{{ route('stock-reports.pdf', $report) }}"
                               class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                PDF
                            </a>

                            <a href="{{ route('stock-reports.print', $report) }}" target="_blank"
                               class="flex-1 flex items-center justify-center gap-1 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-lg text-xs font-semibold transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                </svg>
                                Print
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($reports->hasPages())
            <div class="mt-6 flex justify-end">
                {{ $reports->links('pagination::tailwind') }}
            </div>
        @endif
    @else
        <div class="bg-white rounded-2xl border-2 border-dashed border-slate-200 p-12 text-center">
            <div class="w-16 h-16 rounded-full bg-emerald-50 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-900 mb-1">No reports yet</h3>
            <p class="text-sm text-slate-500 mb-4">Generate your first stock report to see it here.</p>
            <a href="{{ route('stock-reports.create') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                </svg>
                Generate Report
            </a>
        </div>
    @endif

</div>

@endsection