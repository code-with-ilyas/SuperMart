@extends('layouts.app')

@section('content')

<div class="max-w-3xl mx-auto px-4 py-6">

    <div class="mb-6 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900 tracking-tight">📄 {{ $martRecord->label }}
                @if($martRecord->source === 'auto')
                    <span class="ml-1 align-middle text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-600 text-white">AUTO — SYSTEM SE</span>
                @else
                    <span class="ml-1 align-middle text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-amber-500 text-white">MANUAL (PURANA)</span>
                @endif
            </h2>
            <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Monthly Record Details</p>
        </div>
        <a href="{{ route('mart-records.index') }}"
           class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition">
            ← Back
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 p-6">
            <p class="text-emerald-100 text-xs uppercase tracking-wider font-bold">Monthly Record</p>
            <h3 class="text-2xl font-bold text-white mt-1">{{ $martRecord->month_name }} {{ $martRecord->year }}</h3>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-emerald-50 rounded-xl p-4 border border-emerald-100">
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider mb-1">Total Sale</p>
                    <p class="text-xl font-bold text-emerald-700">Rs {{ number_format($martRecord->total_sale, 2) }}</p>
                </div>
                <div class="bg-rose-50 rounded-xl p-4 border border-rose-100">
                    <p class="text-xs text-rose-700 font-bold uppercase tracking-wider mb-1">Total Expense</p>
                    <p class="text-xl font-bold text-rose-700">Rs {{ number_format($martRecord->total_expense, 2) }}</p>
                </div>
                <div class="bg-emerald-50 rounded-xl p-4 border border-emerald-100">
                    <p class="text-xs text-emerald-700 font-bold uppercase tracking-wider mb-1">Net Cash</p>
                    <p class="text-xl font-bold {{ $martRecord->net_cash >= 0 ? 'text-emerald-700' : 'text-red-700' }}">
                        Rs {{ number_format($martRecord->net_cash, 2) }}
                    </p>
                </div>
            </div>

            @if($martRecord->notes)
            <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider mb-2">Notes</p>
                <p class="text-sm text-slate-700 whitespace-pre-line">{{ $martRecord->notes }}</p>
            </div>
            @endif

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <p class="text-xs text-slate-500">Added: {{ $martRecord->created_at->format('d M Y, h:i A') }}</p>

                <div class="flex gap-2">
                    <a href="{{ route('mart-records.edit', $martRecord) }}"
                       class="px-4 py-2 bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg text-xs font-semibold border border-amber-200 transition">
                        Edit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection