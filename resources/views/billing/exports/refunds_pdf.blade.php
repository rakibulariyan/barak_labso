<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Refunds Report</title>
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
        <div class="header-title">{{ $labName }} — Refund Management Report</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Total Refunded</div><div class="kpi-val">₹{{ number_format($kpis['totalRefunded'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Refund Transactions</div><div class="kpi-val">{{ number_format($kpis['refundTransactions']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Cash Refunds</div><div class="kpi-val">₹{{ number_format($kpis['cashRefunds'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Online Refunds</div><div class="kpi-val">₹{{ number_format($kpis['onlineRefunds'], 2) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Refund ID</th>
                <th>Date &amp; Time</th>
                <th>Invoice No.</th>
                <th>Patient</th>
                <th class="text-right">Amount (₹)</th>
                <th class="text-center">Type</th>
                <th>Reason</th>
                <th class="text-center">Mode</th>
                <th>Processed By</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $tz = \App\Services\PaymentService::getTimezone(); @endphp
            @forelse($refunds as $idx => $ref)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">
                        <strong>{{ $ref->refund_code }}</strong>
                        @if($ref->reference_number)
                            <br><span style="color:#64748b;font-size:7.5px;">{{ $ref->reference_number }}</span>
                        @endif
                    </td>
                    <td class="nowrap">{{ $ref->created_at ? $ref->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : ($ref->refund_date?->format('d M Y') ?? '—') }}</td>
                    <td class="nowrap">{{ $ref->invoice?->invoice_number ?? '—' }}</td>
                    <td>
                        <strong>{{ $ref->invoice?->patient?->name ?? '—' }}</strong>
                        @if($ref->invoice?->patient?->patient_id)
                            <br><span style="color:#64748b;font-size:7.5px;">{{ $ref->invoice->patient->patient_id }}</span>
                        @endif
                    </td>
                    <td class="text-right nowrap">₹{{ number_format($ref->amount, 2) }}</td>
                    <td class="text-center">{{ ucfirst($ref->refund_type) }}</td>
                    <td>{{ $ref->reason }}</td>
                    <td class="text-center">{{ strtoupper((string) $ref->payment_method) }}</td>
                    <td>{{ $ref->processor?->name ?? 'System' }}</td>
                    <td class="text-center">Completed</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 14px; color: #64748b;">No refund transactions match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
