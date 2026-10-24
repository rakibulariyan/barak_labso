<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Patient Invoice</title>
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
        .half-invoice {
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
        .status-badge {
            display: inline-block;
            font-size: 6.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 1px 5px;
            border-radius: 2px;
            white-space: nowrap;
        }
        .status-paid {
            background-color: #e8f5e9;
            color: #1b5e20;
            border: 0.8px solid #81c784;
        }
        .status-partial {
            background-color: #fff8e1;
            color: #e65100;
            border: 0.8px solid #ffb74d;
        }
        .status-due {
            background-color: #ffebee;
            color: #b71c1c;
            border: 0.8px solid #e57373;
        }
        .demo-table {
            margin-bottom: 2px;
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
        .items-table {
            font-size: 7.2pt;
            margin-bottom: 2px;
        }
        .items-table th {
            background-color: #f2f2f2;
            border-top: 0.8px solid #888888;
            border-bottom: 0.8px solid #888888;
            padding: 1.5px 3px;
            text-align: left;
            font-weight: bold;
            font-size: 7.2pt;
        }
        .items-table td {
            border-bottom: 0.5px solid #e0e0e0;
            padding: 1.5px 3px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .bottom-section {
            margin-top: 1.5px;
        }
        .payments-table {
            font-size: 6.8pt;
        }
        .payments-table th {
            background-color: #f7f7f7;
            padding: 1px 2px;
            text-align: left;
            border: 0.5px solid #cccccc;
            font-weight: bold;
            font-size: 6.5pt;
        }
        .payments-table td {
            padding: 1px 2px;
            border: 0.5px solid #dddddd;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .calculation-table {
            font-size: 7.2pt;
        }
        .calculation-table td {
            padding: 0.8px 2px;
            text-align: right;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .calculation-table tr.grand-total-row td {
            border-top: 0.8px solid #000000;
            border-bottom: 0.8px solid #000000;
            font-weight: bold;
            font-size: 7.6pt;
        }
        .calculation-table tr.due-row td {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .invoice-footer-note {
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
        $currencySymbol = \App\Models\Setting::get('currency_symbol', '₹');
        $reportLogo = \App\Models\Setting::get('invoice_logo') ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
        $hasLogo = $reportLogo && file_exists(public_path('storage/' . $reportLogo));
    @endphp

    @foreach($pages as $pIdx => $pair)
        <div class="a4-sheet">
            <!-- Top Half Invoice (A5 Landscape: 210mm x 148.5mm) -->
            @php $inv = $pair->first(); @endphp
            <div class="half-invoice top-half">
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

                    $paymentStatus = strtolower($inv->payment_status ?: 'pending');
                    $statusClass = $paymentStatus === 'paid' ? 'status-paid' : ($paymentStatus === 'partial' ? 'status-partial' : 'status-due');
                    $statusText = $paymentStatus === 'paid' ? 'PAID' : ($paymentStatus === 'partial' ? 'PARTIALLY PAID' : 'UNPAID / DUE');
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
                            Patient Billing Invoice &amp; Receipt — {{ $inv->invoice_number }}
                        </td>
                        <td style="width: 25%; text-align: right; vertical-align: middle;">
                            <span class="status-badge {{ $statusClass }}">{{ $statusText }}</span>
                        </td>
                    </tr>
                </table>

                <!-- Patient & Order Details -->
                <table class="demo-table">
                    <tr>
                        <td class="label">Test Request Id</td>
                        <td class="colon">:</td>
                        <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                        
                        <td class="label">Invoice Date</td>
                        <td class="colon">:</td>
                        <td class="value">{{ ($inv->created_at)->format('d-m-Y h:i A') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Patient Name</td>
                        <td class="colon">:</td>
                        <td class="value" style="font-weight: bold;">{{ $inv->patient->name }}</td>
                        
                        <td class="label">Patient ID</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $inv->patient->patient_id }}</td>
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
                        <td class="value">{{ $sampleTypeString }}</td>
                    </tr>
                </table>

                <!-- Itemized Investigations / Tests List -->
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 5%; text-align: center;">#</th>
                            <th style="width: 70%;">Investigation / Test Description</th>
                            <th style="width: 25%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($inv->items && $inv->items->isNotEmpty())
                            @foreach($inv->items as $i => $item)
                                <tr>
                                    <td style="text-align: center; color: #555;">{{ $i + 1 }}</td>
                                    <td style="font-weight: bold;">{{ $item->description }}</td>
                                    <td style="text-align: right; font-weight: bold;">{{ number_format($item->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        @elseif($inv->labOrder && $inv->labOrder->orderTests->isNotEmpty())
                            @foreach($inv->labOrder->orderTests as $i => $ot)
                                <tr>
                                    <td style="text-align: center; color: #555;">{{ $i + 1 }}</td>
                                    <td style="font-weight: bold;">{{ $ot->test->test_name }}</td>
                                    <td style="text-align: right; font-weight: bold;">{{ number_format($ot->price ?? 0, 2) }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3" style="text-align: center; color: #777;">General Laboratory Testing Services</td>
                            </tr>
                        @endif
                    </tbody>
                </table>

                <!-- Financial Breakdown & Payment Transactions -->
                <table class="bottom-section">
                    <tr>
                        <!-- Left Column: Payment Transaction History -->
                        <td style="width: 50%; vertical-align: top; padding-right: 4px;">
                            @if($inv->payments && $inv->payments->isNotEmpty())
                                <div style="font-size: 6.8pt; font-weight: bold; text-transform: uppercase; margin-bottom: 1.5px; color: #333;">
                                    Payment Transactions
                                </div>
                                <table class="payments-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 27%;">Date</th>
                                            <th style="width: 22%;">Mode</th>
                                            <th style="width: 25%;">Ref / Txn</th>
                                            <th style="width: 26%; text-align: right;">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($inv->payments as $pay)
                                            <tr>
                                                <td>{{ $pay->payment_date ? $pay->payment_date->format('d-M-Y') : '-' }}</td>
                                                <td style="font-weight: bold;">{{ strtoupper($pay->payment_method ?: 'CASH') }}</td>
                                                <td>{{ $pay->reference_number ?: '-' }}</td>
                                                <td style="text-align: right; font-weight: bold;">{{ $currencySymbol }}{{ number_format($pay->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div style="font-size: 6.8pt; color: #777; border: 0.5px dashed #ccc; padding: 3px; border-radius: 2px;">
                                    <strong>Payment Info:</strong> No recorded payments. Complete settlement at billing desk.
                                </div>
                            @endif
                        </td>

                        <!-- Right Column: Calculation Totals -->
                        <td style="width: 50%; vertical-align: top; padding-left: 4px;">
                            <table class="calculation-table">
                                <tr>
                                    <td style="width: 55%; color: #444;">Subtotal:</td>
                                    <td style="width: 45%; font-weight: bold;">{{ $currencySymbol }}{{ number_format($inv->subtotal, 2) }}</td>
                                </tr>
                                @if($inv->discount_amount > 0)
                                    <tr>
                                        <td style="color: #444;">Discount:</td>
                                        <td style="font-weight: bold; color: #c62828;">- {{ $currencySymbol }}{{ number_format($inv->discount_amount, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="grand-total-row">
                                    <td>Grand Total:</td>
                                    <td>{{ $currencySymbol }}{{ number_format($inv->total, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #444;">Amount Paid:</td>
                                    <td style="font-weight: bold; color: #2e7d32;">{{ $currencySymbol }}{{ number_format($inv->amount_paid, 2) }}</td>
                                </tr>
                                <tr class="due-row">
                                    <td>Balance Due:</td>
                                    <td style="color: {{ $inv->amount_due > 0 ? '#b71c1c' : '#000' }}; font-weight: bold;">{{ $currencySymbol }}{{ number_format($inv->amount_due, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <div class="invoice-footer-note">
                    Thank you for your business. &bull; <strong>Computer Generated Invoice — No Signature Required</strong>
                </div>
            </div>

            <!-- Dotted Cut Line in the Middle (Separates A4 into Two A5 Halves) -->
            <div class="cut-line">
                <span>✂ - - - - - - - - - - - - - - - - - CUT ALONG DOTTED LINE - - - - - - - - - - - - - - - - - ✂</span>
            </div>

            <!-- Bottom Half Invoice (A5 Landscape: 210mm x 148.5mm) -->
            <div class="half-invoice bottom-half">
                @if($pair->count() > 1)
                    @php
                        $inv = $pair->last();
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

                        $paymentStatus = strtolower($inv->payment_status ?: 'pending');
                        $statusClass = $paymentStatus === 'paid' ? 'status-paid' : ($paymentStatus === 'partial' ? 'status-partial' : 'status-due');
                        $statusText = $paymentStatus === 'paid' ? 'PAID' : ($paymentStatus === 'partial' ? 'PARTIALLY PAID' : 'UNPAID / DUE');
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
                                Patient Billing Invoice &amp; Receipt — {{ $inv->invoice_number }}
                            </td>
                            <td style="width: 25%; text-align: right; vertical-align: middle;">
                                <span class="status-badge {{ $statusClass }}">{{ $statusText }}</span>
                            </td>
                        </tr>
                    </table>

                    <!-- Patient & Order Details -->
                    <table class="demo-table">
                        <tr>
                            <td class="label">Test Request Id</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                            
                            <td class="label">Invoice Date</td>
                            <td class="colon">:</td>
                            <td class="value">{{ ($inv->created_at)->format('d-m-Y h:i A') }}</td>
                        </tr>
                        <tr>
                            <td class="label">Patient Name</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->patient->name }}</td>
                            
                            <td class="label">Patient ID</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $inv->patient->patient_id }}</td>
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
                            <td class="value">{{ $sampleTypeString }}</td>
                        </tr>
                    </table>

                    <!-- Itemized Investigations / Tests List -->
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">#</th>
                                <th style="width: 70%;">Investigation / Test Description</th>
                                <th style="width: 25%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($inv->items && $inv->items->isNotEmpty())
                                @foreach($inv->items as $i => $item)
                                    <tr>
                                        <td style="text-align: center; color: #555;">{{ $i + 1 }}</td>
                                        <td style="font-weight: bold;">{{ $item->description }}</td>
                                        <td style="text-align: right; font-weight: bold;">{{ number_format($item->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            @elseif($inv->labOrder && $inv->labOrder->orderTests->isNotEmpty())
                                @foreach($inv->labOrder->orderTests as $i => $ot)
                                    <tr>
                                        <td style="text-align: center; color: #555;">{{ $i + 1 }}</td>
                                        <td style="font-weight: bold;">{{ $ot->test->test_name }}</td>
                                        <td style="text-align: right; font-weight: bold;">{{ number_format($ot->price ?? 0, 2) }}</td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3" style="text-align: center; color: #777;">General Laboratory Testing Services</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    <!-- Financial Breakdown & Payment Transactions -->
                    <table class="bottom-section">
                        <tr>
                            <!-- Left Column: Payment Transaction History -->
                            <td style="width: 50%; vertical-align: top; padding-right: 4px;">
                                @if($inv->payments && $inv->payments->isNotEmpty())
                                    <div style="font-size: 6.8pt; font-weight: bold; text-transform: uppercase; margin-bottom: 1.5px; color: #333;">
                                        Payment Transactions
                                    </div>
                                    <table class="payments-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 27%;">Date</th>
                                                <th style="width: 22%;">Mode</th>
                                                <th style="width: 25%;">Ref / Txn</th>
                                                <th style="width: 26%; text-align: right;">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($inv->payments as $pay)
                                                <tr>
                                                    <td>{{ $pay->payment_date ? $pay->payment_date->format('d-M-Y') : '-' }}</td>
                                                    <td style="font-weight: bold;">{{ strtoupper($pay->payment_method ?: 'CASH') }}</td>
                                                    <td>{{ $pay->reference_number ?: '-' }}</td>
                                                    <td style="text-align: right; font-weight: bold;">{{ $currencySymbol }}{{ number_format($pay->amount, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <div style="font-size: 6.8pt; color: #777; border: 0.5px dashed #ccc; padding: 3px; border-radius: 2px;">
                                        <strong>Payment Info:</strong> No recorded payments. Complete settlement at billing desk.
                                    </div>
                                @endif
                            </td>

                            <!-- Right Column: Calculation Totals -->
                            <td style="width: 50%; vertical-align: top; padding-left: 4px;">
                                <table class="calculation-table">
                                    <tr>
                                        <td style="width: 55%; color: #444;">Subtotal:</td>
                                        <td style="width: 45%; font-weight: bold;">{{ $currencySymbol }}{{ number_format($inv->subtotal, 2) }}</td>
                                    </tr>
                                    @if($inv->discount_amount > 0)
                                        <tr>
                                            <td style="color: #444;">Discount:</td>
                                            <td style="font-weight: bold; color: #c62828;">- {{ $currencySymbol }}{{ number_format($inv->discount_amount, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="grand-total-row">
                                        <td>Grand Total:</td>
                                        <td>{{ $currencySymbol }}{{ number_format($inv->total, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #444;">Amount Paid:</td>
                                        <td style="font-weight: bold; color: #2e7d32;">{{ $currencySymbol }}{{ number_format($inv->amount_paid, 2) }}</td>
                                    </tr>
                                    <tr class="due-row">
                                        <td>Balance Due:</td>
                                        <td style="color: {{ $inv->amount_due > 0 ? '#b71c1c' : '#000' }}; font-weight: bold;">{{ $currencySymbol }}{{ number_format($inv->amount_due, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <div class="invoice-footer-note">
                        Thank you for your business. &bull; <strong>Computer Generated Invoice — No Signature Required</strong>
                    </div>
                @else
                    <!-- Reserved Blank Half for Single Invoice Printing (Prevents scaling/distortion) -->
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
