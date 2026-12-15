<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase & Sale Report</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            background: #ffffff;
            color: #111827;
            font-size: 11px;
        }
        .page { width: 100%; }

        /* ============================================================ */
        /* HEADER */
        /* ============================================================ */
        .header {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: middle; }
        .header-icon {
            width: 34px;
            height: 34px;
            background: #eff6ff;
            border: 1px solid #dbeafe;
            border-radius: 10px;
            text-align: center;
            line-height: 34px;
            color: #2563eb;
            font-size: 15px;
            font-weight: 700;
        }
        .header-title h2 {
            font-size: 15px;
            font-weight: 800;
            color: #111827;
            line-height: 1.2;
        }
        .header-title p {
            font-size: 9px;
            color: #6b7280;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 2px;
        }
        .header-badge {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-align: right;
            display: inline-block;
        }

        /* ============================================================ */
        /* SUMMARY CARDS */
        /* ============================================================ */
        .summary-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-bottom: 16px;
            table-layout: fixed;
        }
        .summary-grid td {
            border-radius: 8px;
            padding: 10px 12px;
            border: 1px solid;
            vertical-align: top;
        }
        .summary-card .label {
            font-size: 8.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 800;
        }
        .summary-card .value {
            font-size: 13px;
            font-weight: 800;
            margin-top: 3px;
            color: #111827;
        }
        .summary-card .sub {
            font-size: 8.5px;
            margin-top: 2px;
            color: #6b7280;
            font-weight: 600;
        }

        /* Sales (emerald) */
        .summary-card.sales { background: #ecfdf5; border-color: #a7f3d0; }
        .summary-card.sales .label,
        .summary-card.sales .value { color: #047857; }

        /* Purchases (red) */
        .summary-card.purchases { background: #fef2f2; border-color: #fecaca; }
        .summary-card.purchases .label,
        .summary-card.purchases .value { color: #b91c1c; }

        /* Profit (blue) */
        .summary-card.profit { background: #eff6ff; border-color: #bfdbfe; }
        .summary-card.profit .label,
        .summary-card.profit .value { color: #1d4ed8; }
        .summary-card.profit .value.loss { color: #c2410c; }

        /* Outstanding (orange) */
        .summary-card.outstanding { background: #fff7ed; border-color: #fed7aa; }
        .summary-card.outstanding .label,
        .summary-card.outstanding .value { color: #c2410c; }

        /* ============================================================ */
        /* TABLES SIDE BY SIDE */
        /* ============================================================ */
        .tables-row {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin-bottom: 16px;
            table-layout: fixed;
        }
        .tables-row > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }
        .table-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
        }
        .table-card .card-header {
            padding: 8px 12px;
            font-weight: 800;
            font-size: 11px;
        }
        .table-card .card-header.purchase {
            background: #fef2f2;
            color: #b91c1c;
            border-bottom: 1px solid #fecaca;
        }
        .table-card .card-header.sales {
            background: #ecfdf5;
            color: #047857;
            border-bottom: 1px solid #a7f3d0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .data-table thead th {
            background: #f9fafb;
            padding: 6px 12px;
            text-align: left;
            font-size: 8.5px;
            font-weight: 800;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px solid #e5e7eb;
        }
        .data-table thead th:last-child { text-align: right; }
        .data-table tbody td {
            padding: 6px 12px;
            border-bottom: 1px solid #f3f4f6;
            color: #111827;
        }
        .data-table tbody td:first-child { color: #4b5563; }
        .data-table tbody td:last-child {
            text-align: right;
            font-weight: 700;
        }
        .data-table tbody tr:last-child td { border-bottom: none; }

        .val-danger  { color: #dc2626; }
        .val-success { color: #059669; }
        .val-warning { color: #d97706; }

        /* ============================================================ */
        /* OVERALL SUMMARY */
        /* ============================================================ */
        .overall-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin-bottom: 16px;
            table-layout: fixed;
        }
        .overall-grid > tbody > tr > td { padding: 0; }
        .overall-card {
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid;
        }
        .overall-card .label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .overall-card .value {
            font-size: 16px;
            font-weight: 800;
            margin-top: 3px;
        }
        .overall-card .status {
            font-size: 9.5px;
            margin-top: 2px;
            font-weight: 600;
        }

        /* Profit */
        .overall-card.profit {
            background: #ecfdf5;
            border-color: #a7f3d0;
        }
        .overall-card.profit .label,
        .overall-card.profit .value,
        .overall-card.profit .status { color: #047857; }

        /* Loss */
        .overall-card.loss {
            background: #fef2f2;
            border-color: #fecaca;
        }
        .overall-card.loss .label,
        .overall-card.loss .value,
        .overall-card.loss .status { color: #b91c1c; }

        /* Due */
        .overall-card.due {
            background: #fff7ed;
            border-color: #fed7aa;
        }
        .overall-card.due .label,
        .overall-card.due .value { color: #c2410c; }
        .overall-card.due .status { color: #6b7280; }

        /* ============================================================ */
        /* FOOTER */
        /* ============================================================ */
        .footer {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 10px 14px;
            text-align: center;
            font-size: 10px;
            color: #6b7280;
        }
        .footer span { margin: 0 18px; }
        .footer .brand { color: #2563eb; font-weight: 700; }
    </style>
</head>
<body>
    <div class="page">

        <!-- ============================================================ -->
        <!-- HEADER -->
        <!-- ============================================================ -->
        <div class="header">
            <table>
                <tr>
                    
                    <td>
                        <div class="header-title">
                            <h2>Purchase &amp; Sale Reports Summary</h2>
                            <br>
                            <p> {{ \Carbon\Carbon::parse($fromDate)->format('d M Y') }} TO {{ \Carbon\Carbon::parse($toDate)->format('d M Y') }}</p>
                        </div>
                    </td>
                    
                </tr>
            </table>
        </div>

        <!-- ============================================================ -->
        <!-- SUMMARY CARDS - ALL 4 IN ONE LINE -->
        <!-- ============================================================ -->
        <table class="summary-grid">
            <tr>
                <td class="summary-card sales">
                    <div class="label">↑ Total Sales</div>
                    <div class="value">Rs {{ number_format($totalSale, 2) }}</div>
                    <div class="sub">{{ number_format($totalSaleCount ?? 0) }} transactions</div>
                </td>
                <td class="summary-card purchases">
                    <div class="label">↓ Total Purchases</div>
                    <div class="value">Rs {{ number_format($totalPurchase, 2) }}</div>
                    <div class="sub">{{ number_format($totalPurchaseCount ?? 0) }} transactions</div>
                </td>
                <td class="summary-card profit">
                    <div class="label"> Net Profit / Loss</div>
                    <div class="value {{ $netProfit < 0 ? 'loss' : '' }}">
                        Rs {{ number_format($netProfit, 2) }}
                    </div>
                    <div class="sub">{{ number_format($profitMargin, 2) }}% margin</div>
                </td>
                <td class="summary-card outstanding">
                    <div class="label"> Outstanding</div>
                    <div class="value">Rs {{ number_format($overallDue, 2) }}</div>
                    <div class="sub">Pending payments</div>
                </td>
            </tr>
        </table>

        <!-- ============================================================ -->
        <!-- PURCHASES & SALES TABLES SIDE BY SIDE -->
        <!-- ============================================================ -->
        <table class="tables-row">
            <tr>
                <td style="width: 50%;">
                    <div class="table-card">
                        <div class="card-header purchase"> Purchases</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total Purchase</td>
                                    <td class="val-danger">Rs {{ number_format($totalPurchase, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Including Tax</td>
                                    <td class="val-danger">Rs {{ number_format($purchaseIncludingTax, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Purchase Return</td>
                                    <td class="val-warning">Rs {{ number_format($purchaseReturn, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Purchase Due</td>
                                    <td class="val-warning">Rs {{ number_format($purchaseDue, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="table-card">
                        <div class="card-header sales"> Sales</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Total Sale</td>
                                    <td class="val-success">Rs {{ number_format($totalSale, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Including Tax</td>
                                    <td class="val-success">Rs {{ number_format($saleIncludingTax, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Sale Return</td>
                                    <td class="val-warning">Rs {{ number_format($saleReturn, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Sale Due</td>
                                    <td class="val-warning">Rs {{ number_format($saleDue, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Cost of Goods Sold (FEFO)</td>
                                    <td class="val-danger">Rs {{ number_format($cogs ?? 0, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Gross Profit</td>
                                    <td class="val-success">Rs {{ number_format($grossProfit ?? 0, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Expenses</td>
                                    <td class="val-danger">Rs {{ number_format($expensesTotal ?? 0, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Disposal Loss</td>
                                    <td class="val-danger">Rs {{ number_format($disposalLosses ?? 0, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <!-- ============================================================ -->
        <!-- OVERALL SUMMARY -->
        <!-- ============================================================ -->
        <table class="overall-grid">
            <tr>
                <td style="width: 50%;">
                    <div class="overall-card {{ $netProfit >= 0 ? 'profit' : 'loss' }}">
                        <div class="label"> Net Profit (Sales − COGS − Expenses − Disposal)</div>
                        <div class="value">Rs {{ number_format($netProfit, 2) }}</div>
                        <div class="status">
                            {{ $netProfit >= 0 ? '✓ Profit' : '⚠ Loss' }}
                        </div>
                    </div>
                </td>
                <td style="width: 50%;">
                    <div class="overall-card due">
                        <div class="label"> Due Amount</div>
                        <div class="value">Rs {{ number_format($overallDue, 2) }}</div>
                        <div class="status">Total outstanding</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- ============================================================ -->
        <!-- FOOTER -->
        <!-- ============================================================ -->
        <div class="footer">
            <span class="brand"> {{ \App\Models\SiteSetting::brandContext()['upper_name'] }}</span>
           
        </div>

    </div>

    <style>
    @page {
        margin: 8mm 6mm;      /* ← reduce margins so content stretches wider */
        size: A4 portrait;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    html, body {
        width: 100%;
    }
    body {
        font-family: DejaVu Sans, sans-serif;
        background: #ffffff;
        color: #111827;
        font-size: 11px;
    }
    .page {
        width: 100%;          /* ← fill the full width of the printable area */
        max-width: 100%;      /* ← prevent any clamping */
    }

    /* ============================================================ */
    /* HEADER */
    /* ============================================================ */
    .header {
        border-bottom: 1px solid #e5e7eb;
        padding-bottom: 12px;
        margin-bottom: 16px;
    }
    .header table { width: 100%; border-collapse: collapse; }
    .header td { vertical-align: middle; }
    .header-icon {
        width: 34px;
        height: 34px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        border-radius: 10px;
        text-align: center;
        line-height: 34px;
        color: #2563eb;
        font-size: 15px;
        font-weight: 700;
    }
    .header-title h2 {
        font-size: 15px;
        font-weight: 800;
        color: #111827;
        line-height: 1.2;
    }
    .header-title p {
        font-size: 9px;
        color: #6b7280;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        font-weight: 700;
        margin-top: 2px;
    }
    .header-badge {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 700;
        text-align: right;
        display: inline-block;
    }

    /* ============================================================ */
    /* SUMMARY CARDS */
    /* ============================================================ */
    .summary-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 8px 0;
        margin-bottom: 16px;
        table-layout: fixed;
    }
    .summary-grid td {
        border-radius: 8px;
        padding: 10px 12px;
        border: 1px solid;
        vertical-align: top;
    }
    .summary-card .label {
        font-size: 8.5px;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        font-weight: 800;
    }
    .summary-card .value {
        font-size: 13px;
        font-weight: 800;
        margin-top: 3px;
        color: #111827;
    }
    .summary-card .sub {
        font-size: 8.5px;
        margin-top: 2px;
        color: #6b7280;
        font-weight: 600;
    }

    /* Sales (emerald) */
    .summary-card.sales { background: #ecfdf5; border-color: #a7f3d0; }
    .summary-card.sales .label,
    .summary-card.sales .value { color: #047857; }

    /* Purchases (red) */
    .summary-card.purchases { background: #fef2f2; border-color: #fecaca; }
    .summary-card.purchases .label,
    .summary-card.purchases .value { color: #b91c1c; }

    /* Profit (blue) */
    .summary-card.profit { background: #eff6ff; border-color: #bfdbfe; }
    .summary-card.profit .label,
    .summary-card.profit .value { color: #1d4ed8; }
    .summary-card.profit .value.loss { color: #c2410c; }

    /* Outstanding (orange) */
    .summary-card.outstanding { background: #fff7ed; border-color: #fed7aa; }
    .summary-card.outstanding .label,
    .summary-card.outstanding .value { color: #c2410c; }

    /* ============================================================ */
    /* TABLES SIDE BY SIDE */
    /* ============================================================ */
    .tables-row {
        width: 100%;
        border-collapse: separate;
        border-spacing: 10px 0;
        margin-bottom: 16px;
        table-layout: fixed;
    }
    .tables-row > tbody > tr > td {
        vertical-align: top;
        padding: 0;
    }
    .table-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
    }
    .table-card .card-header {
        padding: 8px 12px;
        font-weight: 800;
        font-size: 11px;
    }
    .table-card .card-header.purchase {
        background: #fef2f2;
        color: #b91c1c;
        border-bottom: 1px solid #fecaca;
    }
    .table-card .card-header.sales {
        background: #ecfdf5;
        color: #047857;
        border-bottom: 1px solid #a7f3d0;
    }
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5px;
    }
    .data-table thead th {
        background: #f9fafb;
        padding: 6px 12px;
        text-align: left;
        font-size: 8.5px;
        font-weight: 800;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        border-bottom: 1px solid #e5e7eb;
    }
    .data-table thead th:last-child { text-align: right; }
    .data-table tbody td {
        padding: 6px 12px;
        border-bottom: 1px solid #f3f4f6;
        color: #111827;
    }
    .data-table tbody td:first-child { color: #4b5563; }
    .data-table tbody td:last-child {
        text-align: right;
        font-weight: 700;
    }
    .data-table tbody tr:last-child td { border-bottom: none; }

    .val-danger  { color: #dc2626; }
    .val-success { color: #059669; }
    .val-warning { color: #d97706; }

    /* ============================================================ */
    /* OVERALL SUMMARY */
    /* ============================================================ */
    .overall-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 10px 0;
        margin-bottom: 16px;
        table-layout: fixed;
    }
    .overall-grid > tbody > tr > td { padding: 0; }
    .overall-card {
        padding: 12px 14px;
        border-radius: 8px;
        border: 1px solid;
    }
    .overall-card .label {
        font-size: 9px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .overall-card .value {
        font-size: 16px;
        font-weight: 800;
        margin-top: 3px;
    }
    .overall-card .status {
        font-size: 9.5px;
        margin-top: 2px;
        font-weight: 600;
    }

    /* Profit */
    .overall-card.profit {
        background: #ecfdf5;
        border-color: #a7f3d0;
    }
    .overall-card.profit .label,
    .overall-card.profit .value,
    .overall-card.profit .status { color: #047857; }

    /* Loss */
    .overall-card.loss {
        background: #fef2f2;
        border-color: #fecaca;
    }
    .overall-card.loss .label,
    .overall-card.loss .value,
    .overall-card.loss .status { color: #b91c1c; }

    /* Due */
    .overall-card.due {
        background: #fff7ed;
        border-color: #fed7aa;
    }
    .overall-card.due .label,
    .overall-card.due .value { color: #c2410c; }
    .overall-card.due .status { color: #6b7280; }

    /* ============================================================ */
    /* FOOTER */
    /* ============================================================ */
    .footer {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 10px 14px;
        text-align: center;
        font-size: 10px;
        color: #6b7280;
    }
    .footer span { margin: 0 18px; }
    .footer .brand { color: #2563eb; font-weight: 700; }
</style>
</body>
</html>