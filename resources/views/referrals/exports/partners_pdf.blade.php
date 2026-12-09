<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Referral Partners Report</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 15px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 10px -5px; }
        .kpi-cell { width: 16.66%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 2px; }
        .kpi-val { font-size: 11.5px; font-weight: bold; color: #0f2942; }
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
        <div class="header-title">{{ $labName }} — Referral Partners Directory</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Referring Partners</div><div class="kpi-val">{{ number_format($kpis['referringPartners']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Patients Referred</div><div class="kpi-val">{{ number_format($kpis['patientsReferred']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Total Test Amt</div><div class="kpi-val">₹{{ number_format($kpis['totalTestAmount'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Accrued Comm.</div><div class="kpi-val">₹{{ number_format($kpis['commissionAccrued'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Settled Payouts</div><div class="kpi-val">₹{{ number_format($kpis['settledPayouts'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Outstanding Due</div><div class="kpi-val">₹{{ number_format($kpis['outstandingCommission'], 2) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Partner ID</th>
                <th>Partner Name</th>
                <th>Type</th>
                <th class="text-center">Patients</th>
                <th class="text-right">Test Amt (₹)</th>
                <th class="text-center">Rate</th>
                <th class="text-right">Accrued (₹)</th>
                <th class="text-right">Settled (₹)</th>
                <th class="text-right">Outstanding (₹)</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($partners as $idx => $partner)
                @php
                    $m = $partner->period_metrics ?? [];
                    $hasCommission = $partner->has_commission_configured;
                    $rateDisplay = $partner->commission_rate_display;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $partner->partner_id }}</strong></td>
                    <td><strong>{{ $partner->name }}</strong></td>
                    <td>{{ $partner->type?->name ?? '—' }}</td>
                    <td class="text-center">{{ (int) ($m['patients_referred'] ?? 0) }}</td>
                    <td class="text-right nowrap">₹{{ number_format((float) ($m['total_test_amount'] ?? 0), 2) }}</td>
                    <td class="text-center">{{ ($hasCommission && $rateDisplay) ? $rateDisplay : 'Not Configured' }}</td>
                    <td class="text-right nowrap">{{ $hasCommission ? '₹' . number_format((float) ($m['commission_accrued'] ?? 0), 2) : 'Not Configured' }}</td>
                    <td class="text-right nowrap">{{ $hasCommission ? '₹' . number_format((float) ($m['settled_payouts'] ?? 0), 2) : 'Not Configured' }}</td>
                    <td class="text-right nowrap">{{ $hasCommission ? '₹' . number_format((float) ($m['outstanding_due'] ?? 0), 2) : 'Not Configured' }}</td>
                    <td class="text-center">{{ $partner->is_active ? 'Active' : 'Inactive' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="padding: 14px; color: #64748b;">No referral partners match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
