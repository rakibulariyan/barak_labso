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
        @php $reportType = $ot->test->report_type ?? 'standard'; @endphp
        <div class="test-header">
            {{ $ot->test->test_name }}
            @if(!empty($ot->test->method))
                <span style="font-size: 10px; font-weight: normal; margin-left: 8px; color: #555;">({{ $ot->test->method }})</span>
            @endif
        </div>

        @if($reportType === 'matrix')
            {{-- ===== MATRIX (AGGLUTINATION) PDF RENDERING ===== --}}
            @php
                $matrixCols = $ot->test->matrixColumns()->orderBy('display_order')->get();
                // Group results by section (for section header label)
                $matrixSections = [];
                foreach($ot->results as $res) {
                    $sec = $res->display_section ?: '__ungrouped__';
                    if (!isset($matrixSections[$sec])) $matrixSections[$sec] = [];
                }
                // Build antigen->col->result map
                $matrixMap = []; // param_id => [col_id => result]
                $antigenList = []; // param_id => parameter
                foreach($ot->results->sortBy(fn($r) => $r->parameter?->sort_order ?? 0) as $res) {
                    $pid = $res->test_parameter_id;
                    if (!isset($matrixMap[$pid])) {
                        $matrixMap[$pid] = [];
                        $antigenList[$pid] = $res->parameter;
                    }
                    $matrixMap[$pid][$res->matrix_column_id] = $res->value ?? '';
                }
            @endphp
            {{-- Section header (e.g. WIDAL SLIDE AGGLUTINATION) --}}
            @if($ot->test->reportSections->isNotEmpty())
                @foreach($ot->test->reportSections as $sec)
                    <div class="section-header-row" style="padding: 4px 6px; font-weight: bold; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #999; margin-bottom: 4px;">
                        {{ $sec->name }}
                    </div>
                @endforeach
            @endif
            <table class="results-table" style="border-collapse: collapse; width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 30px; text-align: center; font-size: 9px;">S.No</th>
                        <th style="text-align: left; font-size: 9px;">Antigen</th>
                        @foreach($matrixCols as $col)
                            <th style="text-align: center; font-size: 9px; width: 55px;">{{ $col->header_name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($antigenList as $pid => $param)
                        <tr>
                            <td style="text-align: center; font-size: 10px;">{{ $param->sort_order ?? '—' }}</td>
                            <td style="font-weight: bold; font-size: 10px; color: #34495e;">{{ $param->parameter_name }}</td>
                            @foreach($matrixCols as $col)
                                @php $cellVal = $matrixMap[$pid][$col->id] ?? ''; @endphp
                                <td style="text-align: center; font-size: 13px; font-weight: bold; color: {{ $cellVal === '+' ? '#c0392b' : '#2c3e50' }};">
                                    {{ $cellVal ?: '—' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>

        @else
            {{-- ===== STANDARD / GROUPED PDF RENDERING ===== --}}
            @php
                $isTwoColumn = false;
                foreach ($ot->results as $res) {
                    if ($res->parameter && $res->parameter->display_style === 'two_column') {
                        $isTwoColumn = true; break;
                    }
                }
                $resultsSorted = $ot->results->sortBy(function($res) {
                    $secOrder = 999999; $paramOrder = 999999;
                    if ($res->parameter) {
                        $secOrder   = $res->parameter->reportSection ? (int)$res->parameter->reportSection->display_order : 999998;
                        $paramOrder = (int)$res->parameter->sort_order;
                    }
                    return $secOrder * 100000 + $paramOrder;
                });
                $groupedResults = [];
                foreach($resultsSorted as $res) {
                    $sec = $res->display_section ?: '';
                    $groupedResults[$sec][] = $res;
                }
            @endphp
            <table class="results-table">
                @if($isTwoColumn)
                    <thead>
                        <tr>
                            <th style="width: 60%;">Parameter / Test Name</th>
                            <th style="width: 40%;">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupedResults as $secName => $results)
                            @if($secName)
                                <tr class="section-header-row"><td colspan="2">{{ $secName }}</td></tr>
                            @endif
                            @foreach($results as $res)
                                @php $resultStyle = ($res->flag !== 'normal') ? 'font-size: 13px; font-weight: bold;' : 'font-size: 11px; font-weight: normal;'; @endphp
                                <tr>
                                    <td style="font-weight: bold; color: #34495e;">{{ $res->display_name }}</td>
                                    <td style="{{ $resultStyle }}">{{ $res->value }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                @else
                    <thead>
                        <tr>
                            <th style="width: 40%;">Parameter / Test Name</th>
                            <th style="width: 20%;">Result</th>
                            <th style="width: 15%;">Unit</th>
                            <th style="width: 25%;">Reference Range</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($groupedResults as $secName => $results)
                            @if($secName)
                                <tr class="section-header-row"><td colspan="4">{{ $secName }}</td></tr>
                            @endif
                            @foreach($results as $res)
                                @php $resultStyle = ($res->flag !== 'normal') ? 'font-size: 13px; font-weight: bold;' : 'font-size: 11px; font-weight: normal;'; @endphp
                                <tr>
                                    <td style="font-weight: bold; color: #34495e;">{{ $res->display_name }}</td>
                                    <td style="{{ $resultStyle }}">{{ $res->value }}</td>
                                    <td>{{ $res->display_unit ?: '-' }}</td>
                                    <td>{{ $res->normal_range ?? 'N/A' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                @endif
            </table>
        @endif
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
