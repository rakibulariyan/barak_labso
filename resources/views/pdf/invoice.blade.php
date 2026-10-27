<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ (isset($invoice) && $invoice->amount_paid <= 0) ? 'Billing Statement' : 'Money Receipt' }}</title>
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
            min-height: 297mm;
            position: relative;
            page-break-after: always;
        }
        .a4-sheet:last-child {
            page-break-after: avoid;
        }
        .half-invoice {
            min-height: 137mm;
            padding: 4mm 8mm 2mm 8mm;
            position: relative;
        }
        .cut-line {
            height: 3mm;
            margin: 1mm 8mm;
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
        /* Single-Column & Two-Column Test Tables */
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
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .two-col-test-wrapper {
            width: 100%;
            max-width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 2px;
        }
        .two-col-cell {
            width: 49.3%;
            vertical-align: top;
            padding: 0;
        }
        .two-col-gap {
            width: 1.4%;
            padding: 0;
        }
        /* Bottom Financial Sections */
        .bottom-section {
            margin-top: 2px;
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
            margin-top: 2.5px;
            border-top: 0.5px solid #cccccc;
            padding-top: 1.5px;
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

        // Header style mode: standard, none (without header), letterhead
        $headerMode = request('header_mode') ?? request('header_style') ?? request('header') ?? \App\Models\Setting::get('invoice_header_style', 'standard');
    @endphp

    @foreach($pages as $pIdx => $pair)
        <div class="a4-sheet">
            <!-- Top Half Invoice (A5 Landscape: 210mm x 148.5mm) -->
            @php
                $inv = $pair->first();
                $sampleTypes = [];
                if ($inv->labOrder) {
                    foreach ($inv->labOrder->orderTests as $ot) {
                        if ($ot->test && $ot->test->sample_type) {
                            $sampleTypes[] = $ot->test->sample_type;
                        }
                    }
                }
                $sampleTypes = array_unique($sampleTypes);
                if (empty($sampleTypes)) {
                    $sampleTypes[] = 'Blood';
                }
                $sampleTypeString = implode(', ', $sampleTypes);

                $isUnpaid = ($inv->amount_paid <= 0);
                $isFullySettled = ($inv->amount_due <= 0 && ($inv->amount_paid > 0 || $inv->total == 0));
                $paymentStatus = $isFullySettled ? 'paid' : strtolower($inv->payment_status ?: ($isUnpaid ? 'pending' : 'partial'));
                $statusClass = $paymentStatus === 'paid' ? 'status-paid' : ($paymentStatus === 'partial' ? 'status-partial' : 'status-due');
                $statusText = $paymentStatus === 'paid' ? 'PAID' : ($paymentStatus === 'partial' ? 'PARTIALLY PAID' : 'PENDING');

                $docTitle = $isUnpaid ? 'BILLING STATEMENT' : 'MONEY RECEIPT';
                $docNumberLabel = $isUnpaid ? 'Statement No.' : 'Receipt No.';
                $docDateLabel = $isUnpaid ? 'Statement Date' : 'Receipt Date';
                $footerNotice = $isUnpaid
                    ? 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Statement — No Signature Required</strong>'
                    : 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Money Receipt — No Signature Required</strong>';

                // Normalize test items list
                $testItems = collect();
                if ($inv->items && $inv->items->isNotEmpty()) {
                    foreach ($inv->items as $idx => $item) {
                        $testItems->push([
                            'number' => $idx + 1,
                            'name' => $item->description,
                            'amount' => $item->amount,
                        ]);
                    }
                } elseif ($inv->labOrder && $inv->labOrder->orderTests->isNotEmpty()) {
                    foreach ($inv->labOrder->orderTests as $idx => $ot) {
                        $testItems->push([
                            'number' => $idx + 1,
                            'name' => $ot->test->test_name ?? 'Test',
                            'amount' => $ot->price ?? 0,
                        ]);
                    }
                } else {
                    $testItems->push([
                        'number' => 1,
                        'name' => 'General Laboratory Testing Services',
                        'amount' => $inv->total,
                    ]);
                }

                $totalTests = $testItems->count();
                $estimatedLineCount = 0;
                foreach ($testItems as $ti) {
                    $estimatedLineCount += ceil(mb_strlen($ti['name']) / 40);
                }

                $requestedLayout = request('layout') ?? request('mode');
                if ($requestedLayout === 'two_column' || $requestedLayout === 'two-column' || $requestedLayout === '2') {
                    $useTwoColumn = true;
                } elseif ($requestedLayout === 'single' || $requestedLayout === 'single_column' || $requestedLayout === '1') {
                    $useTwoColumn = false;
                } else {
                    // Automatic layout switching: switch to two columns when test count > 6 or estimated vertical load exceeds available space
                    $useTwoColumn = ($totalTests > 6) || ($estimatedLineCount > 7 && $totalTests >= 4);
                }

                if ($useTwoColumn) {
                    $splitIndex = (int) ceil($totalTests / 2);
                    $leftItems = $testItems->slice(0, $splitIndex);
                    $rightItems = $testItems->slice($splitIndex);
                }
            @endphp

            <div class="half-invoice top-half">
                @if($headerMode === 'letterhead')
                    <!-- Pre-printed Letterhead Clearance Zone -->
                    <div style="height: 22mm;"></div>
                @elseif($headerMode !== 'none' && $headerMode !== 'without_header' && $headerMode !== 'no_header')
                    <!-- Standard Complete Software Header -->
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
                @endif

                <table class="invoice-title-bar">
                    <tr>
                        <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                            {{ $docTitle }} &mdash; {{ $docNumberLabel }} {{ $inv->invoice_number }}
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
                        
                        <td class="label">{{ $docDateLabel }}</td>
                        <td class="colon">:</td>
                        <td class="value">{{ ($inv->created_at ? ($inv->created_at instanceof \Carbon\Carbon ? $inv->created_at : \Carbon\Carbon::parse($inv->created_at)) : now())->format('d-m-Y h:i A') }}</td>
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
                        <td class="value">{{ $inv->labOrder && $inv->labOrder->referralPartner ? $inv->labOrder->referralPartner->name : 'Self' }}</td>
                        
                        <td class="label">Sample Type</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $sampleTypeString }}</td>
                    </tr>
                </table>

                <!-- Itemized Investigations / Tests List (Single-Column or Automatic Two-Column Layout) -->
                @if($useTwoColumn)
                    <!-- Automatic Two-Column Test Layout -->
                    <table class="two-col-test-wrapper">
                        <tr>
                            <!-- Left Column -->
                            <td class="two-col-cell">
                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 8%; text-align: center;">#</th>
                                            <th style="width: 66%;">Investigation / Test Description</th>
                                            <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($leftItems as $item)
                                            <tr>
                                                <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                                <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                                <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                            <!-- Gap between columns -->
                            <td class="two-col-gap"></td>
                            <!-- Right Column -->
                            <td class="two-col-cell">
                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 8%; text-align: center;">#</th>
                                            <th style="width: 66%;">Investigation / Test Description</th>
                                            <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rightItems as $item)
                                            <tr>
                                                <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                                <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                                <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </table>
                @else
                    <!-- Single-Column Test Layout (For few tests) -->
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">#</th>
                                <th style="width: 70%;">Investigation / Test Description</th>
                                <th style="width: 25%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($testItems as $item)
                                <tr>
                                    <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                    <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                    <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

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
                            @php
                                $displaySubtotal = (float) $inv->subtotal;
                                $displayDiscount = max(0, min((float)$inv->discount_amount, $displaySubtotal));
                                $displayTax = isset($inv->tax_amount) && $inv->tax_amount > 0 ? (float)$inv->tax_amount : 0;
                                $displayTotal = max(0, (float)$inv->total);
                                $displayPaid = (float) $inv->amount_paid;
                                $displayDue = max(0, (float)$inv->amount_due);
                            @endphp
                            <table class="calculation-table">
                                <tr>
                                    <td style="width: 55%; color: #444;">Subtotal:</td>
                                    <td style="width: 45%; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displaySubtotal, 2) }}</td>
                                </tr>
                                @if($displayDiscount > 0)
                                    <tr>
                                        <td style="color: #444;">Discount:</td>
                                        <td style="font-weight: bold; color: #c62828;">- {{ $currencySymbol }}{{ number_format($displayDiscount, 2) }}</td>
                                    </tr>
                                @endif
                                @if($displayTax > 0)
                                    <tr>
                                        <td style="color: #444;">Tax:</td>
                                        <td style="font-weight: bold;">+ {{ $currencySymbol }}{{ number_format($displayTax, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="grand-total-row">
                                    <td>Grand Total:</td>
                                    <td>{{ $currencySymbol }}{{ number_format($displayTotal, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #444;">Amount Received:</td>
                                    <td style="font-weight: bold; color: #2e7d32;">{{ $currencySymbol }}{{ number_format($displayPaid, 2) }}</td>
                                </tr>
                                <tr class="due-row">
                                    <td>Outstanding Balance:</td>
                                    <td style="color: {{ $displayDue > 0 ? '#b71c1c' : '#000' }}; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displayDue, 2) }}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>

                <div class="invoice-footer-note">
                    {!! $footerNotice !!}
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
                                if ($ot->test && $ot->test->sample_type) {
                                    $sampleTypes[] = $ot->test->sample_type;
                                }
                            }
                        }
                        $sampleTypes = array_unique($sampleTypes);
                        if (empty($sampleTypes)) {
                            $sampleTypes[] = 'Blood';
                        }
                        $sampleTypeString = implode(', ', $sampleTypes);

                        $isUnpaid = ($inv->amount_paid <= 0);
                        $isFullySettled = ($inv->amount_due <= 0 && ($inv->amount_paid > 0 || $inv->total == 0));
                        $paymentStatus = $isFullySettled ? 'paid' : strtolower($inv->payment_status ?: ($isUnpaid ? 'pending' : 'partial'));
                        $statusClass = $paymentStatus === 'paid' ? 'status-paid' : ($paymentStatus === 'partial' ? 'status-partial' : 'status-due');
                        $statusText = $paymentStatus === 'paid' ? 'PAID' : ($paymentStatus === 'partial' ? 'PARTIALLY PAID' : 'PENDING');

                        $docTitle = $isUnpaid ? 'BILLING STATEMENT' : 'MONEY RECEIPT';
                        $docNumberLabel = $isUnpaid ? 'Statement No.' : 'Receipt No.';
                        $docDateLabel = $isUnpaid ? 'Statement Date' : 'Receipt Date';
                        $footerNotice = $isUnpaid
                            ? 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Statement — No Signature Required</strong>'
                            : 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Money Receipt — No Signature Required</strong>';

                        // Normalize test items list for second invoice
                        $testItems = collect();
                        if ($inv->items && $inv->items->isNotEmpty()) {
                            foreach ($inv->items as $idx => $item) {
                                $testItems->push([
                                    'number' => $idx + 1,
                                    'name' => $item->description,
                                    'amount' => $item->amount,
                                ]);
                            }
                        } elseif ($inv->labOrder && $inv->labOrder->orderTests->isNotEmpty()) {
                            foreach ($inv->labOrder->orderTests as $idx => $ot) {
                                $testItems->push([
                                    'number' => $idx + 1,
                                    'name' => $ot->test->test_name ?? 'Test',
                                    'amount' => $ot->price ?? 0,
                                ]);
                            }
                        } else {
                            $testItems->push([
                                'number' => 1,
                                'name' => 'General Laboratory Testing Services',
                                'amount' => $inv->total,
                            ]);
                        }

                        $totalTests = $testItems->count();
                        $estimatedLineCount = 0;
                        foreach ($testItems as $ti) {
                            $estimatedLineCount += ceil(mb_strlen($ti['name']) / 40);
                        }

                        $requestedLayout = request('layout') ?? request('mode');
                        if ($requestedLayout === 'two_column' || $requestedLayout === 'two-column' || $requestedLayout === '2') {
                            $useTwoColumn = true;
                        } elseif ($requestedLayout === 'single' || $requestedLayout === 'single_column' || $requestedLayout === '1') {
                            $useTwoColumn = false;
                        } else {
                            $useTwoColumn = ($totalTests > 6) || ($estimatedLineCount > 7 && $totalTests >= 4);
                        }

                        if ($useTwoColumn) {
                            $splitIndex = (int) ceil($totalTests / 2);
                            $leftItems = $testItems->slice(0, $splitIndex);
                            $rightItems = $testItems->slice($splitIndex);
                        }
                    @endphp

                    @if($headerMode === 'letterhead')
                        <!-- Pre-printed Letterhead Clearance Zone -->
                        <div style="height: 22mm;"></div>
                    @elseif($headerMode !== 'none' && $headerMode !== 'without_header' && $headerMode !== 'no_header')
                        <!-- Standard Complete Software Header -->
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
                    @endif

                    <table class="invoice-title-bar">
                        <tr>
                            <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                                {{ $docTitle }} &mdash; {{ $docNumberLabel }} {{ $inv->invoice_number }}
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
                            
                            <td class="label">{{ $docDateLabel }}</td>
                            <td class="colon">:</td>
                            <td class="value">{{ ($inv->created_at ? ($inv->created_at instanceof \Carbon\Carbon ? $inv->created_at : \Carbon\Carbon::parse($inv->created_at)) : now())->format('d-m-Y h:i A') }}</td>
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
                            <td class="value">{{ $inv->labOrder && $inv->labOrder->referralPartner ? $inv->labOrder->referralPartner->name : 'Self' }}</td>
                            
                            <td class="label">Sample Type</td>
                            <td class="colon">:</td>
                            <td class="value">{{ $sampleTypeString }}</td>
                        </tr>
                    </table>

                    <!-- Itemized Investigations / Tests List (Single-Column or Automatic Two-Column Layout) -->
                    @if($useTwoColumn)
                        <!-- Automatic Two-Column Test Layout -->
                        <table class="two-col-test-wrapper">
                            <tr>
                                <!-- Left Column -->
                                <td class="two-col-cell">
                                    <table class="items-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 8%; text-align: center;">#</th>
                                                <th style="width: 66%;">Investigation / Test Description</th>
                                                <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($leftItems as $item)
                                                <tr>
                                                    <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                                    <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                                    <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                                <!-- Gap between columns -->
                                <td class="two-col-gap"></td>
                                <!-- Right Column -->
                                <td class="two-col-cell">
                                    <table class="items-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 8%; text-align: center;">#</th>
                                                <th style="width: 66%;">Investigation / Test Description</th>
                                                <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($rightItems as $item)
                                                <tr>
                                                    <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                                    <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                                    <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    @else
                        <!-- Single-Column Test Layout -->
                        <table class="items-table">
                            <thead>
                                <tr>
                                    <th style="width: 5%; text-align: center;">#</th>
                                    <th style="width: 70%;">Investigation / Test Description</th>
                                    <th style="width: 25%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($testItems as $item)
                                    <tr>
                                        <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                        <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                        <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif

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
                                @php
                                    $displaySubtotal = (float) $inv->subtotal;
                                    $displayDiscount = max(0, min((float)$inv->discount_amount, $displaySubtotal));
                                    $displayTax = isset($inv->tax_amount) && $inv->tax_amount > 0 ? (float)$inv->tax_amount : 0;
                                    $displayTotal = max(0, (float)$inv->total);
                                    $displayPaid = (float) $inv->amount_paid;
                                    $displayDue = max(0, (float)$inv->amount_due);
                                @endphp
                                <table class="calculation-table">
                                    <tr>
                                        <td style="width: 55%; color: #444;">Subtotal:</td>
                                        <td style="width: 45%; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displaySubtotal, 2) }}</td>
                                    </tr>
                                    @if($displayDiscount > 0)
                                        <tr>
                                            <td style="color: #444;">Discount:</td>
                                            <td style="font-weight: bold; color: #c62828;">- {{ $currencySymbol }}{{ number_format($displayDiscount, 2) }}</td>
                                        </tr>
                                    @endif
                                    @if($displayTax > 0)
                                        <tr>
                                            <td style="color: #444;">Tax:</td>
                                            <td style="font-weight: bold;">+ {{ $currencySymbol }}{{ number_format($displayTax, 2) }}</td>
                                        </tr>
                                    @endif
                                    <tr class="grand-total-row">
                                        <td>Grand Total:</td>
                                        <td>{{ $currencySymbol }}{{ number_format($displayTotal, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <td style="color: #444;">Amount Received:</td>
                                        <td style="font-weight: bold; color: #2e7d32;">{{ $currencySymbol }}{{ number_format($displayPaid, 2) }}</td>
                                    </tr>
                                    <tr class="due-row">
                                        <td>Outstanding Balance:</td>
                                        <td style="color: {{ $displayDue > 0 ? '#b71c1c' : '#000' }}; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displayDue, 2) }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <div class="invoice-footer-note">
                        {!! $footerNotice !!}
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
