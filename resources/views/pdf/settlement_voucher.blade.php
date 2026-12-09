<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settlement Voucher - {{ $settlement->settlement_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 15mm; }
        body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.4; margin: 0; padding: 0; }
        .header-table { width: 100%; border-bottom: 2px solid #0f2942; padding-bottom: 8px; margin-bottom: 12px; }
        .lab-name { font-size: 16px; font-weight: bold; color: #0f2942; text-transform: uppercase; }
        .lab-meta { font-size: 8.5px; color: #475569; text-align: right; }
        .title-banner { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 7px 12px; margin-bottom: 12px; display: table; width: 100%; box-sizing: border-box; }
        .title-left { display: table-cell; font-size: 12px; font-weight: bold; color: #0f2942; text-transform: uppercase; }
        .title-right { display: table-cell; text-align: right; font-size: 10px; font-weight: bold; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td { padding: 5px 8px; border: 1px solid #e2e8f0; font-size: 9px; }
        .info-table td.lbl { width: 18%; background: #f8fafc; font-weight: bold; color: #475569; }
        .info-table td.val { width: 32%; color: #0f172a; }
        .alloc-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .alloc-table th { background: #0066cc; color: #fff; font-size: 8.5px; text-transform: uppercase; padding: 6px; border: 1px solid #0052a3; text-align: left; }
        .alloc-table td { padding: 5px 6px; border: 1px solid #cbd5e1; font-size: 8.5px; }
        .alloc-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .total-box { width: 45%; margin-left: auto; border: 1.5px solid #0f2942; border-collapse: collapse; margin-bottom: 24px; }
        .total-box td { padding: 6px 10px; font-size: 9.5px; border-bottom: 1px solid #e2e8f0; }
        .total-box tr.grand td { background: #eef2f7; font-weight: bold; font-size: 10.5px; color: #0f2942; border-bottom: none; }
        .sign-table { width: 100%; margin-top: 30px; }
        .sign-line { border-top: 1px solid #334155; width: 180px; text-align: center; padding-top: 4px; font-size: 8.5px; font-weight: bold; color: #334155; }
        .void-stamp { color: #b91c1c; border: 2px solid #b91c1c; padding: 2px 8px; font-weight: bold; display: inline-block; font-size: 10px; }
    </style>
</head>
<body>
    @php $tz = \App\Services\PaymentService::getTimezone(); @endphp
    <table class="header-table">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div class="lab-name">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHOLOGY LABORATORY') }}</div>
                <div style="font-size: 8.5px; color: #475569;">{{ \App\Models\Setting::get('lab_address', '') }}</div>
            </td>
            <td class="lab-meta">
                @if(\App\Models\Setting::get('lab_phone'))
                    Phone: {{ \App\Models\Setting::get('lab_phone') }}<br>
                @endif
                @if(\App\Models\Setting::get('lab_email'))
                    Email: {{ \App\Models\Setting::get('lab_email') }}
                @endif
            </td>
        </tr>
    </table>

    <div class="title-banner">
        <div class="title-left">Referral Commission Payment Voucher</div>
        <div class="title-right">
            {{ $settlement->settlement_number ?? ('SET-' . str_pad((string)$settlement->id, 6, '0', STR_PAD_LEFT)) }}
            @if($settlement->isVoided())
                &nbsp; <span class="void-stamp">VOIDED</span>
            @endif
        </div>
    </div>

    <table class="info-table">
        <tr>
            <td class="lbl">Partner Name</td>
            <td class="val"><strong>{{ $settlement->partner?->name ?? '—' }}</strong></td>
            <td class="lbl">Settlement Date</td>
            <td class="val">{{ $settlement->created_at->copy()->timezone($tz)->format('d M Y, h:i A') }}</td>
        </tr>
        <tr>
            <td class="lbl">Partner ID</td>
            <td class="val">{{ $settlement->partner?->partner_id ?? '—' }} ({{ $settlement->partner?->type?->name ?? 'Partner' }})</td>
            <td class="lbl">Payment Mode</td>
            <td class="val">{{ ucwords(str_replace('_', ' ', (string)$settlement->payment_method)) }}</td>
        </tr>
        <tr>
            <td class="lbl">Reference No.</td>
            <td class="val">{{ $settlement->reference_number ?: '—' }}</td>
            <td class="lbl">Processed By</td>
            <td class="val">{{ $settlement->creator?->name ?? 'System' }}</td>
        </tr>
        <tr>
            <td class="lbl">Remarks</td>
            <td class="val" colspan="3">{{ $settlement->notes ?: '—' }}</td>
        </tr>
        @if($settlement->isVoided())
        <tr>
            <td class="lbl" style="color:#b91c1c;">Void Details</td>
            <td class="val" colspan="3" style="color:#b91c1c;">
                Voided by {{ $settlement->voider?->name ?? 'System' }} on {{ $settlement->voided_at?->copy()->timezone($tz)->format('d M Y, h:i A') }}
                — Reason: {{ $settlement->void_reason }}
            </td>
        </tr>
        @endif
    </table>

    <table class="alloc-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Request ID</th>
                <th>Patient</th>
                <th>Order Date</th>
                <th class="text-right">Commission (₹)</th>
                <th class="text-right">Allocated (₹)</th>
                <th class="text-right">Remaining (₹)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($settlement->items as $idx => $item)
                @php
                    $ref = $item->referral;
                    $order = $ref?->labOrder;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $order?->order_number ?? '—' }}</strong></td>
                    <td>{{ $order?->patient?->name ?? '—' }} ({{ $order?->patient?->patient_id ?? '—' }})</td>
                    <td>{{ $order?->created_at?->copy()->timezone($tz)->format('d M Y') ?? '—' }}</td>
                    <td class="text-right">₹{{ number_format((float)($ref?->commission_amount ?? 0), 2) }}</td>
                    <td class="text-right"><strong>₹{{ number_format((float)$item->allocated_amount, 2) }}</strong></td>
                    <td class="text-right">₹{{ number_format((float)($ref?->remaining_amount ?? 0), 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">No allocation items recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="total-box">
        <tr>
            <td>Status</td>
            <td class="text-right"><strong>{{ ucfirst((string)$settlement->status) }}</strong></td>
        </tr>
        <tr class="grand">
            <td>Total Payout Amount</td>
            <td class="text-right">₹{{ number_format((float)$settlement->amount, 2) }}</td>
        </tr>
    </table>

    <table class="sign-table">
        <tr>
            <td style="width: 50%;"><div class="sign-line">Receiver / Partner Signature</div></td>
            <td style="width: 50%;" align="right"><div class="sign-line">Authorized Signatory</div></td>
        </tr>
    </table>
</body>
</html>
