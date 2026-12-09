<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Billing Invoices Directory</title>
    <style>
        @page {
            margin: 14mm 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0066cc;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f2942;
            margin: 0 0 3px 0;
        }
        .header-meta {
            font-size: 9px;
            color: #475569;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .kpi-cell {
            width: 25%;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 8px;
        }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .kpi-val {
            font-size: 12px;
            font-weight: bold;
            color: #0f2942;
        }
        .kpi-val.success { color: #15803d; }
        .kpi-val.danger { color: #b91c1c; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table th {
            background: #0066cc;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 5px;
            border: 1px solid #0052a3;
            font-size: 8.5px;
            white-space: nowrap;
        }
        table.data-table td {
            padding: 5px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-partial { background: #fef3c7; color: #92400e; }
        .badge-pending { background: #fee2e2; color: #991b1b; }
        .totals-row td {
            background: #e2e8f0 !important;
            font-weight: bold;
            color: #0f2942;
            border-top: 2px solid #94a3b8;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $labName }} — Billing Invoices Directory</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Total Invoices</div>
                <div class="kpi-val">{{ number_format($kpis['totalInvoices']) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Billed</div>
                <div class="kpi-val">₹{{ number_format($kpis['totalBilled'], 2) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Received</div>
                <div class="kpi-val success">₹{{ number_format($kpis['totalReceived'], 2) }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Outstanding Balance</div>
                <div class="kpi-val danger">₹{{ number_format($kpis['outstandingBalance'], 2) }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Invoice No.</th>
                <th>Test Request ID</th>
                <th>Date</th>
                <th>Patient</th>
                <th class="text-right">Total (₹)</th>
                <th class="text-right">Received (₹)</th>
                <th class="text-right">Balance Due (₹)</th>
                <th class="text-center">Status</th>
                <th>Method(s)</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tz = \App\Services\PaymentService::getTimezone();
            @endphp
            @forelse($invoices as $idx => $inv)
                @php
                    $methods = $inv->completedPayments
                        ->pluck('payment_method')
                        ->map(fn($m) => ucfirst(strtolower((string) $m)))
                        ->unique()
                        ->implode(', ');
                    $badgeClass = match ($inv->payment_status) {
                        'paid' => 'badge-paid',
                        'partial' => 'badge-partial',
                        default => 'badge-pending',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $inv->invoice_number }}</strong></td>
                    <td class="nowrap">{{ $inv->labOrder->order_number ?? '—' }}</td>
                    <td class="nowrap">{{ $inv->created_at ? $inv->created_at->copy()->timezone($tz)->format('d M Y') : '—' }}</td>
                    <td>
                        <strong>{{ $inv->patient->name ?? 'Unknown Patient' }}</strong>
                        @if(!empty($inv->patient->patient_id) && $inv->patient->patient_id !== 'N/A')
                            <br><span style="color:#64748b;font-size:8px;">{{ $inv->patient->patient_id }}</span>
                        @endif
                    </td>
                    <td class="text-right nowrap">₹{{ number_format($inv->total, 2) }}</td>
                    <td class="text-right nowrap">₹{{ number_format($inv->amount_paid, 2) }}</td>
                    <td class="text-right nowrap">₹{{ number_format($inv->amount_due, 2) }}</td>
                    <td class="text-center"><span class="badge {{ $badgeClass }}">{{ strtoupper($inv->payment_status) }}</span></td>
                    <td>{{ $methods ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px; color: #64748b;">
                        No invoices match the selected filters.
                    </td>
                </tr>
            @endforelse
            @if($invoices->isNotEmpty())
                <tr class="totals-row">
                    <td colspan="5" class="text-right">TOTAL ({{ number_format($kpis['totalInvoices']) }} Invoices):</td>
                    <td class="text-right nowrap">₹{{ number_format($kpis['totalBilled'], 2) }}</td>
                    <td class="text-right nowrap">₹{{ number_format($kpis['totalReceived'], 2) }}</td>
                    <td class="text-right nowrap">₹{{ number_format($kpis['outstandingBalance'], 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
