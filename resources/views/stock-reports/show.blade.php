@extends('layouts.app')

@section('content')

<div class="max-w-[1600px] mx-auto px-4 py-6">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-5">
        <div class="flex items-center gap-3">
            <a href="{{ route('stock-reports.index') }}"
               class="p-2 hover:bg-slate-100 rounded-lg transition">
                <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">{{ $stockReport->title }}</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">{{ $stockReport->date_range }} • {{ $stockReport->days_count }} days</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('stock-reports.pdf', $stockReport) }}"
               class="flex items-center gap-1.5 px-3 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                PDF
            </a>
            <a href="{{ route('stock-reports.print', $stockReport) }}" target="_blank"
               class="flex items-center gap-1.5 px-3 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Print
            </a>
            <form action="{{ route('stock-reports.destroy', $stockReport) }}" method="POST" class="inline"
                  onsubmit="return confirm('Delete this report? This cannot be undone.');">
                @csrf @method('DELETE')
                <button type="submit"
                    class="flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-semibold transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                    Delete
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-5 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
        {{ session('success') }}
    </div>
    @endif

    {{-- Stats --}}
    <div class="grid grid-cols-3 md:grid-cols-4 lg:grid-cols-7 gap-3 mb-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3">
            <p class="text-[10px] text-slate-500 font-bold uppercase tracking-wider">Products</p>
            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ number_format($stockReport->total_products) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-slate-50 rounded-xl border border-slate-200 p-3">
            <p class="text-[10px] text-slate-600 font-bold uppercase tracking-wider">Opening</p>
            <p class="text-lg font-bold text-slate-700 mt-0.5">{{ number_format($stockReport->total_opening, 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl border border-emerald-100 p-3">
            <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Stock In</p>
            <p class="text-lg font-bold text-emerald-600 mt-0.5">{{ number_format($stockReport->total_stock_in, 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-rose-50/40 rounded-xl border border-rose-100 p-3">
            <p class="text-[10px] text-rose-700 font-bold uppercase tracking-wider">Stock Out</p>
            <p class="text-lg font-bold text-rose-600 mt-0.5">{{ number_format($stockReport->total_stock_out, 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl border border-emerald-100 p-3">
            <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Closing</p>
            <p class="text-lg font-bold text-emerald-600 mt-0.5">{{ number_format($stockReport->total_closing, 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-emerald-50/40 rounded-xl border border-emerald-200 p-3">
            <p class="text-[10px] text-emerald-700 font-bold uppercase tracking-wider">Current Stock</p>
            <p class="text-lg font-bold text-emerald-600 mt-0.5">{{ number_format($stockReport->total_current_stock, 2) }}</p>
        </div>
        <div class="bg-gradient-to-br from-white to-amber-50/40 rounded-xl border border-amber-200 p-3">
            <p class="text-[10px] text-amber-700 font-bold uppercase tracking-wider">Difference</p>
            <p class="text-lg font-bold text-amber-600 mt-0.5">{{ number_format($stockReport->total_difference, 2) }}</p>
        </div>
    </div>

    {{-- Notes --}}
    @if($stockReport->notes)
    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 mb-5">
        <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider mb-1">Notes</p>
        <p class="text-xs text-amber-900 whitespace-pre-line">{{ $stockReport->notes }}</p>
    </div>
    @endif

    {{-- Table — Compact & No Scroll --}}
    <div class="bg-white shadow-lg rounded-2xl border border-slate-200">
        <table class="w-full table-fixed divide-y divide-slate-100 text-[10px]">
            <thead class="bg-slate-50">
                <tr>
                    <th class="w-[2%] px-1 py-2 text-left font-semibold text-slate-600 uppercase tracking-wider">#</th>
                    <th class="w-[16%] px-1 py-2 text-left font-semibold text-slate-600 uppercase tracking-wider">Product</th>
                    <th class="w-[8%] px-1 py-2 text-left font-semibold text-slate-600 uppercase tracking-wider">Category</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-slate-600 uppercase tracking-wider">Opening</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-emerald-700 uppercase tracking-wider">In</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-rose-700 uppercase tracking-wider">Out</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-emerald-700 uppercase tracking-wider">Closing</th>
                    <th class="w-[7%] px-1 py-2 text-right font-semibold text-emerald-700 uppercase tracking-wider">Current</th>
                    <th class="w-[5%] px-1 py-2 text-right font-semibold text-amber-700 uppercase tracking-wider">Diff</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-slate-600 uppercase tracking-wider">Cost</th>
                    <th class="w-[6%] px-1 py-2 text-right font-semibold text-slate-600 uppercase tracking-wider">Sale</th>
                    <th class="w-[8%] px-1 py-2 text-right font-semibold text-slate-600 uppercase tracking-wider">Purch. Value</th>
                    <th class="w-[8%] px-1 py-2 text-right font-semibold text-slate-600 uppercase tracking-wider">Sale Value</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($stockReport->items as $i => $item)
                <tr class="hover:bg-emerald-50/40 transition">
                    <td class="px-1 py-1.5 text-slate-500">{{ $i + 1 }}</td>
                    <td class="px-1 py-1.5">
                        <p class="font-semibold text-slate-900 truncate">{{ $item->product_name }}</p>
                        <p class="text-[9px] text-slate-500 font-mono truncate">{{ $item->product_sku }}</p>
                    </td>
                    <td class="px-1 py-1.5 text-slate-700 truncate">{{ $item->category_name }}</td>
                    <td class="px-1 py-1.5 text-right text-slate-700 font-semibold">{{ number_format($item->opening_stock, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-emerald-600 font-semibold">{{ number_format($item->stock_in, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-rose-600 font-semibold">{{ number_format($item->stock_out, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-emerald-600 font-bold">{{ number_format($item->closing_stock, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-emerald-600 font-bold">{{ number_format($item->current_stock, 2) }}</td>
                    <td class="px-1 py-1.5 text-right font-semibold {{ $item->stock_difference == 0 ? 'text-slate-400' : 'text-amber-600' }}">
                        {{ $item->stock_difference > 0 ? '+' : '' }}{{ number_format($item->stock_difference, 2) }}
                    </td>
                    <td class="px-1 py-1.5 text-right text-slate-600">{{ number_format($item->cost_price, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-slate-600">{{ number_format($item->sale_price, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-emerald-700 font-semibold">{{ number_format($item->purchase_value, 2) }}</td>
                    <td class="px-1 py-1.5 text-right text-emerald-700 font-semibold">{{ number_format($item->sale_value, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="13" class="px-6 py-8 text-center text-slate-500">
                        No items in this report.
                    </td>
                </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-50 border-t-2 border-slate-200">
                <tr>
                    <td colspan="3" class="px-1 py-2.5 font-bold text-slate-700 uppercase tracking-wider text-[10px]">Grand Total</td>
                    <td class="px-1 py-2.5 text-right font-bold text-slate-700">{{ number_format($stockReport->total_opening, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-emerald-700">{{ number_format($stockReport->total_stock_in, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-rose-700">{{ number_format($stockReport->total_stock_out, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-emerald-700">{{ number_format($stockReport->total_closing, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-emerald-700">{{ number_format($stockReport->total_current_stock, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-amber-700">{{ number_format($stockReport->total_difference, 2) }}</td>
                    <td colspan="2"></td>
                    <td class="px-1 py-2.5 text-right font-bold text-emerald-700">{{ number_format($stockReport->total_purchase_value, 2) }}</td>
                    <td class="px-1 py-2.5 text-right font-bold text-emerald-700">{{ number_format($stockReport->total_sale_value, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- Footer info --}}
    <div class="mt-4 text-center text-xs text-slate-500">
        Generated on {{ $stockReport->created_at->format('d M Y, h:i A') }}
        @if($stockReport->creator) by <strong>{{ $stockReport->creator->name }}</strong> @endif
    </div>

</div>

@endsection