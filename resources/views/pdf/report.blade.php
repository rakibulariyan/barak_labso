<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pathology Report - {{ $order->order_number }}</title>
    <style>
        @page {
            size: {{ strtolower(\App\Models\Setting::get('print_paper_size', 'A4')) }} {{ \App\Models\Setting::get('print_orientation', 'portrait') }};
            margin-top: {{ \App\Models\Setting::get('print_top_offset', '45') }}mm;
            margin-bottom: {{ \App\Models\Setting::get('print_bottom_offset', '30') }}mm;
            margin-left: {{ \App\Models\Setting::get('print_left_offset', '15') }}mm;
            margin-right: {{ \App\Models\Setting::get('print_right_offset', '15') }}mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: {{ \App\Models\Setting::get('print_font_size', '11') }}pt;
            color: #2c3e50;
            line-height: {{ \App\Models\Setting::get('print_line_height', '1.4') }};
            margin: 0;
            padding: 0;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
        }
        .demo-table td {
            padding: 3px 0;
            vertical-align: middle;
            font-size: 11px;
        }
        .demo-table td.label {
            font-weight: bold;
            color: #2c3e50;
            width: 18%;
        }
        .demo-table td.colon {
            font-weight: bold;
            color: #2c3e50;
            width: 2%;
            text-align: center;
        }
        .demo-table td.value {
            color: #2b2b2b;
            width: 30%;
        }
        .report-title-container {
            text-align: center;
            margin-top: 15px;
            margin-bottom: 15px;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #2c3e50;
            padding-bottom: 2px;
            display: inline-block;
        }
        .test-header {
            font-size: 13px;
            font-weight: bold;
            margin-top: 15px;
            margin-bottom: 8px;
            text-transform: uppercase;
            color: #2c3e50;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 3px;
        }
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .results-table th {
            background-color: #f1f3f5;
            border: 1px solid #dee2e6;
            padding: 6px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 11px;
        }
        .results-table td {
            border: 1px solid #dee2e6;
            padding: 6px 8px;
            vertical-align: middle;
            font-size: 11px;
        }
        .section-header-row td {
            background-color: #f8f9fa;
            font-weight: bold;
            padding: 6px 8px;
            border-bottom: 2px solid #dee2e6;
            text-transform: uppercase;
            color: #2c3e50;
        }
        .flag-high, .flag-critical_high {
            color: #e74c3c;
            font-weight: bold;
        }
        .flag-low, .flag-critical_low {
            color: #f39c12;
            font-weight: bold;
        }
        .flag-normal {
            color: #27ae60;
        }
        .comments-box {
            border: 1px solid #ced4da;
            background-color: #fff;
            padding: 10px;
            margin-top: 20px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .comments-box-title {
            font-weight: bold;
            margin-bottom: 4px;
            text-transform: uppercase;
            font-size: 10px;
            color: #495057;
        }
        .end-report-text {
            text-align: center;
            font-weight: bold;
            font-size: 11px;
            letter-spacing: 2px;
            margin-top: 30px;
            color: #7f8c8d;
        }
    </style>
</head>
<body>

    @php
        $sampleTypes = [];
        foreach ($order->orderTests as $ot) {
            if ($ot->test->sample_type) {
                $sampleTypes[] = $ot->test->sample_type;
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
            <td class="value font-weight-bold">{{ $order->order_number }}</td>
            
            <td class="label">Test Registered On</td>
            <td class="colon">:</td>
            <td class="value font-weight-bold">{{ $order->created_at->format('d-m-Y h:i:sA') }}</td>
        </tr>
        <tr>
            <td class="label">Patient Name</td>
            <td class="colon">:</td>
            <td class="value font-weight-bold">{{ $order->patient->name }}</td>
            
            <td class="label">Collected At</td>
            <td class="colon">:</td>
            <td class="value">{{ $order->collectionCentre->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">Age</td>
            <td class="colon">:</td>
            <td class="value">{{ $order->patient->getAgeDisplayOn($order->created_at) }}</td>
            
            <td class="label">Sample Collected on</td>
            <td class="colon">:</td>
            <td class="value">{{ $order->created_at->format('d-m-Y h:i:sA') }}</td>
        </tr>
        <tr>
            <td class="label">Gender</td>
            <td class="colon">:</td>
            <td class="value">{{ ucfirst($order->patient->gender) }}</td>
            
            <td class="label">Sample Type</td>
            <td class="colon">:</td>
            <td class="value">{{ $sampleTypeString }}</td>
        </tr>
        <tr>
            <td class="label">Referred By</td>
            <td class="colon">:</td>
            <td class="value">{{ $order->referralPartner->name ?? 'Self / Direct' }}</td>
            
            <td class="label">Patient ID</td>
            <td class="colon">:</td>
            <td class="value">{{ $order->patient->patient_id }}</td>
        </tr>
    </table>

    <div class="report-title-container">
        <span class="report-title">Report</span>
    </div>

    <!-- Loop through ordered tests and output parameters results -->
    @foreach($order->orderTests as $ot)
        <div class="test-header">
            {{ $ot->test->test_name }}
        </div>
        
        @php
            // Group results by section_name to support dynamic section layouts
            $groupedResults = [];
            foreach($ot->results as $res) {
                $sec = $res->parameter->section_name ?: '';
                $groupedResults[$sec][] = $res;
            }
        @endphp

        <table class="results-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Parameter Name</th>
                    <th style="width: 20%;">Result</th>
                    <th style="width: 15%;">Unit</th>
                    <th style="width: 25%;">Reference Range</th>
                </tr>
            </thead>
            <tbody>
                @foreach($groupedResults as $secName => $results)
                    @if($secName)
                        <tr class="section-header-row">
                            <td colspan="4">
                                {{ $secName }}
                            </td>
                        </tr>
                    @endif
                    @foreach($results as $res)
                        @php
                            $isAbnormal = ($res->flag !== 'normal');
                            $resultStyle = $isAbnormal ? 'font-size: 13px; font-weight: bold;' : 'font-size: 11px; font-weight: normal;';
                        @endphp
                        <tr>
                            <td style="font-weight: bold; color: #34495e;">{{ $res->parameter->parameter_name }}</td>
                            <td style="{{ $resultStyle }}">{{ $res->value }}</td>
                            <td>{{ $res->parameter->unit ?: '-' }}</td>
                            <td>{{ $res->normal_range ?? 'N/A' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endforeach

    <!-- Pathologist remarks comments block -->
    @if($comment)
        <div class="comments-box">
            <div class="comments-box-title">Global Pathology Interpretation Remarks</div>
            <div style="font-style: italic; color: #2c3e50;">"{{ $comment }}"</div>
        </div>
    @endif

    <div class="end-report-text">*** END OF REPORT ***</div>

</body>
</html>
