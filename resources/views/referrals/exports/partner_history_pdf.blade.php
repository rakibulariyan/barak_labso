<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Referral History - {{ $partner->name }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 14px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; line-height: 1.4; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 10px -5px; }
        .kpi-cell { width: 20%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; }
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
        <div class="header-title">{{ $labName }} — Referral Partner Activity Report</div>
        <div class="header-meta">
            <strong>Partner:</strong> {{ $partner->name }} ({{ $partner->partner_id }}) &nbsp;|&nbsp;
            <strong>Type:</strong> {{ $partner->type?->name ?? '—' }} &nbsp;|&nbsp;
            <strong>Rate:</strong> {{ ($partner->has_commission_configured && $partner->commission_rate_display) ? $partner->commission_rate_display : 'Not Configured' }}
            <br>
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    @php $showFin = $kpis['showFinancial']; @endphp
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Patients Referred</div><div class="kpi-val">{{ number_format($kpis['patientsReferred']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Total Test Amt</div><div class="kpi-val">₹{{ number_format($kpis['totalTestAmount'], 2) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Comm. Accrued</div><div class="kpi-val">{{ $showFin ? '₹' . number_format($kpis['commissionAccrued'], 2) : 'Not Configured' }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Settled Payouts</div><div class="kpi-val">{{ $showFin ? '₹' . number_format($kpis['settledPayouts'], 2) : 'Not Configured' }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Outstanding Due</div><div class="kpi-val">{{ $showFin ? '₹' . number_format($kpis['outstandingDue'], 2) : 'Not Configured' }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Date & Time</th>
                <th>Patient</th>
                <th>Request / Invoice</th>
                <th>Tests Performed</th>
                <th class="text-right">Test Amt (₹)</th>
                <th class="text-center">Rate</th>
                <th class="text-right">Accrued (₹)</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @php $tz = \App\Services\PaymentService::getTimezone(); @endphp
            @forelse($orders as $idx => $order)
                @php
                    $refRecord = $order->referrals->first();
                    $netAmount = (float) $order->net_amount;
                    $commAmount = $refRecord ? (float) $refRecord->commission_amount : 0.0;
                    $hasRef = $refRecord !== null;
                    $rateText = '—';
                    if ($hasRef && $commAmount > 0 && $netAmount > 0) {
                        $rateText = round(($commAmount / $netAmount) * 100, 1) . '%';
                    } elseif ($partner->has_commission_configured && $partner->commission_rate_display) {
                        $rateText = $partner->commission_rate_display;
                    }
                    $statusLabel = 'No Commission';
                    if ($hasRef && ($commAmount > 0 || $partner->has_commission_configured)) {
                        $statusLabel = match ($refRecord->settlement_status) {
                            'settled' => 'Settled',
                            'partially_settled' => 'Partially Settled',
                            'cancelled' => 'Cancelled',
                            default => 'Pending',
                        };
                    }
                    $testsText = $order->orderTests->map(fn($ot) => $ot->test?->test_name)->filter()->implode(', ');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap">{{ $order->created_at->copy()->timezone($tz)->format('d M Y, h:i A') }}</td>
                    <td>
                        <strong>{{ $order->patient?->name ?? '—' }}</strong><br>
                        <span style="color:#64748b;">{{ $order->patient?->patient_id ?? '—' }}</span>
                    </td>
                    <td class="nowrap">
                        <strong>{{ $order->order_number }}</strong>
                        @if($order->invoice)
                            <br><span style="color:#64748b;">{{ $order->invoice->invoice_number }}</span>
                        @endif
                    </td>
                    <td>{{ $testsText ?: '—' }}</td>
                    <td class="text-right nowrap">₹{{ number_format($netAmount, 2) }}</td>
                    <td class="text-center">{{ $rateText }}</td>
                    <td class="text-right nowrap">{{ $hasRef && ($commAmount > 0 || $partner->has_commission_configured) ? '₹' . number_format($commAmount, 2) : '—' }}</td>
                    <td class="text-center">{{ $statusLabel }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 14px; color: #64748b;">No referral orders match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
