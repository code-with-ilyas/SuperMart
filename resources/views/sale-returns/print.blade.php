<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Return Receipt #{{ $return->id }}</title>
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
            max-width: 400px;
            margin: 0 auto;
            background: #fff;
            color: #1a1a2e;
        }
        .receipt {
            padding: 10px;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header h1 {
            font-size: 20px;
            margin: 0;
        }
        .header .sub {
            font-size: 12px;
            color: #666;
        }
        .info {
            margin: 10px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }
        .item {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px dotted #ddd;
        }
        .total {
            border-top: 2px solid #333;
            padding-top: 10px;
            margin-top: 10px;
        }
        .total .row {
            padding: 4px 0;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            border-top: 2px dashed #333;
            padding-top: 10px;
            font-size: 12px;
            color: #666;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
        }
        .badge-success {
            background: #d1fae5;
            color: #065f46;
        }
        .badge-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }
        .badge-info {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Payment Details */
        .payment {
            margin: 10px 0;
            padding: 10px 12px;
            background: #f8fafc;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        .payment-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            font-size: 13px;
        }
        .payment-row.paid {
            color: #16a34a;
            font-weight: 600;
        }
        .payment-row.change {
            color: #2563eb;
            font-weight: 600;
        }
        .payment-row.exact {
            color: #2563eb;
            font-weight: 600;
            text-align: center;
            justify-content: center;
        }
        .payment-row.remaining {
            color: #dc2626;
            font-weight: 600;
        }
        .payment-divider {
            border-top: 1px dashed #ddd;
            padding-top: 6px;
            margin-top: 4px;
        }
        .payment-method {
            font-weight: 600;
        }

        .reason-box {
            margin: 10px 0;
            padding: 8px 12px;
            background: #f8fafc;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            font-size: 12px;
        }

        @media print {
            body {
                padding: 10px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- HEADER -->
        <div class="header">
            <h1>🔄 Return Receipt</h1>
            <div class="sub">#{{ str_pad($return->id, 6, '0', STR_PAD_LEFT) }}</div>
        </div>

        <!-- INFO -->
        <div class="info">
            <div class="row">
                <span>Order #</span>
                <span>#{{ str_pad($return->order_id, 6, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div class="row">
                <span>Customer</span>
                <span>{{ $return->customer->name ?? 'Walk-In' }}</span>
            </div>
            <div class="row">
                <span>Date</span>
                <span>{{ $return->return_date->format('d-m-Y') }}</span>
            </div>
            <div class="row">
                <span>Status</span>
                <span class="badge badge-{{ $return->status == 'completed' ? 'success' : ($return->status == 'pending' ? 'warning' : ($return->status == 'approved' ? 'info' : 'danger')) }}">
                    {{ ucfirst($return->status) }}
                </span>
            </div>
        </div>

        <hr style="border: 1px dashed #ddd;">

        <!-- ITEM -->
        <div class="item">
            <span><strong>{{ $return->product->name ?? 'N/A' }}</strong></span>
            <span>{{ $return->quantity }} × Rs {{ number_format($return->price, 0) }}</span>
        </div>

        <!-- TOTAL -->
        <div class="total">
            <div class="row">
                <span>Subtotal</span>
                <span>Rs {{ number_format($return->total_amount, 0) }}</span>
            </div>
            <div class="row">
                <span>Tax (0%)</span>
                <span>Rs 0</span>
            </div>
            <div class="row" style="font-size:18px; font-weight:bold; border-top:2px solid #333; padding-top:8px; margin-top:4px;">
                <span>TOTAL</span>
                <span>Rs {{ number_format($return->total_amount, 0) }}</span>
            </div>
        </div>

        <!-- PAYMENT DETAILS -->
        @php
            $change = $return->total_amount;
            $remaining = 0;
        @endphp
        <div class="payment">
            <div class="payment-row paid">
                <span>💰 Amount Paid</span>
                <span>Rs {{ number_format($return->total_amount, 0) }}</span>
            </div>
            @if($change > 0)
            <div class="payment-row change">
                <span>🔄 Change</span>
                <span>Rs {{ number_format($change, 0) }}</span>
            </div>
            @elseif($change == 0)
            <div class="payment-row exact">
                <span>✅ Exact Payment</span>
            </div>
            @endif
            @if($remaining > 0)
            <div class="payment-row remaining">
                <span>⚠️ Remaining Balance</span>
                <span>Rs {{ number_format($remaining, 0) }}</span>
            </div>
            @endif
            <div class="payment-divider"></div>
            <div class="payment-row" style="font-size:12px;">
                <span>Payment Method</span>
                <span class="payment-method">Cash</span>
            </div>
        </div>

        <!-- REASON -->
        @if($return->reason)
        <div class="reason-box">
            <strong>Reason:</strong> {{ $return->reason }}
        </div>
        @endif

        <!-- FOOTER -->
        <div class="footer">
            @php $brand = \App\Models\SiteSetting::brandContext($return->tenant_id ?? null); @endphp
            <p><strong>🏪 {{ $brand['footer_title'] }}</strong></p>
            <p>{{ now()->format('d-m-Y H:i') }}</p>
            <p style="font-size:10px; color:#999; margin-top:4px;">** Computer generated receipt **</p>
            <p style="font-size:10px; color:#999;">** No signature required **</p>
        </div>
    </div>

    <!-- ✅ PRINT BUTTON (Hidden when printing) -->
    <div class="no-print" style="text-align:center; margin-top:20px;">
        <button onclick="triggerPrint()" style="padding:10px 30px; background:#2563eb; color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:14px; font-weight:600;">
            🖨️ Print Receipt
        </button>
        <br><br>
        <a href="{{ route('sale-returns.index') }}" style="color: #6b7280; font-size: 13px; text-decoration: none;">
            ← Back to Returns
        </a>
    </div>

    <!-- ✅ AUTO-PRINT & REDIRECT SCRIPT -->
    <script>
        // Flag to prevent double redirect
        let hasRedirected = false;

        // Redirect function - called once, from either path
        function goBackToReturns() {
            if (hasRedirected) return;
            hasRedirected = true;
            window.location.href = '{{ route("sale-returns.index") }}';
        }

        // Trigger print dialog
        function triggerPrint() {
            window.print();
        }

        // Auto-open print dialog when page loads
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.print();
            }, 600);
        });

        // ✅ Redirect after print dialog closes (print OR cancel)
        window.addEventListener('afterprint', function () {
            goBackToReturns();
        });

        // ✅ Fallback for browsers that don't fire afterprint reliably
        // (older Safari / some mobile) — redirect 30s after page load
        setTimeout(function () {
            goBackToReturns();
        }, 30000);
    </script>
</body>
</html>