<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Laboratory Report Is Ready | {{ $branding['name'] ?? 'Laboratory' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
@php
    $order = $share->labOrder;
    $report = $share->report;
    $patientName = $order->patient ? $order->patient->name : 'Valued Patient';
    $reportDate = ($report->released_at ?? $report->verified_at ?? $report->created_at ?? now())->format('d M Y, h:i A');
    $labName = $branding['name'] ?? 'Laboratory';
    $labPhone = $branding['phone'] ?: 'our laboratory desk';
    $labEmail = $branding['email'] ?: 'our support email';
    $labLogo = !empty($branding['logo']) ? asset('storage/' . $branding['logo']) : null;
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;box-shadow:0 4px 12px rgba(15,23,42,0.06);">
                <tr>
                    <td style="background:linear-gradient(135deg,#0f4c81 0%,#1d6fa5 100%);padding:22px 28px;color:#ffffff;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="vertical-align:middle;">
                                    @if($labLogo)
                                        <img src="{{ $labLogo }}" alt="{{ $labName }}" style="max-height:42px;margin-bottom:8px;display:block;background:#ffffff;padding:4px 8px;border-radius:4px;">
                                    @endif
                                    <div style="font-size:18px;font-weight:700;letter-spacing:0.2px;">{{ $labName }}</div>
                                    <div style="font-size:12px;opacity:0.88;margin-top:2px;">Verified Laboratory Report Notification</div>
                                </td>
                                <td align="right" style="vertical-align:middle;">
                                    <span style="display:inline-block;background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.3);color:#ffffff;font-size:11px;font-weight:600;padding:4px 10px;border-radius:999px;">
                                        Version {{ $share->report_version }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding:28px;">
                        @if(!empty($share->custom_message))
                            @php
                                $renderedMessage = str_replace('[View & Download Report]', '', $share->custom_message);
                            @endphp
                            <div style="font-size:14px;line-height:1.65;color:#1f2937;white-space:pre-line;margin-bottom:22px;">{{ trim($renderedMessage) }}</div>
                        @else
                            <p style="margin:0 0 14px 0;font-size:15px;font-weight:600;color:#111827;">Dear {{ $patientName }},</p>

                            <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;color:#374151;">
                                Your laboratory test report has been completed and verified by our laboratory team.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:20px;">
                                <tr>
                                    <td style="padding:14px 16px;font-size:13px;color:#475569;">
                                        <div style="margin-bottom:6px;"><strong style="color:#0f172a;">Test Request ID:</strong> {{ $order->order_number }}</div>
                                        <div><strong style="color:#0f172a;">Report Date:</strong> {{ $reportDate }}</div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#374151;">
                                You can securely view or download your laboratory report using the link below.
                            </p>
                        @endif

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0;">
                            <tr>
                                <td align="center">
                                    <a href="{{ $shareUrl }}" target="_blank" style="display:inline-block;background-color:#0f4c81;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 28px;border-radius:6px;">
                                        View &amp; Download Report
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0 0 16px 0;font-size:12px;line-height:1.5;color:#64748b;text-align:center;">
                            For your privacy, identity verification is required before opening the report. This link expires on {{ $share->expires_at->format('d M Y, h:i A') }}.
                        </p>

                        @if(empty($share->custom_message))
                            <p style="margin:18px 0 10px 0;font-size:14px;line-height:1.6;color:#374151;">
                                Thank you for trusting {{ $labName }} with your healthcare needs.
                            </p>
                            <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#374151;">
                                For any assistance, please contact {{ $labPhone }} or {{ $labEmail }}.
                            </p>
                            <p style="margin:0;font-size:14px;line-height:1.6;color:#111827;">
                                Warm regards,<br>
                                <strong>Laboratory Team</strong><br>
                                {{ $labName }}
                            </p>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td style="background-color:#f8fafc;border-top:1px solid #e5e7eb;padding:16px 28px;font-size:11px;line-height:1.5;color:#6b7280;">
                        <strong>Confidentiality Notice:</strong> This communication contains confidential medical information intended exclusively for the authorized recipient.
                        @if(!empty($branding['address']))
                            <div style="margin-top:6px;color:#9ca3af;">{{ $labName }} &bull; {{ $branding['address'] }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
