<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Customer Ledger — {{ $customer->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #0f1e33; padding: 28px; }
        .sheet { max-width: 820px; margin: 0 auto; }
        .header {
            background: linear-gradient(135deg, #0B1F3A 0%, #0E2A4A 100%);
            color: #fff; padding: 20px 24px; border-radius: 14px; margin-bottom: 18px;
            display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;
        }
        .store-name { font-size: 22px; font-weight: 800; letter-spacing: 0.3px; }
        .store-meta { font-size: 11.5px; color: rgba(255,255,255,0.82); margin-top: 4px; line-height: 1.5; }
        .doc-title { text-align: right; }
        .doc-title .t { font-size: 16px; font-weight: 800; color: #34d399; letter-spacing: 1px; }
        .doc-title .d { font-size: 11.5px; color: rgba(255,255,255,0.82); margin-top: 4px; }
        .customer-box { border: 1px solid #e3ebf2; border-radius: 12px; padding: 14px 18px; margin-bottom: 16px; background: #f8fafc; }
        .customer-box .name { font-size: 16px; font-weight: 800; color: #0B1F3A; }
        .customer-box .meta { font-size: 12px; color: #4b5b70; margin-top: 3px; }
        .summary { display: flex; gap: 12px; margin-bottom: 16px; }
        .summary .box { flex: 1; border: 1px solid #e3ebf2; border-radius: 12px; padding: 12px 16px; text-align: center; }
        .summary .label { font-size: 10px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #8fa1b5; }
        .summary .value { font-size: 18px; font-weight: 800; color: #0B1F3A; margin-top: 3px; }
        .summary .due { border-color: #fecdd3; background: #fff1f2; }
        .summary .due .value { color: #e11d48; }
        .summary .clear { border-color: #a7e8cd; background: #ecfdf5; }
        .summary .clear .value { color: #059669; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: #0B1F3A; color: #fff; font-size: 11px; letter-spacing: 0.6px; text-transform: uppercase; padding: 10px 12px; text-align: left; }
        thead th.num, tbody td.num, tfoot td.num { text-align: right; }
        tbody td { padding: 9px 12px; border-bottom: 1px solid #eef3f7; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tfoot td { padding: 11px 12px; font-weight: 800; background: #f1f5f9; border-top: 2px solid #0B1F3A; }
        .credit { color: #059669; font-weight: 700; }
        .due-amt { color: #e11d48; }
        .footer { margin-top: 22px; display: flex; justify-content: space-between; font-size: 11px; color: #8fa1b5; }
        .sign { margin-top: 42px; display: flex; justify-content: space-between; font-size: 12px; color: #4b5b70; }
        .sign div { border-top: 1px solid #cbd5e1; padding-top: 6px; width: 200px; text-align: center; }
        .no-print { margin-bottom: 16px; text-align: right; }
        .no-print button { background: linear-gradient(135deg,#10b981,#059669); color: #fff; border: none; padding: 9px 20px; border-radius: 10px; font-weight: 700; cursor: pointer; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <div class="no-print">
        <button onclick="window.print()">🖨️ Print Ledger</button>
    </div>

    <div class="header">
        <div>
            <div class="store-name">{{ $brand['full_name'] }}</div>
            <div class="store-meta">
                @if(!empty($brand['address'])) 📍 {{ $brand['address'] }}<br> @endif
                @if(!empty($brand['phone'])) 📞 {{ $brand['phone'] }} @endif
                @if(!empty($brand['email'])) • ✉️ {{ $brand['email'] }} @endif
            </div>
        </div>
        <div class="doc-title">
            <div class="t">CUSTOMER LEDGER</div>
            <div class="d">Printed: {{ now()->format('d M Y, h:i A') }}</div>
        </div>
    </div>

    <div class="customer-box">
        <div class="name">{{ $customer->name }}</div>
        <div class="meta">
            @if($customer->phone) 📞 {{ $customer->phone }} @endif
            @if($customer->email) • ✉️ {{ $customer->email }} @endif
            @if($customer->address) • 📍 {{ $customer->address }} @endif
        </div>
    </div>

    <div class="summary">
        <div class="box">
            <div class="label">Total Sales</div>
            <div class="value">Rs {{ number_format($summary['total_sales'], 2) }}</div>
        </div>
        <div class="box">
            <div class="label">Sale Returns</div>
            <div class="value">Rs {{ number_format($summary['total_returns'] ?? 0, 2) }}</div>
        </div>
        <div class="box">
            <div class="label">Total Received</div>
            <div class="value">Rs {{ number_format($summary['total_received'], 2) }}</div>
        </div>
        <div class="box {{ $summary['baqaya'] > 0 ? 'due' : 'clear' }}">
            <div class="label">{{ $summary['baqaya'] < 0 ? 'Advance Credit' : 'Baqaya Due' }}</div>
            <div class="value">Rs {{ number_format(abs($summary['baqaya']), 2) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th class="num">Debit (Sale)</th>
                <th class="num">Credit (Received)</th>
                <th class="num">Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry['date']->format('d M Y') }}</td>
                    <td>{{ $entry['description'] }}</td>
                    <td class="num">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '—' }}</td>
                    <td class="num credit">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '—' }}</td>
                    <td class="num {{ $entry['balance'] > 0 ? 'due-amt' : '' }}"><strong>{{ number_format(abs($entry['balance']), 2) }}{{ $entry['balance'] < 0 ? ' (Advance)' : '' }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; color: #8fa1b5; padding: 24px;">No sales or payments recorded.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2">Closing Balance ({{ $summary['baqaya'] < 0 ? 'Advance Credit' : 'Baqaya' }})</td>
                <td class="num">{{ number_format($summary['total_sales'], 2) }}</td>
                <td class="num credit">{{ number_format($summary['total_received'] + ($summary['total_returns'] ?? 0), 2) }}</td>
                <td class="num {{ $summary['baqaya'] > 0 ? 'due-amt' : '' }}">{{ number_format(abs($summary['baqaya']), 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="sign">
        <div>Customer Signature</div>
        <div>Authorized Signature</div>
    </div>

    <div class="footer">
        <span>{{ $brand['full_name'] }} • Customer Ledger</span>
        <span>Thank you for your business 🙏</span>
    </div>
</div>
</body>
</html>
