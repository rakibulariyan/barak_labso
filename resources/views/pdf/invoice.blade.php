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
            min-height: 296mm;
            position: relative;
            page-break-after: always;
        }
        .a4-sheet:last-child {
            page-break-after: avoid;
        }
        .a4-full-page {
            width: 210mm;
            max-width: 210mm;
            padding: 6mm 8mm 8mm 8mm;
            position: relative;
            page-break-after: always;
        }
        .a4-full-page:last-child {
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

        $currencySymbol = \App\Models\Setting::get('currency_symbol', '₹');
        $reportLogo = \App\Models\Setting::get('invoice_logo') ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
        $hasLogo = $reportLogo && file_exists(public_path('storage/' . $reportLogo));

        $headerMode = request('header_mode') ?? request('header_style') ?? request('header') ?? \App\Models\Setting::get('invoice_header_style', 'standard');
        $requestedLayout = request('layout') ?? request('mode');

        $paginationService = app(\App\Services\InvoicePaginationService::class);
        $plans = $invoiceList->map(fn ($invItem) => $paginationService->buildRenderPlan($invItem, $headerMode, $requestedLayout));

        $halfPlans = $plans->filter(fn ($p) => $p['fitsHalfA4'])->values();
        $multiPlans = $plans->filter(fn ($p) => !$p['fitsHalfA4'])->values();
        $halfPairs = $halfPlans->chunk(2);

        $buildMeta = function ($inv) {
            $isUnpaid = ($inv->amount_paid <= 0);
            $isFullySettled = ($inv->amount_due <= 0 && ($inv->amount_paid > 0 || $inv->total == 0));
            $paymentStatus = $isFullySettled ? 'paid' : strtolower($inv->payment_status ?: ($isUnpaid ? 'pending' : 'partial'));

            return [
                'isUnpaid' => $isUnpaid,
                'statusClass' => $paymentStatus === 'paid' ? 'status-paid' : ($paymentStatus === 'partial' ? 'status-partial' : 'status-due'),
                'statusText' => $paymentStatus === 'paid' ? 'PAID' : ($paymentStatus === 'partial' ? 'PARTIALLY PAID' : 'PENDING'),
                'docTitle' => $isUnpaid ? 'BILLING STATEMENT' : 'MONEY RECEIPT',
                'docNumberLabel' => $isUnpaid ? 'Statement No.' : 'Receipt No.',
                'docDateLabel' => $isUnpaid ? 'Statement Date' : 'Receipt Date',
                'footerNotice' => $isUnpaid
                    ? 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Statement — No Signature Required</strong>'
                    : 'Thank you for choosing our laboratory. &bull; <strong>Computer Generated Money Receipt — No Signature Required</strong>',
            ];
        };
    @endphp

    {{-- 1. Standard Half-A4 Pair Sheets (Preserves compact 2-per-A4 sheet cutting layout) --}}
    @foreach($halfPairs as $pair)
        <div class="a4-sheet">
            @foreach(['top-half', 'bottom-half'] as $slotIdx => $slotClass)
                @php $plan = $slotIdx === 0 ? $pair->first() : ($pair->count() > 1 ? $pair->last() : null); @endphp

                @if($slotIdx === 1)
                    <div class="cut-line">
                        <span>✂ - - - - - - - - - - - - - - - - - CUT ALONG DOTTED LINE - - - - - - - - - - - - - - - - - ✂</span>
                    </div>
                @endif

                <div class="half-invoice {{ $slotClass }}">
                    @if($plan)
                        @php
                            $inv = $plan['invoice'];
                            $meta = $buildMeta($inv);
                            $testItems = $plan['testItems'];
                            $useTwoColumn = $plan['useTwoColumn'];
                            $splitIndex = $useTwoColumn ? (int) ceil($testItems->count() / 2) : 0;
                        @endphp

                        @include('pdf.partials.invoice_header', compact('headerMode', 'hasLogo', 'reportLogo'))

                        <table class="invoice-title-bar">
                            <tr>
                                <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                                    {{ $meta['docTitle'] }} &mdash; {{ $meta['docNumberLabel'] }} {{ $inv->invoice_number }}
                                </td>
                                <td style="width: 25%; text-align: right; vertical-align: middle;">
                                    <span class="status-badge {{ $meta['statusClass'] }}">{{ $meta['statusText'] }}</span>
                                </td>
                            </tr>
                        </table>

                        <table class="demo-table">
                            <tr>
                                <td class="label">Test Request Id</td>
                                <td class="colon">:</td>
                                <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                                <td class="label">{{ $meta['docDateLabel'] }}</td>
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
                                <td class="value">{{ $plan['sampleTypeString'] }}</td>
                            </tr>
                        </table>

                        @include('pdf.partials.invoice_items_table', [
                            'useTwoColumn' => $useTwoColumn,
                            'currencySymbol' => $currencySymbol,
                            'leftItems' => $useTwoColumn ? $testItems->slice(0, $splitIndex) : collect(),
                            'rightItems' => $useTwoColumn ? $testItems->slice($splitIndex) : collect(),
                            'singleItems' => $useTwoColumn ? collect() : $testItems,
                        ])

                        @include('pdf.partials.invoice_bottom_section', [
                            'inv' => $inv,
                            'currencySymbol' => $currencySymbol,
                            'qrUrl' => $plan['qrUrl'],
                            'showSummary' => true,
                        ])

                        <div class="invoice-footer-note">{!! $meta['footerNotice'] !!}</div>
                    @else
                        <div class="blank-placeholder">
                            &mdash; Space Left Blank Intentionally &mdash;
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach

    {{-- 2. Intelligent Multi-Page A4 Consolidated Invoices (30, 50, 100+ tests or long payments) --}}
    @foreach($multiPlans as $plan)
        @php
            $inv = $plan['invoice'];
            $meta = $buildMeta($inv);
            $mp = $plan['multiPage'];
            $itemPages = $mp['item_pages'];
            $paymentPages = $mp['payment_pages'];
            $attachBottom = $mp['attach_bottom_to_last_item_page'];
            $totalPages = count($itemPages) + ($attachBottom ? 0 : count($paymentPages));
            $currentPageNum = 0;
        @endphp

        @foreach($itemPages as $ipIdx => $ip)
            @php
                $currentPageNum++;
                $isLastItemPage = ($ipIdx === count($itemPages) - 1);
            @endphp
            <div class="a4-full-page">
                @include('pdf.partials.invoice_header', compact('headerMode', 'hasLogo', 'reportLogo'))

                <table class="invoice-title-bar">
                    <tr>
                        <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                            {{ $meta['docTitle'] }} &mdash; {{ $meta['docNumberLabel'] }} {{ $inv->invoice_number }}
                            @if(!$ip['is_first'])
                                <span style="font-size: 7pt; font-weight: normal; color: #555;">(Continued)</span>
                            @endif
                        </td>
                        <td style="width: 25%; text-align: right; vertical-align: middle;">
                            <span class="status-badge {{ $meta['statusClass'] }}">{{ $meta['statusText'] }}</span>
                        </td>
                    </tr>
                </table>

                @if($ip['is_first'])
                    <table class="demo-table">
                        <tr>
                            <td class="label">Test Request Id</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                            <td class="label">{{ $meta['docDateLabel'] }}</td>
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
                            <td class="value">{{ $plan['sampleTypeString'] }}</td>
                        </tr>
                    </table>
                @else
                    <table class="demo-table">
                        <tr>
                            <td class="label">Patient Name</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->patient->name }} ({{ $inv->patient->patient_id }})</td>
                            <td class="label">Test Request Id</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                        </tr>
                    </table>
                @endif

                @include('pdf.partials.invoice_items_table', [
                    'useTwoColumn' => $plan['useTwoColumn'],
                    'currencySymbol' => $currencySymbol,
                    'leftItems' => $plan['useTwoColumn'] ? $ip['left'] : collect(),
                    'rightItems' => $plan['useTwoColumn'] ? $ip['right'] : collect(),
                    'singleItems' => $plan['useTwoColumn'] ? collect() : $ip['left'],
                ])

                @if($isLastItemPage && $attachBottom)
                    @include('pdf.partials.invoice_bottom_section', [
                        'inv' => $inv,
                        'currencySymbol' => $currencySymbol,
                        'qrUrl' => $plan['qrUrl'],
                        'paymentsSubset' => $paymentPages[0]['payments'] ?? collect(),
                        'showSummary' => true,
                    ])
                @endif

                <div class="invoice-footer-note" style="display: table; width: 100%;">
                    <div style="display: table-cell; text-align: left;">{!! $meta['footerNotice'] !!}</div>
                    <div style="display: table-cell; text-align: right; font-weight: bold;">Page {{ $currentPageNum }} of {{ $totalPages }}</div>
                </div>
            </div>
        @endforeach

        @if(!$attachBottom)
            @foreach($paymentPages as $pp)
                @php $currentPageNum++; @endphp
                <div class="a4-full-page">
                    @include('pdf.partials.invoice_header', compact('headerMode', 'hasLogo', 'reportLogo'))

                    <table class="invoice-title-bar">
                        <tr>
                            <td class="invoice-title-text" style="width: 75%; vertical-align: middle;">
                                {{ $meta['docTitle'] }} &mdash; {{ $meta['docNumberLabel'] }} {{ $inv->invoice_number }}
                                <span style="font-size: 7pt; font-weight: normal; color: #555;">(Summary &amp; Payments)</span>
                            </td>
                            <td style="width: 25%; text-align: right; vertical-align: middle;">
                                <span class="status-badge {{ $meta['statusClass'] }}">{{ $meta['statusText'] }}</span>
                            </td>
                        </tr>
                    </table>

                    <table class="demo-table">
                        <tr>
                            <td class="label">Patient Name</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->patient->name }} ({{ $inv->patient->patient_id }})</td>
                            <td class="label">Test Request Id</td>
                            <td class="colon">:</td>
                            <td class="value" style="font-weight: bold;">{{ $inv->labOrder ? $inv->labOrder->order_number : '-' }}</td>
                        </tr>
                    </table>

                    @include('pdf.partials.invoice_bottom_section', [
                        'inv' => $inv,
                        'currencySymbol' => $currencySymbol,
                        'qrUrl' => $plan['qrUrl'],
                        'paymentsSubset' => $pp['payments'],
                        'showSummary' => $pp['is_final_summary_page'],
                    ])

                    <div class="invoice-footer-note" style="display: table; width: 100%;">
                        <div style="display: table-cell; text-align: left;">{!! $meta['footerNotice'] !!}</div>
                        <div style="display: table-cell; text-align: right; font-weight: bold;">Page {{ $currentPageNum }} of {{ $totalPages }}</div>
                    </div>
                </div>
            @endforeach
        @endif
    @endforeach
</body>
</html>
