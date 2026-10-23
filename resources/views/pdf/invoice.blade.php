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
        .half-invoice {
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
        .status-badge {
            display: inline-block;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 1px 6px;
            border-radius: 2px;
        }
        .status-paid {
            background-color: #e8f5e9;
            color: #1b5e20;
            border: 1px solid #81c784;
        }
        .status-partial {
            background-color: #fff8e1;
            color: #e65100;
            border: 1px solid #ffb74d;
        }
        .status-due {
            background-color: #ffebee;
            color: #b71c1c;
            border: 1px solid #e57373;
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
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
            margin-bottom: 3px;
        }
        .items-table th {
            background-color: #f2f2f2;
            border-top: 1px solid #888888;
            border-bottom: 1px solid #888888;
            padding: 2px 4px;
            text-align: left;
            font-weight: bold;
            font-size: 7.5pt;
        }
        .items-table td {
            border-bottom: 0.5px solid #e0e0e0;
            padding: 2px 4px;
            vertical-align: middle;
        }
        .bottom-section {
            width: 100%;
            margin-top: 2px;
        }
        .payments-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
        }
        .payments-table th {
            background-color: #f7f7f7;
            padding: 1.5px 3px;
            text-align: left;
            border: 0.5px solid #cccccc;
            font-weight: bold;
        }
        .payments-table td {
            padding: 1.5px 3px;
            border: 0.5px solid #dddddd;
        }
        .calculation-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        .calculation-table td {
            padding: 1px 2px;
            text-align: right;
        }
        .calculation-table tr.grand-total-row td {
            border-top: 1px solid #000000;
            border-bottom: 1px solid #000000;
            font-weight: bold;
            font-size: 8pt;
        }
        .calculation-table tr.due-row td {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        .invoice-footer-note {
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
        $currencySymbol = \App\Models\Setting::get('currency_symbol', '₹');
        $reportLogo = \App\Models\Setting::get('invoice_logo') ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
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
                            Patient Billing Invoice & Receipt — {{ $inv->invoice_number }}
                        </td>
                        <td style="text-align: right; vertical-align: middle;">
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
                            <th style="width: 6%; text-align: center;">#</th>
                            <th style="width: 70%;">Investigation / Test Description</th>
                            <th style="width: 24%; text-align: right;">Amount ({{ $currencySymbol }})</th>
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
                        <td style="width: 52%; vertical-align: top; padding-right: 8px;">
                            @if($inv->payments && $inv->payments->isNotEmpty())
                                <div style="font-size: 7pt; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; color: #333;">
                                    Payment Transactions
                                </div>
                                <table class="payments-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Mode</th>
                                            <th>Ref / Txn</th>
                                            <th style="text-align: right;">Amount</th>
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
                                <div style="font-size: 7pt; color: #777; border: 0.5px dashed #ccc; padding: 4px; border-radius: 2px;">
                                    <strong>Payment Info:</strong> No recorded payments. Complete settlement at billing desk.
                                </div>
                            @endif
                        </td>

                        <!-- Right Column: Calculation Totals -->
                        <td style="width: 48%; vertical-align: top;">
                            <table class="calculation-table">
                                <tr>
                                    <td style="color: #444;">Subtotal:</td>
                                    <td style="font-weight: bold; width: 45%;">{{ $currencySymbol }}{{ number_format($inv->subtotal, 2) }}</td>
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
                    Thank you for your business. For any invoice queries, contact the Billing Desk. &bull; <strong>Computer Generated Invoice — No Signature Required</strong>
                </div>
            </div>

            <!-- Dotted Cut Line in the Middle (Separates A4 into Two A5 Halves) -->
            <div class="cut-line">
                <span>✂ - - - - - - - - - - - - - - - - - - - - - - - - CUT ALONG DOTTED LINE - - - - - - - - - - - - - - - - - - - - - - - - ✂</span>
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
                                Patient Billing Invoice & Receipt — {{ $inv->invoice_number }}
                            </td>
                            <td style="text-align: right; vertical-align: middle;">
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
                                <th style="width: 6%; text-align: center;">#</th>
                                <th style="width: 70%;">Investigation / Test Description</th>
                                <th style="width: 24%; text-align: right;">Amount ({{ $currencySymbol }})</th>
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
                            <td style="width: 52%; vertical-align: top; padding-right: 8px;">
                                @if($inv->payments && $inv->payments->isNotEmpty())
                                    <div style="font-size: 7pt; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; color: #333;">
                                        Payment Transactions
                                    </div>
                                    <table class="payments-table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Mode</th>
                                                <th>Ref / Txn</th>
                                                <th style="text-align: right;">Amount</th>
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
                                    <div style="font-size: 7pt; color: #777; border: 0.5px dashed #ccc; padding: 4px; border-radius: 2px;">
                                        <strong>Payment Info:</strong> No recorded payments. Complete settlement at billing desk.
                                    </div>
                                @endif
                            </td>

                            <!-- Right Column: Calculation Totals -->
                            <td style="width: 48%; vertical-align: top;">
                                <table class="calculation-table">
                                    <tr>
                                        <td style="color: #444;">Subtotal:</td>
                                        <td style="font-weight: bold; width: 45%;">{{ $currencySymbol }}{{ number_format($inv->subtotal, 2) }}</td>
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
                        Thank you for your business. For any invoice queries, contact the Billing Desk. &bull; <strong>Computer Generated Invoice — No Signature Required</strong>
                    </div>
                @else
                    <div class="blank-placeholder">
                        [ Reserved Space for Second Invoice &bull; Cut or Feed Again ]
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
