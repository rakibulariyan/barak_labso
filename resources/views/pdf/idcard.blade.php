<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $employee->user->employee_id }} - ID Card</title>
    <style>
        @page {
            size: 53.98mm 85.60mm portrait;
            margin: 0;
            padding: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #1e293b;
            font-size: 8px;
            line-height: 1.2;
        }
        .page {
            width: 53.98mm;
            height: 85.60mm;
            page-break-after: always;
            position: relative;
            background-color: #ffffff;
            overflow: hidden;
        }
        .page:last-child {
            page-break-after: avoid;
        }

        /* --- Header Styling with Accent Wave --- */
        .card-header-bar {
            background-color: #0f2942;
            color: #ffffff;
            text-align: center;
            padding: 4mm 2mm 2.5mm 2mm;
            position: relative;
        }
        .card-header-bar .org-brand {
            font-size: 8.5pt;
            font-weight: 800;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #ffffff;
            margin: 0;
            line-height: 1.1;
        }
        .card-header-bar .org-sub {
            font-size: 5.2pt;
            letter-spacing: 0.6px;
            color: #38bdf8;
            text-transform: uppercase;
            margin-top: 1px;
            font-weight: 600;
        }
        .header-accent-curve {
            height: 2.2mm;
            background-color: #0ea5e9;
            border-bottom-left-radius: 50% 1.8mm;
            border-bottom-right-radius: 50% 1.8mm;
            margin-bottom: 2mm;
        }

        /* --- Front Body --- */
        .front-body {
            padding: 0 3.5mm;
            text-align: center;
        }
        .photo-container {
            width: 24mm;
            height: 28mm;
            margin: 0 auto 1.5mm auto;
            border: 1.8px solid #0f2942;
            border-radius: 4px;
            overflow: hidden;
            background-color: #f1f5f9;
        }
        .photo-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .emp-name {
            font-size: 9pt;
            font-weight: 800;
            color: #0f2942;
            text-transform: uppercase;
            margin: 0 0 1px 0;
            line-height: 1.1;
        }
        .emp-desig {
            font-size: 6.2pt;
            color: #0284c7;
            font-weight: 700;
            margin-bottom: 2mm;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 5.8pt;
            text-align: left;
        }
        .details-table tr {
            border-bottom: 0.6px solid #e2e8f0;
        }
        .details-table td {
            padding: 0.9px 0;
        }
        .details-table .lbl {
            color: #64748b;
            font-weight: 700;
            width: 42%;
        }
        .details-table .val {
            color: #0f172a;
            font-weight: 700;
            width: 58%;
            text-align: right;
        }

        /* --- Footer Wave --- */
        .footer-accent-curve {
            position: absolute;
            bottom: 6mm;
            left: 0;
            right: 0;
            height: 2.2mm;
            background-color: #0ea5e9;
            border-top-left-radius: 50% 1.8mm;
            border-top-right-radius: 50% 1.8mm;
        }
        .card-footer-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 6mm;
            background-color: #0f2942;
            color: #ffffff;
            text-align: center;
            padding: 1.2mm 2mm;
            font-size: 4.6pt;
            line-height: 1.2;
        }
        .card-footer-bar .footer-text {
            color: #e2e8f0;
            font-weight: 600;
        }
        .card-footer-bar .footer-contact {
            color: #38bdf8;
            font-weight: 700;
        }

        /* --- Back Body --- */
        .back-body {
            padding: 0 3.5mm;
            font-size: 5.6pt;
        }
        .back-section-title {
            font-size: 5.2pt;
            font-weight: 800;
            color: #0f2942;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 0.8px solid #cbd5e1;
            padding-bottom: 0.6px;
            margin-top: 1mm;
            margin-bottom: 0.8mm;
        }
        .back-info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 5.5pt;
        }
        .back-info-table td {
            padding: 0.5px 0;
        }
        .back-info-table .lbl {
            color: #64748b;
            font-weight: 600;
            width: 32%;
        }
        .back-info-table .val {
            color: #0f172a;
            font-weight: 700;
            width: 68%;
        }

        .back-qr-box {
            text-align: center;
            margin: 1.2mm auto 0.8mm auto;
        }
        .back-qr-box img {
            width: 16mm;
            height: 16mm;
            margin: 0 auto;
        }
        .back-qr-label {
            font-size: 4.6pt;
            font-weight: 800;
            color: #0284c7;
            letter-spacing: 0.5px;
            margin-top: 0.4px;
            text-transform: uppercase;
        }

        .back-dates-strip {
            font-size: 4.8pt;
            color: #475569;
            background-color: #f1f5f9;
            border: 0.8px solid #e2e8f0;
            border-radius: 2px;
            padding: 0.8mm 1mm;
            margin-top: 1mm;
            text-align: center;
            font-weight: 600;
        }

        .back-sig-container {
            margin-top: 1mm;
            text-align: right;
            padding-right: 0.5mm;
        }
        .sig-img-wrap {
            margin-bottom: 0.5px;
            text-align: right;
        }
        .sig-img-wrap img {
            max-height: 5.5mm;
            max-width: 18mm;
            object-fit: contain;
        }
        .sig-person-name {
            font-size: 4.8pt;
            font-weight: 800;
            color: #0f2942;
            line-height: 1.1;
        }
        .sig-person-desig {
            font-size: 4pt;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            border-top: 0.6px dashed #94a3b8;
            padding-top: 0.5px;
            margin-top: 0.5px;
            display: inline-block;
            min-width: 22mm;
        }

        .back-notice-box {
            font-size: 4pt;
            color: #64748b;
            text-align: center;
            line-height: 1.15;
            margin-top: 1mm;
            padding: 0 1mm;
        }
    </style>
</head>
<body>
    <!-- 1. FRONT SIDE (CR80 Portrait 53.98 x 85.60 mm) -->
    <div class="page">
        <div class="card-header-bar">
            <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
            <div class="org-sub">Diagnostic Centre</div>
        </div>
        <div class="header-accent-curve"></div>

        <div class="front-body">
            <div class="photo-container">
                @if($employee->photo && file_exists(public_path('storage/' . $employee->photo)))
                    <img src="{{ public_path('storage/' . $employee->photo) }}" alt="Photo">
                @else
                    <img src="{{ public_path('images/default-avatar.png') }}" onerror="this.src='https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png'" alt="Avatar">
                @endif
            </div>

            <div class="emp-name">{{ $employee->full_name }}</div>
            <div class="emp-desig">{{ $employee->designation->name ?? 'Staff Member' }}</div>

            <table class="details-table">
                <tr>
                    <td class="lbl">Employee ID:</td>
                    <td class="val">{{ $employee->user->employee_id }}</td>
                </tr>
                <tr>
                    <td class="lbl">Department:</td>
                    <td class="val">{{ $employee->department->name ?? 'Laboratory' }}</td>
                </tr>
                <tr>
                    <td class="lbl">Joining Date:</td>
                    <td class="val">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="lbl">Employment:</td>
                    <td class="val">{{ $employee->employment_type ? ucfirst(str_replace('_', ' ', $employee->employment_type)) : 'Full Time' }}</td>
                </tr>
                <tr style="border-bottom: none;">
                    <td class="lbl">Status:</td>
                    <td class="val" style="color: #16a34a;">● {{ strtoupper($employee->user->status ?? 'ACTIVE') }}</td>
                </tr>
            </table>
        </div>

        <div class="footer-accent-curve"></div>
        <div class="card-footer-bar">
            <div class="footer-text">{{ \App\Models\Setting::get('lab_address', 'Silchar, Assam') }}</div>
            <div class="footer-contact">{{ \App\Models\Setting::get('lab_phone', '+91 3842 222333') }} • www.barakpathlab.com</div>
        </div>
    </div>

    <!-- 2. BACK SIDE (CR80 Portrait with QR Code on Back Only) -->
    <div class="page">
        <div class="card-header-bar">
            <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
            <div class="org-sub">Diagnostic Centre</div>
        </div>
        <div class="header-accent-curve"></div>

        <div class="back-body">
            <div class="back-section-title">Employee Information</div>
            <table class="back-info-table">
                <tr>
                    <td class="lbl">Employee ID:</td>
                    <td class="val">{{ $employee->user->employee_id }}</td>
                </tr>
                @if($employee->mobile)
                    <tr>
                        <td class="lbl">Phone:</td>
                        <td class="val">{{ $employee->mobile }}</td>
                    </tr>
                @endif
                @if($employee->user->email)
                    <tr>
                        <td class="lbl">Email:</td>
                        <td class="val">{{ $employee->user->email }}</td>
                    </tr>
                @endif
            </table>

            @if($employee->emergency_contact_name || $employee->emergency_contact_mobile)
                <div class="back-section-title">Emergency Contact</div>
                <table class="back-info-table">
                    @if($employee->emergency_contact_name)
                        <tr>
                            <td class="lbl">Name:</td>
                            <td class="val">{{ $employee->emergency_contact_name }}</td>
                        </tr>
                    @endif
                    @if($employee->emergency_contact_mobile)
                        <tr>
                            <td class="lbl">Phone:</td>
                            <td class="val">{{ $employee->emergency_contact_mobile }}</td>
                        </tr>
                    @endif
                </table>
            @endif

            <!-- QR Verification (Back Side Only) -->
            <div class="back-qr-box">
                @if($qrCodeDataUri)
                    <img src="{{ $qrCodeDataUri }}" alt="QR Verification">
                @endif
                <div class="back-qr-label">Scan to Verify</div>
            </div>

            <div class="back-dates-strip">
                Issued: <strong>{{ $card && $card->issue_date ? $card->issue_date->format('d-M-Y') : date('d-M-Y') }}</strong> | Exp: <strong>{{ $card && $card->expiry_date ? $card->expiry_date->format('d-M-Y') : 'N/A' }}</strong>
            </div>

            @php
                $sigEnabled = \App\Models\Setting::get('signatory_signature_enabled', '1') == '1';
                $sigImage = \App\Models\Setting::get('signatory_signature');
                $sigName = \App\Models\Setting::get('signatory_name');
                $sigDesig = \App\Models\Setting::get('signatory_designation', 'Proprietor / Authorized Signatory');
            @endphp

            <div class="back-sig-container">
                @if($sigEnabled && $sigImage && file_exists(public_path('storage/' . $sigImage)))
                    <div class="sig-img-wrap">
                        <img src="{{ public_path('storage/' . $sigImage) }}" alt="Signature">
                    </div>
                @endif
                @if($sigName)
                    <div class="sig-person-name">{{ $sigName }}</div>
                @endif
                <div class="sig-person-desig">
                    {{ $sigDesig ?: 'Authorized Signatory' }}
                </div>
            </div>

            <div class="back-notice-box">
                This card remains the property of Barak PathLab and must be returned upon termination of employment.
            </div>
        </div>

        <div class="footer-accent-curve"></div>
        <div class="card-footer-bar">
            <div class="footer-text">{{ \App\Models\Setting::get('lab_address', 'Silchar, Assam') }}</div>
            <div class="footer-contact">{{ \App\Models\Setting::get('lab_email', 'contact@barakpathlab.com') }}</div>
        </div>
    </div>
</body>
</html>
