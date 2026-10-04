<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Invoice</title>
    <style>
        @page {
            size: 210mm 148.5mm;
            margin: 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #000;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .invoice-container {
            width: 186mm;
            height: 126mm;
            padding: 8mm 12mm;
            position: relative;
            overflow: hidden;
        }
        .page-break {
            page-break-after: always;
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
            margin-bottom: 6px;
        }
        .registered-tests-section .tests-list {
            font-size: 9px;
            line-height: 1.3;
            color: #000;
        }
        .financials-container {
            width: 100%;
            margin-top: 4px;
        }
        .receipts-section {
            margin-top: 6px;
            width: 100%;
        }
        .payments-title {
            font-weight: bold;
            font-size: 8.5px;
            text-transform: uppercase;
            margin-bottom: 3px;
            color: #000;
        }
        .receipts-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5px;
        }
        .receipts-table th {
            background-color: #f8f9fa;
            padding: 2.5px 4px;
            text-align: left;
            border: 0.5px solid #000;
            font-weight: bold;
        }
        .receipts-table td {
            padding: 2.5px 4px;
            border: 0.5px solid #000;
        }
        .calculation-table {
            float: right;
            width: 42%;
            border-collapse: collapse;
            font-size: 8.5px;
        }
        .calculation-table td {
            padding: 1.5px 3px;
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .grand-total-row {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            font-size: 9px;
        }
        .due-row {
            font-weight: bold;
            color: #000;
            background-color: #f8f9fa;
            border: 0.5px solid #000;
        }
        .clear-both {
            clear: both;
        }
        .invoice-footer {
            position: absolute;
            bottom: 6mm;
            left: 12mm;
            right: 12mm;
            border-top: 1px solid #000;
            padding-top: 3px;
            text-align: center;
            font-size: 7.5px;
            color: #333;
            line-height: 1.25;
        }
    </style>
</head>
<body>
    @php
        $invoiceCollection = isset($invoices) ? $invoices : collect([$invoice]);
        $currencySymbol = \App\Models\Setting::get('currency_symbol', '₹');
    @endphp

    @foreach ($invoiceCollection as $inv)
        @php
            $sampleTypes = [];
            if ($inv->labOrder) {
                foreach ($inv->labOrder->orderTests as $ot) {
                    if ($ot->test->sample_type) {
                        $sampleTypes[] = $ot->test->sample_type;
                    }
                }
            }
            $sampleTypes = array_unique($sampleTypes);
            if (empty($sampleTypes)) {
                $sampleTypes[] = 'Blood';
            }
            $sampleTypeString = implode(', ', $sampleTypes);

            $testNames = [];
            foreach ($inv->items as $item) {
                $testNames[] = $item->description;
            }
            $testNamesString = implode(', ', $testNames);
        @endphp

        @php
            $reportLogo = \App\Models\Setting::get('invoice_logo') ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
        @endphp
        <div class="invoice-container">
            <table class="header-table">
                <tr>
                    @if($reportLogo && file_exists(public_path('storage/' . $reportLogo)))
                        <td style="width: 65px; vertical-align: middle; padding-right: 8px;">
                            <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 50px; max-width: 65px; object-fit: contain;">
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

            <div class="invoice-title">Patient Billing Invoice — {{ $inv->invoice_number }}</div>

            <!-- Patient details -->
            <table class="demo-table">
                <tr>
                    <td class="label">Test Request Id</td>
                    <td class="colon">:</td>
                    <td class="value bold">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                    
                    <td class="label">Test Registered On</td>
                    <td class="colon">:</td>
                    <td class="value bold">{{ $inv->labOrder ? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at)->format('d-m-Y h:i:sA') : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Patient Name</td>
                    <td class="colon">:</td>
                    <td class="value bold">{{ $inv->patient->name }}</td>
                    
                    <td class="label">Collected At</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $inv->labOrder && $inv->labOrder->collectionCentre ? $inv->labOrder->collectionCentre->name : 'N/A' }}</td>
                </tr>
                <tr>
                    <td class="label">Age</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $inv->patient->getAgeDisplayOn($inv->created_at) }}</td>
                    
                    <td class="label">Sample Collected on</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $inv->labOrder ? ($inv->labOrder->sample_collected_at ?? ($inv->labOrder->registered_at ?? $inv->labOrder->created_at))->format('d-m-Y h:i:sA') : '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Gender</td>
                    <td class="colon">:</td>
                    <td class="value">{{ ucfirst($inv->patient->gender) }}</td>
                    
                    <td class="label">Sample Type</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $sampleTypeString }}</td>
                </tr>
                <tr>
                    <td class="label">Referred By</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $inv->labOrder && $inv->labOrder->referralPartner ? $inv->labOrder->referralPartner->name : 'Self / Direct' }}</td>
                    
                    <td class="label">Patient ID</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $inv->patient->patient_id }}</td>
                </tr>
            </table>

            <div class="registered-tests-section">
                <div class="tests-list">
                    {{ $testNamesString }}
                </div>
            </div>

            <!-- Financial section -->
            <div class="financials-container">
                <table class="calculation-table">
                    <tr>
                        <td>Subtotal:</td>
                        <td class="bold">{{ $currencySymbol }}{{ number_format($inv->subtotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Discount:</td>
                        <td class="bold">- {{ $currencySymbol }}{{ number_format($inv->discount_amount, 2) }}</td>
                    </tr>
                    <tr class="grand-total-row">
                        <td>Grand Total:</td>
                        <td class="bold">{{ $currencySymbol }}{{ number_format($inv->total, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Total Paid:</td>
                        <td class="bold">{{ $currencySymbol }}{{ number_format($inv->amount_paid, 2) }}</td>
                    </tr>
                    <tr class="due-row">
                        <td>Balance Due:</td>
                        <td class="bold">{{ $currencySymbol }}{{ number_format($inv->amount_due, 2) }}</td>
                    </tr>
                </table>
                <div class="clear-both"></div>
            </div>

            <!-- Payment log above footer -->
            @if($inv->payments->isNotEmpty())
                <div class="receipts-section">
                    <div class="payments-title">Payment Transaction History</div>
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
                            @foreach($inv->payments as $pay)
                                <tr>
                                    <td>{{ $pay->payment_date->format('d-M-Y') }}</td>
                                    <td class="bold">{{ $currencySymbol }}{{ number_format($pay->amount, 2) }}</td>
                                    <td>{{ strtoupper($pay->payment_method) }}</td>
                                    <td>{{ $pay->reference_number ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="invoice-footer">
                Thank you for your business. For any invoice queries, contact the Billing Desk.<br>
                <strong>Computer Generated Invoice — No Signature Required</strong>
            </div>
        </div>

        @if (!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>
