<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Consumptions Report</title>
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
        <div class="header-title">{{ $labName }} — Stock Consumptions Report</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Consumption Records</div><div class="kpi-val">{{ number_format($kpis['consumptionRecords']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Distinct Items Consumed</div><div class="kpi-val">{{ number_format($kpis['distinctItemsConsumed']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Total Consumption Cost</div><div class="kpi-val">₹{{ number_format($kpis['totalConsumptionCost'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Departments</div><div class="kpi-val">{{ number_format($kpis['departmentsWithConsumption']) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Date</th>
                <th>Item</th>
                <th>Batch</th>
                <th class="text-right">Qty</th>
                <th>Department</th>
                <th class="text-right">Cost (₹)</th>
                <th>Reason</th>
                <th>Recorded By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($consumptions as $idx => $con)
                @php
                    $batchCost = $con->batch?->cost;
                    $costVal = $batchCost !== null ? round((int)$con->quantity * (float)$batchCost, 2) : null;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">{{ $con->consumption_date?->format('d M Y') ?? '—' }}</td>
                    <td>
                        <strong>{{ $con->inventoryItem?->name ?? '—' }}</strong>
                        @if($con->inventoryItem?->item_code)
                            <br><span style="color:#64748b;">{{ $con->inventoryItem->item_code }}</span>
                        @endif
                    </td>
                    <td class="nowrap">{{ $con->batch?->batch_number ?? '—' }}</td>
                    <td class="text-right nowrap">{{ $con->quantity }} {{ $con->inventoryItem?->unit ?? '' }}</td>
                    <td>{{ $con->department?->name ?? '—' }}</td>
                    <td class="text-right nowrap">{{ $costVal !== null ? '₹' . number_format($costVal, 2) : 'Unknown' }}</td>
                    <td>{{ $con->reason ?: '—' }}</td>
                    <td>{{ $con->consumer?->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 14px; color: #64748b;">No consumption records match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
