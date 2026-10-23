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
        html, body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8pt;
            color: #000;
            line-height: 1.25;
            background: #ffffff;
        }
        .a4-sheet {
            width: 210mm;
            height: 292mm;
            overflow: hidden;
            position: relative;
        }
        .page-break {
            page-break-after: always;
        }
        .half-labcopy {
            width: 210mm;
            height: 136mm;
            max-height: 136mm;
            box-sizing: border-box;
            padding: 5mm 10mm 3mm 10mm;
            overflow: hidden;
            position: relative;
        }
        .cut-line {
            width: 210mm;
            height: 3mm;
            box-sizing: border-box;
            border-top: 1.5px dotted #666666;
            text-align: center;
            line-height: 0;
        }
        .cut-line span {
            background: #ffffff;
            padding: 0 10px;
            font-size: 6.5pt;
            color: #666666;
            position: relative;
            top: -4px;
            letter-spacing: 1.5px;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 3px;
        }
        .lab-name {
            font-size: 11pt;
            font-weight: bold;
            color: #000000;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .lab-details {
            font-size: 7pt;
            color: #333333;
            text-align: right;
            line-height: 1.2;
        }
        .invoice-title-bar {
            width: 100%;
            margin-bottom: 3px;
            border-bottom: 1px solid #cccccc;
            padding-bottom: 2px;
        }
        .invoice-title-text {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000000;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
            border-bottom: 1px solid #000000;
            padding-bottom: 2px;
            font-size: 7.5pt;
        }
        .demo-table td {
            padding: 1px 0;
            vertical-align: middle;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #000000;
            width: 18%;
        }
        .demo-table td.colon {
            font-weight: bold;
            color: #000000;
            width: 2%;
            text-align: center;
        }
        .demo-table td.value {
            color: #000000;
            width: 30%;
        }
        .registered-tests-section {
            margin-top: 3px;
            margin-bottom: 4px;
            border: 0.5px solid #cccccc;
            padding: 4px 6px;
            background-color: #fafafa;
            border-radius: 2px;
        }
        .registered-tests-title {
            font-weight: bold;
            font-size: 7.5pt;
            text-transform: uppercase;
            margin-bottom: 2px;
            color: #333333;
        }
        .tests-list {
            font-size: 8pt;
            line-height: 1.3;
            color: #000000;
        }
        .technician-table {
            width: 100%;
            margin-top: 6px;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        .technician-table td {
            padding: 3px 0;
            vertical-align: middle;
        }
        .labcopy-footer-note {
            position: absolute;
            bottom: 2mm;
            left: 10mm;
            right: 10mm;
            border-top: 0.5px solid #cccccc;
            padding-top: 1px;
            text-align: center;
            font-size: 6.5pt;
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
                        @if($reportLogo && file_exists(public_path('storage/' . $reportLogo)))
                            <td style="width: 50px; vertical-align: middle; padding-right: 6px;">
                                <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 38px; max-width: 50px; object-fit: contain;">
                            </td>
                        @endif
                        <td class="lab-name" style="vertical-align: middle;">
                            {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                        </td>
                        <td class="lab-details" style="vertical-align: middle;">
                            {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                            Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} | Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
                        </td>
                    </tr>
                </table>

                <table class="invoice-title-bar">
                    <tr>
                        <td class="invoice-title-text" style="vertical-align: middle;">
                            Laboratory Collection Slip — {{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}
                        </td>
                        <td style="text-align: right; vertical-align: middle; font-size: 7.5pt; font-weight: bold; color: #555;">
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
                        <td style="width: 50%;"><strong>Phlebotomist / Tech:</strong> [ ________________________ ]</td>
                        <td style="width: 50%; text-align: right;"><strong>Tech Signature:</strong> [ ________________________ ]</td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: 5px;"><strong>Remarks / Barcode:</strong> [ ____________________________________________________________________________________ ]</td>
                    </tr>
                </table>

                <div class="labcopy-footer-note">
                    Internal Laboratory Processing Slip &bull; To be archived with specimen collection records.
                </div>
            </div>

            <!-- Dotted Cut Line in the Middle (Separates A4 into Two A5 Halves) -->
            <div class="cut-line">
                <span>✂ - - - - - - - - - - - - - - - - - - - - - - - - CUT ALONG DOTTED LINE - - - - - - - - - - - - - - - - - - - - - - - - ✂</span>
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
                            @if($reportLogo && file_exists(public_path('storage/' . $reportLogo)))
                                <td style="width: 50px; vertical-align: middle; padding-right: 6px;">
                                    <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 38px; max-width: 50px; object-fit: contain;">
                                </td>
                            @endif
                            <td class="lab-name" style="vertical-align: middle;">
                                {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                            </td>
                            <td class="lab-details" style="vertical-align: middle;">
                                {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                                Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} | Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
                            </td>
                        </tr>
                    </table>

                    <table class="invoice-title-bar">
                        <tr>
                            <td class="invoice-title-text" style="vertical-align: middle;">
                                Laboratory Collection Slip — {{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}
                            </td>
                            <td style="text-align: right; vertical-align: middle; font-size: 7.5pt; font-weight: bold; color: #555;">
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
                            <td style="width: 50%;"><strong>Phlebotomist / Tech:</strong> [ ________________________ ]</td>
                            <td style="width: 50%; text-align: right;"><strong>Tech Signature:</strong> [ ________________________ ]</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="padding-top: 5px;"><strong>Remarks / Barcode:</strong> [ ____________________________________________________________________________________ ]</td>
                        </tr>
                    </table>

                    <div class="labcopy-footer-note">
                        Internal Laboratory Processing Slip &bull; To be archived with specimen collection records.
                    </div>
                @else
                    <div class="blank-placeholder">
                        [ Reserved Space for Second Lab Copy &bull; Cut or Feed Again ]
                    </div>
                @endif
            </div>
        </div>

        @if(!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
