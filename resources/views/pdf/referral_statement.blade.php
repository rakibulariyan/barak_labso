<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Referral Statement - {{ $partner->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm 15mm 15mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 9px;
            color: #1a1a1a;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .lab-name {
            font-size: 15px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .lab-tagline {
            font-size: 8px;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 1px;
        }
        .lab-details {
            font-size: 8px;
            color: #333;
            text-align: right;
            line-height: 1.3;
        }
        .statement-title-box {
            text-align: center;
            margin: 8px 0 10px 0;
            padding: 4px 0;
            background-color: #f4f6f9;
            border-top: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
        }
        .statement-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #111;
        }
        .statement-subtitle {
            font-size: 8.5px;
            color: #555;
            font-weight: normal;
            margin-top: 2px;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: 1px solid #e0e0e0;
            background-color: #fafafa;
        }
        .demo-table td {
            padding: 4px 8px;
            vertical-align: middle;
            font-size: 8.5px;
            border: 1px solid #eee;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #333;
            width: 18%;
            background-color: #f5f5f5;
        }
        .demo-table td.value {
            color: #000;
            width: 32%;
            font-weight: 500;
        }
        .activity-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 12px;
        }
        .activity-table thead {
            display: table-header-group;
        }
        .activity-table tr {
            page-break-inside: avoid;
        }
        .activity-table th {
            background-color: #f0f4f8;
            color: #222;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 6px;
            border: 1px solid #ccc;
            text-align: left;
        }
        .activity-table td {
            padding: 5px 6px;
            font-size: 8px;
            border: 1px solid #e0e0e0;
            vertical-align: middle;
        }
        .activity-table tbody tr:nth-child(even) {
            background-color: #fafbfc;
        }
        .text-right {
            text-align: right !important;
        }
        .text-center {
            text-align: center !important;
        }
        .text-left {
            text-align: left !important;
        }
        .font-weight-bold {
            font-weight: bold !important;
        }
        .summary-container {
            width: 100%;
            margin-top: 10px;
            page-break-inside: avoid;
        }
        .summary-table {
            width: 55%;
            margin-left: auto;
            border-collapse: collapse;
            border: 1.5px solid #333;
        }
        .summary-table td {
            padding: 4px 8px;
            font-size: 8.5px;
            border-bottom: 1px solid #ddd;
        }
        .summary-table td.sum-label {
            font-weight: bold;
            color: #333;
            width: 60%;
            background-color: #f9f9f9;
        }
        .summary-table td.sum-value {
            font-weight: bold;
            text-align: right;
            color: #000;
            width: 40%;
        }
        .summary-table tr.grand-total td {
            background-color: #eef2f7;
            font-size: 9.5px;
            border-top: 1.5px solid #333;
            border-bottom: none;
            color: #0d47a1;
        }
        .footer-note {
            margin-top: 25px;
            padding-top: 8px;
            border-top: 1px dashed #ccc;
            font-size: 7.5px;
            color: #777;
            page-break-inside: avoid;
        }
        .signatory-box {
            margin-top: 35px;
            width: 100%;
            page-break-inside: avoid;
        }
        .signatory-line {
            width: 180px;
            border-top: 1px solid #000;
            text-align: center;
            padding-top: 3px;
            font-size: 8px;
            font-weight: bold;
            float: right;
        }
    </style>
</head>
<body>
    <!-- Lab Header -->
    <table class="header-table">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="lab-name">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHOLOGY LABORATORY') }}</div>
                <div class="lab-tagline">Advanced Diagnostic & Clinical Laboratory Services</div>
                <div style="font-size: 8px; color: #444; margin-top: 4px;">
                    {{ \App\Models\Setting::get('lab_address', '123 Health Boulevard, Medical District, Delhi') }}
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;" class="lab-details">
                <div><strong>Phone:</strong> {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }}</div>
                <div><strong>Email:</strong> {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}</div>
                @if(\App\Models\Setting::get('lab_gstin'))
                    <div><strong>GSTIN:</strong> {{ \App\Models\Setting::get('lab_gstin') }}</div>
                @endif
                <div><strong>Generated On:</strong> {{ date('d-M-Y h:i A') }}</div>
            </td>
        </tr>
    </table>

    <!-- Statement Title -->
    <div class="statement-title-box">
        <div class="statement-title">
            {{ $hasCommission ? 'REFERRAL INCENTIVE STATEMENT' : 'REFERRAL ACTIVITY & TEST STATEMENT' }}
        </div>
        <div class="statement-subtitle">
            Statement Period: <strong>{{ $formattedPeriod }}</strong>
        </div>
    </div>

    <!-- Referral Partner Demographic Box -->
    <table class="demo-table">
        <tr>
            <td class="label">Referral Partner:</td>
            <td class="value"><strong>{{ $partner->name }}</strong></td>
            <td class="label">Partner ID:</td>
            <td class="value"><strong>{{ $partner->partner_id }}</strong></td>
        </tr>
        <tr>
            <td class="label">Partner Type:</td>
            <td class="value">{{ $partner->type->name }}</td>
            <td class="label">Contact / Phone:</td>
            <td class="value">{{ $partner->contact_person ? $partner->contact_person . ' (' . $partner->mobile . ')' : $partner->mobile }}</td>
        </tr>
        <tr>
            <td class="label">Commission Plan:</td>
            <td class="value">
                @if($hasCommission)
                    <span style="color: #0056b3; font-weight: bold;">Configured ({{ $partner->commission_rate_display ?? 'Standard' }})</span>
                @else
                    <span style="color: #666;">No Commission / Direct</span>
                @endif
            </td>
            <td class="label">Partner Status:</td>
            <td class="value">{{ $partner->is_active ? 'Active' : 'Inactive' }}</td>
        </tr>
    </table>

    <!-- Date-wise Referral Transactions Table -->
    <table class="activity-table">
        <thead>
            <tr>
                <th style="width: 12%;" class="text-left">Date</th>
                <th style="width: 20%;" class="text-left">Patient & ID</th>
                <th style="width: 17%;" class="text-left">Order / Invoice</th>
                <th style="width: 23%;" class="text-left">Tests Performed</th>
                <th style="width: 10%;" class="text-right">Test Amount</th>
                <th style="width: 8%;" class="text-center">Rate</th>
                <th style="width: 10%;" class="text-right">Incentive</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php
                    $ref = $order->referrals->firstWhere('partner_id', $partner->id);
                    $commAmt = $ref ? (float)$ref->commission_amount : 0.0;
                    $netAmt = (float)$order->net_amount;
                    
                    if ($commAmt > 0 && $netAmt > 0) {
                        $rateStr = round(($commAmt / $netAmt) * 100, 1) . '%';
                    } elseif ($hasCommission && $partner->commission_rate_display) {
                        $rateStr = $partner->commission_rate_display;
                    } else {
                        $rateStr = '—';
                    }

                    $testNames = $order->orderTests->map(fn($ot) => $ot->test->test_name ?? '')->filter()->implode(', ');
                    if (empty($testNames)) {
                        $testNames = 'Clinical Lab Testing';
                    }
                @endphp
                <tr>
                    <td class="text-left">{{ $order->created_at->format('d-M-Y') }}</td>
                    <td class="text-left">
                        <strong>{{ $order->patient->name }}</strong>
                        <div style="font-size: 7.5px; color: #555;">{{ $order->patient->patient_id }}</div>
                    </td>
                    <td class="text-left">
                        <strong>{{ $order->order_number }}</strong>
                        @if($order->invoice)
                            <div style="font-size: 7.5px; color: #555;">Inv: {{ $order->invoice->invoice_number }}</div>
                        @endif
                    </td>
                    <td class="text-left" style="font-size: 7.5px;">{{ $testNames }}</td>
                    <td class="text-right font-weight-bold">₹{{ number_format($netAmt, 2) }}</td>
                    <td class="text-center">{{ $rateStr }}</td>
                    <td class="text-right font-weight-bold">
                        {{ $hasCommission && $commAmt > 0 ? '₹' . number_format($commAmt, 2) : '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 15px; color: #777;">
                        No referral test transactions recorded in the selected period ({{ $formattedPeriod }}).
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Statement Summary Financial Box -->
    <div class="summary-container">
        <table class="summary-table">
            <tr>
                <td class="sum-label">Total Patients Referred:</td>
                <td class="sum-value">{{ $uniquePatientsCount }}</td>
            </tr>
            <tr>
                <td class="sum-label">Total Test Amount:</td>
                <td class="sum-value">₹{{ number_format($totalTestAmount, 2) }}</td>
            </tr>
            @if($hasCommission)
                <tr>
                    <td class="sum-label">Total Incentive Earned:</td>
                    <td class="sum-value" style="color: #0056b3;">₹{{ number_format($totalIncentiveEarned, 2) }}</td>
                </tr>
                <tr>
                    <td class="sum-label">Previously Settled:</td>
                    <td class="sum-value" style="color: #2e7d32;">₹{{ number_format($previouslySettled, 2) }}</td>
                </tr>
                <tr class="grand-total">
                    <td class="sum-label" style="background-color: #eef2f7; color: #0d47a1;">Outstanding Incentive:</td>
                    <td class="sum-value" style="color: {{ $outstandingIncentive > 0 ? '#c62828' : '#2e7d32' }};">
                        ₹{{ number_format($outstandingIncentive, 2) }}
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Signatory & Footer Notice -->
    <div class="signatory-box">
        <div class="signatory-line">
            Authorized Signatory / Accounts
        </div>
        <div style="clear: both;"></div>
    </div>

    <div class="footer-note">
        <strong>Notice:</strong> This is an official computer-generated statement of referral activities for {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Laboratory') }}. For questions, ledger clarifications, or payment settlements, please contact our Accounts Department.
    </div>
</body>
</html>
