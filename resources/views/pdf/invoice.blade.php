<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Invoice - {{ $invoice->invoice_number }}</title>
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
        .calculation-table {
            float: right;
            width: 45%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .calculation-table td {
            padding: 5px;
            text-align: right;
            color: #000;
        }
        .calculation-table tr.total {
            font-size: 13px;
            font-weight: bold;
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
        }
        .receipts-section {
            margin-top: 30px;
            border-top: 1px dashed #000;
            padding-top: 15px;
        }
        .receipts-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-top: 8px;
        }
        .receipts-table th {
            background-color: #f1f3f5;
            padding: 5px;
            text-align: left;
            border: 1px solid #000;
            color: #000;
        }
        .receipts-table td {
            padding: 5px;
            border: 1px solid #000;
            color: #000;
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

    <div class="invoice-title">Patient Billing Invoice</div>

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

    <!-- Calculations Box -->
    <table class="calculation-table">
        <tr>
            <td>Subtotal:</td>
            <td style="font-weight: bold;">{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($invoice->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td>Discount Amount:</td>
            <td style="font-weight: bold;">- {{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($invoice->discount_amount, 2) }}</td>
        </tr>
        <tr class="total">
            <td>Grand Total:</td>
            <td>{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($invoice->total, 2) }}</td>
        </tr>
        <tr>
            <td>Total Amount Paid:</td>
            <td style="font-weight: bold;">{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($invoice->amount_paid, 2) }}</td>
        </tr>
        <tr>
            <td>Balance Due:</td>
            <td style="font-weight: bold;">{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($invoice->amount_due, 2) }}</td>
        </tr>
    </table>

    <div style="clear: both;"></div>

    <!-- Receipts Log -->
    @if($invoice->payments->isNotEmpty())
        <div class="receipts-section">
            <h6 class="font-weight-bold" style="margin: 0; text-transform: uppercase; font-size: 11px; color: #000;">Payment Transaction History</h6>
            <table class="receipts-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Amount Received</th>
                        <th>Payment Mode</th>
                        <th>Reference Txn No.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->payments as $pay)
                        <tr>
                            <td>{{ $pay->payment_date->format('d-M-Y') }}</td>
                            <td class="font-weight-bold">{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($pay->amount, 2) }}</td>
                            <td>{{ strtoupper($pay->payment_method) }}</td>
                            <td>{{ $pay->reference_number ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        Thank you for your business. For any invoice queries, contact the Billing Desk.<br>
        <strong>Computer Generated Invoice — No Signature Required</strong>
    </div>
</body>
</html>
