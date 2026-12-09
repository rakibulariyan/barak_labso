@php
    $headerStyle = \App\Models\Setting::get('report_header_style', 'letterhead_report');
    $selectedTemplate = \App\Models\Setting::get('report_letterhead_template', 'corporate_medical');
    $headerAccent = \App\Models\Setting::get('report_header_accent_color', '#0f4c81');
    $headerBg = \App\Models\Setting::get('report_header_bg_color', '#ffffff');
    $headerText = \App\Models\Setting::get('report_header_text_color', '#0f172a');
    $footerAccent = \App\Models\Setting::get('report_footer_accent_color', '#0f4c81');
    $footerBg = \App\Models\Setting::get('report_footer_bg_color', '#ffffff');
    $footerText = \App\Models\Setting::get('report_footer_text_color', '#334155');
    $customHeaderEnabled = \App\Models\Setting::get('report_custom_header_enabled', '0') === '1';
    $customFooterEnabled = \App\Models\Setting::get('report_custom_footer_enabled', '0') === '1';
    $customHeaderImage = \App\Models\Setting::get('report_custom_header_image');
    $customFooterImage = \App\Models\Setting::get('report_custom_footer_image');
    $labName = \App\Models\Setting::get('lab_name', 'Barak Pathology Lab');
    $labTagline = \App\Models\Setting::get('report_tagline') ?: \App\Models\Setting::get('lab_tagline', 'ISO 15189:2022 Accredited Diagnostic Centre');
    $labAddress = \App\Models\Setting::get('lab_address', '123 Medical Blvd, Health City');
    $labPhone = \App\Models\Setting::get('lab_phone', '+91 98765 43210');
    $labEmail = \App\Models\Setting::get('lab_email', 'contact@baraklab.com');
    $labWebsite = \App\Models\Setting::get('lab_website', '');
    $labReg = \App\Models\Setting::get('lab_reg_number', '');
    $previewLogo = \App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo');
    $sigPreview = \App\Models\Setting::get('signatory_signature');
@endphp

<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-file-medical-alt text-primary mr-2"></i>Report &amp; Letterhead Settings
            </h4>
            <p class="text-muted small mb-0">Select a built-in letterhead template or upload custom header/footer artwork with independent component controls.</p>
        </div>
        <div class="mt-2 mt-sm-0 d-flex flex-wrap align-items-center">
            <button type="button" class="btn btn-outline-danger btn-sm px-3 mr-2 font-weight-bold" id="btnResetReportDefaults" data-reset-url="{{ route('settings.reports.reset') }}">
                <i class="fas fa-undo mr-1"></i> Reset to Default
            </button>
            <a href="{{ route('settings.test-print') }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 mr-2 font-weight-bold">
                <i class="fas fa-download mr-1"></i> Download Test PDF
            </a>
            <button type="button" class="btn btn-outline-info btn-sm px-3 mr-2 font-weight-bold" id="btnOpenReportModal">
                <i class="fas fa-eye mr-1"></i> Live PDF Preview
            </button>
            <button type="submit" form="form-reports" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Settings
            </button>
        </div>
    </div>
</div>

<div id="reportUploadWarnings" class="alert alert-warning d-none small mb-3"></div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" id="form-reports" class="settings-form" data-section="reports">
    @csrf
    <input type="hidden" name="_section" value="reports">
    <input type="hidden" name="report_letterhead_template" id="report_letterhead_template" value="{{ $selectedTemplate }}">

    <!-- Letterhead Templates Gallery -->
    <div class="card settings-card mb-4">
        <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-swatchbook text-primary mr-2"></i>Letterhead Templates</h6>
                <span class="text-muted small">Choose a built-in dynamic design or upload your own custom letterhead artwork (applied to Print with Letterhead)</span>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                @php
                    $templates = [
                        [
                            'id' => 'classic_medical',
                            'name' => 'Template 01 — Classic Medical',
                            'desc' => 'Logo left, lab name & details beside logo, top accent line, crisp divider & compact footer.',
                            'accent' => '#0f4c81',
                            'preview' => 'classic',
                        ],
                        [
                            'id' => 'corporate_medical',
                            'name' => 'Template 02 — Corporate Medical',
                            'desc' => 'Balanced two-column header: branding left (55%) & contact/registration right (45%).',
                            'accent' => '#1e3a8a',
                            'preview' => 'corporate',
                        ],
                        [
                            'id' => 'minimal_medical',
                            'name' => 'Template 03 — Minimal Medical',
                            'desc' => 'Clean, ink-efficient white background with compact branding & hairline borders.',
                            'accent' => '#334155',
                            'preview' => 'minimal',
                        ],
                        [
                            'id' => 'custom_letterhead',
                            'name' => 'Template 04 — Custom Letterhead',
                            'desc' => 'Render your own uploaded PNG, JPG, or sanitized SVG header and/or footer artwork.',
                            'accent' => '#059669',
                            'preview' => 'custom',
                        ],
                    ];
                @endphp
                @foreach($templates as $tpl)
                    @php $isActive = $selectedTemplate === $tpl['id']; @endphp
                    <div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
                        <div class="border rounded p-2 h-100 d-flex flex-column justify-content-between template-card {{ $isActive ? 'border-primary shadow-sm bg-light' : '' }}" data-template="{{ $tpl['id'] }}" style="cursor: pointer; transition: all 0.15s ease;">
                            <div>
                                <!-- Mini Visual Preview -->
                                <div class="border rounded bg-white p-2 mb-2" style="height: 64px; overflow: hidden;">
                                    @if($tpl['preview'] === 'classic')
                                        <div style="height: 3px; background: {{ $tpl['accent'] }}; margin-bottom: 5px;"></div>
                                        <div class="d-flex align-items-center">
                                            <div class="rounded bg-primary mr-2" style="width: 18px; height: 18px;"></div>
                                            <div>
                                                <div style="width: 75px; height: 6px; background: #0f172a; margin-bottom: 3px;"></div>
                                                <div style="width: 95px; height: 4px; background: #94a3b8; margin-bottom: 2px;"></div>
                                                <div style="width: 65px; height: 3px; background: #cbd5e1;"></div>
                                            </div>
                                        </div>
                                    @elseif($tpl['preview'] === 'corporate')
                                        <div style="height: 3px; background: {{ $tpl['accent'] }}; margin-bottom: 5px;"></div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center" style="width: 55%;">
                                                <div class="rounded bg-primary mr-1" style="width: 14px; height: 14px;"></div>
                                                <div style="width: 55px; height: 6px; background: #0f172a;"></div>
                                            </div>
                                            <div class="border-left pl-1 text-right" style="width: 45%;">
                                                <div style="width: 100%; height: 4px; background: #64748b; margin-bottom: 2px;"></div>
                                                <div style="width: 80%; height: 3px; background: #94a3b8; margin-left: auto;"></div>
                                            </div>
                                        </div>
                                    @elseif($tpl['preview'] === 'minimal')
                                        <div class="d-flex justify-content-between align-items-end border-bottom pb-1 mt-2">
                                            <div style="width: 70px; height: 6px; background: #1e293b;"></div>
                                            <div style="width: 45px; height: 4px; background: #94a3b8;"></div>
                                        </div>
                                        <div style="width: 100%; height: 3px; background: #e2e8f0; margin-top: 6px;"></div>
                                    @else
                                        <div class="h-100 d-flex flex-column align-items-center justify-content-center text-success" style="border: 1px dashed #10b981; border-radius: 4px; background: rgba(16,185,129,0.06);">
                                            <i class="fas fa-image mb-1"></i>
                                            <span style="font-size: 9px; font-weight: 700;">CUSTOM ARTWORK</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <strong class="small text-dark">{{ $tpl['name'] }}</strong>
                                    <span class="badge badge-primary tpl-active-badge {{ $isActive ? '' : 'd-none' }}" style="font-size: 10px;">Active</span>
                                </div>
                                <p class="text-muted mb-2" style="font-size: 11px; line-height: 1.35;">{{ $tpl['desc'] }}</p>
                            </div>
                            <button type="button" class="btn btn-xs {{ $isActive ? 'btn-primary' : 'btn-outline-primary' }} btn-block font-weight-bold btn-apply-template" data-template="{{ $tpl['id'] }}">
                                {{ $isActive ? 'Selected' : 'Apply Template' }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left: Configuration Controls -->
        <div class="col-xl-7 mb-4">
            <!-- Custom Header & Footer Upload Card -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-upload text-success mr-2"></i>Custom Header &amp; Footer Artwork</h6>
                    <span class="text-muted small">Independent header/footer image overrides (PNG, JPG, JPEG, or sanitized SVG, max 2 MB)</span>
                </div>
                <div class="card-body">
                    <!-- Custom Header -->
                    <div class="p-3 border rounded mb-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong class="small text-dark">Enable Custom Header</strong>
                                <div class="text-muted" style="font-size: 11px;">
                                    Recommended: <strong>190 &times; 40 mm</strong> &bull; <strong>2244 &times; 472 px</strong> &bull; 300 DPI &bull; Aspect Ratio <strong>4.75:1</strong> (PNG, JPG, SVG)
                                </div>
                            </div>
                            <div class="custom-control custom-switch mb-0">
                                <input type="hidden" name="report_custom_header_enabled_present" value="1">
                                <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_custom_header_enabled" name="report_custom_header_enabled" value="1" {{ $customHeaderEnabled ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold small" for="report_custom_header_enabled">Active</label>
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-md-8 mb-2 mb-md-0">
                                <div class="border rounded bg-white p-2 text-center mb-2" style="min-height: 54px;">
                                    @if($customHeaderImage)
                                        <img id="customHeaderThumb" src="{{ asset('storage/' . $customHeaderImage) }}" alt="Custom Header" style="max-height: 54px; max-width: 100%; object-fit: contain;">
                                    @else
                                        <span id="customHeaderEmpty" class="text-muted small">No custom header uploaded</span>
                                        <img id="customHeaderThumb" src="" alt="Custom Header" class="d-none" style="max-height: 54px; max-width: 100%; object-fit: contain;">
                                    @endif
                                </div>
                                <input type="file" name="report_custom_header_image" id="report_custom_header_image" class="d-none custom-artwork-input" data-target-thumb="#customHeaderThumb" data-target-empty="#customHeaderEmpty" data-remove-input="#remove_report_custom_header_image" accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml">
                                <input type="hidden" name="remove_report_custom_header_image" id="remove_report_custom_header_image" value="0">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold trigger-custom-upload" data-input="#report_custom_header_image">
                                        <i class="fas fa-upload mr-1"></i> {{ $customHeaderImage ? 'Replace Image' : 'Upload Image' }}
                                    </button>
                                    @if($customHeaderImage)
                                        <button type="button" class="btn btn-outline-danger btn-remove-custom-artwork" data-remove-input="#remove_report_custom_header_image" data-thumb="#customHeaderThumb" data-empty="#customHeaderEmpty">
                                            <i class="fas fa-trash-alt mr-1"></i> Remove
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="report_custom_header_height" class="form-label-custom">Header Height (mm)</label>
                                <input type="number" name="report_custom_header_height" id="report_custom_header_height" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('report_custom_header_height', '40') }}" min="15" max="70">
                            </div>
                        </div>
                    </div>

                    <!-- Custom Footer -->
                    <div class="p-3 border rounded bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong class="small text-dark">Enable Custom Footer</strong>
                                <div class="text-muted" style="font-size: 11px;">
                                    Recommended: <strong>190 &times; 20 mm</strong> &bull; <strong>2244 &times; 236 px</strong> &bull; 300 DPI &bull; Aspect Ratio <strong>9.5:1</strong> (PNG, JPG, SVG)
                                </div>
                            </div>
                            <div class="custom-control custom-switch mb-0">
                                <input type="hidden" name="report_custom_footer_enabled_present" value="1">
                                <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_custom_footer_enabled" name="report_custom_footer_enabled" value="1" {{ $customFooterEnabled ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold small" for="report_custom_footer_enabled">Active</label>
                            </div>
                        </div>

                        <div class="row align-items-center">
                            <div class="col-md-8 mb-2 mb-md-0">
                                <div class="border rounded bg-white p-2 text-center mb-2" style="min-height: 44px;">
                                    @if($customFooterImage)
                                        <img id="customFooterThumb" src="{{ asset('storage/' . $customFooterImage) }}" alt="Custom Footer" style="max-height: 44px; max-width: 100%; object-fit: contain;">
                                    @else
                                        <span id="customFooterEmpty" class="text-muted small">No custom footer uploaded</span>
                                        <img id="customFooterThumb" src="" alt="Custom Footer" class="d-none" style="max-height: 44px; max-width: 100%; object-fit: contain;">
                                    @endif
                                </div>
                                <input type="file" name="report_custom_footer_image" id="report_custom_footer_image" class="d-none custom-artwork-input" data-target-thumb="#customFooterThumb" data-target-empty="#customFooterEmpty" data-remove-input="#remove_report_custom_footer_image" accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml">
                                <input type="hidden" name="remove_report_custom_footer_image" id="remove_report_custom_footer_image" value="0">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary font-weight-bold trigger-custom-upload" data-input="#report_custom_footer_image">
                                        <i class="fas fa-upload mr-1"></i> {{ $customFooterImage ? 'Replace Image' : 'Upload Image' }}
                                    </button>
                                    @if($customFooterImage)
                                        <button type="button" class="btn btn-outline-danger btn-remove-custom-artwork" data-remove-input="#remove_report_custom_footer_image" data-thumb="#customFooterThumb" data-empty="#customFooterEmpty">
                                            <i class="fas fa-trash-alt mr-1"></i> Remove
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="report_custom_footer_height" class="form-label-custom">Footer Height (mm)</label>
                                <input type="number" name="report_custom_footer_height" id="report_custom_footer_height" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('report_custom_footer_height', '20') }}" min="10" max="45">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1. Print Mode & Clinical Content -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-print text-primary mr-2"></i>Printing Mode &amp; Clinical Content</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="report_header_style" class="form-label-custom">Header Print Mode</label>
                            <select name="report_header_style" id="report_header_style" class="form-control form-control-custom live-preview-trigger">
                                <option value="letterhead_report" {{ $headerStyle === 'letterhead_report' ? 'selected' : '' }}>Print with Letterhead (Letterhead Report)</option>
                                <option value="standard" {{ $headerStyle === 'standard' || $headerStyle === 'with_header' ? 'selected' : '' }}>Print with Header (Basic)</option>
                                <option value="letterhead" {{ in_array($headerStyle, ['letterhead', 'without_header']) ? 'selected' : '' }}>Print without Header (Without Header)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="report_default_digital_format" class="form-label-custom">Default Digital Share Format</label>
                            @php $digitalFmt = \App\Models\Setting::get('report_default_digital_format', 'letterhead_report'); @endphp
                            <select name="report_default_digital_format" id="report_default_digital_format" class="form-control form-control-custom">
                                <option value="letterhead_report" {{ $digitalFmt === 'letterhead_report' ? 'selected' : '' }}>Print with Letterhead (Recommended)</option>
                                <option value="standard" {{ $digitalFmt === 'standard' ? 'selected' : '' }}>Print with Header</option>
                                <option value="without_header" {{ $digitalFmt === 'without_header' ? 'selected' : '' }}>Print without Header</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        @php
                            $clinicalSwitches = [
                                ['key' => 'report_show_patient_info', 'label' => 'Patient Demographics Banner', 'default' => '1'],
                                ['key' => 'report_show_doctor_info', 'label' => 'Referral Doctor & Centre', 'default' => '1'],
                                ['key' => 'report_show_ref_range', 'label' => 'Biological Reference Ranges', 'default' => '1'],
                                ['key' => 'report_show_abnormal_flags', 'label' => 'Abnormal Result Flags', 'default' => '1'],
                                ['key' => 'report_bold_abnormal', 'label' => 'Bold Abnormal Values', 'default' => '1'],
                                ['key' => 'report_show_interpretation', 'label' => 'Show Matched Result Interpretation', 'default' => '1'],
                            ];
                        @endphp
                        @foreach($clinicalSwitches as $sw)
                            <div class="col-sm-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded bg-light">
                                    <span class="small font-weight-bold text-dark">{{ $sw['label'] }}</span>
                                    <div class="custom-control custom-switch mb-0">
                                        <input type="hidden" name="{{ $sw['key'] }}_present" value="1">
                                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="{{ $sw['key'] }}" name="{{ $sw['key'] }}" value="1" {{ \App\Models\Setting::get($sw['key'], $sw['default']) == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="{{ $sw['key'] }}"></label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 2. Header Settings -->
            <div class="card settings-card mb-3" id="dynamicHeaderControlsCard">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-columns text-info mr-2"></i>Built-in Header Settings</h6>
                    <div class="custom-control custom-switch mb-0">
                        <input type="hidden" name="report_header_enabled_present" value="1">
                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_header_enabled" name="report_header_enabled" value="1" {{ \App\Models\Setting::get('report_header_enabled', '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label small font-weight-bold" for="report_header_enabled">Enable Header</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info py-1 px-2 small d-none mb-2" id="customHeaderSuppressNote">
                        <i class="fas fa-info-circle mr-1"></i> Built-in header controls are disabled while Custom Header Artwork is active.
                    </div>
                    <div class="row" id="dynamicHeaderSwitchesWrap">
                        @php
                            $headerSwitches = [
                                ['key' => 'report_header_show_logo', 'label' => 'Show Laboratory Logo'],
                                ['key' => 'report_header_show_name', 'label' => 'Show Laboratory Name'],
                                ['key' => 'report_header_show_tagline', 'label' => 'Show Laboratory Tagline'],
                                ['key' => 'report_header_show_address', 'label' => 'Show Laboratory Address'],
                                ['key' => 'report_header_show_phone', 'label' => 'Show Contact Number'],
                                ['key' => 'report_header_show_email', 'label' => 'Show Email Address'],
                                ['key' => 'report_header_show_website', 'label' => 'Show Website URL'],
                                ['key' => 'report_header_show_reg_number', 'label' => 'Show Registration Number'],
                                ['key' => 'report_header_show_accent_line', 'label' => 'Show Header Accent Line'],
                                ['key' => 'report_header_show_vertical_divider', 'label' => 'Show Vertical Divider'],
                            ];
                        @endphp
                        @foreach($headerSwitches as $sw)
                            <div class="col-sm-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span class="small font-weight-bold text-dark">{{ $sw['label'] }}</span>
                                    <div class="custom-control custom-switch mb-0">
                                        <input type="hidden" name="{{ $sw['key'] }}_present" value="1">
                                        <input type="checkbox" class="custom-control-input live-preview-trigger dynamic-hdr-ctrl" id="{{ $sw['key'] }}" name="{{ $sw['key'] }}" value="1" {{ \App\Models\Setting::get($sw['key'], '1') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="{{ $sw['key'] }}"></label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 3. Footer Settings -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-shoe-prints text-secondary mr-2"></i>Footer Settings</h6>
                    <div class="custom-control custom-switch mb-0">
                        <input type="hidden" name="report_footer_enabled_present" value="1">
                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_footer_enabled" name="report_footer_enabled" value="1" {{ \App\Models\Setting::get('report_footer_enabled', '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label small font-weight-bold" for="report_footer_enabled">Enable Footer</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        @php
                            $footerSwitches = [
                                ['key' => 'report_footer_show_contact', 'label' => 'Show Footer Contact Info', 'class' => 'dynamic-ftr-ctrl', 'default' => '0'],
                                ['key' => 'report_footer_show_accent_line', 'label' => 'Show Footer Accent Line', 'class' => 'dynamic-ftr-ctrl', 'default' => '1'],
                                ['key' => 'report_footer_show_disclaimer', 'label' => 'Show Medical Disclaimer', 'class' => '', 'default' => '1'],
                                ['key' => 'report_footer_show_page_number', 'label' => 'Show Page Numbering', 'class' => '', 'default' => '1'],
                                ['key' => 'report_footer_show_end_of_report', 'label' => 'Show End of Report Indicator', 'class' => '', 'default' => '1'],
                            ];
                        @endphp
                        @foreach($footerSwitches as $sw)
                            <div class="col-sm-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span class="small font-weight-bold text-dark">{{ $sw['label'] }}</span>
                                    <div class="custom-control custom-switch mb-0">
                                        <input type="hidden" name="{{ $sw['key'] }}_present" value="1">
                                        <input type="checkbox" class="custom-control-input live-preview-trigger {{ $sw['class'] }}" id="{{ $sw['key'] }}" name="{{ $sw['key'] }}" value="1" {{ \App\Models\Setting::get($sw['key'], $sw['default']) == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="{{ $sw['key'] }}"></label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 4. QR Code & Online Access Settings -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-qrcode text-success mr-2"></i>QR Code &amp; Online Report Access</h6>
                    <div class="custom-control custom-switch mb-0">
                        <input type="hidden" name="report_show_qr_code_present" value="1">
                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_show_qr_code" name="report_show_qr_code" value="1" {{ \App\Models\Setting::get('report_show_qr_code', '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label small font-weight-bold" for="report_show_qr_code">Show QR Code</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-2">
                        <div class="col-sm-6 mb-2">
                            <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                <span class="small font-weight-bold text-dark">Enable Online Report Access</span>
                                <div class="custom-control custom-switch mb-0">
                                    <input type="hidden" name="report_online_access_enabled_present" value="1">
                                    <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_online_access_enabled" name="report_online_access_enabled" value="1" {{ \App\Models\Setting::get('report_online_access_enabled', '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="report_online_access_enabled"></label>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 mb-2">
                            <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                <span class="small font-weight-bold text-dark">Enable Online PDF Download</span>
                                <div class="custom-control custom-switch mb-0">
                                    <input type="hidden" name="report_online_pdf_download_enabled_present" value="1">
                                    <input type="checkbox" class="custom-control-input" id="report_online_pdf_download_enabled" name="report_online_pdf_download_enabled" value="1" {{ \App\Models\Setting::get('report_online_pdf_download_enabled', '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="report_online_pdf_download_enabled"></label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-5 mb-2">
                            <label for="report_qr_caption" class="form-label-custom">QR Code Caption</label>
                            <input type="text" name="report_qr_caption" id="report_qr_caption" class="form-control form-control-custom live-preview-trigger" value="{{ \App\Models\Setting::get('report_qr_caption', 'Scan for Report') }}" maxlength="100">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="report_qr_caption_position" class="form-label-custom">Caption Layout</label>
                            @php $qrCapPos = \App\Models\Setting::get('report_qr_caption_position', 'below'); @endphp
                            <select name="report_qr_caption_position" id="report_qr_caption_position" class="form-control form-control-custom">
                                <option value="below" {{ $qrCapPos === 'below' ? 'selected' : '' }}>Below QR</option>
                                <option value="beside" {{ $qrCapPos === 'beside' ? 'selected' : '' }}>Beside QR</option>
                            </select>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="report_qr_size" class="form-label-custom">Size (mm)</label>
                            <input type="number" name="report_qr_size" id="report_qr_size" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_qr_size', '21') }}" min="15" max="45">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label for="report_qr_validity_hours" class="form-label-custom">Hours</label>
                            <input type="number" name="report_qr_validity_hours" id="report_qr_validity_hours" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_qr_validity_hours', '168') }}" min="1" max="8760">
                        </div>
                        <div class="col-md-6 mb-0">
                            <label for="report_qr_placement" class="form-label-custom">QR Placement</label>
                            @php $qrPlacement = \App\Models\Setting::get('report_qr_placement', 'bottom_left'); @endphp
                            <select name="report_qr_placement" id="report_qr_placement" class="form-control form-control-custom">
                                <option value="bottom_left" {{ $qrPlacement === 'bottom_left' ? 'selected' : '' }}>Bottom Left (Recommended)</option>
                                <option value="bottom_center" {{ $qrPlacement === 'bottom_center' ? 'selected' : '' }}>Bottom Center</option>
                                <option value="bottom_right" {{ $qrPlacement === 'bottom_right' ? 'selected' : '' }}>Bottom Right</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-0">
                            <label for="report_qr_pages" class="form-label-custom">QR Page Visibility</label>
                            @php $qrPages = \App\Models\Setting::get('report_qr_pages', 'final_only'); @endphp
                            <select name="report_qr_pages" id="report_qr_pages" class="form-control form-control-custom">
                                <option value="final_only" {{ $qrPages === 'final_only' ? 'selected' : '' }}>Final Page Only</option>
                                <option value="every_page" {{ $qrPages === 'every_page' ? 'selected' : '' }}>Every Page</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Doctor Signature Settings -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-signature text-warning mr-2"></i>Doctor Signature Settings</h6>
                    <div class="custom-control custom-switch mb-0">
                        <input type="hidden" name="report_show_signature_present" value="1">
                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_show_signature" name="report_show_signature" value="1" {{ \App\Models\Setting::get('report_show_signature', '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label small font-weight-bold" for="report_show_signature">Enable Signature</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        @php
                            $sigSwitches = [
                                ['key' => 'report_sig_show_image', 'label' => 'Show Signature Image'],
                                ['key' => 'report_sig_show_name', 'label' => 'Show Doctor Name'],
                                ['key' => 'report_sig_show_qualification', 'label' => 'Show Qualification'],
                                ['key' => 'report_sig_show_designation', 'label' => 'Show Designation'],
                                ['key' => 'report_sig_show_reg_number', 'label' => 'Show Registration Number'],
                                ['key' => 'report_sig_show_label', 'label' => 'Show Authorized Signatory Label'],
                            ];
                        @endphp
                        @foreach($sigSwitches as $sw)
                            <div class="col-sm-6 mb-2">
                                <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                                    <span class="small font-weight-bold text-dark">{{ $sw['label'] }}</span>
                                    <div class="custom-control custom-switch mb-0">
                                        <input type="hidden" name="{{ $sw['key'] }}_present" value="1">
                                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="{{ $sw['key'] }}" name="{{ $sw['key'] }}" value="1" {{ \App\Models\Setting::get($sw['key'], '1') == '1' ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="{{ $sw['key'] }}"></label>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- 6. Appearance & Margins -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-palette text-primary mr-2"></i>Appearance, Colors &amp; Margins</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_header_accent_color" class="form-label-custom">Hdr Accent</label>
                            <input type="color" name="report_header_accent_color" id="report_header_accent_color" class="form-control form-control-sm live-preview-trigger dynamic-hdr-ctrl" value="{{ $headerAccent }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_header_bg_color" class="form-label-custom">Hdr Bg</label>
                            <input type="color" name="report_header_bg_color" id="report_header_bg_color" class="form-control form-control-sm live-preview-trigger dynamic-hdr-ctrl" value="{{ $headerBg }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_header_text_color" class="form-label-custom">Hdr Text</label>
                            <input type="color" name="report_header_text_color" id="report_header_text_color" class="form-control form-control-sm live-preview-trigger dynamic-hdr-ctrl" value="{{ $headerText }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_footer_accent_color" class="form-label-custom">Ftr Accent</label>
                            <input type="color" name="report_footer_accent_color" id="report_footer_accent_color" class="form-control form-control-sm live-preview-trigger dynamic-ftr-ctrl" value="{{ $footerAccent }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_footer_bg_color" class="form-label-custom">Ftr Bg</label>
                            <input type="color" name="report_footer_bg_color" id="report_footer_bg_color" class="form-control form-control-sm live-preview-trigger dynamic-ftr-ctrl" value="{{ $footerBg }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-4 col-md-2 mb-3">
                            <label for="report_footer_text_color" class="form-label-custom">Ftr Text</label>
                            <input type="color" name="report_footer_text_color" id="report_footer_text_color" class="form-control form-control-sm live-preview-trigger dynamic-ftr-ctrl" value="{{ $footerText }}" style="height: 36px;">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="report_tagline" class="form-label-custom">Laboratory Tagline Override</label>
                            <input type="text" name="report_tagline" id="report_tagline" class="form-control form-control-custom live-preview-trigger dynamic-hdr-ctrl" value="{{ \App\Models\Setting::get('report_tagline', '') }}" placeholder="Leave blank to use Lab Identity tagline">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="report_footer" class="form-label-custom">Medical Disclaimer Text</label>
                            <textarea name="report_footer" id="report_footer" rows="2" class="form-control form-control-custom live-preview-trigger">{{ old('report_footer', \App\Models\Setting::get('report_footer', 'This is an electronically verified laboratory report. Clinical correlation is advised.')) }}</textarea>
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_logo_size" class="form-label-custom">Logo Size (mm)</label>
                            <input type="number" name="report_logo_size" id="report_logo_size" class="form-control form-control-custom dynamic-hdr-ctrl" value="{{ \App\Models\Setting::get('report_logo_size', '21') }}" min="10" max="28">
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_header_height" class="form-label-custom">Built-in Header (mm)</label>
                            <input type="number" name="report_header_height" id="report_header_height" class="form-control form-control-custom dynamic-hdr-ctrl" value="{{ \App\Models\Setting::get('report_header_height', '34') }}" min="25" max="60">
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_footer_height" class="form-label-custom">Built-in Footer (mm)</label>
                            <input type="number" name="report_footer_height" id="report_footer_height" class="form-control form-control-custom dynamic-ftr-ctrl" value="{{ \App\Models\Setting::get('report_footer_height', '12') }}" min="8" max="30">
                        </div>
                        <div class="col-sm-3 mb-0">
                            <label for="print_top_offset_rep" class="form-label-custom">Top Margin (mm)</label>
                            <input type="number" name="print_top_offset" id="print_top_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_top_offset', '45') }}" min="0" max="150">
                        </div>
                        <div class="col-sm-3 mb-0">
                            <label for="print_bottom_offset_rep" class="form-label-custom">Bottom (mm)</label>
                            <input type="number" name="print_bottom_offset" id="print_bottom_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_bottom_offset', '30') }}" min="0" max="150">
                        </div>
                        <div class="col-sm-3 mb-0">
                            <label for="print_left_offset_rep" class="form-label-custom">Left (mm)</label>
                            <input type="number" name="print_left_offset" id="print_left_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_left_offset', '11') }}" min="0" max="100">
                        </div>
                        <div class="col-sm-3 mb-0">
                            <label for="print_right_offset_rep" class="form-label-custom">Right (mm)</label>
                            <input type="number" name="print_right_offset" id="print_right_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_right_offset', '11') }}" min="0" max="100">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Live A4 Report Preview -->
        <div class="col-xl-5 mb-4">
            <div class="card settings-card shadow-sm border sticky-top" style="top: 20px;">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-file-invoice text-primary mr-2"></i>Live A4 Report Preview</h6>
                        <span class="text-muted small">Updates immediately as you switch templates or toggle options</span>
                    </div>
                    <span class="badge badge-light border text-muted">210 &times; 297 mm</span>
                </div>
                <div class="card-body p-3 bg-light d-flex justify-content-center">
                    <div class="mock-sheet shadow rounded bg-white p-3" style="width: 100%; max-width: 440px; min-height: 560px; font-size: 10px; color: #1e293b; border: 1px solid #cbd5e1; position: relative; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <!-- Custom Header Preview -->
                            <div id="pv-custom-header-wrap" class="mb-2 d-none text-center">
                                <img id="pv-custom-header-img" src="{{ $customHeaderImage ? asset('storage/' . $customHeaderImage) : '' }}" alt="Custom Header" style="max-width: 100%; max-height: 60px; object-fit: contain;">
                            </div>

                            <!-- Built-in Letterhead Preview -->
                            <div id="pv-letterhead-wrap">
                                <div id="pv-header-accent" style="height: 3px; background: {{ $headerAccent }}; margin-bottom: 6px;"></div>
                                <div class="d-flex align-items-stretch pb-2 mb-2 border-bottom" id="pv-two-col-header" style="background: {{ $headerBg }}; color: {{ $headerText }};">
                                    <div id="pv-left-col" style="width: 55%; padding-right: 8px;" class="d-flex align-items-center">
                                        @if($previewLogo)
                                            <img id="pv-logo" src="{{ asset('storage/' . $previewLogo) }}" alt="Logo" style="max-height: 30px; max-width: 60px; object-fit: contain;" class="mr-2">
                                        @else
                                            <div id="pv-logo" class="badge badge-primary px-2 py-1 mr-2">LAB</div>
                                        @endif
                                        <div>
                                            <div id="pv-lab-name" class="font-weight-bold text-uppercase" style="font-size: 12px; line-height: 1.15;">{{ $labName }}</div>
                                            <div id="pv-lab-tagline" style="font-size: 8px; opacity: 0.85; margin-top: 2px;">{{ $labTagline }}</div>
                                            <div id="pv-classic-contact" class="d-none" style="font-size: 7.5px; opacity: 0.8; margin-top: 2px;">{{ $labAddress }} &bull; {{ $labPhone }}</div>
                                        </div>
                                    </div>
                                    <div id="pv-right-col" style="width: 45%; padding-left: 8px; border-left: 1px solid #cbd5e1; font-size: 7.5px; line-height: 1.35;" class="text-right">
                                        <div id="pv-address">{{ $labAddress }}</div>
                                        <div id="pv-phone">Tel: {{ $labPhone }}</div>
                                        <div id="pv-email">{{ $labEmail }}</div>
                                        @if($labWebsite)<div id="pv-website">{{ $labWebsite }}</div>@endif
                                        @if($labReg)<div id="pv-reg">{{ $labReg }}</div>@endif
                                    </div>
                                </div>
                            </div>

                            <div id="pv-stationery-notice" class="border border-dashed rounded p-2 mb-2 text-center text-muted d-none" style="background: #f8fafc; font-size: 8.5px;">
                                <strong>Print without Header</strong> &mdash; Pre-printed stationery clearance preserved
                            </div>

                            <!-- Patient Info -->
                            <div id="pv-patient-box" class="p-2 mb-2 rounded bg-light border" style="font-size: 8.5px;">
                                <div class="d-flex justify-content-between">
                                    <div><strong>Patient:</strong> Mrs. Jane Doe (32Y / F)</div>
                                    <div><strong>ID:</strong> BLS/26/001</div>
                                </div>
                                <div class="d-flex justify-content-between text-muted">
                                    <div id="pv-doctor-info"><strong>Ref By:</strong> Dr. A. K. Sharma</div>
                                    <div><strong>Date:</strong> {{ now()->format('d-m-Y') }}</div>
                                </div>
                            </div>

                            <!-- Sample Test Table -->
                            <table class="table table-sm table-borderless mb-2" style="font-size: 8.5px;">
                                <thead>
                                    <tr class="border-bottom text-muted">
                                        <th>PARAMETER</th>
                                        <th>RESULT</th>
                                        <th>UNIT</th>
                                        <th class="pv-ref-col">REF. RANGE</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-bottom">
                                        <td>Hemoglobin</td>
                                        <td>13.5</td>
                                        <td>g/dL</td>
                                        <td class="pv-ref-col">12.0 – 15.0</td>
                                    </tr>
                                    <tr class="border-bottom">
                                        <td>Fasting Glucose</td>
                                        <td id="pv-abn-val" class="font-weight-bold">145.0 <span id="pv-abn-flag" class="badge badge-danger" style="font-size: 7px;">H</span></td>
                                        <td>mg/dL</td>
                                        <td class="pv-ref-col">70.0 – 100.0</td>
                                    </tr>
                                </tbody>
                            </table>

                            <div id="pv-end-report" class="text-center text-muted font-weight-bold my-2" style="font-size: 8px; letter-spacing: 1.5px;">
                                *** END OF REPORT ***
                            </div>
                        </div>

                        <div>
                            <!-- Bottom QR + Signature -->
                            <div class="d-flex justify-content-between align-items-end pt-2 mt-2">
                                <div id="pv-qr-block" class="text-center" style="font-size: 7.5px;">
                                    <i class="fas fa-qrcode fa-2x text-dark"></i>
                                    <div id="pv-qr-caption" class="mt-1 font-weight-bold" style="max-width: 82px; line-height: 1.1;">
                                        {{ \App\Models\Setting::get('report_qr_caption', 'Scan for Report') }}
                                    </div>
                                </div>
                                <div id="pv-sig-block" class="text-right" style="font-size: 8px;">
                                    <div id="pv-sig-img-wrap">
                                        @if($sigPreview)
                                            <img src="{{ asset('storage/' . $sigPreview) }}" alt="Signature" style="max-height: 26px; max-width: 80px; object-fit: contain;"><br>
                                        @else
                                            <div class="text-muted font-italic">[ Signature ]</div>
                                        @endif
                                    </div>
                                    <div id="pv-sig-name" class="font-weight-bold">{{ \App\Models\Setting::get('signatory_name', 'Dr. Authorized Signatory') }}</div>
                                    <div id="pv-sig-qual" class="text-muted">{{ \App\Models\Setting::get('signatory_qualification', 'MBBS, MD (Pathology)') }}</div>
                                    <div id="pv-sig-desig" class="text-muted">{{ \App\Models\Setting::get('signatory_designation', 'Consultant Pathologist') }}</div>
                                    <div id="pv-sig-reg" class="text-muted">{{ \App\Models\Setting::get('signatory_reg_number', 'Reg. No. 12345') }}</div>
                                    <div id="pv-sig-label" class="font-weight-bold text-uppercase" style="font-size: 7px;">Authorized Signatory</div>
                                </div>
                            </div>

                            <!-- Custom Footer Preview -->
                            <div id="pv-custom-footer-wrap" class="mt-2 d-none text-center">
                                <img id="pv-custom-footer-img" src="{{ $customFooterImage ? asset('storage/' . $customFooterImage) : '' }}" alt="Custom Footer" style="max-width: 100%; max-height: 36px; object-fit: contain;">
                            </div>

                            <!-- Preview Footer -->
                            <div id="pv-footer-block" class="mt-2 pt-1 border-top" style="font-size: 7.5px; background: {{ $footerBg }}; color: {{ $footerText }};">
                                <div class="d-flex justify-content-between">
                                    <span id="pv-footer-contact">{{ $labPhone }} &bull; {{ $labEmail }}</span>
                                    <span id="pv-footer-page">Page 1 of 1</span>
                                </div>
                                <div id="pv-footer-disclaimer" class="mt-1">
                                    {{ \App\Models\Setting::get('report_footer', 'This is an electronically verified laboratory report. Clinical correlation is advised.') }}
                                </div>
                                <div id="pv-footer-accent" style="height: 2px; background: {{ $footerAccent }}; margin-top: 4px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
$(function() {
    function syncReportPreview() {
        var tpl = $('#report_letterhead_template').val() || 'corporate_medical';
        var mode = $('#report_header_style').val();
        var useCustomHdr = $('#report_custom_header_enabled').is(':checked');
        var useCustomFtr = $('#report_custom_footer_enabled').is(':checked');

        // Disable irrelevant dynamic controls when custom artwork is active
        $('.dynamic-hdr-ctrl').prop('disabled', useCustomHdr);
        $('#customHeaderSuppressNote').toggleClass('d-none', !useCustomHdr);
        $('.dynamic-ftr-ctrl').prop('disabled', useCustomFtr);

        var isWithoutHeader = (mode === 'letterhead' || mode === 'without_header');
        var headerEnabled = $('#report_header_enabled').is(':checked') && !isWithoutHeader;
        var footerEnabled = $('#report_footer_enabled').is(':checked') && !isWithoutHeader;

        $('#pv-stationery-notice').toggleClass('d-none', !isWithoutHeader);
        $('#pv-custom-header-wrap').toggleClass('d-none', !(headerEnabled && useCustomHdr && $('#pv-custom-header-img').attr('src')));
        $('#pv-letterhead-wrap').toggleClass('d-none', !(headerEnabled && !useCustomHdr));

        // Template-specific visual preview adjustments
        if (tpl === 'classic_medical') {
            $('#pv-left-col').css('width', '100%');
            $('#pv-right-col').addClass('d-none');
            $('#pv-classic-contact').removeClass('d-none');
        } else if (tpl === 'minimal_medical') {
            $('#pv-left-col').css('width', '55%');
            $('#pv-right-col').removeClass('d-none').css('border-left', 'none');
            $('#pv-classic-contact').addClass('d-none');
        } else {
            $('#pv-left-col').css('width', '55%');
            $('#pv-right-col').removeClass('d-none');
            $('#pv-classic-contact').addClass('d-none');
        }

        $('#pv-logo').toggleClass('d-none', !$('#report_header_show_logo').is(':checked'));
        $('#pv-lab-name').toggleClass('d-none', !$('#report_header_show_name').is(':checked'));
        $('#pv-lab-tagline').toggleClass('d-none', !$('#report_header_show_tagline').is(':checked'));
        $('#pv-address').toggleClass('d-none', !$('#report_header_show_address').is(':checked'));
        $('#pv-phone').toggleClass('d-none', !$('#report_header_show_phone').is(':checked'));
        $('#pv-email').toggleClass('d-none', !$('#report_header_show_email').is(':checked'));
        $('#pv-website').toggleClass('d-none', !$('#report_header_show_website').is(':checked'));
        $('#pv-reg').toggleClass('d-none', !$('#report_header_show_reg_number').is(':checked'));
        $('#pv-header-accent').toggleClass('d-none', tpl === 'minimal_medical' || !$('#report_header_show_accent_line').is(':checked'));
        if (tpl === 'corporate_medical') {
            $('#pv-right-col').css('border-left', $('#report_header_show_vertical_divider').is(':checked') ? '1px solid #cbd5e1' : 'none');
        }

        var hColor = $('#report_header_accent_color').val() || '#0f4c81';
        var hBg = tpl === 'minimal_medical' ? '#ffffff' : ($('#report_header_bg_color').val() || '#ffffff');
        var hText = $('#report_header_text_color').val() || '#0f172a';
        var fColor = $('#report_footer_accent_color').val() || '#0f4c81';
        var fBg = tpl === 'minimal_medical' ? '#ffffff' : ($('#report_footer_bg_color').val() || '#ffffff');
        var fText = $('#report_footer_text_color').val() || '#334155';

        $('#pv-header-accent').css('background', hColor);
        $('#pv-two-col-header').css({ background: hBg, color: hText });
        $('#pv-footer-accent').css('background', fColor);
        $('#pv-footer-block').css({ background: fBg, color: fText });

        var taglineVal = $('#report_tagline').val();
        if (taglineVal) $('#pv-lab-tagline').text(taglineVal);

        $('#pv-patient-box').toggleClass('d-none', !$('#report_show_patient_info').is(':checked'));
        $('#pv-doctor-info').toggleClass('d-none', !$('#report_show_doctor_info').is(':checked'));
        $('.pv-ref-col').toggleClass('d-none', !$('#report_show_ref_range').is(':checked'));
        $('#pv-abn-flag').toggleClass('d-none', !$('#report_show_abnormal_flags').is(':checked'));
        $('#pv-abn-val').css('font-weight', $('#report_bold_abnormal').is(':checked') ? 'bold' : 'normal');

        var qrVisible = $('#report_show_qr_code').is(':checked') && $('#report_online_access_enabled').is(':checked');
        $('#pv-qr-block').toggleClass('d-none', !qrVisible);
        $('#pv-qr-caption').text($('#report_qr_caption').val() || 'Scan for Report');

        var sigVisible = $('#report_show_signature').is(':checked');
        $('#pv-sig-block').toggleClass('d-none', !sigVisible);
        $('#pv-sig-img-wrap').toggleClass('d-none', !$('#report_sig_show_image').is(':checked'));
        $('#pv-sig-name').toggleClass('d-none', !$('#report_sig_show_name').is(':checked'));
        $('#pv-sig-qual').toggleClass('d-none', !$('#report_sig_show_qualification').is(':checked'));
        $('#pv-sig-desig').toggleClass('d-none', !$('#report_sig_show_designation').is(':checked'));
        $('#pv-sig-reg').toggleClass('d-none', !$('#report_sig_show_reg_number').is(':checked'));
        $('#pv-sig-label').toggleClass('d-none', !$('#report_sig_show_label').is(':checked'));

        $('#pv-custom-footer-wrap').toggleClass('d-none', !(footerEnabled && useCustomFtr && $('#pv-custom-footer-img').attr('src')));
        $('#pv-footer-block').toggleClass('d-none', !footerEnabled);
        $('#pv-footer-contact').toggleClass('d-none', useCustomFtr || !$('#report_footer_show_contact').is(':checked'));
        $('#pv-footer-disclaimer').toggleClass('d-none', !$('#report_footer_show_disclaimer').is(':checked')).text($('#report_footer').val());
        $('#pv-footer-page').toggleClass('d-none', !$('#report_footer_show_page_number').is(':checked'));
        $('#pv-footer-accent').toggleClass('d-none', useCustomFtr || tpl === 'minimal_medical' || !$('#report_footer_show_accent_line').is(':checked'));
        $('#pv-end-report').toggleClass('d-none', !$('#report_footer_show_end_of_report').is(':checked'));
    }

    function applyTemplateSelection(tpl) {
        $('#report_letterhead_template').val(tpl).trigger('change');
        $('.template-card').removeClass('border-primary shadow-sm bg-light');
        $('.tpl-active-badge').addClass('d-none');
        $('.btn-apply-template').removeClass('btn-primary').addClass('btn-outline-primary').text('Apply Template');

        var $card = $('.template-card[data-template="' + tpl + '"]');
        $card.addClass('border-primary shadow-sm bg-light');
        $card.find('.tpl-active-badge').removeClass('d-none');
        $card.find('.btn-apply-template').removeClass('btn-outline-primary').addClass('btn-primary').text('Selected');

        if (tpl === 'custom_letterhead') {
            $('#report_header_style').val('letterhead_report');
            if (!$('#report_custom_header_enabled').is(':checked') && $('#pv-custom-header-img').attr('src')) {
                $('#report_custom_header_enabled').prop('checked', true);
            }
            if (!$('#report_custom_footer_enabled').is(':checked') && $('#pv-custom-footer-img').attr('src')) {
                $('#report_custom_footer_enabled').prop('checked', true);
            }
        } else {
            $('#report_header_style').val('letterhead_report');
            $('#report_custom_header_enabled').prop('checked', false);
            $('#report_custom_footer_enabled').prop('checked', false);
        }

        syncReportPreview();
    }

    $(document).on('click', '.btn-apply-template', function(e) {
        e.stopPropagation();
        applyTemplateSelection($(this).data('template'));
    });

    $(document).on('click', '.template-card', function() {
        applyTemplateSelection($(this).data('template'));
    });

    $(document).on('click', '.trigger-custom-upload', function() {
        $($(this).data('input')).trigger('click');
    });

    $(document).on('change', '.custom-artwork-input', function() {
        var file = this.files && this.files[0];
        if (!file) return;
        var thumbSel = $(this).data('target-thumb');
        var emptySel = $(this).data('target-empty');
        var removeSel = $(this).data('remove-input');
        $(removeSel).val('0');

        var reader = new FileReader();
        reader.onload = function(ev) {
            $(thumbSel).attr('src', ev.target.result).removeClass('d-none');
            $(emptySel).addClass('d-none');
            if (thumbSel === '#customHeaderThumb') {
                $('#pv-custom-header-img').attr('src', ev.target.result);
            } else {
                $('#pv-custom-footer-img').attr('src', ev.target.result);
            }
            syncReportPreview();
        };
        reader.readAsDataURL(file);
    });

    $(document).on('click', '.btn-remove-custom-artwork', function() {
        $($(this).data('remove-input')).val('1').trigger('change');
        $($(this).data('thumb')).attr('src', '').addClass('d-none');
        $($(this).data('empty')).removeClass('d-none');
        if ($(this).data('thumb') === '#customHeaderThumb') {
            $('#pv-custom-header-img').attr('src', '');
            $('#report_custom_header_enabled').prop('checked', false);
        } else {
            $('#pv-custom-footer-img').attr('src', '');
            $('#report_custom_footer_enabled').prop('checked', false);
        }
        syncReportPreview();
    });

    $(document).on('change input', '.live-preview-trigger', syncReportPreview);
    syncReportPreview();

    $('#btnResetReportDefaults').on('click', function() {
        var url = $(this).data('reset-url');
        Swal.fire({
            title: 'Reset Report Settings?',
            text: 'Restore all Report & Letterhead settings to recommended defaults?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Reset'
        }).then(function(result) {
            if (result.isConfirmed) {
                $.post(url, { _token: $('meta[name="csrf-token"]').attr('content') }, function(res) {
                    if (res.success) {
                        window.location.reload();
                    }
                });
            }
        });
    });
});
</script>
@endpush
