<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Copy Slip</title>
    <style>
        @page {
            size: 210mm 297mm;
            margin: 0;
        }
        *, *:before, *:after {
            box-sizing: border-box;
            -webkit-box-sizing: border-box;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: 210mm;
            max-width: 210mm;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 7.5pt;
            color: #000;
            line-height: 1.2;
            background: #ffffff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .a4-sheet {
            width: 210mm;
            max-width: 210mm;
            height: 297mm;
            max-height: 297mm;
            position: relative;
            overflow: hidden;
            page-break-after: always;
        }
        .a4-sheet:last-child {
            page-break-after: avoid;
        }
        .half-labcopy {
            height: 137mm;
            max-height: 137mm;
            padding: 4mm 8mm 3mm 8mm;
            position: relative;
            overflow: hidden;
        }
        .cut-line {
            height: 3mm;
            margin: 0 8mm;
            border-top: 1.2px dotted #666666;
            text-align: center;
            line-height: 0;
        }
        .cut-line span {
            background: #ffffff;
            padding: 0 8px;
            font-size: 6pt;
            color: #666666;
            position: relative;
            top: -4px;
            letter-spacing: 1px;
        }
        table {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .header-table {
            border-bottom: 1.2px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 2px;
        }
        .lab-name {
            font-size: 10pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.15;
        }
        .lab-details {
            font-size: 6.5pt;
            color: #333333;
            text-align: right;
            line-height: 1.2;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .invoice-title-bar {
            margin-bottom: 2px;
            border-bottom: 0.8px solid #cccccc;
            padding-bottom: 1.5px;
        }
        .invoice-title-text {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #000000;
        }
        .demo-table {
            margin-bottom: 2.5px;
            border-bottom: 0.8px solid #000000;
            padding-bottom: 1.5px;
            font-size: 7.2pt;
        }
        .demo-table td {
            padding: 0.8px 0;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #000000;
            width: 17%;
            white-space: nowrap;
        }
        .demo-table td.colon {
            font-weight: bold;
            color: #000000;
            width: 2%;
            text-align: center;
        }
        .demo-table td.value {
            color: #000000;
            width: 31%;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .registered-tests-section {
            margin-top: 2px;
            margin-bottom: 3px;
            border: 0.5px solid #cccccc;
            padding: 3px 5px;
            background-color: #fafafa;
            border-radius: 2px;
        }
        .registered-tests-title {
            font-weight: bold;
            font-size: 7.2pt;
            text-transform: uppercase;
            margin-bottom: 1.5px;
            color: #333333;
        }
        .tests-list {
            font-size: 7.5pt;
            line-height: 1.25;
            color: #000000;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .technician-table {
            margin-top: 4px;
            font-size: 7.2pt;
        }
        .technician-table td {
            padding: 2.5px 0;
            vertical-align: middle;
        }
        .sign-line {
            display: inline-block;
            border-bottom: 1px solid #444444;
            height: 11px;
            vertical-align: bottom;
        }
        .labcopy-footer-note {
            position: absolute;
            bottom: 2mm;
            left: 8mm;
            right: 8mm;
            border-top: 0.5px solid #cccccc;
            padding-top: 1px;
            text-align: center;
            font-size: 6pt;
            color: #555555;
            line-height: 1.2;
        }
        .blank-placeholder {
            text-align: center;
            color: #aaaaaa;
            padding-top: 50mm;
            font-size: 8pt;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    @php
        $invoiceList = isset($invoices) && $invoices instanceof \Illuminate\Support\Collection 
            ? $invoices 
            : (isset($invoices) && is_array($invoices) ? collect($invoices) : collect([$invoice]));
        
        $pages = $invoiceList->chunk(2);
        $reportLogo = \App\Models\Setting::get('invoice_logo') ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
        $hasLogo = $reportLogo && file_exists(public_path('storage/' . $reportLogo));
    @endphp

    @foreach($pages as $pIdx => $pair)
        <div class="a4-sheet">
            <!-- Top Half Lab Copy (A5 Landscape: 210mm x 148.5mm) -->
            @php $inv = $pair->first(); @endphp
            <div class="half-labcopy top-half">
                @php
                    $sampleTypes = [];
                    $testNames = [];
                    if ($inv->labOrder) {
                        foreach ($inv->labOrder->orderTests as $ot) {
                            if ($ot->result_status === 'cancelled') {
                                continue;
                            }
                            if ($ot->test->sample_type) {
                                $sampleTypes[] = $ot->test->sample_type;
                            }
                            $testNames[] = $ot->test->test_name;
                        }
                    }
                    $sampleTypes = array_unique($sampleTypes);
                    if (empty($sampleTypes)) {
                        $sampleTypes[] = 'Blood';
                    }
                    $sampleTypeString = implode(', ', $sampleTypes);

                    if (empty($testNames) && $inv->items) {
                        foreach ($inv->items as $item) {
                            $testNames[] = $item->description;
                        }
                    }
                    $testNamesString = implode(', ', $testNames);
                @endphp

                <table class="header-table">
                    <tr>
                        @if($hasLogo)
                            <td style="width: 45px; vertical-align: middle; padding-right: 5px;">
                                <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 35px; max-width: 45px; object-fit: contain;">
                            </td>
                        @endif
                        <td class="lab-name" style="vertical-align: middle; width: {{ $hasLogo ? '45%' : '48%' }};">
                            {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                        </td>
                        <td class="lab-details" style="vertical-align: middle; width: {{ $hasLogo ? 'auto' : '52%' }};">
                            {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                            Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} &bull; Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
                        </td>
                    </tr>
                </table>

                <table class="invoice-title-bar">
                    <tr>
                        <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                            Laboratory Collection Slip — {{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}
                        </td>
                        <td style="width: 25%; text-align: right; vertical-align: middle; font-size: 7.2pt; font-weight: bold; color: #555;">
                            LAB COPY
                        </td>
                    </tr>
                </table>

                <!-- Patient Details -->
                <table class="demo-table">
                    <tr>
                        <td class="label">Test Request Id</td>
                        <td class="colon">:</td>
                        <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                        
                        <td class="label">Registered On</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->labOrder ? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at)->format('d-m-Y h:i A') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Patient Name</td>
                        <td class="colon">:</td>
                        <td class="value" style="font-weight: bold;">{{ $inv->patient->name }}</td>
                        
                        <td class="label">Collected At</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->labOrder && $inv->labOrder->collectionCentre ? $inv->labOrder->collectionCentre->name : 'Main Lab' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Age / Gender</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->patient->getAgeDisplayOn($inv->created_at) }} / {{ ucfirst($inv->patient->gender) }}</td>
                        
                        <td class="label">Sample Collected</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->labOrder ? ($inv->labOrder->sample_collected_at ?? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at))->format('d-m-Y h:i A') : '-' }}</td>
                    </tr>
                    <tr>
                        <td class="label">Referred By</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->labOrder && $inv->labOrder->referralPartner ? $inv->labOrder->referralPartner->name : 'Self / Direct' }}</td>
                        
                        <td class="label">Sample Type</td>
                        <td class="colon">:</td>
                        <td class="value" style="font-weight: bold;">{{ $sampleTypeString }}</td>
                    </tr>
                </table>

                <!-- Registered Tests List -->
                <div class="registered-tests-section">
                    <div class="registered-tests-title">Ordered Investigations / Tests:</div>
                    <div class="tests-list">
                        {{ $testNamesString ?: 'Standard Diagnostic Profile' }}
                    </div>
                </div>

                <!-- Technician Sign-Off Box -->
                <table class="technician-table">
                    <tr>
                        <td style="width: 50%;"><strong>Phlebotomist / Tech:</strong> <span class="sign-line" style="width: 50%;"></span></td>
                        <td style="width: 50%; text-align: right;"><strong>Tech Signature:</strong> <span class="sign-line" style="width: 50%;"></span></td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: 4px;"><strong>Remarks / Barcode:</strong> <span class="sign-line" style="width: 78%;"></span></td>
                    </tr>
                </table>

                <div class="labcopy-footer-note">
                    Internal Laboratory Processing Slip &bull; To be archived with specimen collection records.
                </div>
            </div>

            <!-- Dotted Cut Line in the Middle (Separates A4 into Two A5 Halves) -->
            <div class="cut-line">
                <span>✂ - - - - - - - - - - - - - - - - - CUT ALONG DOTTED LINE - - - - - - - - - - - - - - - - - ✂</span>
            </div>

            <!-- Bottom Half Lab Copy (A5 Landscape: 210mm x 148.5mm) -->
            <div class="half-labcopy bottom-half">
                @if($pair->count() > 1)
                    @php
                        $inv = $pair->last();
                        $sampleTypes = [];
                        $testNames = [];
                        if ($inv->labOrder) {
                            foreach ($inv->labOrder->orderTests as $ot) {
                                if ($ot->result_status === 'cancelled') {
                                    continue;
                                }
                                if ($ot->test->sample_type) {
                                    $sampleTypes[] = $ot->test->sample_type;
                                }
                                $testNames[] = $ot->test->test_name;
                            }
                        }
                        $sampleTypes = array_unique($sampleTypes);
                        if (empty($sampleTypes)) {
                            $sampleTypes[] = 'Blood';
                        }
                        $sampleTypeString = implode(', ', $sampleTypes);

                        if (empty($testNames) && $inv->items) {
                            foreach ($inv->items as $item) {
                                $testNames[] = $item->description;
                            }
                        }
                        $testNamesString = implode(', ', $testNames);
                    @endphp

                    <table class="header-table">
                        <tr>
                            @if($hasLogo)
                                <td style="width: 45px; vertical-align: middle; padding-right: 5px;">
                                    <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 35px; max-width: 45px; object-fit: contain;">
                                </td>
                            @endif
                            <td class="lab-name" style="vertical-align: middle; width: {{ $hasLogo ? '45%' : '48%' }};">
                                {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                            </td>
                            <td class="lab-details" style="vertical-align: middle; width: {{ $hasLogo ? 'auto' : '52%' }};">
                                {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                                Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} &bull; Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
                            </td>
                        </tr>
                    </table>

                    <table class="invoice-title-bar">
                        <tr>
                            <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                                Laboratory Collection Slip — {{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}
                            </td>
                            <td style="width: 25%; text-align: right; vertical-align: middle; font-size: 7.2pt; font-weight: bold; color: #555;">
                                LAB COPY
                            </td>
                        </tr>
                    </table>

                    <!-- Patient Details -->
                    <table class="demo-table">
                        <tr>
                            <td class="label">Test Request Id</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                            
                            <td class="label">Registered On</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->labOrder ? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at)->format('d-m-Y h:i A') : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Patient Name</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->patient->name }}</td>
                            
                            <td class="label">Collected At</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->labOrder && $inv->labOrder->collectionCentre ? $inv->labOrder->collectionCentre->name : 'Main Lab' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Age / Gender</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->patient->getAgeDisplayOn($inv->created_at) }} / {{ ucfirst($inv->patient->gender) }}</td>
                            
                            <td class="label">Sample Collected</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->labOrder ? ($inv->labOrder->sample_collected_at ?? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at))->format('d-m-Y h:i A') : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Referred By</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->labOrder && $inv->labOrder->referralPartner ? $inv->labOrder->referralPartner->name : 'Self / Direct' }}</td>
                            
                            <td class="label">Sample Type</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $sampleTypeString }}</td>
                        </tr>
                    </table>

                    <!-- Registered Tests List -->
                    <div class="registered-tests-section">
                        <div class="registered-tests-title">Ordered Investigations / Tests:</div>
                        <div class="tests-list">
                            {{ $testNamesString ?: 'Standard Diagnostic Profile' }}
                        </div>
                    </div>

                    <!-- Technician Sign-Off Box -->
                    <table class="technician-table">
                        <tr>
                            <td style="width: 50%;"><strong>Phlebotomist / Tech:</strong> <span class="sign-line" style="width: 50%;"></span></td>
                            <td style="width: 50%; text-align: right;"><strong>Tech Signature:</strong> <span class="sign-line" style="width: 50%;"></span></td>
                        </tr>
                        <tr>
                            <td colspan="2" style="padding-top: 4px;"><strong>Remarks / Barcode:</strong> <span class="sign-line" style="width: 78%;"></span></td>
                        </tr>
                    </table>

                    <div class="labcopy-footer-note">
                        Internal Laboratory Processing Slip &bull; To be archived with specimen collection records.
                    </div>
                @else
                    <!-- Reserved Blank Half for Single Lab Copy Printing -->
                    <div class="blank-placeholder">
                        <div style="font-size: 16pt; margin-bottom: 6px; opacity: 0.25;">&#9986;</div>
                        <em>[ Reserved Space &bull; Second Copy / Blank Half ]</em>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
