<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laboratory Test Price List</title>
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
        .title {
            font-size: 15px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #000;
        }
        .category-section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .category-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #000;
            padding-bottom: 3px;
            margin-bottom: 8px;
            color: #000;
        }
        .price-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .price-table th {
            font-weight: bold;
            text-align: left;
            border-bottom: 1px solid #000;
            padding: 4px 6px;
            font-size: 10px;
            text-transform: uppercase;
        }
        .price-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #eee;
            font-size: 10px;
        }
        .footer {
            margin-top: 40px;
            border-top: 1px solid #000;
            padding-top: 10px;
            text-align: center;
            font-size: 9px;
            color: #555;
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

    <div class="title">Laboratory Test Price List</div>

    @foreach($departments as $dept)
        @if($dept->tests->isNotEmpty())
            <div class="category-section">
                <div class="category-title">{{ $dept->name }}</div>
                <table class="price-table">
                    <thead>
                        <tr>
                            <th style="width: 20%;">Test Code</th>
                            <th style="width: 50%;">Test Name</th>
                            <th style="width: 15%;">Specimen</th>
                            <th style="width: 15%; text-align: right;">Price ({{ \App\Models\Setting::get('currency_symbol', '₹') }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dept->tests as $test)
                            <tr>
                                <td style="font-weight: bold;">{{ $test->test_code }}</td>
                                <td>{{ $test->test_name }}</td>
                                <td>{{ $test->sample_type ?? '-' }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ \App\Models\Setting::get('currency_symbol', '₹') }}{{ number_format($test->price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endforeach

    <div class="footer">
        Generated on {{ date('d-M-Y H:i') }} • prices subject to change.
    </div>
</body>
</html>
