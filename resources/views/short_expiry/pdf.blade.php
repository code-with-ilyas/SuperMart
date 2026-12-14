<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Short Expiry Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h2 { margin: 0 0 4px 0; }
        .meta { color: #555; font-size: 10px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
        th { background: #f3f4f6; font-size: 10px; text-transform: uppercase; }
        .red { color: #b91c1c; font-weight: bold; }
        .orange { color: #c2410c; font-weight: bold; }
        .amber { color: #a16207; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Short Expiry Report — {{ ucfirst($tab) }} ({{ $days }} days)</h2>
    <div class="meta">Generated: {{ now()->format('Y-m-d H:i') }} &nbsp;|&nbsp; Total: {{ $batches->count() }} batches</div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>SKU</th>
                <th>Batch #</th>
                <th>Expiry</th>
                <th>Days</th>
                <th>Qty</th>
                <th>Value (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($batches as $i => $b)
            @php $d = $b->daysUntilExpiry(); @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $b->product->name ?? '—' }}</td>
                <td>{{ $b->product->sku ?? '—' }}</td>
                <td>{{ $b->batch_number ?? '—' }}</td>
                <td>{{ $b->expiry_date?->format('Y-m-d') ?? '—' }}</td>
                <td class="{{ $d !== null && $d < 0 ? 'red' : ($d !== null && $d <= 15 ? 'orange' : 'amber') }}">
                    {{ $d !== null ? ($d < 0 ? 'EXPIRED ' . abs($d) . 'd ago' : $d . ' days') : '—' }}
                </td>
                <td>{{ number_format($b->remaining_quantity, 2) }}</td>
                <td>{{ number_format($b->remaining_quantity * $b->cost_per_unit, 0) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>