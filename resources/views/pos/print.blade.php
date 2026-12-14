<!DOCTYPE html>
<html>
<head>
    <title>Receipt #{{ $order->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            padding: 20px;
            max-width: 380px;
            margin: 0 auto;
            background: #fff;
        }
        .receipt {
            padding: 10px;
            background: #fff;
            border-radius: 16px;
        }
        
        /* Header - Same as modal gradient */
        .header {
            background: linear-gradient(to right, #1f2937, #111827);
            padding: 16px 20px;
            border-radius: 12px 12px 0 0;
            text-align: center;
            margin-bottom: 0;
        }
        .header .store-name {
            font-size: 18px;
            font-weight: bold;
            color: #ffffff;
            letter-spacing: 1px;
        }
        .header .store-address {
            font-size: 11px;
            color: #93c5fd;
            margin: 3px 0;
        }
        .header .store-address i {
            color: #60a5fa;
        }
        .header .receipt-title {
            color: #ffffff;
            font-size: 16px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed rgba(255,255,255,0.2);
        }
        .header .receipt-title span {
            background: rgba(59, 130, 246, 0.2);
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 14px;
            color: #93c5fd;
        }
        
        /* Order Info - Like modal body */
        .order-info {
            background: #f9fafb;
            padding: 12px 16px;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px 10px;
            font-size: 12px;
        }
        .order-info .label {
            color: #6b7280;
        }
        .order-info .value {
            color: #1f2937;
            font-weight: 600;
            text-align: right;
        }
        .order-info .full-width {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4px 0;
            background: #e5e7eb;
            border-radius: 6px;
            font-weight: bold;
            color: #1f2937;
            margin-top: 2px;
        }
        
        /* Items - Same as cart items */
        .items {
            padding: 12px 16px;
            background: #f9fafb;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
        }
        .items-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            color: #1f2937;
            padding-bottom: 8px;
            border-bottom: 2px solid #1f2937;
            margin-bottom: 8px;
            font-size: 13px;
        }
        .item {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dotted #e5e7eb;
            align-items: center;
        }
        .item:last-child {
            border-bottom: none;
        }
        .item-details {
            flex: 1;
        }
        .item-name {
            font-size: 13px;
            color: #1f2937;
            font-weight: 500;
        }
        .item-qty {
            font-size: 11px;
            color: #6b7280;
        }
        .item-price {
            font-weight: 600;
            color: #2563eb;
            font-size: 13px;
            min-width: 70px;
            text-align: right;
        }
        
        /* Totals - Like modal */
        .totals {
            padding: 12px 16px;
            background: #ffffff;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 13px;
            color: #4b5563;
        }
        .total-row .label {
            color: #6b7280;
        }
        .total-row .amount {
            font-weight: 600;
        }
        
        /* Grand Total - Like modal */
        .grand-total {
            display: flex;
            justify-content: space-between;
            padding: 10px 0 6px 0;
            border-top: 2px solid #1f2937;
            margin-top: 6px;
            font-size: 18px;
            font-weight: bold;
            color: #2563eb;
        }
        .grand-total .label {
            color: #1f2937;
        }
        
        /* Payment Details - Like modal calculation results */
        .payment-details {
            padding: 10px 16px;
            background: #ffffff;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            border-bottom: 1px solid #e5e7eb;
            border-radius: 0 0 12px 12px;
        }
        .payment-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 12px;
            border-radius: 8px;
            margin: 4px 0;
            font-size: 13px;
            font-weight: 600;
        }
        .payment-row.paid {
            background: #f0fdf4;
            border: 2px solid #86efac;
            color: #16a34a;
        }
        .payment-row.change {
            background: #eff6ff;
            border: 2px solid #93c5fd;
            color: #2563eb;
        }
        .payment-row.exact {
            background: #eff6ff;
            border: 2px solid #93c5fd;
            color: #2563eb;
            justify-content: center;
        }
        .payment-row.remaining {
            background: #fef2f2;
            border: 2px solid #fca5a5;
            color: #dc2626;
        }
        .payment-row .label {
            font-weight: normal;
        }
        .payment-row .amount {
            font-weight: bold;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            padding: 16px 20px;
            margin-top: 12px;
            background: #f9fafb;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }
        .footer .thanks {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 4px;
        }
        .footer .thanks span {
            color: #eab308;
        }
        .footer .sub-text {
            font-size: 11px;
            color: #6b7280;
            margin: 2px 0;
        }
        .footer .sub-text strong {
            color: #1f2937;
        }
        .footer .meta {
            font-size: 10px;
            color: #9ca3af;
            margin-top: 6px;
            padding-top: 6px;
            border-top: 1px dashed #e5e7eb;
        }
        
        .divider {
            border: none;
            border-top: 1px dashed #e5e7eb;
            margin: 0;
        }
        
        @media print {
            body {
                padding: 10px;
                background: #fff;
            }
            .receipt {
                padding: 0;
                max-width: 100%;
            }
            .header {
                border-radius: 8px 8px 0 0;
            }
            .payment-details {
                border-radius: 0 0 8px 8px;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- HEADER -->
        <div class="header">
            @php $brand = \App\Models\SiteSetting::brandContext($order->tenant_id ?? null); @endphp
            <div class="store-name">🏪 {{ $brand['full_name'] }}</div>
            @if(!empty($order->user?->branch?->name))
                <div class="store-address">{{ $order->user->branch->name }}</div>
            @endif
            @if(!empty($brand['address']))
                <div class="store-address"><i>📍</i> {{ $brand['address'] }}</div>
            @endif
            @if(!empty($brand['phone']))
                <div class="store-address"><i>📞</i> {{ $brand['phone'] }}</div>
            @endif
            @if(!empty($brand['email']))
                <div class="store-address"><i>✉️</i> {{ $brand['email'] }}</div>
            @endif
            <div class="receipt-title">
                <span>🧾 SALES RECEIPT</span>
            </div>
        </div>

        <!-- ORDER INFO -->
        <div class="order-info">
            <span class="label">Order #</span>
            <span class="value">{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}</span>
            
            <span class="label">Date</span>
            <span class="value">{{ $order->created_at->format('d-m-Y') }}</span>
            
            <span class="label">Time</span>
            <span class="value">{{ $order->created_at->format('h:i:s A') }}</span>
            
            <span class="label">Cashier</span>
            <span class="value">{{ $order->user->name ?? 'Admin' }}</span>
            
            @if($order->customer_id)
            <span class="label">Customer</span>
            <span class="value">{{ $order->customer->name ?? 'Walk-In' }}</span>
            @endif
            
            <div class="full-width">
                Items: {{ $order->items->sum('quantity') }}
            </div>
        </div>

        <!-- ITEMS -->
        <div class="items">
            <div class="items-header">
                <span>Item</span>
                <span>Total</span>
            </div>
            @foreach($order->items as $item)
            <div class="item">
                <div class="item-details">
                    <div class="item-name">{{ $item->product->name }}</div>
                    <div class="item-qty">{{ $item->quantity }} × Rs {{ number_format($item->price, 0) }}</div>
                </div>
                <div class="item-price">Rs {{ number_format($item->total, 0) }}</div>
            </div>
            @endforeach
        </div>

        <!-- TOTALS -->
        <div class="totals">
            <div class="total-row">
                <span class="label">Subtotal</span>
                <span class="amount">Rs {{ number_format($order->total_amount, 0) }}</span>
            </div>
            <div class="total-row">
                <span class="label">Discount</span>
                <span class="amount">Rs 0</span>
            </div>
            <div class="total-row">
                <span class="label">Tax (0%)</span>
                <span class="amount">Rs 0</span>
            </div>
            <div class="grand-total">
                <span class="label">TOTAL</span>
                <span>Rs {{ number_format($order->total_amount, 0) }}</span>
            </div>
        </div>

        <!-- PAYMENT DETAILS - EXACTLY LIKE MODAL -->
        <div class="payment-details">
            <!-- Total Amount (Like modal) -->
            <div class="total-row" style="padding: 6px 0; font-size: 14px;">
                <span class="label" style="font-weight: 600;">Total Amount</span>
                <span class="amount" style="font-weight: bold; font-size: 16px;">Rs {{ number_format($order->total_amount, 0) }}</span>
            </div>

            <!-- Amount Received (Like modal) -->
            <div class="total-row" style="padding: 4px 0 8px 0; border-bottom: 1px dashed #e5e7eb; font-size: 14px;">
                <span class="label" style="font-weight: 600;">Amount Received</span>
                <span class="amount" style="font-weight: bold; font-size: 16px;">Rs {{ number_format($order->paid_amount, 0) }}</span>
            </div>
            
            @php
                $change = $order->paid_amount - $order->total_amount;
                $remaining = $order->total_amount - $order->paid_amount;
            @endphp
            
            <!-- Change Row (Like modal change row) -->
            @if($change > 0)
            <div class="payment-row change" style="margin-top: 8px;">
                <span class="label">🔄 Change</span>
                <span class="amount">Rs {{ number_format($change, 0) }}</span>
            </div>
            @endif
            
            <!-- Remaining Row (Like modal remaining row) -->
            @if($remaining > 0)
            <div class="payment-row remaining" style="margin-top: 8px;">
                <span class="label">⚠️ Remaining</span>
                <span class="amount">Rs {{ number_format($remaining, 0) }}</span>
            </div>
            @endif
            
            <!-- Exact Payment Row (Like modal exact row) -->
            @if($change == 0 && $remaining == 0)
            <div class="payment-row exact" style="margin-top: 8px;">
                <span>✅ Exact Payment</span>
            </div>
            @endif
            
            <!-- Payment Method -->
            <div class="total-row" style="padding-top: 8px; margin-top: 6px; border-top: 1px dashed #e5e7eb; font-size: 12px;">
                <span class="label">Payment Method</span>
                <span class="amount" style="color: #1f2937; font-weight: 600;">Cash</span>
            </div>
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <div class="thanks">Thank You <span>❤️</span> for Your Purchase!</div>
            <div class="sub-text">
                <strong>{{ $order->items->sum('quantity') }}</strong> items sold
            </div>
            <div class="sub-text">
                {{ $order->created_at->format('d-m-Y h:i:s A') }}
            </div>
            <div class="meta">
                ** This is a computer generated receipt **<br>
                ** No signature required **
            </div>
        </div>
    </div>

    <!-- ✅ REMOVED AUTO-PRINT SCRIPT - Print is triggered from POS -->
</body>
</html>