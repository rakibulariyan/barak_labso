<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Test Price List — {{ $labName }}</title>
    <style>
        @page {
            margin: 22px 24px 44px 24px;
        }
        body {
            font-family: DejaVu Sans, 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #0f2942;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            padding-bottom: 10px;
        }
        .logo-cell {
            width: 60px;
            padding-right: 12px;
        }
        .lab-logo {
            max-width: 54px;
            max-height: 54px;
            object-fit: contain;
        }
        .lab-name {
            font-size: 17px;
            font-weight: bold;
            color: #0f2942;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .lab-sub {
            font-size: 9px;
            color: #475569;
        }
        .lab-details {
            font-size: 9px;
            color: #475569;
            text-align: right;
            line-height: 1.45;
        }
        .doc-banner {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 14px;
        }
        .doc-banner-table {
            width: 100%;
            border-collapse: collapse;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #0f2942;
        }
        .doc-meta {
            text-align: right;
            font-size: 9.5px;
            color: #334155;
        }
        .price-table {
            width: 100%;
            border-collapse: collapse;
        }
        .price-table thead th {
            background-color: #0066cc;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 7px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            border: 1px solid #0052a3;
        }
        .price-table tbody td {
            padding: 5.5px 7px;
            border: 1px solid #e2e8f0;
            font-size: 9.5px;
            vertical-align: middle;
        }
        .price-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .code-cell {
            font-weight: bold;
            color: #0052a3;
        }
        .price-cell {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
            white-space: nowrap;
        }
        .footer {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
            border-top: 1px solid #cbd5e1;
            padding-top: 6px;
            font-size: 8.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            @if(!empty($logoDataUri))
                <td class="logo-cell">
                    <img src="{{ $logoDataUri }}" alt="{{ $labName }}" class="lab-logo">
                </td>
            @endif
            <td>
                <div class="lab-name">{{ $labName }}</div>
                @if(!empty($labAddress))
                    <div class="lab-sub">{{ $labAddress }}</div>
                @endif
            </td>
            <td class="lab-details">
                @if(!empty($labPhone))
                    Phone: {{ $labPhone }}<br>
                @endif
                @if(!empty($labEmail))
                    Email: {{ $labEmail }}
                @endif
            </td>
        </tr>
    </table>

    <div class="doc-banner">
        <table class="doc-banner-table">
            <tr>
                <td class="doc-title">Test Price List</td>
                <td class="doc-meta">
                    <strong>Export Date:</strong> {{ $exportDate }}
                    @if(!empty($filterSummary))
                        &nbsp;|&nbsp; <strong>Filter:</strong> {{ $filterSummary }}
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="price-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 7%;">S.No</th>
                <th style="width: 14%;">Test Code</th>
                <th style="width: 35%;">Test Name</th>
                <th style="width: 18%;">Department</th>
                <th style="width: 13%;">Test Type</th>
                <th class="text-right" style="width: 13%;">Price ({{ $currencySymbol }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tests as $index => $test)
                @php
                    $typeLabel = match ($test->test_type) {
                        'manual_external' => 'Manual / External',
                        'parameterized' => 'Parameterized',
                        default => 'Single',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="code-cell">{{ $test->test_code }}</td>
                    <td>{{ $test->test_name }}</td>
                    <td>{{ $test->testDepartment->name ?? 'General' }}</td>
                    <td>{{ $typeLabel }}</td>
                    <td class="price-cell">{{ $currencySymbol }} {{ number_format((float) $test->price, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 18px; color: #64748b;">
                        No tests found matching the selected criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ $generatedAt }} &bull; Prices are subject to change without prior notice.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(500, 815, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 8.5, [0.39, 0.45, 0.55]);
        }
    </script>
</body>
</html>
