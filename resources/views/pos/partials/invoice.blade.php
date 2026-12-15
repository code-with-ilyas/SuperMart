{{-- Professional sales invoice — shared by the POS invoice dialog and the standalone print page. --}}
@php
    $brand = \App\Models\SiteSetting::brandContext($order->tenant_id ?? null);
    $itemsTotal = $order->items->sum('total');
    $discount = (float) ($order->discount ?? 0);
    $tax = (float) ($order->tax ?? 0);
    $due = (float) $order->remaining_balance;
    $received = (float) $order->paid_amount;
    $discountLabel = 'Discount';
    if (($order->discount_type ?? null) === 'percent' && (float) ($order->discount_value ?? 0) > 0) {
        $discountLabel .= ' (' . rtrim(rtrim(number_format((float) $order->discount_value, 2), '0'), '.') . '%)';
    }
@endphp
<style>
    .sm-invoice { font-family: 'Segoe UI', Arial, sans-serif; color: #0B1F3A; background: #fff; width: 100%; max-width: 400px; margin: 0 auto; border-radius: 14px; overflow: hidden; border: 1px solid #e5e7eb; }
    .sm-invoice * { box-sizing: border-box; }
    .sm-inv-head { background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%); color: #fff; padding: 18px 20px 14px; text-align: center; }
    .sm-inv-logo { width: 52px; height: 52px; border-radius: 12px; object-fit: cover; background: rgba(255,255,255,.12); margin: 0 auto 8px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px; color: #34d399; overflow: hidden; }
    .sm-inv-logo img { width: 100%; height: 100%; object-fit: cover; }
    .sm-inv-store { font-size: 20px; font-weight: 800; letter-spacing: .4px; line-height: 1.2; }
    .sm-inv-tagline { font-size: 11px; color: #7dd3b8; margin-top: 2px; }
    .sm-inv-contact { font-size: 11px; color: rgba(255,255,255,.78); margin-top: 6px; line-height: 1.5; }
    .sm-inv-badge { display: inline-block; margin-top: 10px; background: #10B981; color: #fff; font-size: 11px; font-weight: 800; letter-spacing: 1.6px; padding: 4px 14px; border-radius: 999px; }
    .sm-inv-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 5px 14px; padding: 14px 20px 10px; font-size: 12.5px; border-bottom: 1px dashed #d1d5db; }
    .sm-inv-meta .k { color: #6b7280; }
    .sm-inv-meta .v { font-weight: 700; text-align: right; }
    .sm-inv-items { padding: 10px 20px 4px; }
    .sm-inv-items table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .sm-inv-items th { text-align: left; font-size: 10.5px; letter-spacing: .8px; text-transform: uppercase; color: #6b7280; padding: 6px 0; border-bottom: 2px solid #0B1F3A; }
    .sm-inv-items th.r, .sm-inv-items td.r { text-align: right; }
    .sm-inv-items th.c, .sm-inv-items td.c { text-align: center; }
    .sm-inv-items td { padding: 7px 0; border-bottom: 1px dotted #e5e7eb; vertical-align: top; }
    .sm-inv-items tr:last-child td { border-bottom: none; }
    .sm-inv-item-name { font-weight: 600; }
    .sm-inv-item-rate { color: #6b7280; font-size: 11px; }
    .sm-inv-totals { padding: 10px 20px 4px; font-size: 13px; }
    .sm-inv-row { display: flex; justify-content: space-between; padding: 3px 0; color: #374151; }
    .sm-inv-row .amt { font-weight: 700; }
    .sm-inv-grand { display: flex; justify-content: space-between; align-items: center; border-top: 2px solid #0B1F3A; margin-top: 8px; padding-top: 10px; font-size: 17px; font-weight: 800; }
    .sm-inv-grand .amt { color: #059669; }
    .sm-inv-pay { margin: 12px 20px 4px; border-radius: 10px; padding: 10px 14px; font-size: 13px; }
    .sm-inv-pay .sm-inv-row { padding: 2px 0; }
    .sm-inv-pay.due { background: #fef2f2; border: 1.5px solid #fca5a5; }
    .sm-inv-pay.due .due-amt { color: #dc2626; font-weight: 800; font-size: 15px; }
    .sm-inv-pay.full { background: #ecfdf5; border: 1.5px solid #a7e8cd; }
    .sm-inv-pay.full .full-note { color: #059669; font-weight: 800; text-align: center; }
    .sm-inv-pay .change-amt { color: #059669; font-weight: 800; font-size: 15px; }
    .sm-inv-foot { text-align: center; padding: 14px 20px 18px; }
    .sm-inv-thanks { font-size: 14px; font-weight: 800; }
    .sm-inv-thanks span { color: #10B981; }
    .sm-inv-foot-sub { font-size: 11px; color: #6b7280; margin-top: 3px; line-height: 1.5; }
    .sm-inv-foot-meta { font-size: 10px; color: #9ca3af; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #e5e7eb; }
    @media print {
        .sm-invoice { border: none; border-radius: 0; max-width: 100%; }
        .sm-inv-head { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sm-inv-badge, .sm-inv-pay { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
<div class="sm-invoice" data-invoice-order="{{ $order->id }}">
    <div class="sm-inv-head">
        <div class="sm-inv-logo">
            @if(!empty($brand['logo_url']))
                <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['full_name'] }}">
            @else
                {{ $brand['initials'] }}
            @endif
        </div>
        <div class="sm-inv-store">{{ $brand['full_name'] }}</div>
        @if(!empty($order->user?->branch?->name))
            <div class="sm-inv-tagline">{{ $order->user->branch->name }}</div>
        @elseif(!empty($brand['tagline']))
            <div class="sm-inv-tagline">{{ $brand['tagline'] }}</div>
        @endif
        <div class="sm-inv-contact">
            @if(!empty($brand['address'])){{ $brand['address'] }}<br>@endif
            @if(!empty($brand['phone']))📞 {{ $brand['phone'] }}@endif
            @if(!empty($brand['email'])) &nbsp;✉️ {{ $brand['email'] }}@endif
        </div>
        <span class="sm-inv-badge">SALES INVOICE</span>
    </div>

    <div class="sm-inv-meta">
        <span class="k">Invoice #</span>
        <span class="v">{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>
        <span class="k">Date</span>
        <span class="v">{{ $order->created_at->format('d M Y') }}</span>
        <span class="k">Time</span>
        <span class="v">{{ $order->created_at->format('h:i A') }}</span>
        <span class="k">Cashier</span>
        <span class="v">{{ $order->user->name ?? 'Admin' }}</span>
        <span class="k">Customer</span>
        <span class="v">{{ $order->customer->name ?? 'Walk-In Customer' }}</span>
        <span class="k">Payment</span>
        <span class="v">{{ ucfirst($order->payment_type ?? $order->payment_method ?? 'Cash') }}</span>
    </div>

    <div class="sm-inv-items">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="c">Qty</th>
                    <th class="r">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>
                        <div class="sm-inv-item-name">{{ $item->product->name ?? 'Item' }}</div>
                        <div class="sm-inv-item-rate">Rs {{ number_format($item->price, 2) }} × {{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</div>
                    </td>
                    <td class="c">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td>
                    <td class="r">Rs {{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="sm-inv-totals">
        <div class="sm-inv-row"><span>Subtotal ({{ $order->items->sum('quantity') }} items)</span><span class="amt">Rs {{ number_format($itemsTotal, 2) }}</span></div>
        @if($discount > 0)
        <div class="sm-inv-row"><span>{{ $discountLabel }}</span><span class="amt">− Rs {{ number_format($discount, 2) }}</span></div>
        @endif
        @if($tax > 0)
        <div class="sm-inv-row"><span>Tax</span><span class="amt">Rs {{ number_format($tax, 2) }}</span></div>
        @endif
        <div class="sm-inv-grand"><span>TOTAL</span><span class="amt">Rs {{ number_format($order->total_amount, 2) }}</span></div>
    </div>

    <div class="sm-inv-pay {{ $due > 0 ? 'due' : 'full' }}" data-invoice-paybox>
        <div class="sm-inv-row"><span>Received (Wasool)</span><span class="amt" data-invoice-received>Rs {{ number_format($received, 2) }}</span></div>
        <div class="sm-inv-row" data-invoice-change-row style="display:none;"><span>Change (Wapas)</span><span class="change-amt" data-invoice-change>Rs 0.00</span></div>
        @if($due > 0)
        <div class="sm-inv-row"><span>Due (Baqaya)</span><span class="due-amt">Rs {{ number_format($due, 2) }}</span></div>
        <div style="font-size:11px;color:#b91c1c;margin-top:2px;">Ye baqaya customer ke ledger mein darj hai.</div>
        @else
        <div class="full-note" data-invoice-full-note>✅ Full Payment Received</div>
        @endif
    </div>

    <div class="sm-inv-foot">
        <div class="sm-inv-thanks">Thank You <span>❤️</span> for Shopping!</div>
        <div class="sm-inv-foot-sub">Shukriya! Dobara tashreef layen.<br>{{ $brand['full_name'] }}@if(!empty($brand['phone'])) · {{ $brand['phone'] }}@endif</div>
        <div class="sm-inv-foot-meta">Computer generated invoice · No signature required<br>{{ $order->created_at->format('d-m-Y h:i:s A') }}</div>
    </div>
</div>
