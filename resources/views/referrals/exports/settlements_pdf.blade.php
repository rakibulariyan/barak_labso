<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Referral Settlements Report</title>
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
        <div class="header-title">{{ $labName }} — Referral Settlements Report</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Total Settled</div><div class="kpi-val">₹{{ number_format($kpis['totalSettled'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Outstanding Commission</div><div class="kpi-val">₹{{ number_format($kpis['outstandingCommission'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Settlement Transactions</div><div class="kpi-val">{{ number_format($kpis['settlementTransactions']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Partners With Dues</div><div class="kpi-val">{{ number_format($kpis['partnersWithDues']) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Settlement ID</th>
                <th>Date &amp; Time</th>
                <th>Partner</th>
                <th class="text-right">Payout Amt (₹)</th>
                <th>Mode</th>
                <th>Reference</th>
                <th>Processed By</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $tz = \App\Services\PaymentService::getTimezone(); @endphp
            @forelse($settlements as $idx => $s)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $s->settlement_number ?? ('SET-' . str_pad((string)$s->id, 6, '0', STR_PAD_LEFT)) }}</strong></td>
                    <td class="nowrap">{{ $s->created_at->copy()->timezone($tz)->format('d M Y, h:i A') }}</td>
                    <td>
                        <strong>{{ $s->partner?->name ?? '—' }}</strong>
                        @if($s->partner?->partner_id)
                            <br><span style="color:#64748b;">{{ $s->partner->partner_id }}</span>
                        @endif
                    </td>
                    <td class="text-right nowrap">₹{{ number_format((float)$s->amount, 2) }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', (string)$s->payment_method)) }}</td>
                    <td>{{ $s->reference_number ?: '—' }}</td>
                    <td>{{ $s->creator?->name ?? 'System' }}</td>
                    <td class="text-center">{{ ucfirst((string)$s->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 14px; color: #64748b;">No settlement transactions match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
