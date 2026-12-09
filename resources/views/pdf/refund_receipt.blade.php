<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Refund Receipt — {{ $refund->refund_code }}</title>
    <style>
        @page { margin: 12mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 0; padding: 0; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #0066cc; padding-bottom: 6px; margin-bottom: 10px; }
        .lab-name { font-size: 15px; font-weight: bold; color: #0f2942; }
        .lab-details { font-size: 8.5px; color: #475569; text-align: right; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.08em; color: #0f2942; margin: 8px 0 12px; padding: 5px; background: #f1f5f9; border: 1px solid #cbd5e1; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta-table td { padding: 4px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        .meta-label { color: #64748b; font-size: 8.5px; text-transform: uppercase; font-weight: bold; }
        .amount-box { background: #f8fafc; border: 1.5px solid #0066cc; border-radius: 4px; padding: 10px 14px; margin: 12px 0; }
        .amount-row { display: table; width: 100%; }
        .amount-left { display: table-cell; vertical-align: middle; font-size: 10px; color: #475569; }
        .amount-right { display: table-cell; vertical-align: middle; text-align: right; font-size: 16px; font-weight: bold; color: #0f2942; }
        .footer-sign { margin-top: 28px; width: 100%; }
        .footer-sign td { width: 50%; vertical-align: bottom; font-size: 8.5px; color: #64748b; }
    </style>
</head>
<body>
    @php
        $headerMode = \App\Models\Setting::get('invoice_header_mode', 'standard');
        $reportLogo = \App\Models\Setting::get('report_logo');
        $hasLogo = !empty($reportLogo) && file_exists(public_path('storage/' . $reportLogo));
        $tz = \App\Services\PaymentService::getTimezone();
        $inv = $refund->invoice;
        $patient = $inv?->patient;
        $order = $inv?->labOrder;
        $refundDate = $refund->created_at
            ? $refund->created_at->copy()->timezone($tz)->format('d M Y, h:i A')
            : ($refund->refund_date?->format('d M Y') ?? '—');
    @endphp

    @include('pdf.partials.invoice_header', ['headerMode' => $headerMode, 'hasLogo' => $hasLogo, 'reportLogo' => $reportLogo])

    <div class="doc-title">Refund Receipt</div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <div class="meta-label">Refund Reference</div>
                <strong>{{ $refund->refund_code }}</strong>
                @if($refund->reference_number)
                    <br><span style="color:#475569;">Ext Ref: {{ $refund->reference_number }}</span>
                @endif
            </td>
            <td style="width: 50%;">
                <div class="meta-label">Refund Date &amp; Time</div>
                <strong>{{ $refundDate }}</strong>
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-label">Patient</div>
                <strong>{{ $patient?->name ?? 'Unknown Patient' }}</strong>
                @if($patient?->patient_id && $patient->patient_id !== 'N/A')
                    <br><span style="color:#475569;">ID: {{ $patient->patient_id }}</span>
                @endif
                @if($patient?->mobile)
                    <br><span style="color:#475569;">Mobile: {{ $patient->mobile }}</span>
                @endif
            </td>
            <td>
                <div class="meta-label">Original Invoice &amp; Request</div>
                Invoice: <strong>{{ $inv?->invoice_number ?? '—' }}</strong><br>
                Request: <strong>{{ $order?->order_number ?? '—' }}</strong><br>
                Invoice Total: ₹{{ number_format((float) ($inv?->total ?? 0), 2) }}
            </td>
        </tr>
        <tr>
            <td>
                <div class="meta-label">Refund Mode &amp; Type</div>
                Mode: <strong>{{ strtoupper((string) $refund->payment_method) }}</strong> &bull;
                Type: <strong>{{ ucfirst($refund->refund_type) }} Refund</strong> &bull;
                Status: <strong>Completed</strong>
            </td>
            <td>
                <div class="meta-label">Processed By</div>
                <strong>{{ $refund->processor?->name ?? 'System' }}</strong>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="meta-label">Reason for Refund</div>
                {{ $refund->reason }}
            </td>
        </tr>
    </table>

    <div class="amount-box">
        <div class="amount-row">
            <div class="amount-left">
                <strong>Amount Refunded to Patient</strong><br>
                <span>Net Paid on Invoice After Refund: ₹{{ number_format((float) ($inv?->amount_paid ?? 0), 2) }}</span>
            </div>
            <div class="amount-right">
                ₹{{ number_format((float) $refund->amount, 2) }}
            </div>
        </div>
    </div>

    <table class="footer-sign">
        <tr>
            <td>This is a computer-generated refund receipt.</td>
            <td style="text-align: right;">
                <div style="border-top: 1px solid #94a3b8; display: inline-block; padding-top: 3px; min-width: 140px; text-align: center;">
                    Authorized Signatory
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
