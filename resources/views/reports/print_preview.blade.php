@extends('layouts.app')

@section('title', 'Pathology Report Print Preview')
@section('page-title', 'Pathology Report Print Preview')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports Directory</a></li>
    <li class="breadcrumb-item active">Print Preview</li>
@endsection

@section('content')
<div class="row no-print mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body bg-light-50 d-flex justify-content-between align-items-center py-3">
                <div>
                    <h5 class="mb-1 font-weight-bold text-dark"><i class="fas fa-print mr-2 text-primary"></i>Alignment & Print Calibration Preview</h5>
                    <p class="text-muted small mb-0">Use this page to check the alignment of the report content with your physical pre-printed A4 letterhead.</p>
                </div>
                <div class="d-flex align-items-center">
                    <!-- Toggle Switch for pre-printed stationery overlay -->
                    <div class="custom-control custom-switch mr-4">
                        <input type="checkbox" class="custom-control-input" id="toggle-stationery-overlay" checked>
                        <label class="custom-control-label font-weight-bold text-muted" for="toggle-stationery-overlay" style="cursor: pointer;">
                            Show Stationery Reference Overlay
                        </label>
                    </div>
                    <button class="btn btn-primary font-weight-bold px-4" onclick="window.print()">
                        <i class="fas fa-print mr-2"></i> Print Report Body
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-5">
    <div class="col-12">
        <!-- A4 Page Simulation Container -->
        <div id="print-area" class="a4-page-container">
            
            <!-- Dynamic Stationery Overlay (Non-Printing) -->
            <div class="non-printing-overlay" id="stationery-overlay">
                <div class="overlay-header">
                    <div class="overlay-logo"><i class="fas fa-heartbeat"></i> SMART DIAGNOSTICS</div>
                    <div class="overlay-info">
                        123 Healthcare Blvd, Medical District<br>
                        Phone: +91 98765 43210 | Email: contact@smartdiagnostic.com
                    </div>
                </div>
                <div class="overlay-footer">
                    <div class="overlay-signature-line">
                        <div class="overlay-sig-box">Pathologist Sign-off Area</div>
                    </div>
                    <div class="overlay-footer-note">SMART DIAGNOSTICS CENTRE • TEST REPORT CALIBRATION GUIDE</div>
                </div>
            </div>

            <!-- Report Body -->
            <div class="report-content-body">
                
                @php
                    $sampleTypes = [];
                    foreach ($order->orderTests as $ot) {
                        $name = strtolower($ot->test->test_name);
                        if (strpos($name, 'urine') !== false) {
                            $sampleTypes[] = 'Urine';
                        } elseif (strpos($name, 'blood') !== false || strpos($name, 'cbc') !== false || strpos($name, 'hba1c') !== false || strpos($name, 'tsh') !== false) {
                            $sampleTypes[] = 'Blood';
                        }
                    }
                    $sampleTypes = array_unique($sampleTypes);
                    if (empty($sampleTypes)) {
                        $sampleTypes[] = 'Blood'; // default fallback
                    }
                    $sampleTypeString = implode(', ', $sampleTypes);

                    $boldAbnormalSetting = \App\Models\Setting::get('report_bold_abnormal', '1') == '1';
                    $patient = $order->patient;
                    $gender = $patient ? ($patient->gender ?: 'all') : 'all';
                    $age = 0;
                    if ($patient) {
                        if (method_exists($patient, 'getAgeDetailOn')) {
                            $ageDetail = $patient->getAgeDetailOn($order->created_at ?? now());
                            $age = $ageDetail['years'] ?? 0;
                        } elseif (isset($patient->age)) {
                            $age = (int)$patient->age;
                        }
                    }
                @endphp

                <!-- Patient Info Header -->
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
                        // Group results by section_name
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
                                        $isBold = $res->isEffectivelyBold($boldAbnormalSetting, $gender, $age);
                                        $resultStyle = $isBold ? 'font-size: 11px; font-weight: bold;' : 'font-size: 11px; font-weight: normal;';
                                        $ranges = $res->configured_ranges;
                                        $hasDetailed = $ranges->count() > 1 || $ranges->contains(fn($r) => !empty($r->age_group_label) || $r->gender !== 'all' || $r->age_min !== null || $r->age_max !== null);
                                    @endphp
                                    <tr>
                                        <td style="font-weight: bold; color: #34495e;">{{ $res->parameter->parameter_name }}</td>
                                        <td style="{{ $resultStyle }}">{{ $res->value }}</td>
                                        <td>{{ $res->parameter->unit ?: '-' }}</td>
                                        <td>
                                            @if(!$hasDetailed)
                                                {{ $ranges->first()?->formatted_range ?? ($res->normal_range ?? 'N/A') }}
                                            @elseif($ranges->count() <= 2 && !$ranges->contains(fn($r) => !empty($r->age_group_label)))
                                                @foreach($ranges as $r)
                                                    <div>{{ ucfirst($r->gender) }}: {{ $r->formatted_range }}</div>
                                                @endforeach
                                            @else
                                                <span style="font-style: italic; font-size: 10px;">Refer to table below</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($hasDetailed)
                                        <tr>
                                            <td colspan="4" style="padding: 4px 10px; background: #fafafa;">
                                                <table class="table table-sm table-bordered mb-0" style="font-size: 9px;">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th>Gender / Group</th>
                                                            <th>Age or Category</th>
                                                            <th>Reference Range</th>
                                                            <th>Unit</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($ranges as $r)
                                                            <tr>
                                                                <td>{{ $r->display_gender }}</td>
                                                                <td>{{ $r->display_age_or_category }}</td>
                                                                <td style="font-weight: bold;">{{ $r->formatted_range }}</td>
                                                                <td>{{ $res->parameter->unit ?: '-' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    @endif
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

            </div>
        </div>
    </div>
</div>

<style>
    /* CSS variables from calibration settings */
    :root {
        --print-top-offset: {{ \App\Models\Setting::get('print_top_offset', '45') }}mm;
        --print-bottom-offset: {{ \App\Models\Setting::get('print_bottom_offset', '30') }}mm;
        --print-left-offset: {{ \App\Models\Setting::get('print_left_offset', '15') }}mm;
        --print-right-offset: {{ \App\Models\Setting::get('print_right_offset', '15') }}mm;
        --print-font-size: {{ \App\Models\Setting::get('print_font_size', '11') }}pt;
        --print-line-height: {{ \App\Models\Setting::get('print_line_height', '1.4') }};
    }

    /* A4 Simulation Style on Screen */
    .a4-page-container {
        width: 210mm;
        min-height: 297mm;
        background: #ffffff;
        box-shadow: 0 0 15px rgba(0,0,0,0.1);
        margin: 0 auto;
        position: relative;
        box-sizing: border-box;
        border: 1px solid #ced4da;
    }

    /* Margins simulation on screen */
    .report-content-body {
        padding-top: var(--print-top-offset);
        padding-bottom: var(--print-bottom-offset);
        padding-left: var(--print-left-offset);
        padding-right: var(--print-right-offset);
        font-size: var(--print-font-size);
        line-height: var(--print-line-height);
        color: #2c3e50;
        box-sizing: border-box;
    }

    /* Reference Pre-Printed Overlay Guide */
    .non-printing-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none; /* Let clicks pass through */
        box-sizing: border-box;
        border: 2px dashed rgba(40, 167, 69, 0.4);
    }
    
    .overlay-header {
        position: absolute;
        top: 5mm;
        left: 15mm;
        right: 15mm;
        height: 35mm;
        border-bottom: 2px solid rgba(40, 167, 69, 0.25);
        color: rgba(40, 167, 69, 0.5);
        padding-bottom: 5px;
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
    }
    
    .overlay-logo {
        font-size: 18pt;
        font-weight: 800;
        letter-spacing: 1px;
    }
    
    .overlay-info {
        font-size: 8pt;
        text-align: right;
        line-height: 1.3;
    }

    .overlay-footer {
        position: absolute;
        bottom: 5mm;
        left: 15mm;
        right: 15mm;
        height: 25mm;
        border-top: 1px solid rgba(40, 167, 69, 0.25);
        color: rgba(40, 167, 69, 0.5);
        text-align: center;
        padding-top: 10px;
    }

    .overlay-signature-line {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 10px;
    }

    .overlay-sig-box {
        border-top: 1px dashed rgba(40, 167, 69, 0.4);
        width: 60mm;
        font-size: 8pt;
        padding-top: 2px;
        text-align: right;
    }

    .overlay-footer-note {
        font-size: 7.5pt;
        font-weight: bold;
        letter-spacing: 1.5px;
    }

    /* Hide overlay class */
    .a4-page-container.hide-overlay .non-printing-overlay {
        display: none !important;
    }

    /* Print styling rules */
    .demo-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
        border-bottom: 2px solid #2c3e50;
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

    @media print {
        /* Hide everything by default */
        body * {
            visibility: hidden;
            background: none !important;
        }
        
        /* Restore target container visibility */
        #print-area, #print-area * {
            visibility: visible;
        }
        
        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 210mm !important;
            height: 297mm !important;
            border: none !important;
            box-shadow: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .report-content-body {
            padding-top: var(--print-top-offset) !important;
            padding-bottom: var(--print-bottom-offset) !important;
            padding-left: var(--print-left-offset) !important;
            padding-right: var(--print-right-offset) !important;
        }

        /* Absolutely hide overlay and guides when printing */
        .non-printing-overlay, .non-printing-overlay * {
            display: none !important;
            visibility: hidden !important;
        }
        
        /* Native browser page setup */
        @page {
            size: {{ strtolower(\App\Models\Setting::get('print_paper_size', 'A4')) }} {{ \App\Models\Setting::get('print_orientation', 'portrait') }};
            margin: 0 !important;
        }
    }
</style>

@push('js')
<script>
    $(document).ready(function() {
        // Toggle overlay visibility
        $('#toggle-stationery-overlay').change(function() {
            if ($(this).is(':checked')) {
                $('#print-area').removeClass('hide-overlay');
            } else {
                $('#print-area').addClass('hide-overlay');
            }
        });
    });
</script>
@endpush
@endsection
