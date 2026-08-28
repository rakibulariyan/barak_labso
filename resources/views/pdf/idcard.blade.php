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

        /* Front Side Styles */
        .front-header {
            background-color: #0f2942;
            color: #ffffff;
            text-align: center;
            padding: 5mm 2mm 3mm 2mm;
            border-bottom: 2px solid #0ea5e9;
        }
        .front-header .org-title {
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            margin: 0;
            color: #ffffff;
        }
        .front-header .org-subtitle {
            font-size: 5.5pt;
            letter-spacing: 0.5px;
            color: #38bdf8;
            text-transform: uppercase;
            margin-top: 1px;
        }
        
        .front-body {
            padding: 2.2mm 3.5mm;
            text-align: center;
        }
        .photo-frame {
            width: 23mm;
            height: 27mm;
            margin: 0 auto 1.5mm auto;
            border: 1.5px solid #0f2942;
            border-radius: 3px;
            overflow: hidden;
            background-color: #f1f5f9;
        }
        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .employee-name {
            font-size: 8.8pt;
            font-weight: bold;
            color: #0f2942;
            text-transform: uppercase;
            margin: 0 0 1px 0;
            line-height: 1.1;
        }
        .designation-badge {
            font-size: 6.2pt;
            color: #0284c7;
            font-weight: bold;
            margin-bottom: 2mm;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1.5mm;
            font-size: 5.8pt;
            text-align: left;
        }
        .info-grid td {
            padding: 0.8px 0;
        }
        .info-grid .label {
            color: #64748b;
            font-weight: bold;
            width: 45%;
        }
        .info-grid .value {
            color: #0f172a;
            font-weight: bold;
            width: 55%;
            text-align: right;
        }

        .front-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1.5mm 3mm;
            display: table;
            width: 100%;
        }
        .status-dot {
            display: inline-block;
            width: 4px;
            height: 4px;
            background-color: #22c55e;
            border-radius: 50%;
            margin-right: 2px;
        }
        .status-text {
            font-size: 5.5pt;
            font-weight: bold;
            color: #15803d;
            text-transform: uppercase;
        }
        .card-type {
            font-size: 5pt;
            color: #64748b;
            text-align: right;
            text-transform: uppercase;
            font-weight: bold;
        }

        /* Back Side Styles */
        .back-header {
            background-color: #0f2942;
            color: #ffffff;
            text-align: center;
            padding: 3mm 2mm;
            border-bottom: 1.5px solid #0ea5e9;
        }
        .back-header .org-name {
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #ffffff;
        }
        .back-body {
            padding: 2.2mm 3.5mm 1mm 3.5mm;
        }
        .section-heading {
            font-size: 5.5pt;
            font-weight: bold;
            color: #0f2942;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 0.8px;
            margin-top: 1.2mm;
            margin-bottom: 0.8mm;
        }
        .back-table {
            width: 100%;
            font-size: 5.6pt;
            border-collapse: collapse;
        }
        .back-table td {
            padding: 0.5px 0;
        }
        .back-table .label {
            color: #64748b;
            width: 35%;
        }
        .back-table .val {
            color: #0f172a;
            font-weight: bold;
            width: 65%;
        }

        .qr-section {
            text-align: center;
            margin: 1.5mm auto 1mm auto;
        }
        .qr-img {
            width: 17mm;
            height: 17mm;
            margin: 0 auto;
        }
        .qr-caption {
            font-size: 4.8pt;
            font-weight: bold;
            color: #0369a1;
            letter-spacing: 0.5px;
            margin-top: 0.5px;
            text-transform: uppercase;
        }

        .meta-strip {
            font-size: 5pt;
            color: #475569;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 2px;
            padding: 1mm 1.5mm;
            margin-top: 1.2mm;
            text-align: center;
        }

        .disclaimer-box {
            font-size: 4.2pt;
            color: #64748b;
            text-align: center;
            line-height: 1.15;
            margin-top: 1.5mm;
            padding: 0 1mm;
        }

        .signature-area {
            position: absolute;
            bottom: 2mm;
            left: 3.5mm;
            right: 3.5mm;
            text-align: right;
            border-top: 0.8px dashed #94a3b8;
            padding-top: 0.8px;
            font-size: 4.8pt;
            font-weight: bold;
            color: #475569;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <!-- 1. FRONT SIDE (CR80 Portrait) -->
    <div class="page">
        <div class="front-header">
            <div class="org-title">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
            <div class="org-subtitle">Diagnostic Centre</div>
        </div>

        <div class="front-body">
            <div class="photo-frame">
                @if($employee->photo && file_exists(public_path('storage/' . $employee->photo)))
                    <img src="{{ public_path('storage/' . $employee->photo) }}" alt="Photo">
                @else
                    <img src="{{ public_path('images/default-avatar.png') }}" onerror="this.src='https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png'" alt="Avatar">
                @endif
            </div>

            <div class="employee-name">{{ $employee->full_name }}</div>
            <div class="designation-badge">{{ $employee->designation->name ?? 'Staff Member' }}</div>

            <table class="info-grid">
                <tr>
                    <td class="label">Employee ID:</td>
                    <td class="value">{{ $employee->user->employee_id }}</td>
                </tr>
                <tr>
                    <td class="label">Department:</td>
                    <td class="value">{{ $employee->department->name ?? 'Laboratory' }}</td>
                </tr>
                <tr>
                    <td class="label">Joining Date:</td>
                    <td class="value">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="label">Employment:</td>
                    <td class="value">{{ $employee->employment_type ? ucfirst(str_replace('_', ' ', $employee->employment_type)) : 'Full Time' }}</td>
                </tr>
            </table>
        </div>

        <div class="front-footer">
            <table style="width: 100%;">
                <tr>
                    <td style="text-align: left;">
                        <span class="status-dot"></span>
                        <span class="status-text">{{ strtoupper($employee->user->status ?? 'ACTIVE') }}</span>
                    </td>
                    <td style="text-align: right;" class="card-type">
                        Employee ID Card
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- 2. BACK SIDE (CR80 Portrait with QR Code on Back Only) -->
    <div class="page">
        <div class="back-header">
            <div class="org-name">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
        </div>

        <div class="back-body">
            <div class="section-heading">Contact Information</div>
            <table class="back-table">
                @if($employee->mobile)
                    <tr>
                        <td class="label">Phone:</td>
                        <td class="val">{{ $employee->mobile }}</td>
                    </tr>
                @endif
                @if($employee->user->email)
                    <tr>
                        <td class="label">Email:</td>
                        <td class="val">{{ $employee->user->email }}</td>
                    </tr>
                @endif
            </table>

            @if($employee->emergency_contact_name || $employee->emergency_contact_mobile)
                <div class="section-heading">Emergency Contact</div>
                <table class="back-table">
                    @if($employee->emergency_contact_name)
                        <tr>
                            <td class="label">Name:</td>
                            <td class="val">{{ $employee->emergency_contact_name }}</td>
                        </tr>
                    @endif
                    @if($employee->emergency_contact_mobile)
                        <tr>
                            <td class="label">Phone:</td>
                            <td class="val">{{ $employee->emergency_contact_mobile }}</td>
                        </tr>
                    @endif
                </table>
            @endif

            <!-- QR Verification Code (Back Side Only) -->
            <div class="qr-section">
                @if($qrCodeDataUri)
                    <img src="{{ $qrCodeDataUri }}" class="qr-img" alt="QR Verification">
                @endif
                <div class="qr-caption">Scan to Verify</div>
            </div>

            <div class="meta-strip">
                Issued: <strong>{{ $card && $card->issue_date ? $card->issue_date->format('d-M-Y') : date('d-M-Y') }}</strong> | Expiry: <strong>{{ $card && $card->expiry_date ? $card->expiry_date->format('d-M-Y') : 'N/A' }}</strong>
            </div>

            <div class="disclaimer-box">
                This card remains the property of Barak PathLab and must be returned upon termination of employment. If found, please return to Barak PathLab.
            </div>
        </div>

        <div class="signature-area">
            Authorized Signatory
        </div>
    </div>
</body>
</html>
