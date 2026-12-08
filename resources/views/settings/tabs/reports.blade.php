@php
    $headerStyle = \App\Models\Setting::get('report_header_style', 'letterhead_report');
    $headerAccent = \App\Models\Setting::get('report_header_accent_color', '#0f4c81');
    $headerBg = \App\Models\Setting::get('report_header_bg_color', '#ffffff');
    $footerAccent = \App\Models\Setting::get('report_footer_accent_color', '#0f4c81');
    $footerBg = \App\Models\Setting::get('report_footer_bg_color', '#ffffff');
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
            <p class="text-muted small mb-0">Centralized configuration for two-column laboratory letterhead, QR access, doctor signature, branded footer, and A4 layout.</p>
        </div>
        <div class="mt-2 mt-sm-0 d-flex flex-wrap align-items-center">
            <button type="button" class="btn btn-outline-danger btn-sm px-3 mr-2 font-weight-bold" id="btnResetReportDefaults" data-reset-url="{{ route('settings.reports.reset') }}">
                <i class="fas fa-undo mr-1"></i> Reset to Default
            </button>
            <button type="button" class="btn btn-outline-info btn-sm px-3 mr-2 font-weight-bold" id="btnOpenReportModal">
                <i class="fas fa-eye mr-1"></i> Live PDF Preview
            </button>
            <button type="submit" form="form-reports" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Settings
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" id="form-reports" class="settings-form" data-section="reports">
    @csrf
    <input type="hidden" name="_section" value="reports">

    <div class="row">
        <!-- Left: Configuration Controls -->
        <div class="col-xl-7 mb-4">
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
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-columns text-info mr-2"></i>Two-Column Header Settings</h6>
                    <div class="custom-control custom-switch mb-0">
                        <input type="hidden" name="report_header_enabled_present" value="1">
                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="report_header_enabled" name="report_header_enabled" value="1" {{ \App\Models\Setting::get('report_header_enabled', '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label small font-weight-bold" for="report_header_enabled">Enable Header</label>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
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
                                        <input type="checkbox" class="custom-control-input live-preview-trigger" id="{{ $sw['key'] }}" name="{{ $sw['key'] }}" value="1" {{ \App\Models\Setting::get($sw['key'], '1') == '1' ? 'checked' : '' }}>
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
                                ['key' => 'report_footer_show_contact', 'label' => 'Show Footer Contact Info'],
                                ['key' => 'report_footer_show_disclaimer', 'label' => 'Show Medical Disclaimer'],
                                ['key' => 'report_footer_show_accent_line', 'label' => 'Show Footer Accent Line'],
                                ['key' => 'report_footer_show_page_number', 'label' => 'Show Page Numbering'],
                                ['key' => 'report_footer_show_end_of_report', 'label' => 'Show End of Report Indicator'],
                            ];
                        @endphp
                        @foreach($footerSwitches as $sw)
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
                            <input type="text" name="report_qr_caption" id="report_qr_caption" class="form-control form-control-custom live-preview-trigger" value="{{ \App\Models\Setting::get('report_qr_caption', 'Scan to View & Download Report') }}" maxlength="100">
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
                            <input type="number" name="report_qr_size" id="report_qr_size" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_qr_size', '25') }}" min="15" max="45">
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
                    <small class="text-muted">Signatory name, qualification, registration number, and image are managed in the <strong>Authorized Signatory</strong> tab.</small>
                </div>
            </div>

            <!-- 6. Appearance & Margins -->
            <div class="card settings-card mb-3">
                <div class="card-header bg-white border-bottom py-2">
                    <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-palette text-primary mr-2"></i>Appearance, Text &amp; Margins</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-3 mb-3">
                            <label for="report_header_accent_color" class="form-label-custom">Header Accent</label>
                            <input type="color" name="report_header_accent_color" id="report_header_accent_color" class="form-control form-control-sm live-preview-trigger" value="{{ $headerAccent }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="report_header_bg_color" class="form-label-custom">Header Bg</label>
                            <input type="color" name="report_header_bg_color" id="report_header_bg_color" class="form-control form-control-sm live-preview-trigger" value="{{ $headerBg }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="report_footer_accent_color" class="form-label-custom">Footer Accent</label>
                            <input type="color" name="report_footer_accent_color" id="report_footer_accent_color" class="form-control form-control-sm live-preview-trigger" value="{{ $footerAccent }}" style="height: 36px;">
                        </div>
                        <div class="col-sm-3 mb-3">
                            <label for="report_footer_bg_color" class="form-label-custom">Footer Bg</label>
                            <input type="color" name="report_footer_bg_color" id="report_footer_bg_color" class="form-control form-control-sm live-preview-trigger" value="{{ $footerBg }}" style="height: 36px;">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="report_tagline" class="form-label-custom">Laboratory Tagline Override</label>
                            <input type="text" name="report_tagline" id="report_tagline" class="form-control form-control-custom live-preview-trigger" value="{{ \App\Models\Setting::get('report_tagline', '') }}" placeholder="Leave blank to use Lab Identity tagline">
                        </div>
                        <div class="col-12 mb-3">
                            <label for="report_footer" class="form-label-custom">Medical Disclaimer Text</label>
                            <textarea name="report_footer" id="report_footer" rows="2" class="form-control form-control-custom live-preview-trigger">{{ old('report_footer', \App\Models\Setting::get('report_footer', 'This is an electronically verified laboratory report. Clinical correlation is advised.')) }}</textarea>
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_logo_size" class="form-label-custom">Logo Size (mm)</label>
                            <input type="number" name="report_logo_size" id="report_logo_size" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_logo_size', '16') }}" min="10" max="28">
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_header_height" class="form-label-custom">Header Height (mm)</label>
                            <input type="number" name="report_header_height" id="report_header_height" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_header_height', '36') }}" min="25" max="60">
                        </div>
                        <div class="col-sm-4 mb-2">
                            <label for="report_footer_height" class="form-label-custom">Footer Height (mm)</label>
                            <input type="number" name="report_footer_height" id="report_footer_height" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('report_footer_height', '14') }}" min="8" max="30">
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
                            <input type="number" name="print_left_offset" id="print_left_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_left_offset', '15') }}" min="0" max="100">
                        </div>
                        <div class="col-sm-3 mb-0">
                            <label for="print_right_offset_rep" class="form-label-custom">Right (mm)</label>
                            <input type="number" name="print_right_offset" id="print_right_offset_rep" class="form-control form-control-custom" value="{{ \App\Models\Setting::get('print_right_offset', '15') }}" min="0" max="100">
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
                        <span class="text-muted small">Updates immediately as you toggle options</span>
                    </div>
                    <span class="badge badge-light border text-muted">210 &times; 297 mm</span>
                </div>
                <div class="card-body p-3 bg-light d-flex justify-content-center">
                    <div class="mock-sheet shadow rounded bg-white p-3" style="width: 100%; max-width: 440px; min-height: 560px; font-size: 10px; color: #1e293b; border: 1px solid #cbd5e1; position: relative; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <!-- Preview Two-Column Letterhead -->
                            <div id="pv-letterhead-wrap">
                                <div id="pv-header-accent" style="height: 3px; background: {{ $headerAccent }}; margin-bottom: 6px;"></div>
                                <div class="d-flex align-items-stretch pb-2 mb-2 border-bottom" id="pv-two-col-header">
                                    <div style="width: 55%; padding-right: 8px;" class="d-flex align-items-center">
                                        @if($previewLogo)
                                            <img id="pv-logo" src="{{ asset('storage/' . $previewLogo) }}" alt="Logo" style="max-height: 34px; max-width: 65px; object-fit: contain;" class="mr-2">
                                        @else
                                            <div id="pv-logo" class="badge badge-primary px-2 py-1 mr-2">LAB</div>
                                        @endif
                                        <div>
                                            <div id="pv-lab-name" class="font-weight-bold text-uppercase" style="font-size: 11px; color: #0f172a; line-height: 1.15;">{{ $labName }}</div>
                                            <div id="pv-lab-tagline" class="text-muted" style="font-size: 8px; margin-top: 2px;">{{ $labTagline }}</div>
                                        </div>
                                    </div>
                                    <div id="pv-right-col" style="width: 45%; padding-left: 8px; border-left: 1px solid #cbd5e1; font-size: 7.5px; line-height: 1.35;" class="text-right text-muted">
                                        <div id="pv-address">{{ $labAddress }}</div>
                                        <div id="pv-phone">Tel: {{ $labPhone }}</div>
                                        <div id="pv-email">{{ $labEmail }}</div>
                                        @if($labWebsite)<div id="pv-website">{{ $labWebsite }}</div>@endif
                                        @if($labReg)<div id="pv-reg">Reg: {{ $labReg }}</div>@endif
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
                                <div id="pv-qr-block" class="text-center border p-1 bg-light" style="font-size: 7px;">
                                    <i class="fas fa-qrcode fa-2x text-dark"></i>
                                    <div id="pv-qr-caption" class="mt-1 font-weight-bold" style="max-width: 72px; line-height: 1.1;">
                                        {{ \App\Models\Setting::get('report_qr_caption', 'Scan to View & Download Report') }}
                                    </div>
                                </div>
                                <div id="pv-sig-block" class="text-right" style="font-size: 8px;">
                                    @if($sigPreview)
                                        <img src="{{ asset('storage/' . $sigPreview) }}" alt="Signature" style="max-height: 26px; max-width: 80px; object-fit: contain;"><br>
                                    @else
                                        <div class="text-muted font-italic">[ Signature ]</div>
                                    @endif
                                    <div id="pv-sig-name" class="font-weight-bold">{{ \App\Models\Setting::get('signatory_name', 'Dr. Authorized Signatory') }}</div>
                                    <div id="pv-sig-qual" class="text-muted">{{ \App\Models\Setting::get('signatory_qualification', 'MBBS, MD (Pathology)') }}</div>
                                    <div id="pv-sig-desig" class="text-muted">{{ \App\Models\Setting::get('signatory_designation', 'Consultant Pathologist') }}</div>
                                    <div id="pv-sig-reg" class="text-muted">{{ \App\Models\Setting::get('signatory_reg_number', 'Reg. No. 12345') }}</div>
                                    <div id="pv-sig-label" class="font-weight-bold text-uppercase" style="font-size: 7px;">Authorized Signatory</div>
                                </div>
                            </div>

                            <!-- Preview Footer -->
                            <div id="pv-footer-block" class="mt-2 pt-1 border-top" style="font-size: 7.5px;">
                                <div class="d-flex justify-content-between text-muted">
                                    <span id="pv-footer-contact">{{ $labPhone }} &bull; {{ $labEmail }}</span>
                                    <span id="pv-footer-page">Page 1 of 1</span>
                                </div>
                                <div id="pv-footer-disclaimer" class="text-center text-muted mt-1">
                                    {{ \App\Models\Setting::get('report_footer', 'Computer Generated Clinical Report — Authentic only with authorized verification QR code.') }}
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
        var mode = $('#report_header_style').val();
        var headerEnabled = $('#report_header_enabled').is(':checked') && mode !== 'letterhead' && mode !== 'without_header';

        $('#pv-letterhead-wrap').toggleClass('d-none', !headerEnabled);
        $('#pv-stationery-notice').toggleClass('d-none', mode !== 'letterhead' && mode !== 'without_header');

        $('#pv-logo').toggleClass('d-none', !$('#report_header_show_logo').is(':checked'));
        $('#pv-lab-name').toggleClass('d-none', !$('#report_header_show_name').is(':checked'));
        $('#pv-lab-tagline').toggleClass('d-none', !$('#report_header_show_tagline').is(':checked'));
        $('#pv-address').toggleClass('d-none', !$('#report_header_show_address').is(':checked'));
        $('#pv-phone').toggleClass('d-none', !$('#report_header_show_phone').is(':checked'));
        $('#pv-email').toggleClass('d-none', !$('#report_header_show_email').is(':checked'));
        $('#pv-website').toggleClass('d-none', !$('#report_header_show_website').is(':checked'));
        $('#pv-reg').toggleClass('d-none', !$('#report_header_show_reg_number').is(':checked'));
        $('#pv-header-accent').toggleClass('d-none', !$('#report_header_show_accent_line').is(':checked'));
        $('#pv-right-col').css('border-left', $('#report_header_show_vertical_divider').is(':checked') ? '1px solid #cbd5e1' : 'none');

        var hColor = $('#report_header_accent_color').val() || '#0f4c81';
        var hBg = $('#report_header_bg_color').val() || '#ffffff';
        var fColor = $('#report_footer_accent_color').val() || '#0f4c81';
        var fBg = $('#report_footer_bg_color').val() || '#ffffff';
        $('#pv-header-accent').css('background', hColor);
        $('#pv-two-col-header').css('background', hBg);
        $('#pv-footer-accent').css('background', fColor);
        $('#pv-footer-block').css('background', fBg);

        var taglineVal = $('#report_tagline').val();
        if (taglineVal) $('#pv-lab-tagline').text(taglineVal);

        $('#pv-patient-box').toggleClass('d-none', !$('#report_show_patient_info').is(':checked'));
        $('#pv-doctor-info').toggleClass('d-none', !$('#report_show_doctor_info').is(':checked'));
        $('.pv-ref-col').toggleClass('d-none', !$('#report_show_ref_range').is(':checked'));
        $('#pv-abn-flag').toggleClass('d-none', !$('#report_show_abnormal_flags').is(':checked'));
        $('#pv-abn-val').css('font-weight', $('#report_bold_abnormal').is(':checked') ? 'bold' : 'normal');

        var qrVisible = $('#report_show_qr_code').is(':checked') && $('#report_online_access_enabled').is(':checked');
        $('#pv-qr-block').toggleClass('d-none', !qrVisible);
        $('#pv-qr-caption').text($('#report_qr_caption').val() || 'Scan to View & Download Report');

        var sigVisible = $('#report_show_signature').is(':checked');
        $('#pv-sig-block').toggleClass('d-none', !sigVisible);
        $('#pv-sig-name').toggleClass('d-none', !$('#report_sig_show_name').is(':checked'));
        $('#pv-sig-qual').toggleClass('d-none', !$('#report_sig_show_qualification').is(':checked'));
        $('#pv-sig-desig').toggleClass('d-none', !$('#report_sig_show_designation').is(':checked'));
        $('#pv-sig-reg').toggleClass('d-none', !$('#report_sig_show_reg_number').is(':checked'));
        $('#pv-sig-label').toggleClass('d-none', !$('#report_sig_show_label').is(':checked'));

        var footerEnabled = $('#report_footer_enabled').is(':checked') && mode !== 'letterhead' && mode !== 'without_header';
        $('#pv-footer-block').toggleClass('d-none', !footerEnabled);
        $('#pv-footer-contact').toggleClass('d-none', !$('#report_footer_show_contact').is(':checked'));
        $('#pv-footer-disclaimer').toggleClass('d-none', !$('#report_footer_show_disclaimer').is(':checked')).text($('#report_footer').val());
        $('#pv-footer-page').toggleClass('d-none', !$('#report_footer_show_page_number').is(':checked'));
        $('#pv-footer-accent').toggleClass('d-none', !$('#report_footer_show_accent_line').is(':checked'));
        $('#pv-end-report').toggleClass('d-none', !$('#report_footer_show_end_of_report').is(':checked'));
    }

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
