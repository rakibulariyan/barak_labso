<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lab Copy Slip - {{ $invoice->labOrder->order_number }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #000;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .lab-name {
            font-size: 20px;
            font-weight: bold;
            color: #000;
            text-transform: uppercase;
        }
        .lab-details {
            font-size: 10px;
            color: #333;
            text-align: right;
        }
        .invoice-title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #000;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .demo-table td {
            padding: 3px 0;
            vertical-align: middle;
            font-size: 11px;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #000;
            width: 18%;
        }
        .demo-table td.colon {
            font-weight: bold;
            color: #000;
            width: 2%;
            text-align: center;
        }
        .demo-table td.value {
            color: #000;
            width: 30%;
        }
        .registered-tests-section {
            margin-top: 15px;
            margin-bottom: 25px;
        }
        .registered-tests-section .section-title {
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 6px;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
            color: #000;
            letter-spacing: 0.5px;
        }
        .registered-tests-section .tests-list {
            font-size: 11px;
            line-height: 1.5;
            color: #000;
        }
        .technician-table {
            width: 100%;
            margin-top: 30px;
            border-collapse: collapse;
            font-size: 11px;
        }
        .technician-table td {
            padding: 6px 0;
        }
        .footer {
            margin-top: 60px;
            border-top: 1px solid #000;
            padding-top: 10px;
            text-align: center;
            font-size: 10px;
            color: #333;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="lab-name">
                {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
            </td>
            <td class="lab-details">
                {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }}<br>
                Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
            </td>
        </tr>
    </table>

    <div class="invoice-title">Laboratory Collection Slip</div>

    @php
        $sampleTypes = [];
        if ($invoice->labOrder) {
            foreach ($invoice->labOrder->orderTests as $ot) {
                if ($ot->test->sample_type) {
                    $sampleTypes[] = $ot->test->sample_type;
                }
            }
        }
        $sampleTypes = array_unique($sampleTypes);
        if (empty($sampleTypes)) {
            $sampleTypes[] = 'Blood'; // default fallback
        }
        $sampleTypeString = implode(', ', $sampleTypes);
    @endphp

    <!-- Patient demographics & Order details -->
    <table class="demo-table">
        <tr>
            <td class="label">Test Request Id</td>
            <td class="colon">:</td>
            <td class="value font-weight-bold">{{ $invoice->labOrder ? $invoice->labOrder->order_number : '-' }}</td>
            
            <td class="label">Test Registered On</td>
            <td class="colon">:</td>
            <td class="value font-weight-bold">{{ $invoice->labOrder ? $invoice->labOrder->created_at->format('d-m-Y h:i:sA') : '-' }}</td>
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
            <td class="value">{{ $invoice->labOrder ? $invoice->labOrder->created_at->format('d-m-Y h:i:sA') : '-' }}</td>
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
        <div class="section-title">REGISTERED TESTS</div>
        <div class="tests-list">
            @php
                $testNames = [];
                foreach ($invoice->items as $item) {
                    $testNames[] = $item->description;
                }
                echo implode(', ', $testNames);
            @endphp
        </div>
    </div>

    <!-- Technician sign off log -->
    <table class="technician-table">
        <tr>
            <td style="width: 50%;"><strong>Technician:</strong> [ ___________________________ ]</td>
            <td style="width: 50%; text-align: right;"><strong>Signature:</strong> [ ___________________________ ]</td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 15px;"><strong>Remarks:</strong> [ ____________________________________________________________________________________ ]</td>
        </tr>
    </table>

    <div class="footer">
        Collection Room print slip copy. Keep safe for processing.<br>
        <strong>LIS Generated Copy — Pathology Lab Copy</strong>
    </div>
</body>
</html>
