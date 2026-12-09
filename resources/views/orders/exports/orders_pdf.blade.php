<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Test Requests Directory</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 15px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 10px -5px; }
        .kpi-cell { width: 16.66%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 2px; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #0f2942; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background: #0066cc; color: #fff; font-weight: bold; text-align: left; padding: 5px 4px; border: 1px solid #0052a3; font-size: 8px; white-space: nowrap; }
        table.data-table td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: middle; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
        .badge { display: inline-block; padding: 2px 5px; border-radius: 3px; font-size: 7.5px; font-weight: bold; text-transform: uppercase; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-partial { background: #fef3c7; color: #92400e; }
        .badge-pending { background: #fee2e2; color: #991b1b; }
        .badge-muted { background: #f1f5f9; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $labName }} — Test Requests Directory</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Total</div><div class="kpi-val">{{ number_format($kpis['totalRequests']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Registered</div><div class="kpi-val">{{ number_format($kpis['registered']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Processing</div><div class="kpi-val">{{ number_format($kpis['processing']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Pending Verif.</div><div class="kpi-val">{{ number_format($kpis['pendingVerification']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Released</div><div class="kpi-val">{{ number_format($kpis['released']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Cancelled</div><div class="kpi-val">{{ number_format($kpis['cancelled']) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Request ID</th>
                <th>Date</th>
                <th>Patient</th>
                <th>Referral</th>
                <th class="text-right">Net (₹)</th>
                <th class="text-right">Due (₹)</th>
                <th class="text-center">Payment</th>
                <th class="text-center">Lab Status</th>
                <th>Registered By</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tz = \App\Services\PaymentService::getTimezone();
                $statusLabels = [
                    'pending' => 'Registered',
                    'processing' => 'Processing',
                    'resulted' => 'Pending Verif.',
                    'verified' => 'Verified',
                    'released' => 'Released',
                    'cancelled' => 'Cancelled',
                ];
            @endphp
            @forelse($orders as $idx => $order)
                @php
                    $inv = $order->invoice;
                    $net = (float) ($inv ? $inv->total : $order->net_amount);
                    $paid = (float) ($inv ? $inv->amount_paid : 0);
                    $due = (float) ($inv ? $inv->amount_due : 0);
                    $dateVal = $order->registered_at ?: $order->created_at;

                    $payLabel = $inv ? strtoupper((string) $inv->payment_status) : '—';
                    $payBadge = match ($inv?->payment_status) {
                        'paid' => 'badge-paid',
                        'partial' => 'badge-partial',
                        default => 'badge-pending',
                    };
                    if ($order->status === 'cancelled' && $inv) {
                        if ($paid > $net) {
                            $payLabel = 'REFUND DUE';
                            $payBadge = 'badge-partial';
                        } elseif ($net <= 0 && $paid <= 0) {
                            $payLabel = 'VOIDED';
                            $payBadge = 'badge-muted';
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $order->order_number }}</strong></td>
                    <td class="nowrap">{{ $dateVal ? $dateVal->copy()->timezone($tz)->format('d M Y, h:i A') : '—' }}</td>
                    <td>
                        <strong>{{ $order->patient->name ?? 'Unknown' }}</strong>
                        @if($order->patient?->age || $order->patient?->gender)
                            <br><span style="color:#64748b;font-size:7.5px;">
                                {{ $order->patient->age ? $order->patient->age . 'y' : '' }}
                                {{ $order->patient->age && $order->patient->gender ? '·' : '' }}
                                {{ $order->patient->gender ? ucfirst($order->patient->gender) : '' }}
                            </span>
                        @endif
                    </td>
                    <td>{{ $order->referralPartner->name ?? 'Direct' }}</td>
                    <td class="text-right nowrap">₹{{ number_format($net, 2) }}</td>
                    <td class="text-right nowrap">₹{{ number_format($due, 2) }}</td>
                    <td class="text-center"><span class="badge {{ $payBadge }}">{{ $payLabel }}</span></td>
                    <td class="text-center">{{ $statusLabels[$order->status] ?? ucfirst($order->status) }}</td>
                    <td>{{ $order->creator->name ?? 'System' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 14px; color: #64748b;">No test requests match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
