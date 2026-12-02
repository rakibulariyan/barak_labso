<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="utf-8">
    <title>Pathology Report - {{ $order->order_number }}</title>
    @php
        $effectiveHeaderStyle = $headerStyle ?? request('header_style') ?? \App\Models\Setting::get('report_header_style', 'letterhead');
        if ($effectiveHeaderStyle === 'without_header') {
            $effectiveHeaderStyle = 'letterhead';
        } elseif ($effectiveHeaderStyle === 'with_header' || $effectiveHeaderStyle === 'letterhead_report') {
            $effectiveHeaderStyle = 'standard';
        }

        $showPatientInfo = \App\Models\Setting::get('report_show_patient_info', '1') == '1';
        $showDoctorInfo = \App\Models\Setting::get('report_show_doctor_info', '1') == '1';
        $boldAbnormalSetting = \App\Models\Setting::get('report_bold_abnormal', '1') == '1';

        $patient = $order->patient;
        $gender = $patient ? ($patient->gender ?: 'all') : 'all';
        $age = 0;
        $ageDetail = ['years' => 0, 'months' => 0, 'days' => 0];
        if ($patient) {
            if (method_exists($patient, 'getAgeDetailOn')) {
                $ageDetail = $patient->getAgeDetailOn($order->created_at ?? now());
                $age = $ageDetail['years'] ?? 0;
            } elseif (isset($patient->age)) {
                $age = (int)$patient->age;
                $ageDetail = ['years' => $age, 'months' => 0, 'days' => 0];
            }
        }

        $ageParts = [];
        if (!empty($ageDetail['years'])) {
            $ageParts[] = $ageDetail['years'] . 'Y';
        }
        if (!empty($ageDetail['months'])) {
            $ageParts[] = $ageDetail['months'] . 'M';
        }
        if (!empty($ageDetail['days'])) {
            $ageParts[] = $ageDetail['days'] . 'D';
        }
        if (empty($ageParts)) {
            $ageParts[] = '0D';
        }
        $genderLetter = $patient && $patient->gender ? strtoupper(substr(trim($patient->gender), 0, 1)) : 'U';
        $ageGenderDisplay = implode(' ', $ageParts) . '/' . $genderLetter;

        $reportedAt = null;
        if (isset($report)) {
            $reportedAt = $report->released_at ?? $report->verified_at ?? $report->created_at;
        }
        if (!$reportedAt && !empty($order->currentReport)) {
            $reportedAt = $order->currentReport->released_at ?? $order->currentReport->verified_at ?? $order->currentReport->created_at;
        }
        if (!$reportedAt && !empty($order->reports) && method_exists($order->reports, 'isNotEmpty') && $order->reports->isNotEmpty()) {
            $firstReport = $order->reports->first();
            $reportedAt = $firstReport->released_at ?? $firstReport->verified_at ?? $firstReport->created_at;
        }
        if (!$reportedAt) {
            $reportedAt = $order->updated_at ?? now();
        }

        $checkIsBold = function($res) use ($boldAbnormalSetting, $gender, $age) {
            if (method_exists($res, 'isEffectivelyBold')) {
                return $res->isEffectivelyBold($boldAbnormalSetting, $gender, $age);
            }
            $mode = $res->result_format_mode ?? 'auto';
            if ($mode === 'force_bold') {
                return true;
            }
            if ($mode === 'force_regular') {
                return false;
            }
            return $boldAbnormalSetting && (!empty($res->is_abnormal) || in_array($res->flag ?? 'normal', ['low', 'high', 'critical_low', 'critical_high']));
        };

        $genderWeight = function($g) {
            return match(strtolower(trim((string)$g))) {
                'male' => 1,
                'female' => 2,
                default => 3,
            };
        };

        $getRangeDetails = function($res, $defaultUnit = '') use ($genderWeight) {
            $ranges = collect();
            if ($res instanceof \App\Models\Result) {
                $ranges = $res->configured_ranges;
            } elseif (isset($res->configured_ranges) && is_iterable($res->configured_ranges)) {
                $ranges = collect($res->configured_ranges);
            }

            if ($ranges->isEmpty()) {
                return [
                    'has_detailed_table' => false,
                    'cell_html' => e($res->normal_range ?? '—'),
                    'sorted_ranges' => collect(),
                    'unit' => ($res->display_unit ?? null) ?: ($defaultUnit ?: '—'),
                ];
            }

            $sortedRanges = $ranges->sort(function($a, $b) use ($genderWeight) {
                $gwA = $genderWeight($a->gender ?? 'all');
                $gwB = $genderWeight($b->gender ?? 'all');
                if ($gwA !== $gwB) return $gwA <=> $gwB;
                
                $minA = $a->age_min ?? -1;
                $minB = $b->age_min ?? -1;
                if ($minA !== $minB) return $minA <=> $minB;

                return ($a->id ?? 0) <=> ($b->id ?? 0);
            });

            $hasDetailedTable = $sortedRanges->count() > 1 || $sortedRanges->contains(function($r) {
                return !empty($r->age_group_label) || ($r->gender ?? 'all') !== 'all' || ($r->age_min ?? null) !== null || ($r->age_max ?? null) !== null;
            });

            $unit = ($res->display_unit ?? null) ?: ($defaultUnit ?: '—');

            if (!$hasDetailedTable) {
                $firstRange = $sortedRanges->first();
                $formatted = method_exists($firstRange, 'getFormattedRangeAttribute') || isset($firstRange->formatted_range)
                    ? $firstRange->formatted_range
                    : ($firstRange->normal_range ?? '—');
                $cellHtml = e($formatted);
            } elseif ($sortedRanges->count() <= 2 && !$sortedRanges->contains(fn($r) => !empty($r->age_group_label) || ($r->age_min ?? null) !== null || ($r->age_max ?? null) !== null)) {
                $lines = [];
                foreach ($sortedRanges as $r) {
                    $gLabel = ucfirst($r->gender ?? 'All');
                    $formatted = method_exists($r, 'getFormattedRangeAttribute') || isset($r->formatted_range)
                        ? $r->formatted_range
                        : ($r->normal_range ?? '—');
                    $lines[] = "<div style='line-height: 1.25;'>{$gLabel}: <strong>" . e($formatted) . "</strong></div>";
                }
                $cellHtml = implode('', $lines);
            } else {
                $cellHtml = '<span style="color: #444; font-size: 9px; font-style: italic;">Refer to table below</span>';
            }

            return [
                'has_detailed_table' => $hasDetailedTable,
                'cell_html' => $cellHtml,
                'sorted_ranges' => $sortedRanges,
                'unit' => $unit,
            ];
        };

        $configuredTopOffset = (float)\App\Models\Setting::get('print_top_offset', 45);
        $bottomOffsetMm = (float)\App\Models\Setting::get('print_bottom_offset', 30);
        $leftOffsetMm = (float)\App\Models\Setting::get('print_left_offset', 15);
        $rightOffsetMm = (float)\App\Models\Setting::get('print_right_offset', 15);

        // Header height & margin geometry
        $demographicsMm = $showPatientInfo ? 27 : 0;

        if ($effectiveHeaderStyle === 'standard') {
            // Software letterhead (~18mm) + demographics (~27mm)
            $headerTotalMm = 18 + $demographicsMm;
            $pageMarginTopMm = $headerTotalMm + 8;
            $headerTopOffsetMm = -($pageMarginTopMm - 3);
        } elseif ($effectiveHeaderStyle === 'letterhead') {
            // Pre-printed physical stationery clearance: top $configuredTopOffset is left clear
            $pageMarginTopMm = $configuredTopOffset + $demographicsMm + 6;
            $headerTopOffsetMm = -($demographicsMm + 4);
        } else { // 'none'
            $headerTotalMm = $demographicsMm;
            $pageMarginTopMm = $headerTotalMm + 7;
            $headerTopOffsetMm = -($pageMarginTopMm - 3);
        }

        $sampleTypes = [];
        foreach ($order->orderTests as $ot) {
            if ($ot->result_status === 'cancelled') {
                continue;
            }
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
    <style>
        @page {
            size: {{ strtolower(\App\Models\Setting::get('print_paper_size', 'A4')) }} {{ \App\Models\Setting::get('print_orientation', 'portrait') }};
            margin-top: {{ $pageMarginTopMm }}mm;
            margin-bottom: {{ $bottomOffsetMm }}mm;
            margin-left: {{ $leftOffsetMm }}mm;
            margin-right: {{ $rightOffsetMm }}mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: {{ \App\Models\Setting::get('print_font_size', '10') }}pt;
            color: #000000;
            line-height: {{ \App\Models\Setting::get('print_line_height', '1.35') }};
            margin: 0;
            padding: 0;
        }
        header.report-header {
            position: fixed;
            top: {{ $headerTopOffsetMm }}mm;
            left: 0;
            right: 0;
        }
        .demo-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2px;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 3px;
        }
        .demo-table td {
            padding: 2px 0;
            vertical-align: middle;
            font-size: 10px;
            color: #000000;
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
        .report-title-container {
            text-align: center;
            margin-top: 3px;
            margin-bottom: 4px;
        }
        .report-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #000000;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 1px;
            display: inline-block;
        }
        .test-header {
            font-size: 12px;
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #000000;
            border-bottom: 1px solid #000000;
            padding-bottom: 3px;
        }
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .results-table thead {
            display: table-header-group;
        }
        .results-table tbody tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .results-table th {
            background-color: #f2f2f2;
            border-top: 1px solid #888888;
            border-bottom: 1px solid #888888;
            border-left: 1px solid #e0e0e0;
            border-right: 1px solid #e0e0e0;
            padding: 5px 8px;
            text-align: left;
            font-weight: bold;
            font-size: 10.5px;
            color: #000000;
            letter-spacing: 0.3px;
        }
        .results-table td {
            border: 1px solid #e5e5e5;
            padding: 5px 8px;
            vertical-align: middle;
            font-size: 10.5px;
            color: #000000;
        }
        .section-header-row td {
            background-color: #f7f7f7;
            font-weight: bold;
            padding: 5px 8px;
            border-top: 1px solid #cccccc;
            border-bottom: 1px solid #cccccc;
            border-left: 1px solid #e5e5e5;
            border-right: 1px solid #e5e5e5;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #000000;
            font-size: 10px;
        }
        .flag-high, .flag-critical_high, .flag-low, .flag-critical_low {
            color: #000000;
            font-weight: bold;
        }
        .flag-normal {
            color: #000000;
            font-weight: normal;
        }
        .page-block {
            margin-bottom: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .page-block.force-break {
            page-break-before: always;
            break-before: page;
        }
        .page-block.large-profile {
            page-break-inside: auto;
            break-inside: auto;
        }
        .page-block.large-profile .results-table {
            page-break-inside: auto;
            break-inside: auto;
        }
        .page-block.compact-profile {
            margin-bottom: 8px;
        }
        .page-block.compact-profile .test-header {
            margin-top: 4px;
            margin-bottom: 3px;
            padding-bottom: 2px;
            font-size: 11px;
        }
        .page-block.compact-profile .results-table {
            margin-bottom: 3px;
        }
        .page-block.compact-profile .results-table th {
            padding: 3px 6px;
            font-size: 9.5px;
        }
        .page-block.compact-profile .results-table td {
            padding: 2.5px 6px;
            font-size: 9.5px;
            line-height: 1.2;
        }
        .page-block.compact-profile .section-header-row td {
            padding: 3px 6px;
            font-size: 9px;
        }
        .comments-box {
            border: 1px solid #cccccc;
            background-color: #fafafa;
            padding: 8px 12px;
            margin-top: 14px;
            margin-bottom: 14px;
            border-radius: 3px;
            page-break-inside: avoid;
        }
        .comments-box-title {
            font-weight: bold;
            margin-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 9.5px;
            color: #000000;
        }
        .comments-box-content {
            font-size: 10.5px;
            color: #000000;
            line-height: 1.35;
        }
        .end-report-text {
            text-align: center;
            font-weight: bold;
            font-size: 9.5px;
            letter-spacing: 2px;
            margin-top: 20px;
            color: #555555;
        }
        footer.page-footer {
            position: fixed;
            bottom: -{{ (float)$bottomOffsetMm - 6 }}mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #777777;
            border-top: 0.5px solid #dddddd;
            padding-top: 3px;
        }
        @if(\App\Models\Setting::get('report_watermark'))
        .watermark {
            position: fixed;
            top: 35%;
            left: 20%;
            width: 60%;
            opacity: 0.07;
            z-index: -1000;
            text-align: center;
        }
        .watermark img {
            max-width: 100%;
            height: auto;
        }
        @endif
    </style>
</head>
<body>
    @if(\App\Models\Setting::get('report_watermark') && file_exists(public_path('storage/' . \App\Models\Setting::get('report_watermark'))))
    <div class="watermark">
        <img src="{{ public_path('storage/' . \App\Models\Setting::get('report_watermark')) }}" alt="Watermark">
    </div>
    @endif

    <!-- Repeating Page Header (repeats on every page) -->
    <header class="report-header">
        @if($effectiveHeaderStyle === 'standard')
        <table style="width: 100%; border-bottom: 2px solid #000000; margin-bottom: 5px; padding-bottom: 3px;">
            <tr>
                <td style="width: 25%; vertical-align: middle;">
                    @php $repLogo = \App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'); @endphp
                    @if($repLogo && file_exists(public_path('storage/' . $repLogo)))
                        <img src="{{ public_path('storage/' . $repLogo) }}" style="max-height: 42px; max-width: 120px;" alt="Logo">
                    @endif
                </td>
                <td style="width: 75%; vertical-align: middle; text-align: right;">
                    <div style="font-size: 14px; font-weight: bold; text-transform: uppercase; color: #000000;">
                        {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                    </div>
                    <div style="font-size: 8.5px; color: #333333; margin-top: 1px;">
                        {{ \App\Models\Setting::get('lab_address', '') }}
                        @if(\App\Models\Setting::get('lab_city')), {{ \App\Models\Setting::get('lab_city') }}@endif
                        @if(\App\Models\Setting::get('lab_state')), {{ \App\Models\Setting::get('lab_state') }}@endif
                        @if(\App\Models\Setting::get('lab_pincode')) - {{ \App\Models\Setting::get('lab_pincode') }}@endif
                    </div>
                    <div style="font-size: 8px; color: #555555; margin-top: 1px;">
                        Phone: {{ \App\Models\Setting::get('lab_phone', '') }} | Email: {{ \App\Models\Setting::get('lab_email', '') }}
                    </div>
                </td>
            </tr>
        </table>
        @endif

        @if($showPatientInfo)
        <!-- Patient demographics & Order details -->
        <table class="demo-table">
            <tr>
                <td class="label">Test Request Id</td>
                <td class="colon">:</td>
                <td class="value">{{ $order->order_number }}</td>
                
                <td class="label">Test Registered On</td>
                <td class="colon">:</td>
                <td class="value">{{ ($order->registered_at ?? $order->created_at)->format('d-m-Y h:i:sA') }}</td>
            </tr>
            <tr>
                <td class="label">Patient Name</td>
                <td class="colon">:</td>
                <td class="value">{{ $order->patient->name }}</td>
                
                <td class="label">Collected At</td>
                <td class="colon">:</td>
                <td class="value">{{ $order->collectionCentre->name ?? 'Main Diagnostic Lab' }}</td>
            </tr>
            <tr>
                <td class="label">Age/Gender</td>
                <td class="colon">:</td>
                <td class="value">{{ $ageGenderDisplay }}</td>
                
                <td class="label">Sample Collected on</td>
                <td class="colon">:</td>
                <td class="value">{{ ($order->sample_collected_at ?? ($order->registered_at ?? $order->created_at))->format('d-m-Y h:i:sA') }}</td>
            </tr>
            <tr>
                <td class="label">Patient ID</td>
                <td class="colon">:</td>
                <td class="value">{{ $order->patient->patient_id }}</td>
                
                <td class="label">Reported On</td>
                <td class="colon">:</td>
                <td class="value">{{ $reportedAt->format('d-m-Y h:i:sA') }}</td>
            </tr>
            <tr>
                <td class="label">Referred By</td>
                <td class="colon">:</td>
                <td class="value">{{ $order->referralPartner->name ?? 'Self' }}</td>
                
                <td class="label">Sample Type</td>
                <td class="colon">:</td>
                <td class="value">{{ $sampleTypeString }}</td>
            </tr>
        </table>
        @endif

        <div class="report-title-container">
            <span class="report-title">Report</span>
        </div>
    </header>

    <!-- Legal Report Footer Disclaimer (repeats on every page) -->
    @php
        $reportFooterText = \App\Models\Setting::get('report_footer') ?: 'Computer Generated Clinical Report — Authentic only with authorized verification QR code.';
    @endphp
    @if($reportFooterText)
        <footer class="page-footer">
            {{ $reportFooterText }}
        </footer>
    @endif

    <!-- Content-Aware Page Budgeting & Dynamic Block Packing -->
    @php
        // 1. Group ordered tests by department
        $departmentGroups = [];
        foreach ($order->orderTests as $ot) {
            if ($ot->result_status === 'cancelled') {
                continue;
            }
            if ($ot->test && $ot->test->test_type === 'manual_external') {
                continue;
            }
            $deptName = $ot->test->testDepartment->name ?? 'GENERAL PATHOLOGY';
            $deptId = $ot->test->testDepartment->id ?? 0;
            $deptKey = $deptId . '_' . $deptName;

            if (!isset($departmentGroups[$deptKey])) {
                $departmentGroups[$deptKey] = [
                    'department_name' => $deptName,
                    'single_tests' => [],
                    'profile_tests' => [],
                ];
            }

            if ($ot->test->test_type === 'single') {
                $departmentGroups[$deptKey]['single_tests'][] = $ot;
            } else {
                $departmentGroups[$deptKey]['profile_tests'][] = $ot;
            }
        }

        // 2. Calculate printable height per A4 page in points (210mm x 297mm = 595.28pt x 841.89pt)
        $totalA4HeightPt = 841.89;
        $printablePageHeight = $totalA4HeightPt - (($pageMarginTopMm + $bottomOffsetMm) * 2.83465);
        // Reserve a small safety buffer for DomPDF sub-pixel rounding
        $effectivePageHeight = max(200, $printablePageHeight - 10);

        $footerHeightPt = 105;
        if (!empty($comment)) {
            $footerHeightPt += 30 + (max(1, (int)ceil(mb_strlen((string)$comment) / 85)) * 13);
        }

        $estimateBlockHeight = function(array $otList, bool $isSingleGroup, bool $compact = false) use ($getRangeDetails): float {
            $headerPt = $compact ? 20.0 : 28.0;
            $theadPt = $compact ? 16.0 : 21.0;
            $rowBasePt = $compact ? 14.5 : 20.0;
            $wrapLinePt = $compact ? 10.0 : 12.0;
            $sectionPt = $compact ? 16.0 : 21.0;
            $bottomMarginPt = $compact ? 10.0 : 16.0;

            $contentPt = 0.0;
            foreach ($otList as $ot) {
                $reportType = $ot->test->report_type ?? 'standard';
                if (!$isSingleGroup && $reportType === 'matrix') {
                    $numSections = $ot->test->reportSections ? $ot->test->reportSections->count() : 0;
                    $antigenCount = max(1, $ot->results->pluck('test_parameter_id')->unique()->count());
                    $contentPt += ($numSections * $sectionPt) + ($antigenCount * ($compact ? 16.0 : 21.0));
                } else {
                    $seenSections = [];
                    if ($ot->results->isEmpty()) {
                        $contentPt += $rowBasePt;
                    } else {
                        foreach ($ot->results as $res) {
                            $sec = $res->display_section ?? '';
                            if (!$isSingleGroup && $sec !== '' && !isset($seenSections[$sec])) {
                                $seenSections[$sec] = true;
                                $contentPt += $sectionPt;
                            }

                            $nameText = (string)($res->display_name ?: ($ot->test->test_name ?? ''));
                            $nameExtraLines = max(0, (int)ceil(mb_strlen($nameText) / 36) - 1);

                            $defaultUnit = $isSingleGroup ? ($ot->test->unit ?? '') : ($res->parameter?->unit ?? ($ot->test->unit ?? ''));
                            $rangeInfo = $getRangeDetails($res, $defaultUnit);

                            $rangeExtraLines = 0;
                            if (!$rangeInfo['has_detailed_table']) {
                                $plainRange = trim(strip_tags($rangeInfo['cell_html']));
                                $rangeExtraLines = max(0, (int)ceil(mb_strlen($plainRange) / 24) - 1);
                            } elseif (substr_count($rangeInfo['cell_html'], '<div') > 1) {
                                $rangeExtraLines = 1;
                            }

                            $rowPt = $rowBasePt + (max($nameExtraLines, $rangeExtraLines) * $wrapLinePt);
                            if ($rangeInfo['has_detailed_table']) {
                                $rowPt += ($compact ? 22.0 : 26.0) + ($rangeInfo['sorted_ranges']->count() * ($compact ? 11.0 : 13.0));
                            }
                            $contentPt += $rowPt;
                        }
                    }
                }

                if (!empty($ot->comments)) {
                    $commentLines = max(1, (int)ceil(mb_strlen((string)$ot->comments) / 85));
                    $contentPt += 12.0 + ($commentLines * 11.0);
                }
            }

            return $headerPt + $theadPt + $contentPt + $bottomMarginPt;
        };

        // 3. Build atomic report blocks with calculated height
        $reportBlocks = [];
        foreach ($departmentGroups as $deptKey => $deptGroup) {
            // Single tests group in this department
            if (!empty($deptGroup['single_tests'])) {
                $normalHeight = $estimateBlockHeight($deptGroup['single_tests'], true, false);
                $isCompact = false;
                $isOversized = false;
                $finalHeight = $normalHeight;

                if ($normalHeight > $effectivePageHeight) {
                    $compactHeight = $estimateBlockHeight($deptGroup['single_tests'], true, true);
                    $isCompact = true;
                    $finalHeight = $compactHeight;
                    $isOversized = ($compactHeight > $effectivePageHeight);
                }

                $reportBlocks[] = [
                    'type' => 'single_tests_group',
                    'department_name' => $deptGroup['department_name'],
                    'tests' => $deptGroup['single_tests'],
                    'height' => $finalHeight,
                    'is_compact' => $isCompact,
                    'is_large' => $isOversized,
                ];
            }

            // Profile / parameterized / matrix tests in this department
            foreach ($deptGroup['profile_tests'] as $ot) {
                $reportType = $ot->test->report_type ?? 'standard';
                $normalHeight = $estimateBlockHeight([$ot], false, false);
                $isCompact = false;
                $isOversized = false;
                $finalHeight = $normalHeight;

                if ($normalHeight > $effectivePageHeight) {
                    $compactHeight = $estimateBlockHeight([$ot], false, true);
                    $isCompact = true;
                    $finalHeight = $compactHeight;
                    $isOversized = ($compactHeight > $effectivePageHeight);
                }

                $reportBlocks[] = [
                    'type' => 'profile_test',
                    'order_test' => $ot,
                    'report_type' => $reportType,
                    'height' => $finalHeight,
                    'is_compact' => $isCompact,
                    'is_large' => $isOversized,
                ];
            }
        }

        // 4. Page-Packing: evaluate available space & mark atomic page breaks
        $currentAvailableSpace = $effectivePageHeight;

        foreach ($reportBlocks as $index => &$block) {
            $neededHeight = $block['height'];
            if ($index === count($reportBlocks) - 1) {
                $neededHeight += $footerHeightPt;
            }

            if ($block['is_large']) {
                // Oversized test gets its own dedicated page(s); never mix with preceding or following tests
                $block['page_break_before'] = ($index > 0);
                $currentAvailableSpace = 0;
            } elseif ($neededHeight <= $currentAvailableSpace) {
                $block['page_break_before'] = false;
                $currentAvailableSpace -= $block['height'];
            } else {
                // Does not fit on current page: move the entire block to the next page
                $block['page_break_before'] = ($index > 0);
                $currentAvailableSpace = max(0, $effectivePageHeight - $block['height']);
            }
        }
        unset($block);
    @endphp

    <!-- Render Blocks with Content-Aware Page Distribution -->
    @foreach($reportBlocks as $block)
        @if($block['type'] === 'single_tests_group')
            <div class="page-block {{ $block['page_break_before'] ? 'force-break' : '' }} {{ $block['is_compact'] ? 'compact-profile' : '' }} {{ $block['is_large'] ? 'large-profile' : '' }}">
                <div class="test-header">
                    {{ strtoupper($block['department_name']) }}
                </div>

                <table class="results-table">
                    <thead>
                        <tr>
                            <th style="width: 40%;">Test</th>
                            <th style="width: 20%;">Result</th>
                            <th style="width: 15%;">Unit</th>
                            <th style="width: 25%;">Reference Range</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($block['tests'] as $ot)
                            @foreach($ot->results as $res)
                                @php
                                    $isBold = $checkIsBold($res);
                                    $rangeInfo = $getRangeDetails($res, $ot->test->unit ?? '');
                                @endphp
                                <tr>
                                    <td style="color: #000000; font-weight: normal;">{{ $res->display_name ?: $ot->test->test_name }}</td>
                                    <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px;">{{ $res->value }}</td>
                                    <td style="color: #000000;">{{ $res->display_unit ?: ($ot->test->unit ?: '-') }}</td>
                                    <td style="color: #000000;">{!! $rangeInfo['cell_html'] !!}</td>
                                </tr>
                                @if($rangeInfo['has_detailed_table'])
                                    <tr style="page-break-inside: avoid;">
                                        <td colspan="4" style="padding: 2px 6px 4px 10px; background-color: #fafafa; border-top: none; border-bottom: 1px solid #dcdcdc;">
                                            <div style="font-size: 8px; font-weight: bold; color: #444; margin-top: 1px; margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.3px;">
                                                Reference Ranges &mdash; {{ $res->display_name ?: $ot->test->test_name }}
                                            </div>
                                            <table style="width: 100%; border-collapse: collapse; font-size: 8px; margin-bottom: 2px;">
                                                <thead>
                                                    <tr style="background-color: #ebebeb;">
                                                        <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 22%; font-weight: bold; color: #222; text-align: left;">Gender / Group</th>
                                                        <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 38%; font-weight: bold; color: #222; text-align: left;">Age or Category</th>
                                                        <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 25%; font-weight: bold; color: #222; text-align: left;">Reference Range</th>
                                                        <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 15%; font-weight: bold; color: #222; text-align: left;">Unit</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($rangeInfo['sorted_ranges'] as $r)
                                                        <tr>
                                                            <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_gender }}</td>
                                                            <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_age_or_category }}</td>
                                                            <td style="padding: 2px 4px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">{{ $r->formatted_range }}</td>
                                                            <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $rangeInfo['unit'] }}</td>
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
                @foreach($block['tests'] as $ot)
                    @if(!empty($ot->comments))
                        <div class="test-comments-block" style="margin-top: 3px; padding: 2px 4px; font-size: 8.5px; color: #222;">
                            <span style="font-weight: bold; color: #444;">{{ $ot->test->test_name }} — Comments / Remarks:</span>
                            <span>{{ $ot->comments }}</span>
                        </div>
                    @endif
                @endforeach
            </div>

        @elseif($block['type'] === 'profile_test')
            @php
                $ot = $block['order_test'];
                $reportType = $block['report_type'];
                $testName = $ot->test->test_name;
                $testCode = $ot->test->test_code;
                $hasCodeInName = !empty($testCode) && stripos($testName, $testCode) !== false;
                $displayHeading = $hasCodeInName || empty($testCode) ? $testName : "{$testName} ({$testCode})";
            @endphp
            <div class="page-block {{ $block['page_break_before'] ? 'force-break' : '' }} {{ $block['is_compact'] ? 'compact-profile' : '' }} {{ $block['is_large'] ? 'large-profile' : '' }}">
                <div class="test-header">
                    {{ $displayHeading }}
                    @if(!empty($ot->test->method))
                        <span style="font-size: 9.5px; font-weight: normal; margin-left: 6px; color: #000000;">({{ $ot->test->method }})</span>
                    @endif
                </div>

                @if($reportType === 'matrix')
                    {{-- ===== MATRIX (AGGLUTINATION) PDF RENDERING ===== --}}
                    @php
                        $matrixCols = $ot->test->matrixColumns()->orderBy('display_order')->get();
                        $matrixMap = [];
                        $antigenList = [];
                        foreach($ot->results->sortBy(fn($r) => $r->parameter?->sort_order ?? 0) as $res) {
                            $pid = $res->test_parameter_id;
                            if (!isset($matrixMap[$pid])) {
                                $matrixMap[$pid] = [];
                                $antigenList[$pid] = $res->parameter;
                            }
                            $matrixMap[$pid][$res->matrix_column_id] = $res->value ?? '';
                        }
                    @endphp
                    @if($ot->test->reportSections->isNotEmpty())
                        @foreach($ot->test->reportSections as $sec)
                            <div class="section-header-row" style="padding: 4px 6px; font-weight: bold; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid #888888; margin-bottom: 4px; color: #000000;">
                                {{ $sec->name }}
                            </div>
                        @endforeach
                    @endif
                    <table class="results-table" style="border-collapse: collapse; width: 100%;">
                        <thead>
                            <tr>
                                <th style="width: 35px; text-align: center; font-size: 9.5px;">S.No</th>
                                <th style="text-align: left; font-size: 9.5px;">Antigen</th>
                                @foreach($matrixCols as $col)
                                    <th style="text-align: center; font-size: 9.5px; width: 55px;">{{ $col->header_name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($antigenList as $pid => $param)
                                <tr>
                                    <td style="text-align: center; font-size: 10px; color: #000000;">{{ $param->sort_order ?? '—' }}</td>
                                    <td style="font-weight: bold; font-size: 10.5px; color: #000000;">{{ $param->parameter_name }}</td>
                                    @foreach($matrixCols as $col)
                                        @php
                                            $cellVal = $matrixMap[$pid][$col->id] ?? '';
                                            if ($cellVal !== '') {
                                                $cellVal = str_replace("\u{2212}", '-', $cellVal);
                                            }
                                        @endphp
                                        <td style="text-align: center; font-size: 12px; font-weight: bold; color: #000000;">
                                            {{ $cellVal !== '' ? $cellVal : '-' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                @else
                    {{-- ===== STANDARD / GROUPED PROFILE PDF RENDERING ===== --}}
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
                                if ($res->parameter->reportSection) {
                                    $secOrder   = $res->parameter->reportSection ? (int)$res->parameter->reportSection->display_order : 999998;
                                    $paramOrder = (int)$res->parameter->sort_order;
                                }
                                return $secOrder * 100000 + $paramOrder;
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
                                        @php
                                            $isBold = $checkIsBold($res);
                                            $rangeInfo = $getRangeDetails($res, $res->parameter?->unit ?? ($ot->test->unit ?? ''));
                                        @endphp
                                        <tr>
                                            <td style="color: #000000; font-weight: normal;">{{ $res->display_name }}</td>
                                            <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px;">{{ $res->value }}</td>
                                        </tr>
                                        @if($rangeInfo['has_detailed_table'])
                                            <tr style="page-break-inside: avoid;">
                                                <td colspan="2" style="padding: 2px 6px 4px 10px; background-color: #fafafa; border-top: none; border-bottom: 1px solid #dcdcdc;">
                                                    <div style="font-size: 8px; font-weight: bold; color: #444; margin-top: 1px; margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.3px;">
                                                        Reference Ranges &mdash; {{ $res->display_name }}
                                                    </div>
                                                    <table style="width: 100%; border-collapse: collapse; font-size: 8px; margin-bottom: 2px;">
                                                        <thead>
                                                            <tr style="background-color: #ebebeb;">
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 22%; font-weight: bold; color: #222; text-align: left;">Gender / Group</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 38%; font-weight: bold; color: #222; text-align: left;">Age or Category</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 25%; font-weight: bold; color: #222; text-align: left;">Reference Range</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 15%; font-weight: bold; color: #222; text-align: left;">Unit</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($rangeInfo['sorted_ranges'] as $r)
                                                                <tr>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_gender }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_age_or_category }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">{{ $r->formatted_range }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $rangeInfo['unit'] }}</td>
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
                                        @php
                                            $isBold = $checkIsBold($res);
                                            $rangeInfo = $getRangeDetails($res, $res->parameter?->unit ?? ($ot->test->unit ?? ''));
                                        @endphp
                                        <tr>
                                            <td style="color: #000000; font-weight: normal;">{{ $res->display_name }}</td>
                                            <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px;">{{ $res->value }}</td>
                                            <td style="color: #000000;">{{ $res->display_unit ?: '-' }}</td>
                                            <td style="color: #000000;">{!! $rangeInfo['cell_html'] !!}</td>
                                        </tr>
                                        @if($rangeInfo['has_detailed_table'])
                                            <tr style="page-break-inside: avoid;">
                                                <td colspan="4" style="padding: 2px 6px 4px 10px; background-color: #fafafa; border-top: none; border-bottom: 1px solid #dcdcdc;">
                                                    <div style="font-size: 8px; font-weight: bold; color: #444; margin-top: 1px; margin-bottom: 2px; text-transform: uppercase; letter-spacing: 0.3px;">
                                                        Reference Ranges &mdash; {{ $res->display_name }}
                                                    </div>
                                                    <table style="width: 100%; border-collapse: collapse; font-size: 8px; margin-bottom: 2px;">
                                                        <thead>
                                                            <tr style="background-color: #ebebeb;">
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 22%; font-weight: bold; color: #222; text-align: left;">Gender / Group</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 38%; font-weight: bold; color: #222; text-align: left;">Age or Category</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 25%; font-weight: bold; color: #222; text-align: left;">Reference Range</th>
                                                                <th style="padding: 2px 4px; border: 1px solid #cccccc; width: 15%; font-weight: bold; color: #222; text-align: left;">Unit</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($rangeInfo['sorted_ranges'] as $r)
                                                                <tr>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_gender }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $r->display_age_or_category }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; font-weight: bold; color: #111;">{{ $r->formatted_range }}</td>
                                                                    <td style="padding: 2px 4px; border: 1px solid #e0e0e0; color: #111;">{{ $rangeInfo['unit'] }}</td>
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
                        @endif
                    </table>
                @endif

                @if(!empty($ot->comments))
                    <div class="test-comments-block" style="margin-top: 4px; padding: 3px 4px; font-size: 8.5px; color: #222; border-left: 2px solid #555;">
                        <span style="font-weight: bold; color: #444;">Comments / Remarks:</span>
                        <span>{{ $ot->comments }}</span>
                    </div>
                @endif
            </div>
        @endif
    @endforeach

    <!-- Pathologist remarks comments block -->
    @if($comment)
        <div class="comments-box">
            <div class="comments-box-title">Pathologist Remarks</div>
            <div class="comments-box-content">{{ $comment }}</div>
        </div>
    @endif

    <div class="end-report-text">*** END OF REPORT ***</div>

    <!-- Signatures & Verification Section -->
    <table style="width: 100%; margin-top: 25px; page-break-inside: avoid; border: none;">
        <tr>
            <!-- Left: QR Code Verification -->
            <td style="width: 40%; vertical-align: bottom;">
                @if(\App\Models\Setting::get('report_show_qr_code', '1') == '1')
                    @php
                        $verifyUrl = url('/portal');
                        $qrData = \App\Services\QrCodeService::pngDataUri($verifyUrl, 4, 1);
                    @endphp
                    <div style="display: inline-block; text-align: center; border: 1px solid #cccccc; padding: 4px; background: #ffffff;">
                        <img src="{{ $qrData }}" style="width: 58px; height: 58px; display: block;" alt="QR Verification">
                        <div style="font-size: 7px; font-weight: bold; color: #555; margin-top: 2px; text-transform: uppercase;">Scan to Verify</div>
                    </div>
                @endif
            </td>

            <!-- Right: Pathologist Signature -->
            <td style="width: 60%; vertical-align: bottom; text-align: right;">
                @if(\App\Models\Setting::get('report_show_signature', '1') == '1' && \App\Models\Setting::get('report_signature_enabled', '1') == '1')
                    @php
                        $sigPath = \App\Models\Setting::get('signatory_signature');
                    @endphp
                    <div style="display: inline-block; text-align: center; min-width: 180px;">
                        @if($sigPath && file_exists(public_path('storage/' . $sigPath)))
                            <img src="{{ public_path('storage/' . $sigPath) }}" style="max-height: 45px; max-width: 150px; display: block; margin: 0 auto 3px auto;" alt="Signature">
                        @else
                            <div style="height: 35px;"></div>
                        @endif
                        <div style="border-top: 1px solid #333333; padding-top: 3px; font-size: 11px; font-weight: bold; color: #000000;">
                            {{ \App\Models\Setting::get('signatory_name', 'Dr. Authorized Signatory') }}
                        </div>
                        <div style="font-size: 9px; color: #555555;">
                            {{ \App\Models\Setting::get('signatory_designation', 'Consultant Pathologist') }}
                        </div>
                    </div>
                @endif
            </td>
        </tr>
    </table>

</body>
</html>
