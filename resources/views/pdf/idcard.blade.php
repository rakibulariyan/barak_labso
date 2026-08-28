<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $employee->user->employee_id ?? 'EMP-' . $employee->id }} - ID Card</title>
    <style>
        @page {
            size: 53.98mm 85.60mm portrait;
            margin: 0;
            padding: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            font-family: 'DejaVu Sans', 'Segoe UI', Helvetica, Arial, sans-serif;
            font-size: 6pt;
            line-height: 1.2;
            -webkit-print-color-adjust: exact;
        }
        .page {
            width: 53.98mm;
            height: 85.60mm;
            max-height: 85.60mm;
            position: relative;
            background-color: #eef6fa;
            box-sizing: border-box;
            page-break-after: always;
            page-break-inside: avoid;
            overflow: hidden;
        }
        .page:last-child {
            page-break-after: avoid;
        }

        /* --- Header: Golden Yellow Reference Palette with Brand Logo --- */
        .card-header-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #F2C94C;
            border-bottom: 0.6px solid rgba(0, 0, 0, 0.1);
        }
        .card-header-logo-td {
            width: 9.5mm;
            padding: 1.6mm 0.6mm 1.6mm 2.2mm;
            vertical-align: middle;
        }
        .header-logo-circle {
            width: 7.8mm;
            height: 7.8mm;
            background-color: #ffffff;
            border: 0.8px solid #1E3A5F;
            border-radius: 50%;
            overflow: hidden;
            text-align: center;
        }
        .header-logo-circle img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .card-header-text-td {
            padding: 1.6mm 2mm 1.6mm 1mm;
            vertical-align: middle;
            text-align: left;
        }
        .card-header-text-td .org-brand {
            font-size: 7.8pt;
            font-weight: 900;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #000000;
            margin: 0;
            line-height: 1.1;
        }
        .card-header-text-td .org-sub {
            font-size: 4.6pt;
            letter-spacing: 0.4px;
            color: #1E3A5F;
            text-transform: uppercase;
            margin-top: 0.4px;
            font-weight: 700;
            line-height: 1;
        }

        /* --- Identity Strip: Dark Green Reference Palette --- */
        .identity-strip {
            background-color: #1F7A4D;
            color: #ffffff;
            text-align: center;
            padding: 0.8mm 0;
            font-weight: 800;
            font-size: 5.2pt;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        /* --- Front Body Layout --- */
        .front-body {
            padding: 1.2mm 3.2mm 0 3.2mm;
            text-align: center;
        }
        .photo-container {
            width: 19.5mm;
            height: 23mm;
            margin: 0 auto 1mm auto;
            border: 1px solid #CBD5E1;
            border-radius: 3px;
            background-color: #ffffff;
            padding: 0;
            overflow: hidden;
        }
        .photo-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 2px;
            display: block;
        }
        .emp-name {
            font-size: 8.5pt;
            font-weight: 900;
            color: #B11226; /* Deep Red */
            text-transform: uppercase;
            margin: 0 0 0.5px 0;
            line-height: 1.1;
            letter-spacing: 0.3px;
        }
        .emp-desig {
            font-size: 5.5pt;
            color: #1E3A5F; /* Dark Navy */
            font-weight: 700;
            margin-bottom: 1.8mm;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.1;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 5.4pt;
            text-align: left;
        }
        .details-table tr {
            border-bottom: 0.5px dotted rgba(30, 58, 95, 0.25);
        }
        .details-table td {
            padding: 1.1px 0;
            vertical-align: middle;
        }
        .details-table .lbl {
            color: #1E3A5F;
            font-weight: 700;
            width: 42%;
        }
        .details-table .val {
            color: #000000;
            font-weight: 600;
            width: 58%;
            text-align: right;
        }

        .status-dot {
            display: inline-block;
            width: 1.6mm;
            height: 1.6mm;
            background-color: #1F7A4D;
            border-radius: 50%;
            margin-right: 0.6mm;
            vertical-align: middle;
        }

        /* --- Footer Wave: Dark Green Reference Arc --- */
        .footer-accent-curve {
            position: absolute;
            bottom: 5.5mm;
            left: -10%;
            width: 120%;
            height: 2.2mm;
            background-color: #1F7A4D;
            border-top-left-radius: 50% 2mm;
            border-top-right-radius: 50% 2mm;
        }
        .card-footer-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 5.5mm;
            background-color: #1F7A4D;
            color: #ffffff;
            text-align: center;
            padding: 0.6mm 2mm;
            font-size: 4pt;
            line-height: 1.2;
        }
        .card-footer-bar .footer-text {
            color: #ffffff;
            font-weight: 600;
        }
        .card-footer-bar .footer-contact {
            color: #F2C94C; /* Golden Yellow Highlight */
            font-weight: 700;
        }

        /* --- Back Body Layout --- */
        .back-body {
            padding: 1.2mm 3.2mm 0 3.2mm;
            font-size: 5.2pt;
        }
        .back-section-title {
            font-size: 4.8pt;
            font-weight: 800;
            color: #1E3A5F;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 0.6px solid #CBD5E1;
            padding-bottom: 0.3px;
            margin-top: 0.4mm;
            margin-bottom: 0.4mm;
        }
        .back-info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 5pt;
        }
        .back-info-table td {
            padding: 0.5px 0;
            border-bottom: 0.5px dotted rgba(30, 58, 95, 0.15);
        }
        .back-info-table .lbl {
            color: #1E3A5F;
            font-weight: 700;
            width: 34%;
        }
        .back-info-table .val {
            color: #000000;
            font-weight: 600;
            width: 66%;
        }

        /* QR Verification Component (17mm PVC spec) */
        .qr-verify-block {
            text-align: center;
            margin: 1.2mm auto 0.6mm auto;
        }
        .qr-verify-block .qr-img {
            width: 17mm;
            height: 17mm;
            margin: 0 auto;
            display: block;
            background: #ffffff;
            padding: 1px;
            border: 0.6px solid #CBD5E1;
            border-radius: 2px;
        }
        .qr-verify-block .qr-title {
            font-size: 4.8pt;
            font-weight: 800;
            color: #1F7A4D;
            letter-spacing: 0.6px;
            margin-top: 0.6mm;
            text-transform: uppercase;
            line-height: 1;
        }
        .qr-verify-block .qr-sub {
            font-size: 3.6pt;
            color: #1E3A5F;
            font-weight: 600;
            margin-top: 0.2mm;
            line-height: 1;
        }

        .back-dates-strip {
            font-size: 4.6pt;
            color: #1E3A5F;
            background-color: #ffffff;
            border: 0.5px solid #CBD5E1;
            border-radius: 2px;
            padding: 0.5mm 1mm;
            margin-top: 0.6mm;
            text-align: center;
            font-weight: 600;
        }

        /* Authorized Signatory Block */
        .back-sig-container {
            margin-top: 0.6mm;
            text-align: right;
            padding-right: 0.5mm;
        }
        .sig-img-wrap {
            margin-bottom: 0.2px;
            text-align: right;
        }
        .sig-img-wrap img {
            max-height: 5mm;
            max-width: 18mm;
            object-fit: contain;
        }
        .sig-person-name {
            font-size: 4.6pt;
            font-weight: 800;
            color: #000000;
            line-height: 1.1;
        }
        .sig-person-desig {
            font-size: 3.8pt;
            font-weight: 700;
            color: #1E3A5F;
            text-transform: uppercase;
            border-top: 0.5px solid #6B6B6B;
            padding-top: 0.3px;
            margin-top: 0.3px;
            display: inline-block;
            min-width: 20mm;
        }

        .back-notice-box {
            font-size: 3.5pt;
            color: #6B6B6B;
            text-align: center;
            line-height: 1.15;
            margin-top: 0.5mm;
            padding: 0 1mm;
        }
    </style>
</head>
<body>
    @php
        // Resolve Brand Logo Data URI
        $labLogoSetting = $labLogo ?? \App\Models\Setting::get('lab_logo');
        $logoDataUri = null;
        if (!empty($labLogoSetting)) {
            $logoStorageP = storage_path('app/public/' . $labLogoSetting);
            $logoPublicP = public_path('storage/' . $labLogoSetting);
            $logoFile = file_exists($logoStorageP) ? $logoStorageP : (file_exists($logoPublicP) ? $logoPublicP : null);
            if ($logoFile) {
                $ext = strtolower(pathinfo($logoFile, PATHINFO_EXTENSION));
                $mime = ($ext === 'svg') ? 'image/svg+xml' : (($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png');
                $rawLogo = @file_get_contents($logoFile);
                if ($rawLogo) {
                    $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawLogo);
                }
            }
        }
        if (!$logoDataUri) {
            // Elegant Medical Cross Emblem SVG
            $defaultLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="100%" height="100%"><circle cx="16" cy="16" r="15" fill="#ffffff" stroke="#1E3A5F" stroke-width="1.5"/><path d="M16 6 v20 M6 16 h20" stroke="#1F7A4D" stroke-width="4" stroke-linecap="round"/></svg>';
            $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode($defaultLogoSvg);
        }

        // Resolve Employee Photo as Data URI or Clean Vector Avatar
        $photoDataUri = null;
        if (!empty($employee->photo)) {
            $storageP = storage_path('app/public/' . $employee->photo);
            $publicP = public_path('storage/' . $employee->photo);
            $photoFile = file_exists($storageP) ? $storageP : (file_exists($publicP) ? $publicP : null);
            if ($photoFile) {
                $ext = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION));
                $rawImg = @file_get_contents($photoFile);
                if ($rawImg) {
                    $mime = ($ext === 'svg') ? 'image/svg+xml' : (($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png');
                    $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawImg);
                }
            }
        }
        // Neutral SVG fallback silhouette if no photo is uploaded
        if (!$photoDataUri) {
            $defaultSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 115" width="100%" height="100%"><rect width="100" height="115" fill="#e2e8f0"/><circle cx="50" cy="42" r="22" fill="#94a3b8"/><path d="M15 110 C15 80 35 70 50 70 C65 70 85 80 85 110 Z" fill="#94a3b8"/></svg>';
            $photoDataUri = 'data:image/svg+xml;base64,' . base64_encode($defaultSvg);
        }

        // Resolve Signatory Signature Data URI
        $sigEnabled = \App\Models\Setting::get('signatory_signature_enabled', '1') == '1';
        $sigImageSetting = \App\Models\Setting::get('signatory_signature');
        $sigName = \App\Models\Setting::get('signatory_name');
        $sigDesig = \App\Models\Setting::get('signatory_designation', 'Proprietor / Authorized Signatory');
        $sigDataUri = null;
        if ($sigEnabled && !empty($sigImageSetting)) {
            $sigStorageP = storage_path('app/public/' . $sigImageSetting);
            $sigPublicP = public_path('storage/' . $sigImageSetting);
            $sigFile = file_exists($sigStorageP) ? $sigStorageP : (file_exists($sigPublicP) ? $sigPublicP : null);
            if ($sigFile) {
                $ext = strtolower(pathinfo($sigFile, PATHINFO_EXTENSION));
                $mime = ($ext === 'svg') ? 'image/svg+xml' : (($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png');
                $rawSig = @file_get_contents($sigFile);
                if ($rawSig) {
                    $sigDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawSig);
                }
            }
        }
    @endphp

    <!-- 1. FRONT SIDE (CR80 Portrait 53.98 x 85.60 mm - EXACT PAGE 1) -->
    <div class="page">
        <table class="card-header-table">
            <tr>
                <td class="card-header-logo-td">
                    <div class="header-logo-circle">
                        <img src="{{ $logoDataUri }}" alt="">
                    </div>
                </td>
                <td class="card-header-text-td">
                    <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
                    <div class="org-sub">Diagnostic Centre</div>
                </td>
            </tr>
        </table>
        <div class="identity-strip">Identity Card</div>

        <div class="front-body">
            <div class="photo-container">
                <img src="{{ $photoDataUri }}" alt="">
            </div>

            <div class="emp-name">{{ $employee->full_name }}</div>
            <div class="emp-desig">{{ $employee->designation->name ?? 'Staff Member' }}</div>

            <table class="details-table">
                <tr>
                    <td class="lbl">Employee ID:</td>
                    <td class="val">{{ $employee->user->employee_id ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="lbl">Designation:</td>
                    <td class="val">{{ $employee->designation->name ?? 'Laboratory Technician' }}</td>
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
                    <td class="val">
                        <span class="status-dot"></span><span style="color: #1F7A4D; font-weight: 800; vertical-align: middle;">{{ strtoupper($employee->user->status ?? 'ACTIVE') }}</span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer-accent-curve"></div>
        <div class="card-footer-bar">
            <div class="footer-text">{{ \App\Models\Setting::get('lab_address', 'Silchar, Assam') }}</div>
            <div class="footer-contact">{{ \App\Models\Setting::get('lab_phone', '+91 3842 222333') }} • www.barakpathlab.com</div>
        </div>
    </div>

    <!-- 2. BACK SIDE (CR80 Portrait with QR Code on Back Only - EXACT PAGE 2) -->
    <div class="page">
        <table class="card-header-table">
            <tr>
                <td class="card-header-logo-td">
                    <div class="header-logo-circle">
                        <img src="{{ $logoDataUri }}" alt="">
                    </div>
                </td>
                <td class="card-header-text-td">
                    <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
                    <div class="org-sub">Diagnostic Centre</div>
                </td>
            </tr>
        </table>
        <div class="identity-strip">Employee Verification</div>

        <div class="back-body">
            <div class="back-section-title">Employee &amp; Contact Info</div>
            <table class="back-info-table">
                <tr>
                    <td class="lbl">Employee ID:</td>
                    <td class="val">{{ $employee->user->employee_id ?? 'N/A' }}</td>
                </tr>
                @if($employee->mobile)
                    <tr>
                        <td class="lbl">Phone:</td>
                        <td class="val">{{ $employee->mobile }}</td>
                    </tr>
                @endif
                @if($employee->user && $employee->user->email)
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

            <!-- QR Verification Block (Back Side Only) -->
            <div class="qr-verify-block">
                @if($qrCodeDataUri)
                    <img src="{{ $qrCodeDataUri }}" class="qr-img" alt="QR">
                @endif
                <div class="qr-title">SCAN TO VERIFY</div>
                <div class="qr-sub">Verify employee identity</div>
            </div>

            <div class="back-dates-strip">
                Issued: <strong>{{ $card && $card->issue_date ? $card->issue_date->format('d-M-Y') : date('d-M-Y') }}</strong> | Exp: <strong>{{ $card && $card->expiry_date ? $card->expiry_date->format('d-M-Y') : 'N/A' }}</strong>
            </div>

            <!-- Dynamic Authorized Signatory Block -->
            <div class="back-sig-container">
                @if($sigDataUri)
                    <div class="sig-img-wrap">
                        <img src="{{ $sigDataUri }}" alt="Signature">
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
