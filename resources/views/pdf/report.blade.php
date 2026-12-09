<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="utf-8">
    <title>Pathology Report - {{ $order->order_number }}</title>
    @php
        $settingsMap = $reportSettings ?? \App\Models\Setting::pluck('value', 'key')->all();
        $getSetting = static function (string $key, $default = null) use ($settingsMap) {
            return array_key_exists($key, $settingsMap) && $settingsMap[$key] !== null && $settingsMap[$key] !== ''
                ? $settingsMap[$key]
                : $default;
        };

        $rawHeaderStyle = $headerStyle ?? request('header_style') ?? $getSetting('report_header_style', 'letterhead_report');
        if (in_array($rawHeaderStyle, ['without_header', 'letterhead', 'none'], true)) {
            $effectiveHeaderStyle = 'without_header';
        } elseif (in_array($rawHeaderStyle, ['with_header', 'standard'], true)) {
            $effectiveHeaderStyle = 'standard';
        } else {
            $effectiveHeaderStyle = 'letterhead_report';
        }

        $showPatientInfo = $getSetting('report_show_patient_info', '1') == '1';
        $showDoctorInfo = $getSetting('report_show_doctor_info', '1') == '1';
        $showRefRange = $getSetting('report_show_ref_range', '1') == '1';
        $boldAbnormalSetting = $getSetting('report_bold_abnormal', '1') == '1';

        // Header & Footer visibility
        $headerEnabled = ($effectiveHeaderStyle !== 'without_header') && ($getSetting('report_header_enabled', '1') == '1');
        $footerEnabled = $getSetting('report_footer_enabled', '1') == '1';
        $brandedFooterEnabled = ($effectiveHeaderStyle !== 'without_header') && $footerEnabled;

        $hdrShowLogo = $getSetting('report_header_show_logo', '1') == '1';
        $hdrShowName = $getSetting('report_header_show_name', '1') == '1';
        $hdrShowTagline = $getSetting('report_header_show_tagline', '1') == '1';
        $hdrShowAddress = $getSetting('report_header_show_address', '1') == '1';
        $hdrShowPhone = $getSetting('report_header_show_phone', '1') == '1';
        $hdrShowEmail = $getSetting('report_header_show_email', '1') == '1';
        $hdrShowWebsite = $getSetting('report_header_show_website', '1') == '1';
        $hdrShowRegNo = $getSetting('report_header_show_reg_number', '1') == '1';
        $hdrShowAccent = $getSetting('report_header_show_accent_line', '1') == '1';
        $hdrShowDivider = $getSetting('report_header_show_vertical_divider', '1') == '1';

        $ftrShowContact = $getSetting('report_footer_show_contact', '0') == '1';
        $ftrShowDisclaimer = $getSetting('report_footer_show_disclaimer', '1') == '1';
        $ftrShowAccent = $getSetting('report_footer_show_accent_line', '1') == '1';
        $ftrShowPageNo = $getSetting('report_footer_show_page_number', '1') == '1';
        $ftrShowEndOfReport = $getSetting('report_footer_show_end_of_report', '1') == '1';

        // Appearance & Template
        $selectedTemplate = $getSetting('report_letterhead_template', 'corporate_medical');
        $headerAccentColor = $getSetting('report_header_accent_color', '#0f4c81') ?: '#0f4c81';
        $headerBgColor = $selectedTemplate === 'minimal_medical'
            ? '#ffffff'
            : ($getSetting('report_header_bg_color', '#ffffff') ?: '#ffffff');
        $headerTextColor = $getSetting('report_header_text_color', '#0f172a') ?: '#0f172a';
        $footerAccentColor = $getSetting('report_footer_accent_color', '#0f4c81') ?: '#0f4c81';
        $footerBgColor = $selectedTemplate === 'minimal_medical'
            ? '#ffffff'
            : ($getSetting('report_footer_bg_color', '#ffffff') ?: '#ffffff');
        $footerTextColor = $getSetting('report_footer_text_color', '#334155') ?: '#334155';
        $logoSizeMm = max(12, min(28, (float) $getSetting('report_logo_size', 21)));
        $configuredHeaderHeightMm = max(25, min(60, (float) $getSetting('report_header_height', 34)));
        $configuredFooterHeightMm = max(8, min(30, (float) $getSetting('report_footer_height', 12)));

        // Custom Header & Footer Artwork
        $customHeaderImage = $getSetting('report_custom_header_image');
        $customFooterImage = $getSetting('report_custom_footer_image');
        $customHeaderHeightMm = max(15, min(70, (float) $getSetting('report_custom_header_height', 40)));
        $customFooterHeightMm = max(10, min(45, (float) $getSetting('report_custom_footer_height', 20)));
        $useCustomHeader = $headerEnabled
            && $effectiveHeaderStyle === 'letterhead_report'
            && $getSetting('report_custom_header_enabled', '0') === '1'
            && !empty($customHeaderImage)
            && (\Illuminate\Support\Facades\Storage::disk('public')->exists($customHeaderImage) || file_exists(public_path('storage/' . $customHeaderImage)));
        $useCustomFooter = $brandedFooterEnabled
            && $effectiveHeaderStyle === 'letterhead_report'
            && $getSetting('report_custom_footer_enabled', '0') === '1'
            && !empty($customFooterImage)
            && (\Illuminate\Support\Facades\Storage::disk('public')->exists($customFooterImage) || file_exists(public_path('storage/' . $customFooterImage)));

        $resolveArtworkSrc = function (?string $relPath): ?string {
            if (empty($relPath)) {
                return null;
            }
            $absPath = \Illuminate\Support\Facades\Storage::disk('public')->exists($relPath)
                ? \Illuminate\Support\Facades\Storage::disk('public')->path($relPath)
                : public_path('storage/' . $relPath);
            if (!file_exists($absPath)) {
                return null;
            }
            if (strtolower(pathinfo($absPath, PATHINFO_EXTENSION)) === 'svg') {
                $svg = @file_get_contents($absPath);
                return $svg !== false ? ('data:image/svg+xml;base64,' . base64_encode($svg)) : null;
            }
            return $absPath;
        };

        // QR & Signature
        $qrUrl = null;
        if ($getSetting('report_show_qr_code', '1') == '1' && $getSetting('report_online_access_enabled', '1') == '1') {
            if (!empty($isTestPrint)) {
                $qrUrl = route('reports.index');
            } else {
                $qrUrl = app(\App\Services\ReportShareService::class)->getOrCreateQrAccessUrl($order, $report ?? null);
            }
        }
        $qrEnabled = !empty($qrUrl);
        $qrSizeMm = max(15, min(45, (float) $getSetting('report_qr_size', 21)));
        $qrCaption = $getSetting('report_qr_caption', 'Scan for Report') ?: 'Scan for Report';
        $qrCaptionPos = $getSetting('report_qr_caption_position', 'below');
        $qrPlacement = $getSetting('report_qr_placement', 'bottom_left');
        $qrPages = $getSetting('report_qr_pages', 'final_only');

        // Independent Doctor Info & Signature Image resolution
        $doctorBlockEnabled = $getSetting('report_show_signature', '1') == '1';
        $sigImageEnabled = $doctorBlockEnabled
            && ($getSetting('report_sig_show_image', '1') == '1')
            && ($getSetting('report_signature_enabled', '1') == '1');
        $sigShowName = $getSetting('report_sig_show_name', '1') == '1';
        $sigShowQual = $getSetting('report_sig_show_qualification', '1') == '1';
        $sigShowDesig = $getSetting('report_sig_show_designation', '1') == '1';
        $sigShowRegNo = $getSetting('report_sig_show_reg_number', '1') == '1';
        $sigShowLabel = $getSetting('report_sig_show_label', '1') == '1';

        $sigPath = $getSetting('signatory_signature');
        $sigName = trim((string) $getSetting('signatory_name', ''));
        if ($sigName === '' && isset($pathologist) && !empty($pathologist->name)) {
            $sigName = trim((string) $pathologist->name);
        }
        $sigQual = trim((string) $getSetting('signatory_qualification', ''));
        $sigDesig = trim((string) $getSetting('signatory_designation', ''));
        if ($sigDesig === '' && isset($pathologist) && !empty($pathologist->designation)) {
            $sigDesig = trim((string) $pathologist->designation);
        }
        $sigReg = trim((string) $getSetting('signatory_reg_number', ''));

        $hasDoctorText = ($sigShowName && $sigName !== '')
            || ($sigShowQual && $sigQual !== '')
            || ($sigShowDesig && $sigDesig !== '')
            || ($sigShowRegNo && $sigReg !== '');
        $sigEnabled = $doctorBlockEnabled && ($hasDoctorText || ($sigImageEnabled && !empty($sigPath)));

        // Dynamic Lab Branding
        $labName = $getSetting('lab_name') ?: $getSetting('site_title') ?: 'Laboratory';
        $labTagline = $getSetting('report_tagline') ?: $getSetting('lab_tagline', '');
        $labAddressParts = array_filter([
            $getSetting('lab_address', ''),
            $getSetting('lab_city', ''),
            $getSetting('lab_state', ''),
        ]);
        $labAddressLine = implode(', ', $labAddressParts);
        if ($getSetting('lab_pincode')) {
            $labAddressLine .= ($labAddressLine ? ' - ' : '') . $getSetting('lab_pincode');
        }
        $labPhone = $getSetting('lab_phone', '');
        $labEmail = $getSetting('lab_email', '');
        $labWebsite = $getSetting('lab_website', '');
        $labRegNo = $getSetting('lab_reg_number', '');
        $repLogo = $getSetting('report_logo') ?: $getSetting('lab_logo');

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

        $showInterpretation = $getSetting('report_show_interpretation', '1') == '1';
        $resolveInterpretation = function($res) use ($showInterpretation, $gender, $age) {
            if (!$showInterpretation) {
                return null;
            }
            if ($res instanceof \App\Models\Result) {
                if (!empty($res->interpretation_conflict)) {
                    return null;
                }
                if (!empty($res->interpretation)) {
                    // Check if auto interpretation is still enabled
                    $enabled = true;
                    if ($res->test_parameter_id && $res->parameter) {
                        $enabled = $res->parameter->parameter_test_id && $res->parameter->parameterTest
                            ? (bool) ($res->parameter->parameterTest->auto_interpretation_enabled ?? true)
                            : (bool) ($res->parameter->auto_interpretation_enabled ?? true);
                    } elseif ($res->orderTest && $res->orderTest->test) {
                        $enabled = (bool) ($res->orderTest->test->auto_interpretation_enabled ?? true);
                    }
                    return $enabled ? $res->interpretation : null;
                }
                $eval = \App\Services\InterpretationService::evaluateForResult($res, $res->value, $gender, $age);
                return $eval['matched'] ? $eval['label'] : null;
            }
            return !empty($res->interpretation) ? $res->interpretation : null;
        };

        $configuredTopOffset = (float)$getSetting('print_top_offset', 45);
        $configuredBottomOffset = (float)$getSetting('print_bottom_offset', 30);
        $leftOffsetMm = (float)$getSetting('print_left_offset', 11);
        $rightOffsetMm = (float)$getSetting('print_right_offset', 11);

        // Permanent reserved QR & Doctor Signature zone height (never reclaimed when disabled)
        $reservedQrSigZoneMm = 28;

        // Header height & margin geometry
        $demographicsMm = $showPatientInfo ? 26 : 4;

        if ($effectiveHeaderStyle === 'without_header') {
            // Pre-printed physical stationery clearance: top offset preserved, permanent bottom zone reserved
            $pageMarginTopMm = $configuredTopOffset + $demographicsMm + 6;
            $headerTopOffsetMm = -($demographicsMm + 4);
            $bottomOffsetMm = max($configuredBottomOffset, $reservedQrSigZoneMm + 12);
        } else {
            if ($useCustomHeader) {
                $activeHeaderMm = $customHeaderHeightMm;
            } elseif ($headerEnabled) {
                $activeHeaderMm = $effectiveHeaderStyle === 'letterhead_report'
                    ? ($selectedTemplate === 'minimal_medical' ? min($configuredHeaderHeightMm, 26) : $configuredHeaderHeightMm)
                    : 19;
            } else {
                $activeHeaderMm = 0;
            }
            $pageMarginTopMm = $activeHeaderMm + $demographicsMm + 9;
            $headerTopOffsetMm = -($pageMarginTopMm - 8);
            $pageNumberRowMm = ($brandedFooterEnabled && $ftrShowPageNo) ? 4.5 : 0;
            $activeFooterMm = $useCustomFooter
                ? ($customFooterHeightMm + ($ftrShowDisclaimer ? 6 : 2) + $pageNumberRowMm)
                : ($footerEnabled ? max($configuredFooterHeightMm, 12) + $pageNumberRowMm : 12);
            $bottomOffsetMm = $reservedQrSigZoneMm + $activeFooterMm + 4;
        }

        $sampleTypesMap = [];
        foreach ($order->orderTests as $ot) {
            if ($ot->result_status === 'cancelled') {
                continue;
            }
            $rawSample = trim((string) ($ot->test->sample_type ?? ''));
            if ($rawSample !== '') {
                foreach (explode(',', $rawSample) as $part) {
                    $cleanPart = trim($part);
                    if ($cleanPart !== '') {
                        $lowerKey = mb_strtolower($cleanPart);
                        if (!isset($sampleTypesMap[$lowerKey])) {
                            $sampleTypesMap[$lowerKey] = $cleanPart;
                        }
                    }
                }
            }
        }
        $sampleTypes = array_values($sampleTypesMap);
        if (empty($sampleTypes)) {
            $sampleTypes[] = 'Blood'; // default fallback
        }
        $sampleTypeString = implode(', ', $sampleTypes);
    @endphp
    <style>
        @page {
            size: {{ strtolower($getSetting('print_paper_size', 'A4')) }} {{ $getSetting('print_orientation', 'portrait') }};
            margin-top: {{ $pageMarginTopMm }}mm;
            margin-bottom: {{ $bottomOffsetMm }}mm;
            margin-left: {{ $leftOffsetMm }}mm;
            margin-right: {{ $rightOffsetMm }}mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: {{ $getSetting('print_font_size', '10') }}pt;
            color: #000000;
            line-height: {{ $getSetting('print_line_height', '1.35') }};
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
            margin-top: 2px;
            margin-bottom: 2px;
        }
        .report-title {
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #000000;
            border-bottom: 1.5px solid #000000;
            padding-bottom: 1px;
            display: inline-block;
        }
        .test-header {
            font-size: 11.5px;
            font-weight: bold;
            margin-top: 4px;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #000000;
            border-bottom: 1px solid #000000;
            padding-bottom: 2px;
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
            vertical-align: top;
            font-size: 10.5px;
            color: #000000;
            word-wrap: break-word;
            overflow-wrap: break-word;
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
            bottom: -{{ max(3, (float)$bottomOffsetMm - 3) }}mm;
            left: 0;
            right: 0;
            font-size: 8.2pt;
            color: #334155;
        }
        @if($getSetting('report_watermark'))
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
    @if($getSetting('report_watermark') && file_exists(public_path('storage/' . $getSetting('report_watermark'))))
    <div class="watermark">
        <img src="{{ public_path('storage/' . $getSetting('report_watermark')) }}" alt="Watermark">
    </div>
    @endif

    <!-- Repeating Page Header (repeats on every page) -->
    <header class="report-header">
        @if($headerEnabled && $effectiveHeaderStyle === 'letterhead_report')
            @if($useCustomHeader)
                @php $customHdrSrc = $resolveArtworkSrc($customHeaderImage); @endphp
                @if($customHdrSrc)
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 4px;">
                        <tr>
                            <td style="text-align: center; vertical-align: middle; padding: 0;">
                                <img src="{{ $customHdrSrc }}" style="max-width: 100%; max-height: {{ $customHeaderHeightMm }}mm; width: auto; height: auto; display: block; margin: 0 auto;" alt="Custom Letterhead Header">
                            </td>
                        </tr>
                    </table>
                @endif
            @else
                @php
                    $regDisplay = '';
                    if (!empty($labRegNo)) {
                        $trimmedReg = trim($labRegNo);
                        $regDisplay = preg_match('/^reg(\.|istration)?\s*(no\.?|#|:)/i', $trimmedReg)
                            ? $trimmedReg
                            : 'Reg. No: ' . $trimmedReg;
                    }
                @endphp

                @if($selectedTemplate === 'classic_medical')
                    <!-- Template 01: Classic Medical -->
                    <div style="background-color: {{ $headerBgColor }};">
                        @if($hdrShowAccent)
                            <div style="height: 3px; background-color: {{ $headerAccentColor }}; margin-bottom: 5px;"></div>
                        @endif
                        <table style="width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #1e293b; margin-bottom: 4px; background-color: {{ $headerBgColor }};">
                            <tr>
                                @if($hdrShowLogo && $repLogo && file_exists(public_path('storage/' . $repLogo)))
                                    <td style="width: {{ $logoSizeMm + 5 }}mm; vertical-align: middle; padding: 3px 10px 6px 2px;">
                                        <img src="{{ public_path('storage/' . $repLogo) }}" style="max-height: {{ $logoSizeMm }}mm; max-width: {{ $logoSizeMm * 2 }}mm; width: auto; height: auto; display: block;" alt="Logo">
                                    </td>
                                @endif
                                <td style="vertical-align: middle; padding: 3px 2px 6px 2px;">
                                    @if($hdrShowName)
                                        <div style="font-size: 16.5pt; font-weight: bold; text-transform: uppercase; color: {{ $headerTextColor }}; line-height: 1.15; letter-spacing: 0.3px; word-wrap: break-word;">
                                            {{ $labName }}
                                        </div>
                                    @endif
                                    @if($hdrShowTagline && !empty($labTagline))
                                        <div style="font-size: 8.5pt; color: {{ $headerTextColor }}; opacity: 0.85; margin-top: 2px; line-height: 1.25; word-wrap: break-word;">
                                            {{ $labTagline }}
                                        </div>
                                    @endif
                                    @if($hdrShowAddress && !empty($labAddressLine))
                                        <div style="font-size: 8.5pt; color: {{ $headerTextColor }}; opacity: 0.82; margin-top: 2px; line-height: 1.3; word-wrap: break-word;">
                                            {{ $labAddressLine }}
                                        </div>
                                    @endif
                                    @php
                                        $classicContactLine = array_filter([
                                            ($hdrShowPhone && !empty($labPhone)) ? 'Tel: ' . $labPhone : null,
                                            ($hdrShowEmail && !empty($labEmail)) ? 'Email: ' . $labEmail : null,
                                            ($hdrShowWebsite && !empty($labWebsite)) ? $labWebsite : null,
                                        ]);
                                    @endphp
                                    @if(!empty($classicContactLine))
                                        <div style="font-size: 8.5pt; color: {{ $headerTextColor }}; opacity: 0.82; margin-top: 1px; line-height: 1.3; word-wrap: break-word;">
                                            {{ implode('  |  ', $classicContactLine) }}
                                        </div>
                                    @endif
                                    @if($hdrShowRegNo && !empty($regDisplay))
                                        <div style="font-size: 8pt; color: {{ $headerTextColor }}; opacity: 0.78; margin-top: 1px; line-height: 1.25;">
                                            {{ $regDisplay }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                @elseif($selectedTemplate === 'minimal_medical')
                    <!-- Template 03: Minimal Medical (Ink-Efficient) -->
                    <table style="width: 100%; border-collapse: collapse; border-bottom: 0.75px solid #94a3b8; margin-bottom: 4px; background-color: #ffffff;">
                        <tr>
                            <td style="width: 58%; vertical-align: middle; padding: 2px 8px 4px 0;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tr>
                                        @if($hdrShowLogo && $repLogo && file_exists(public_path('storage/' . $repLogo)))
                                            <td style="width: {{ min(20, $logoSizeMm) + 3 }}mm; vertical-align: middle; padding-right: 6px;">
                                                <img src="{{ public_path('storage/' . $repLogo) }}" style="max-height: {{ min(20, $logoSizeMm) }}mm; max-width: 36mm; width: auto; height: auto; display: block;" alt="Logo">
                                            </td>
                                        @endif
                                        <td style="vertical-align: middle;">
                                            @if($hdrShowName)
                                                <div style="font-size: 16pt; font-weight: bold; color: {{ $headerTextColor }}; line-height: 1.15; word-wrap: break-word;">
                                                    {{ $labName }}
                                                </div>
                                            @endif
                                            @if($hdrShowTagline && !empty($labTagline))
                                                <div style="font-size: 8pt; color: #475569; margin-top: 1px; word-wrap: break-word;">{{ $labTagline }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </td>
                            <td style="width: 42%; vertical-align: middle; text-align: right; padding: 2px 0 4px 8px; font-size: 8pt; line-height: 1.3; color: #334155; word-wrap: break-word;">
                                @if($hdrShowAddress && !empty($labAddressLine))<div style="word-wrap: break-word;">{{ $labAddressLine }}</div>@endif
                                @if($hdrShowPhone && !empty($labPhone))<div>Tel: {{ $labPhone }}</div>@endif
                                @if($hdrShowEmail && !empty($labEmail))<div>{{ $labEmail }}</div>@endif
                                @if($hdrShowWebsite && !empty($labWebsite))<div>{{ $labWebsite }}</div>@endif
                                @if($hdrShowRegNo && !empty($regDisplay))<div>{{ $regDisplay }}</div>@endif
                            </td>
                        </tr>
                    </table>
                @else
                    <!-- Template 02: Corporate Medical (Two-Column) -->
                    <div style="background-color: {{ $headerBgColor }};">
                        @if($hdrShowAccent)
                            <div style="height: 2.5px; background-color: {{ $headerAccentColor }}; margin-bottom: 4px;"></div>
                        @endif
                        <table style="width: 100%; border-collapse: collapse; border-bottom: 1.5px solid #1e293b; margin-bottom: 4px; background-color: {{ $headerBgColor }};">
                            <tr>
                                <!-- Left Section: Laboratory Branding (55%) -->
                                <td style="width: 55%; vertical-align: middle; padding: 3px 10px 5px 2px;">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        <tr>
                                            @if($hdrShowLogo && $repLogo && file_exists(public_path('storage/' . $repLogo)))
                                                <td style="width: {{ $logoSizeMm + 3 }}mm; vertical-align: middle; padding-right: 8px;">
                                                    <img src="{{ public_path('storage/' . $repLogo) }}" style="max-height: {{ $logoSizeMm }}mm; max-width: {{ $logoSizeMm * 2 }}mm; width: auto; height: auto; display: block;" alt="Logo">
                                                </td>
                                            @endif
                                            <td style="vertical-align: middle;">
                                                @if($hdrShowName)
                                                    <div style="font-size: 16.5pt; font-weight: bold; text-transform: uppercase; color: {{ $headerTextColor }}; line-height: 1.15; letter-spacing: 0.2px; word-wrap: break-word;">
                                                        {{ $labName }}
                                                    </div>
                                                @endif
                                                @if($hdrShowTagline && !empty($labTagline))
                                                    <div style="font-size: 8.5pt; color: {{ $headerTextColor }}; opacity: 0.85; margin-top: 2px; line-height: 1.25; word-wrap: break-word;">
                                                        {{ $labTagline }}
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                                <!-- Right Section: Laboratory Information (45%) -->
                                <td style="width: 45%; vertical-align: middle; text-align: right; padding: 3px 2px 5px 10px; {{ $hdrShowDivider ? 'border-left: 1px solid #cbd5e1;' : '' }} font-size: 8.5pt; line-height: 1.35; color: {{ $headerTextColor }}; word-wrap: break-word;">
                                    @if($hdrShowAddress && !empty($labAddressLine))
                                        <div style="word-wrap: break-word;">{{ $labAddressLine }}</div>
                                    @endif
                                    @if($hdrShowPhone && !empty($labPhone))
                                        <div><strong>Tel:</strong> {{ $labPhone }}</div>
                                    @endif
                                    @if($hdrShowEmail && !empty($labEmail))
                                        <div><strong>Email:</strong> {{ $labEmail }}</div>
                                    @endif
                                    @if($hdrShowWebsite && !empty($labWebsite))
                                        <div><strong>Web:</strong> {{ $labWebsite }}</div>
                                    @endif
                                    @if($hdrShowRegNo && !empty($regDisplay))
                                        <div>{{ $regDisplay }}</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                @endif
            @endif
        @elseif($headerEnabled && $effectiveHeaderStyle === 'standard')
            <table style="width: 100%; border-bottom: 1.5px solid #000000; margin-bottom: 4px; padding-bottom: 3px; background-color: {{ $headerBgColor }};">
                <tr>
                    <td style="width: 22%; vertical-align: middle;">
                        @if($hdrShowLogo && $repLogo && file_exists(public_path('storage/' . $repLogo)))
                            <img src="{{ public_path('storage/' . $repLogo) }}" style="max-height: {{ min(15, $logoSizeMm) }}mm; width: auto; height: auto; max-width: 34mm;" alt="Logo">
                        @endif
                    </td>
                    <td style="width: 78%; vertical-align: middle; text-align: right;">
                        @if($hdrShowName)
                            <div style="font-size: 16pt; font-weight: bold; text-transform: uppercase; color: #000000; line-height: 1.15;">
                                {{ $labName }}
                            </div>
                        @endif
                        @if($hdrShowAddress && !empty($labAddressLine))
                            <div style="font-size: 8.5pt; color: #333333; margin-top: 1px;">{{ $labAddressLine }}</div>
                        @endif
                        <div style="font-size: 8.5pt; color: #475569; margin-top: 1px;">
                            @if($hdrShowPhone && !empty($labPhone))Phone: {{ $labPhone }}@endif
                            @if($hdrShowPhone && !empty($labPhone) && $hdrShowEmail && !empty($labEmail)) | @endif
                            @if($hdrShowEmail && !empty($labEmail))Email: {{ $labEmail }}@endif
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
                <td class="value">{{ $showDoctorInfo ? ($order->collectionCentre->name ?? 'Main Diagnostic Lab') : '—' }}</td>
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
                <td class="value">{{ $showDoctorInfo ? ($order->referralPartner->name ?? 'Self') : '—' }}</td>
                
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

    <!-- Branded Footer (repeats on every page when enabled) -->
    @php
        $reportFooterText = $getSetting('report_footer') ?: 'This is an electronically verified laboratory report. Clinical correlation is advised.';
        $footerContactParts = array_filter([
            !empty($labPhone) ? 'Tel: ' . $labPhone : null,
            !empty($labEmail) ? $labEmail : null,
            !empty($labWebsite) ? $labWebsite : null,
        ]);
        $footerContactLine = implode('  |  ', $footerContactParts);
    @endphp
    @if($brandedFooterEnabled)
        <footer class="page-footer">
            @if($useCustomFooter)
                @php $customFtrSrc = $resolveArtworkSrc($customFooterImage); @endphp
                @if($customFtrSrc)
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 2px;">
                        <tr>
                            <td style="text-align: center; vertical-align: middle; padding: 0;">
                                <img src="{{ $customFtrSrc }}" style="max-width: 100%; max-height: {{ $customFooterHeightMm }}mm; width: auto; height: auto; display: block; margin: 0 auto;" alt="Custom Letterhead Footer">
                            </td>
                        </tr>
                    </table>
                @endif
                @if($ftrShowDisclaimer && !empty($reportFooterText))
                    <div style="font-size: 8.2pt; color: #475569; text-align: center; line-height: 1.25;">
                        {{ $reportFooterText }}
                    </div>
                @endif
                @if($brandedFooterEnabled && $ftrShowPageNo)
                    <div style="height: 12pt; line-height: 12pt; margin-top: 2px;"></div>
                @endif
            @else
                <div style="{{ $brandedFooterEnabled ? ($selectedTemplate === 'minimal_medical' ? 'border-top: 0.75px solid #cbd5e1; padding: 3px 2px 0 2px; background-color: #ffffff;' : 'border-top: 0.75px solid #cbd5e1; padding: 3px 4px 0 4px; background-color: ' . $footerBgColor . ';') : 'padding-top: 2px;' }}">
                    @if($brandedFooterEnabled && $ftrShowContact && !empty($footerContactLine))
                        <div style="font-size: 8.2pt; color: {{ $footerTextColor }}; text-align: center; margin-bottom: 2px; line-height: 1.25;">
                            {{ $footerContactLine }}
                        </div>
                    @endif
                    @if($ftrShowDisclaimer && !empty($reportFooterText))
                        <div style="font-size: 8.2pt; color: {{ $footerTextColor }}; opacity: 0.92; text-align: center; line-height: 1.25;">
                            {{ $reportFooterText }}
                        </div>
                    @endif
                    @if($brandedFooterEnabled && $ftrShowPageNo)
                        <!-- Dedicated row for right-aligned Page X of Y above bottom accent line -->
                        <div style="height: 12pt; line-height: 12pt; margin-top: 2px;"></div>
                    @endif
                    @if($brandedFooterEnabled && $ftrShowAccent && $selectedTemplate !== 'minimal_medical')
                        <div style="height: 2px; background-color: {{ $footerAccentColor }}; margin-top: 2px;"></div>
                    @endif
                </div>
            @endif
        </footer>
    @endif

    @if($qrEnabled)
        @php
            $qrFixedData = \App\Services\QrCodeService::pngDataUri($qrUrl, 5, 2);
        @endphp
        <!-- Fixed QR Code (Bottom-Left of Every Page inside Permanently Reserved Zone) -->
        <div style="position: fixed; bottom: -{{ $reservedQrSigZoneMm }}mm; left: 0; text-align: center; background: #ffffff;">
            <img src="{{ $qrFixedData }}" style="width: {{ $qrSizeMm }}mm; height: {{ $qrSizeMm }}mm; display: block; margin: 0 auto;" alt="QR Report Access">
            <div style="font-size: 8pt; font-weight: bold; color: #1e293b; margin-top: 2px; text-align: center; line-height: 1.2;">
                {{ $qrCaption }}
            </div>
        </div>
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

        // QR & Doctor Signature are in the fixed @page bottom margin; body flow only budgets End of Report + Pathologist Remarks
        $footerHeightPt = 22;
        if (!empty($comment)) {
            $footerHeightPt += 30 + (max(1, (int)ceil(mb_strlen((string)$comment) / 85)) * 13);
        }

        $estimateBlockHeight = function(array $otList, bool $isSingleGroup, bool $compact = false) use ($resolveInterpretation): float {
            $headerPt = $compact ? 20.0 : 28.0;
            $theadPt = $compact ? 16.0 : 21.0;
            $cellPadPt = $compact ? 6.0 : 8.5;
            $linePt = $compact ? 10.5 : 13.0;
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
                        $contentPt += $cellPadPt + $linePt;
                    } else {
                        $sortedOtResults = $ot->results->sortBy(function ($r) {
                            $secOrder = 999999;
                            $paramOrder = 999999;
                            if ($r->parameter) {
                                $secOrder = $r->parameter->reportSection ? (int) $r->parameter->reportSection->display_order : 999998;
                                $paramOrder = (int) $r->parameter->sort_order;
                            }
                            return $secOrder * 100000 + $paramOrder;
                        });
                        foreach ($sortedOtResults as $res) {
                            $sec = $res->display_section ?? '';
                            if (!$isSingleGroup && $sec !== '' && !isset($seenSections[$sec])) {
                                $seenSections[$sec] = true;
                                $contentPt += $sectionPt;
                            }

                            $nameText = (string)($res->display_name ?: ($ot->test->test_name ?? ''));
                            $nameLines = max(1, (int)ceil(mb_strlen($nameText) / 27));
                            $interpText = $resolveInterpretation($res);
                            if ($interpText !== null && $interpText !== '') {
                                $nameLines += max(1, (int)ceil((mb_strlen($interpText) + 16) / 27));
                            }

                            $prepared = \App\Services\ReferenceRangeFormatter::prepare($res, $res->normal_range ?: null);
                            $rangeLines = $prepared['line_count'];

                            $rowLines = max($nameLines, $rangeLines);
                            $rowPt = $cellPadPt + ($rowLines * $linePt);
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
                            <th style="width: {{ $showRefRange ? '33%' : '73%' }};">Test Name</th>
                            <th style="width: 14%;">Result</th>
                            <th style="width: 13%;">Unit</th>
                            @if($showRefRange)
                                <th style="width: 40%;">Reference Range</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($block['tests'] as $ot)
                            @foreach($ot->results as $res)
                                @php
                                    $isBold = $checkIsBold($res);
                                    $matchedInterp = $resolveInterpretation($res);
                                @endphp
                                <tr>
                                    <td style="color: #000000; font-weight: normal; vertical-align: top;">
                                        {{ $res->display_name ?: $ot->test->test_name }}
                                        @if($matchedInterp)
                                            <div style="font-size: 8.5px; color: #334155; font-weight: normal; margin-top: 2px;">Interpretation: {{ $matchedInterp }}</div>
                                        @endif
                                    </td>
                                    <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px; vertical-align: top;">{{ $res->value }}</td>
                                    <td style="color: #000000; vertical-align: top;">{{ $res->display_unit ?: ($ot->test->unit ?: '-') }}</td>
                                    @if($showRefRange)
                                        <td style="color: #000000; vertical-align: top;">
                                            @include('pdf.partials.inline_reference_range', ['res' => $res, 'fallbackRange' => ($res->normal_range !== null && $res->normal_range !== '') ? $res->normal_range : '—'])
                                        </td>
                                    @endif
                                </tr>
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
                                            $matchedInterp = $resolveInterpretation($res);
                                        @endphp
                                        <tr>
                                            <td style="color: #000000; font-weight: normal;">
                                                {{ $res->display_name }}
                                                @if($matchedInterp)
                                                    <div style="font-size: 8.5px; color: #334155; font-weight: normal; margin-top: 2px;">Interpretation: {{ $matchedInterp }}</div>
                                                @endif
                                            </td>
                                            <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px;">{{ $res->value }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        @else
                            <thead>
                                <tr>
                                    <th style="width: {{ $showRefRange ? '33%' : '73%' }};">Parameter / Test Name</th>
                                    <th style="width: 14%;">Result</th>
                                    <th style="width: 13%;">Unit</th>
                                    @if($showRefRange)
                                        <th style="width: 40%;">Reference Range</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupedResults as $secName => $results)
                                    @if($secName)
                                        <tr class="section-header-row"><td colspan="{{ $showRefRange ? 4 : 3 }}">{{ $secName }}</td></tr>
                                    @endif
                                    @foreach($results as $res)
                                        @php
                                            $isBold = $checkIsBold($res);
                                            $matchedInterp = $resolveInterpretation($res);
                                        @endphp
                                        <tr>
                                            <td style="color: #000000; font-weight: normal; vertical-align: top;">
                                                {{ $res->display_name }}
                                                @if($matchedInterp)
                                                    <div style="font-size: 8.5px; color: #334155; font-weight: normal; margin-top: 2px;">Interpretation: {{ $matchedInterp }}</div>
                                                @endif
                                            </td>
                                            <td style="color: #000000; font-weight: {{ $isBold ? 'bold' : 'normal' }}; font-size: 10.5px; vertical-align: top;">{{ $res->value }}</td>
                                            <td style="color: #000000; vertical-align: top;">{{ $res->display_unit ?: '-' }}</td>
                                            @if($showRefRange)
                                                <td style="color: #000000; vertical-align: top;">
                                                    @include('pdf.partials.inline_reference_range', ['res' => $res, 'fallbackRange' => ($res->normal_range !== null && $res->normal_range !== '') ? $res->normal_range : '—'])
                                                </td>
                                            @endif
                                        </tr>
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

    @if($ftrShowEndOfReport)
        <div class="end-report-text">*** END OF REPORT ***</div>
    @endif

    @if($sigEnabled || ($brandedFooterEnabled && $ftrShowPageNo))
        @php
            $sigImgAbsPath = ($sigImageEnabled && $sigPath && file_exists(public_path('storage/' . $sigPath)))
                ? public_path('storage/' . $sigPath)
                : null;
            $sigImgW = 0;
            $sigImgH = 0;
            if ($sigImgAbsPath) {
                $imgDims = @getimagesize($sigImgAbsPath);
                if ($imgDims && $imgDims[0] > 0 && $imgDims[1] > 0) {
                    $maxH = 34.0;
                    $maxW = 130.0;
                    $ratio = min($maxW / $imgDims[0], $maxH / $imgDims[1]);
                    $sigImgW = round($imgDims[0] * $ratio, 2);
                    $sigImgH = round($imgDims[1] * $ratio, 2);
                }
            }
            $sigLines = [];
            if ($sigShowName && $sigName !== '') {
                $sigLines[] = ['text' => $sigName, 'size' => 10.0, 'bold' => true, 'color' => [0.059, 0.090, 0.165], 'gap' => 12];
            }
            if ($sigShowQual && $sigQual !== '') {
                $sigLines[] = ['text' => $sigQual, 'size' => 8.0, 'bold' => false, 'color' => [0.200, 0.255, 0.333], 'gap' => 10];
            }
            if ($sigShowDesig && $sigDesig !== '') {
                $sigLines[] = ['text' => $sigDesig, 'size' => 8.0, 'bold' => false, 'color' => [0.278, 0.333, 0.412], 'gap' => 10];
            }
            if ($sigShowRegNo && $sigReg !== '') {
                $sigRegDisplay = preg_match('/^reg(\.|istration)?\s*(no\.?|#|:)/i', $sigReg)
                    ? $sigReg
                    : 'Reg. No: ' . $sigReg;
                $sigLines[] = ['text' => $sigRegDisplay, 'size' => 7.5, 'bold' => false, 'color' => [0.392, 0.455, 0.545], 'gap' => 9.5];
            }
            if ($sigShowLabel) {
                $sigLines[] = ['text' => 'AUTHORIZED SIGNATORY', 'size' => 7.5, 'bold' => true, 'color' => [0.059, 0.090, 0.165], 'gap' => 9.5];
            }
        @endphp
        <script type="text/php">
            if (isset($pdf)) {
                $rightMarginPt = {{ (float)$rightOffsetMm }} * 2.83465;
                $showPageNo = {{ ($brandedFooterEnabled && $ftrShowPageNo) ? 'true' : 'false' }};
                $showSig = {{ $sigEnabled ? 'true' : 'false' }};
                $sigLinesArr = {!! $sigEnabled ? var_export($sigLines, true) : '[]' !!};
                $sigImgPath = {!! $sigEnabled ? var_export($sigImgAbsPath, true) : 'NULL' !!};
                $sigImgW = {{ $sigEnabled ? (float)$sigImgW : 0 }};
                $sigImgH = {{ $sigEnabled ? (float)$sigImgH : 0 }};

                $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($rightMarginPt, $showPageNo, $showSig, $sigLinesArr, $sigImgPath, $sigImgW, $sigImgH) {
                    if ($showPageNo) {
                        $pFont = $fontMetrics->getFont("DejaVu Sans", "normal");
                        $pSize = 8.0;
                        $pColor = array(0.20, 0.25, 0.33);
                        $pText = "Page {$pageNumber} of {$pageCount}";
                        $pWidth = $fontMetrics->get_text_width($pText, $pFont, $pSize);
                        $pX = $canvas->get_width() - $rightMarginPt - $pWidth;
                        $pY = $canvas->get_height() - 22.0;
                        $canvas->text($pX, $pY, $pText, $pFont, $pSize, $pColor);
                    }

                    if (!$showSig || $pageNumber !== $pageCount) {
                        return;
                    }

                    $lines = is_array($sigLinesArr) ? $sigLinesArr : [];
                    $blockWidth = 140.0;
                    $blockRight = $canvas->get_width() - $rightMarginPt;
                    $blockLeft = $blockRight - $blockWidth;
                    $blockCenter = $blockLeft + ($blockWidth / 2.0);

                    $totalTextH = 0.0;
                    foreach ($lines as $ln) {
                        $totalTextH += $ln['gap'];
                    }
                    // Bottom baseline aligned with QR caption (~60pt above bottom paper edge)
                    $bottomY = $canvas->get_height() - 60.0;
                    $ruleY = $bottomY - $totalTextH - 4.0;

                    if ($sigImgPath && $sigImgW > 0 && $sigImgH > 0 && file_exists($sigImgPath)) {
                        $imgX = $blockCenter - ($sigImgW / 2.0);
                        $imgY = $ruleY - $sigImgH - 3.0;
                        $canvas->image($sigImgPath, $imgX, $imgY, $sigImgW, $sigImgH);
                    }

                    $canvas->line($blockLeft, $ruleY, $blockRight, $ruleY, array(0.20, 0.255, 0.333), 0.75);

                    $currY = $ruleY + 3.0;
                    foreach ($lines as $ln) {
                        $f = $fontMetrics->getFont("DejaVu Sans", !empty($ln['bold']) ? "bold" : "normal");
                        $w = $fontMetrics->get_text_width($ln['text'], $f, $ln['size']);
                        $tx = $blockCenter - ($w / 2.0);
                        $canvas->text($tx, $currY, $ln['text'], $f, $ln['size'], $ln['color']);
                        $currY += $ln['gap'];
                    }
                });
            }
        </script>
    @endif

</body>
</html>
