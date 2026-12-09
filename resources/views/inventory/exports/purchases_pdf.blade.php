<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Orders Report</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 14px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 10px -5px; }
        .kpi-cell { width: 25%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 2px; }
        .kpi-val { font-size: 11px; font-weight: bold; color: #0f2942; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background: #0066cc; color: #fff; font-weight: bold; text-align: left; padding: 5px 4px; border: 1px solid #0052a3; font-size: 8px; white-space: nowrap; }
        table.data-table td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: middle; font-size: 8px; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $labName }} — Purchase Orders Directory</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Total Purchases</div><div class="kpi-val">{{ number_format($kpis['totalPurchases']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">{{ $kpis['isCategoryFiltered'] ? 'Category Line Value' : 'Total Purchase Value' }}</div><div class="kpi-val">₹{{ number_format($kpis['totalPurchaseValue'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Distinct Items</div><div class="kpi-val">{{ number_format($kpis['distinctItemsReceived']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Suppliers</div><div class="kpi-val">{{ number_format($kpis['suppliersWithPurchases']) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Purchase No.</th>
                <th>Received Date</th>
                <th>Supplier</th>
                <th>Invoice No.</th>
                <th class="text-center">Items</th>
                <th class="text-right">Total Cost (₹)</th>
                <th>Recorded By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($purchases as $idx => $pur)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $pur->purchase_number }}</strong></td>
                    <td class="nowrap">{{ $pur->purchase_date?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $pur->supplier?->name ?? '—' }}</td>
                    <td>{{ $pur->invoice_number ?: '—' }}</td>
                    <td class="text-center">{{ (int) ($pur->items_count ?? $pur->items->count()) }}</td>
                    <td class="text-right nowrap">₹{{ number_format((float)$pur->total_cost, 2) }}</td>
                    <td>{{ $pur->creator?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 14px; color: #64748b;">No purchase orders match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
