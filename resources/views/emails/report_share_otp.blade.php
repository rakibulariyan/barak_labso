<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Verification Code | {{ $branding['name'] ?? 'Laboratory' }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
@php
    $labName = $branding['name'] ?? 'Laboratory';
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="520" cellpadding="0" cellspacing="0" style="max-width:520px;width:100%;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e5e7eb;">
                <tr>
                    <td style="background:#0f4c81;padding:18px 24px;color:#ffffff;font-size:16px;font-weight:700;">
                        {{ $labName }} &mdash; Report Access Verification
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;">
                        <p style="margin:0 0 14px 0;font-size:14px;color:#374151;">
                            Use the one-time verification code below to securely access your laboratory report for request <strong>{{ $share->labOrder->order_number }}</strong>:
                        </p>
                        <div style="text-align:center;margin:20px 0;">
                            <span style="display:inline-block;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:8px;padding:12px 26px;font-size:26px;font-weight:700;letter-spacing:6px;color:#0f172a;">
                                {{ $otpCode }}
                            </span>
                        </div>
                        <p style="margin:0;font-size:12px;color:#64748b;">
                            This code is valid for 10 minutes. Do not share it with anyone.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
