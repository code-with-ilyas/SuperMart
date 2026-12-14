<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Print — {{ $stockReport->title }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #111; padding: 20px; }

        /* ============ HEADER ============ */
        .header { text-align: center; padding-bottom: 14px; border-bottom: 2px solid #4f46e5; margin-bottom: 18px; }
        .header h1 { font-size: 22px; color: #1e1b4b; }
        .header .subtitle { font-size: 12px; color: #333; margin-top: 6px; }
        .header p { font-size: 11px; color: #666; margin-top: 4px; }

        /* ============ STATS ============ */
        .stats { display: table; width: 100%; margin-bottom: 18px; border-spacing: 6px 0; }
        .stat { display: table-cell; padding: 10px; border: 1px solid #f1f5f9; text-align: center; background: #fafafa; }
        .stat-label { font-size: 9px; color: #666; text-transform: uppercase; font-weight: bold; letter-spacing: 0.5px; }
        .stat-value { font-size: 15px; font-weight: bold; margin-top: 4px; }
        .stat.in { background: #f0fdf4; border-color: #dcfce7; }
        .stat.in .stat-value { color: #15803d; }
        .stat.out { background: #fef2f2; border-color: #fee2e2; }
        .stat.out .stat-value { color: #b91c1c; }
        .stat.close { background: #eef2ff; border-color: #e0e7ff; }
        .stat.close .stat-value { color: #4338ca; }
        .stat.current { background: #f5f3ff; border-color: #ede9fe; }
        .stat.current .stat-value { color: #7c3aed; }

        /* ============ TABLE — FULL GRID ============ */
        table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #e2e8f0;
        }
        th {
            background: #f8fafc;
            padding: 9px 6px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #475569;
            font-weight: 700;
            border: 1px solid #e2e8f0;
        }
        td {
            padding: 8px 6px;
            border: 1px solid #e2e8f0;
            font-size: 11px;
            color: #1f2937;
        }
        td.right { text-align: right; }
        th.right { text-align: right; }

        /* Subtle alternating rows (borders still visible) */
        tbody tr:nth-child(even) td { background: #fcfcfd; }

        /* ============ COLORED VALUES ============ */
        .in-text { color: #15803d; font-weight: bold; }
        .out-text { color: #b91c1c; font-weight: bold; }
        .close-text { color: #4338ca; font-weight: bold; }
        .current-text { color: #7c3aed; font-weight: bold; }

        /* ============ FOOTER ============ */
        .footer { margin-top: 24px; text-align: center; font-size: 10px; color: #999; border-top: 1px solid #f1f5f9; padding-top: 10px; }

        /* ============ PRINT BUTTON ============ */
        .print-bar { position: fixed; top: 10px; right: 10px; z-index: 9999; }
        .print-btn { padding: 10px 20px; background: #4f46e5; color: #fff; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 13px; box-shadow: 0 4px 12px rgba(79,70,229,0.3); }
        .print-btn:hover { background: #4338ca; }
        @media print {
            .print-bar { display: none; }
            body { padding: 0; }
            th, td { border-color: #cbd5e1 !important; }
        }
    </style>
</head>
<body>

    <div class="print-bar">
        <button class="print-btn" onclick="window.print()">🖨️ Print</button>
    </div>

    <div class="header">
        <h1>{{ $stockReport->title }}</h1>
        <div class="subtitle">{{ $stockReport->date_range }} ({{ $stockReport->days_count }} days)</div>
        <p>Generated on {{ $stockReport->created_at->format('d M Y, h:i A') }}</p>
    </div>

    <div class="stats">
        <div class="stat"><div class="stat-label">Products</div><div class="stat-value">{{ number_format($stockReport->total_products) }}</div></div>
        <div class="stat"><div class="stat-label">Opening</div><div class="stat-value">{{ number_format($stockReport->total_opening, 2) }}</div></div>
        <div class="stat in"><div class="stat-label">Stock In</div><div class="stat-value">{{ number_format($stockReport->total_stock_in, 2) }}</div></div>
        <div class="stat out"><div class="stat-label">Stock Out</div><div class="stat-value">{{ number_format($stockReport->total_stock_out, 2) }}</div></div>
        <div class="stat close"><div class="stat-label">Closing</div><div class="stat-value">{{ number_format($stockReport->total_closing, 2) }}</div></div>
        <div class="stat current"><div class="stat-label">Current Stock</div><div class="stat-value">{{ number_format($stockReport->total_current_stock, 2) }}</div></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">S.No</th>
                <th>Product</th>
                <th>Category</th>
                <th class="right">Opening</th>
                <th class="right">In</th>
                <th class="right">Out</th>
                <th class="right">Closing</th>
                <th class="right">Current</th>
                <th class="right">Diff</th>
                <th class="right">Cost</th>
                <th class="right">Sale</th>
                <th class="right">Purch. Value</th>
                <th class="right">Sale Value</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stockReport->items as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td><strong>{{ $item->product_name }}</strong><br><span style="font-size:9px;color:#9ca3af;">{{ $item->product_sku }}</span></td>
                <td>{{ $item->category_name }}</td>
                <td class="right">{{ number_format($item->opening_stock, 2) }}</td>
                <td class="right in-text">{{ number_format($item->stock_in, 2) }}</td>
                <td class="right out-text">{{ number_format($item->stock_out, 2) }}</td>
                <td class="right close-text">{{ number_format($item->closing_stock, 2) }}</td>
                <td class="right current-text">{{ number_format($item->current_stock, 2) }}</td>
                <td class="right">{{ number_format($item->stock_difference, 2) }}</td>
                <td class="right">{{ number_format($item->cost_price, 2) }}</td>
                <td class="right">{{ number_format($item->sale_price, 2) }}</td>
                <td class="right in-text">{{ number_format($item->purchase_value, 2) }}</td>
                <td class="right close-text">{{ number_format($item->sale_value, 2) }}</td>
            </tr>
            @empty
            <tr><td colspan="13" style="text-align:center;padding:20px;color:#9ca3af;">No items</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" style="text-align:right; font-weight:bold; background:#f8fafc;">GRAND TOTAL</td>
                <td class="right" style="font-weight:bold; background:#f8fafc;">{{ number_format($stockReport->total_opening, 2) }}</td>
                <td class="right in-text" style="background:#f8fafc;">{{ number_format($stockReport->total_stock_in, 2) }}</td>
                <td class="right out-text" style="background:#f8fafc;">{{ number_format($stockReport->total_stock_out, 2) }}</td>
                <td class="right close-text" style="background:#f8fafc;">{{ number_format($stockReport->total_closing, 2) }}</td>
                <td class="right current-text" style="background:#f8fafc;">{{ number_format($stockReport->total_current_stock, 2) }}</td>
                <td class="right" style="font-weight:bold; background:#f8fafc;">{{ number_format($stockReport->total_difference, 2) }}</td>
                <td colspan="2" style="background:#f8fafc;"></td>
                <td class="right in-text" style="background:#f8fafc;">{{ number_format($stockReport->total_purchase_value, 2) }}</td>
                <td class="right close-text" style="background:#f8fafc;">{{ number_format($stockReport->total_sale_value, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        {{ \App\Models\SiteSetting::brandContext($stockReport->tenant_id ?? null)['full_name'] }} • Stock Report #{{ $stockReport->id }}
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 400);
        });
    </script>

</body>
</html>