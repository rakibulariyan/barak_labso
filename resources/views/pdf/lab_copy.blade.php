<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Copy Slip</title>
    <style>
        @page {
            size: 210mm 148.5mm;
            margin: 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #000;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .labcopy-container {
            width: 186mm;
            height: 126mm;
            padding: 8mm 12mm;
            position: relative;
            overflow: hidden;
        }
        .header-table {
            width: 100%;
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
            margin-bottom: 6px;
        }
        .lab-name {
            font-size: 14px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
        }
        .lab-details {
            font-size: 8px;
            color: #333;
            text-align: right;
            line-height: 1.25;
        }
        .invoice-title {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            border-bottom: 1.5px solid #000;
            padding-bottom: 4px;
        }
        .demo-table td {
            padding: 1.5px 0;
            vertical-align: middle;
            font-size: 8.5px;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #000;
            width: 23%;
        }
        .demo-table td.colon {
            font-weight: bold;
            color: #000;
            width: 2%;
            text-align: center;
        }
        .demo-table td.value {
            color: #000;
            width: 25%;
        }
        .registered-tests-section {
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .registered-tests-section .tests-list {
            font-size: 9px;
            line-height: 1.3;
            color: #000;
        }
        .technician-table {
            width: 100%;
            margin-top: 15px;
            border-collapse: collapse;
            font-size: 8.5px;
        }
        .technician-table td {
            padding: 4px 0;
        }
    </style>
</head>
<body>
    @php
        $currencySymbol = \App\Models\Setting::get('currency_symbol', '₹');
        $sampleTypes = [];
        $testNames = [];
        if ($invoice->labOrder) {
            foreach ($invoice->labOrder->orderTests as $ot) {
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

        if (empty($testNames)) {
            foreach ($invoice->items as $item) {
                $testNames[] = $item->description;
            }
        }
        $testNamesString = implode(', ', $testNames);
    @endphp

    <div class="labcopy-container">
        <table class="header-table">
            <tr>
                <td class="lab-name">
                    {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                </td>
                <td class="lab-details">
                    {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                    Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} | Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
                </td>
            </tr>
        </table>

        <div class="invoice-title">Laboratory Collection Slip — {{ $invoice->labOrder ? $invoice->labOrder->order_number : '-' }}</div>

        <!-- Patient details -->
        <table class="demo-table">
            <tr>
                <td class="label">Test Request Id</td>
                <td class="colon">:</td>
                <td class="value font-weight-bold">{{ $invoice->labOrder ? $invoice->labOrder->order_number : '-' }}</td>
                
                <td class="label">Test Registered On</td>
                <td class="colon">:</td>
                <td class="value font-weight-bold">{{ $invoice->labOrder ? ($invoice->labOrder->registered_at ?? $invoice->labOrder->created_at)->format('d-m-Y h:i:sA') : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Patient Name</td>
                <td class="colon">:</td>
                <td class="value font-weight-bold">{{ $invoice->patient->name }}</td>
                
                <td class="label">Collected At</td>
                <td class="colon">:</td>
                <td class="value">{{ $invoice->labOrder && $invoice->labOrder->collectionCentre ? $invoice->labOrder->collectionCentre->name : 'N/A' }}</td>
            </tr>
            <tr>
                <td class="label">Age</td>
                <td class="colon">:</td>
                <td class="value">{{ $invoice->patient->getAgeDisplayOn($invoice->created_at) }}</td>
                
                <td class="label">Sample Collected on</td>
                <td class="colon">:</td>
                <td class="value">{{ $invoice->labOrder ? ($invoice->labOrder->sample_collected_at ?? ($invoice->labOrder->registered_at ?? $invoice->labOrder->created_at))->format('d-m-Y h:i:sA') : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Gender</td>
                <td class="colon">:</td>
                <td class="value">{{ ucfirst($invoice->patient->gender) }}</td>
                
                <td class="label">Sample Type</td>
                <td class="colon">:</td>
                <td class="value">{{ $sampleTypeString }}</td>
            </tr>
            <tr>
                <td class="label">Referred By</td>
                <td class="colon">:</td>
                <td class="value">{{ $invoice->labOrder && $invoice->labOrder->referralPartner ? $invoice->labOrder->referralPartner->name : 'Self / Direct' }}</td>
                
                <td class="label">Patient ID</td>
                <td class="colon">:</td>
                <td class="value">{{ $invoice->patient->patient_id }}</td>
            </tr>
        </table>

        <div class="registered-tests-section">
            <div class="tests-list">
                {{ $testNamesString }}
            </div>
        </div>

        <!-- Technician sign off log -->
        <table class="technician-table">
            <tr>
                <td style="width: 50%;"><strong>Technician:</strong> [ ___________________________ ]</td>
                <td style="width: 50%; text-align: right;"><strong>Signature:</strong> [ ___________________________ ]</td>
            </tr>
            <tr>
                <td colspan="2" style="padding-top: 10px;"><strong>Remarks:</strong> [ ____________________________________________________________________________________ ]</td>
            </tr>
        </table>
    </div>
</body>
</html>
