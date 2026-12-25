@extends('layouts.app')

@section('content')

<div class="max-w-7xl mx-auto px-6 py-6">

    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-3">
            <div class="bg-emerald-50 rounded-xl p-2.5 border border-emerald-100">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900 tracking-tight">Supplier Purchases</h2>
                <p class="text-[10px] text-gray-500 tracking-wider uppercase font-semibold">Manage purchase orders</p>
            </div>
        </div>
        <a href="{{ route('supplier-purchases.create') }}" 
           class="group flex items-center gap-1.5 px-4 py-2 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-500 hover:to-emerald-400 text-white rounded-lg transition-all duration-200 text-xs font-semibold shadow-md hover:shadow-emerald-500/30 border border-emerald-400/20 hover:scale-105">
            <svg class="w-3.5 h-3.5 group-hover:rotate-90 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
            </svg>
            New Purchase
        </a>
    </div>

    <!-- Table -->
    <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-gray-200">

        <table class="w-full table-fixed divide-y divide-gray-100">

            <thead class="bg-gray-50">
                <tr>
                    <th class="w-[4%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">#</th>
                    <th class="w-[10%] px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Supplier</th>
                    <th class="w-[8%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Invoice</th>
                    <th class="w-[7%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                    <th class="w-[9%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                    <th class="w-[11%] px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Product</th>
                    <th class="w-[5%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Qty</th>
                    <th class="w-[6%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Cost</th>
                    <th class="w-[7%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Subtotal</th>
                    <th class="w-[6%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Profit %</th>
                    <th class="w-[7%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Sell Price</th>
                    <th class="w-[8%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Expiry</th>
                    <th class="w-[8%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Total</th>
                    <th class="w-[8%]  px-2 py-3 text-left text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Profit</th>
                    <th class="w-[5%]  px-2 py-3 text-center text-[10px] font-semibold text-gray-600 uppercase tracking-wider">Act.</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100 bg-white">

                @forelse($purchases as $purchase)

                    @foreach($purchase->items as $itemIndex => $item)

                    <tr class="hover:bg-emerald-50/40 transition duration-200">

                        <td class="px-2 py-2 text-xs text-gray-500 align-top truncate">
                            @if($itemIndex === 0) {{ $purchases->firstItem() + $loop->parent->index }} @endif
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-900 align-top truncate">
                            @if($itemIndex === 0) {{ $purchase->supplier->name ?? '-' }} @endif
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-700 align-top truncate">
                            @if($itemIndex === 0) {{ $purchase->invoice_no }} @endif
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-700 align-top truncate">
                            @if($itemIndex === 0) {{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d-m-y') }} @endif
                        </td>

                        <td class="px-2 py-2 text-xs align-top">
                            @if($itemIndex === 0)
                                @if($purchase->status === 'received')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Received</span>
                                @elseif($purchase->status === 'cancelled')
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-red-50 text-red-700 border border-red-200">Cancelled</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">{{ ucfirst($purchase->status) }}</span>
                                    <span class="block text-[9px] text-amber-600 mt-0.5">Stock pending</span>
                                @endif
                            @endif
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-900 align-top truncate" title="{{ $item->product->name ?? 'N/A' }}">
                            {{ $item->product->name ?? 'N/A' }}
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-700 align-top truncate">
                            {{ number_format($item->quantity, 2) }}
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-700 align-top truncate">
                            {{ number_format($item->cost_price, 2) }}
                        </td>

                        <td class="px-2 py-2 text-xs text-gray-700 align-top truncate">
                            {{ number_format($item->subtotal, 2) }}
                        </td>

                        <td class="px-2 py-2 text-xs text-amber-600 font-semibold align-top truncate">
                            {{ number_format($item->profit_margin ?? 0, 1) }}%
                        </td>

                        <td class="px-2 py-2 text-xs text-emerald-600 font-semibold align-top truncate">
                            {{ number_format($item->selling_price ?? 0, 2) }}
                        </td>

                        <td class="px-2 py-2 text-xs align-top truncate">
                            @if($item->expiry_date)
                                @php
                                    $expiry = \Carbon\Carbon::parse($item->expiry_date);
                                    $isExpired = $expiry->isPast();
                                    $isSoon = !$isExpired && $expiry->diffInDays(now()) <= 30;
                                @endphp
                                <span class="{{ $isExpired ? 'text-red-600 font-semibold' : ($isSoon ? 'text-amber-600 font-semibold' : 'text-gray-700') }}">
                                    {{ $expiry->format('d-m-y') }}
                                </span>
                            @else
                                <span class="text-gray-400 italic">N/A</span>
                            @endif
                        </td>

                        <td class="px-2 py-2 text-xs font-semibold text-emerald-600 align-top truncate">
                            @if($itemIndex === 0) {{ number_format($purchase->total_amount, 2) }} @endif
                        </td>

                        <td class="px-2 py-2 text-xs font-semibold text-emerald-600 align-top truncate">
                            @if($itemIndex === 0) {{ number_format($purchase->total_profit ?? 0, 2) }} @endif
                        </td>

                        <td class="px-2 py-2 align-top">
                            @if($itemIndex === 0)
                            <div class="flex items-center justify-center gap-1">

                                @if(in_array($purchase->status, ['pending', 'approved']))
                                <form action="{{ route('supplier-purchases.mark-received', $purchase->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Mark this purchase as received? Its stock will be added to inventory.')"
                                    class="inline">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-600 hover:text-emerald-700 border border-emerald-200 transition"
                                        title="Mark Received (stock add hoga)">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </form>
                                @endif

                                <a href="{{ route('supplier-purchases.edit', $purchase->id) }}"
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-600 hover:text-amber-700 border border-amber-200 transition"
                                    title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                    </svg>
                                </a>

                                <form action="{{ route('supplier-purchases.destroy', $purchase->id) }}"
                                    method="POST"
                                    onsubmit="return confirm('Delete this purchase?')"
                                    class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-red-50 hover:bg-red-100 text-red-600 hover:text-red-700 border border-red-200 transition"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </form>

                            </div>
                            @endif
                        </td>

                    </tr>

                    @endforeach

                @empty

                <tr>
                    <td colspan="15" class="px-4 py-10 text-center text-gray-500">
                        <svg class="w-10 h-10 text-gray-300 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                        <p class="text-sm font-medium">No purchases found</p>
                        <p class="text-xs text-gray-400 mt-1">Start by creating your first purchase order</p>
                    </td>
                </tr>

                @endforelse

            </tbody>

        </table>

        @if(method_exists($purchases, 'links'))
        <div class="px-6 py-4 border-t border-gray-100 bg-white">
            {{ $purchases->links('pagination::tailwind') }}
        </div>
        @endif

    </div>

</div>

<style>
    /* Pure White Pagination with Blue Active */
    .pagination {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: center;
        padding: 0;
        margin: 0;
        background: #ffffff;
    }
    .pagination li { list-style: none; margin: 0; background: #ffffff; }
    .pagination li a,
    .pagination li span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 36px;
        height: 36px;
        padding: 0 12px;
        font-size: 12.5px;
        font-weight: 600;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        text-decoration: none;
        transition: all 0.2s ease;
        border: 1px solid #dbeafe;
        box-shadow: 0 1px 2px rgba(37, 99, 235, 0.05);
    }
    .pagination li a:hover {
        background: #eff6ff;
        color: #2563eb;
        border-color: #93c5fd;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.15);
    }
    .pagination li.active span {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35);
    }
    .pagination li.disabled span {
        opacity: 0.4;
        cursor: not-allowed;
        background: #ffffff;
        color: #93c5fd;
        border-color: #eff6ff;
        box-shadow: none;
    }
    .pagination svg {
        width: 14px;
        height: 14px;
        color: currentColor;
    }
</style>

@endsection