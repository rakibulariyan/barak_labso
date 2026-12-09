<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Collections Report</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 15px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .kpi-cell { width: 25%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 8px; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 2px; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #0f2942; }
        .kpi-val.success { color: #15803d; }
        .kpi-val.danger { color: #b91c1c; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background: #0066cc; color: #fff; font-weight: bold; text-align: left; padding: 5px 4px; border: 1px solid #0052a3; font-size: 8px; white-space: nowrap; }
        table.data-table td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: middle; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $labName }} — Collections Report</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Net Collection</div><div class="kpi-val success">₹{{ number_format($kpis['netCollection'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Cash Collection (Gross)</div><div class="kpi-val">₹{{ number_format($kpis['cashCollection'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Online Collection (Gross)</div><div class="kpi-val">₹{{ number_format($kpis['onlineCollection'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Total Refunds</div><div class="kpi-val danger">₹{{ number_format($kpis['totalRefunds'], 2) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Date &amp; Time</th>
                <th>Request ID</th>
                <th>Invoice No.</th>
                <th>Patient</th>
                <th class="text-right">Amount (₹)</th>
                <th class="text-center">Method</th>
                <th>Reference</th>
                <th>Collected By</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tz = \App\Services\PaymentService::getTimezone();
            @endphp
            @forelse($payments as $idx => $pay)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">{{ $pay->created_at ? $pay->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : ($pay->payment_date?->format('d M Y') ?? '—') }}</td>
                    <td class="nowrap">{{ $pay->invoice?->labOrder?->order_number ?? '—' }}</td>
                    <td class="nowrap"><strong>{{ $pay->invoice?->invoice_number ?? '—' }}</strong></td>
                    <td>
                        <strong>{{ $pay->invoice?->patient?->name ?? '—' }}</strong>
                        @if($pay->invoice?->patient?->patient_id)
                            <br><span style="color:#64748b;font-size:7.5px;">{{ $pay->invoice->patient->patient_id }}</span>
                        @endif
                    </td>
                    <td class="text-right nowrap">₹{{ number_format($pay->amount, 2) }}</td>
                    <td class="text-center">{{ strtoupper((string) $pay->payment_method) }}</td>
                    <td>{{ $pay->reference_number ?: '—' }}</td>
                    <td>{{ $pay->receiver?->name ?? 'System' }}</td>
                    <td class="text-center">{{ ucfirst((string) ($pay->status ?: 'completed')) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 14px; color: #64748b;">No collection transactions match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
