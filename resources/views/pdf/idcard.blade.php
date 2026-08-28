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
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
        }
        body {
            font-family: 'DejaVu Sans', 'Segoe UI', Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
            color: #000000;
            font-size: 6pt;
            line-height: 1.2;
        }
        .page {
            width: 53.98mm;
            height: 85.60mm;
            page-break-after: always;
            position: relative;
            background: #eef6fa;
            background-color: #eef6fa;
            overflow: hidden;
            border: 0.5px solid #d1d5db;
        }
        .page:last-child {
            page-break-after: avoid;
        }

        /* --- Header: Golden Yellow Reference Palette --- */
        .card-header-bar {
            background-color: #F2C94C;
            color: #000000;
            text-align: center;
            padding: 2.8mm 2mm 2.2mm 2mm;
            position: relative;
            border-bottom: 0.8px solid rgba(0, 0, 0, 0.08);
        }
        .card-header-bar .org-brand {
            font-size: 8.5pt;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #000000;
            margin: 0;
            line-height: 1.1;
        }
        .card-header-bar .org-sub {
            font-size: 5pt;
            letter-spacing: 0.5px;
            color: #1E3A5F;
            text-transform: uppercase;
            margin-top: 0.8px;
            font-weight: 700;
            line-height: 1;
        }

        /* --- Identity Strip: Dark Green Reference Palette --- */
        .identity-strip {
            background-color: #1F7A4D;
            color: #ffffff;
            text-align: center;
            padding: 1mm 0;
            font-weight: 800;
            font-size: 5.5pt;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        /* --- Front Body Layout --- */
        .front-body {
            padding: 1.5mm 3.2mm 0 3.2mm;
            text-align: center;
        }
        .photo-container {
            width: 23mm;
            height: 27mm;
            margin: 0 auto 1.2mm auto;
            border: 1.2px solid #CBD5E1;
            border-radius: 4px;
            overflow: hidden;
            background-color: #ffffff;
            padding: 1px;
        }
        .photo-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 3px;
            display: block;
        }
        .emp-name {
            font-size: 9pt;
            font-weight: 900;
            color: #B11226; /* Deep Red Reference */
            text-transform: uppercase;
            margin: 0 0 0.5px 0;
            line-height: 1.1;
            letter-spacing: 0.3px;
        }
        .emp-desig {
            font-size: 5.8pt;
            color: #1E3A5F; /* Dark Navy Reference */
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
            border-bottom: 0.6px dotted rgba(30, 58, 95, 0.25);
        }
        .details-table td {
            padding: 0.9px 0;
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
            width: 1.8mm;
            height: 1.8mm;
            background-color: #1F7A4D;
            border-radius: 50%;
            margin-right: 0.8mm;
            vertical-align: middle;
        }

        /* --- Footer Wave: Dark Green Reference Arc --- */
        .footer-accent-curve {
            position: absolute;
            bottom: 5.8mm;
            left: -10%;
            width: 120%;
            height: 2.5mm;
            background-color: #1F7A4D;
            border-top-left-radius: 50% 2mm;
            border-top-right-radius: 50% 2mm;
        }
        .card-footer-bar {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 6mm;
            background-color: #1F7A4D;
            color: #ffffff;
            text-align: center;
            padding: 0.8mm 2mm;
            font-size: 4.3pt;
            line-height: 1.25;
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
            font-size: 5.3pt;
        }
        .back-section-title {
            font-size: 4.9pt;
            font-weight: 800;
            color: #1E3A5F;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 0.8px solid #CBD5E1;
            padding-bottom: 0.4px;
            margin-top: 0.6mm;
            margin-bottom: 0.5mm;
        }
        .back-info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 5.2pt;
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

        /* QR Verification Component */
        .qr-verify-block {
            text-align: center;
            margin: 1.1mm auto 0.6mm auto;
        }
        .qr-verify-block .qr-img {
            width: 17.5mm;
            height: 17.5mm;
            margin: 0 auto;
            display: block;
            background: #ffffff;
            padding: 1px;
            border: 0.8px solid #CBD5E1;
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
            font-size: 3.8pt;
            color: #1E3A5F;
            font-weight: 600;
            margin-top: 0.3mm;
            line-height: 1;
        }

        .back-dates-strip {
            font-size: 4.8pt;
            color: #1E3A5F;
            background-color: #ffffff;
            border: 0.6px solid #CBD5E1;
            border-radius: 2px;
            padding: 0.7mm 1mm;
            margin-top: 0.6mm;
            text-align: center;
            font-weight: 600;
        }

        /* Authorized Signatory Block */
        .back-sig-container {
            margin-top: 0.8mm;
            text-align: right;
            padding-right: 0.5mm;
        }
        .sig-img-wrap {
            margin-bottom: 0.3px;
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
            color: #000000;
            line-height: 1.1;
        }
        .sig-person-desig {
            font-size: 4pt;
            font-weight: 700;
            color: #1E3A5F;
            text-transform: uppercase;
            border-top: 0.6px solid #6B6B6B;
            padding-top: 0.4px;
            margin-top: 0.4px;
            display: inline-block;
            min-width: 22mm;
        }

        .back-notice-box {
            font-size: 3.7pt;
            color: #6B6B6B;
            text-align: center;
            line-height: 1.15;
            margin-top: 0.6mm;
            padding: 0 1mm;
        }
    </style>
</head>
<body>
    @php
        // Resolve Employee Photo as Data URI or Clean Vector Avatar
        $photoDataUri = null;
        if (!empty($employee->photo)) {
            $storageP = storage_path('app/public/' . $employee->photo);
            $publicP = public_path('storage/' . $employee->photo);
            $photoFile = file_exists($storageP) ? $storageP : (file_exists($publicP) ? $publicP : null);
            if ($photoFile) {
                $ext = pathinfo($photoFile, PATHINFO_EXTENSION);
                $mime = ($ext === 'svg') ? 'image/svg+xml' : 'image/' . $ext;
                $rawImg = @file_get_contents($photoFile);
                if ($rawImg) {
                    $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawImg);
                }
            }
        }
        // Neutral SVG fallback silhouette if no photo is uploaded
        if (!$photoDataUri) {
            $defaultSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 115" width="100%" height="100%"><rect width="100" height="115" fill="#f8fafc"/><circle cx="50" cy="42" r="22" fill="#cbd5e1"/><path d="M15 110 C15 80 35 70 50 70 C65 70 85 80 85 110 Z" fill="#cbd5e1"/></svg>';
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
                $ext = pathinfo($sigFile, PATHINFO_EXTENSION);
                $mime = ($ext === 'svg') ? 'image/svg+xml' : 'image/' . $ext;
                $rawSig = @file_get_contents($sigFile);
                if ($rawSig) {
                    $sigDataUri = 'data:' . $mime . ';base64,' . base64_encode($rawSig);
                }
            }
        }
    @endphp

    <!-- 1. FRONT SIDE (CR80 Portrait 53.98 x 85.60 mm) -->
    <div class="page">
        <div class="card-header-bar">
            <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
            <div class="org-sub">Diagnostic Centre</div>
        </div>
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

    <!-- 2. BACK SIDE (CR80 Portrait with QR Code on Back Only) -->
    <div class="page">
        <div class="card-header-bar">
            <div class="org-brand">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
            <div class="org-sub">Diagnostic Centre</div>
        </div>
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
