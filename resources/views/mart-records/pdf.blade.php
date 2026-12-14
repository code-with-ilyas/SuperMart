<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @php $brand = \App\Models\SiteSetting::brandContext($record->tenant_id ?? null); @endphp
    <title>{{ $brand['full_name'] }} — Mart Records</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111; padding: 24px; }
        .header { text-align: center; padding-bottom: 16px; border-bottom: 3px solid #4f46e5; margin-bottom: 20px; }
        .header h1 { font-size: 22px; color: #1e1b4b; }
        .header p { font-size: 11px; color: #666; margin-top: 4px; }
        .stats { display: table; width: 100%; margin-bottom: 20px; border-spacing: 8px 0; }
        .stat { display: table-cell; padding: 12px; border: 1px solid #ddd; text-align: center; }
        .stat-label { font-size: 9px; color: #666; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; }
        .stat-value { font-size: 16px; font-weight: bold; margin-top: 4px; }
        .stat.sale { background: #f0fdf4; border-color: #bbf7d0; }
        .stat.sale .stat-value { color: #15803d; }
        .stat.expense { background: #fef2f2; border-color: #fecaca; }
        .stat.expense .stat-value { color: #b91c1c; }
        .stat.net { background: #eff6ff; border-color: #bfdbfe; }
        .stat.net .stat-value { color: #1d4ed8; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f3f4f6; padding: 10px; text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; color: #374151; border-bottom: 2px solid #d1d5db; }
        td { padding: 10px; border-bottom: 1px solid #e5e7eb; font-size: 11px; }
        td.right { text-align: right; }
        td.center { text-align: center; }
        tr:nth-child(even) td { background: #fafbfc; }
        .sale-text { color: #15803d; font-weight: bold; }
        .expense-text { color: #b91c1c; font-weight: bold; }
        .net-text { color: #1d4ed8; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; font-size: 9px; color: #999; border-top: 1px solid #ddd; padding-top: 10px; }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $brand['full_name'] }} — Mart Records</h1>
        <p>Generated on {{ now()->format('d M Y, h:i A') }}</p>
    </div>

    <div class="stats">
        <div class="stat sale">
            <div class="stat-label">Total Sale</div>
            <div class="stat-value">Rs {{ number_format($stats['total_sale'], 2) }}</div>
        </div>
        <div class="stat expense">
            <div class="stat-label">Total Expense</div>
            <div class="stat-value">Rs {{ number_format($stats['total_expense'], 2) }}</div>
        </div>
        <div class="stat net">
            <div class="stat-label">Net Cash</div>
            <div class="stat-value">Rs {{ number_format($stats['total_net'], 2) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">S.NO</th>
                <th>Month</th>
                <th class="right">Total Sale</th>
                <th class="right">Total Expense</th>
                <th class="right">Net Cash</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $record)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $record->month_name }} {{ $record->year }}</td>
                <td class="right sale-text">Rs {{ number_format($record->total_sale, 2) }}</td>
                <td class="right expense-text">Rs {{ number_format($record->total_expense, 2) }}</td>
                <td class="right net-text">Rs {{ number_format($record->net_cash, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align:center; padding: 30px; color: #999;">No records found</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $brand['full_name'] }} • Mart Records Report
    </div>

</body>
</html>