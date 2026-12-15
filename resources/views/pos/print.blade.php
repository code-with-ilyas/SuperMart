<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice #{{ $order->id }}</title>
    <style>
        body { margin: 0; padding: 24px 12px; background: #eef2f7; font-family: 'Segoe UI', Arial, sans-serif; }
        .sm-print-actions { max-width: 400px; margin: 16px auto 0; display: flex; gap: 10px; }
        .sm-print-actions button, .sm-print-actions a { flex: 1; text-align: center; padding: 12px 16px; border-radius: 12px; font-weight: 800; font-size: 15px; border: none; cursor: pointer; text-decoration: none; }
        .sm-print-btn { background: linear-gradient(135deg,#10B981,#059669); color: #fff; }
        .sm-back-btn { background: #fff; color: #0B1F3A; border: 2px solid #e5e7eb !important; }
        @media print {
            body { background: #fff; padding: 0; }
            .sm-print-actions { display: none; }
            @page { margin: 6mm; }
        }
    </style>
</head>
<body>
    @include('pos.partials.invoice')

    <div class="sm-print-actions">
        <a class="sm-back-btn" href="{{ route('pos.index') }}">← Sale Create</a>
        <button type="button" class="sm-print-btn" onclick="window.print()">🖨️ Print Invoice</button>
    </div>
</body>
</html>
