<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-file-medical-alt text-primary mr-2"></i>Report Configuration
            </h4>
            <p class="text-muted small mb-0">Configure pathology report structure, clinical layout rules, disclaimers, and view live formatting previews.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="button" class="btn btn-outline-info btn-sm px-3 mr-2" id="btnOpenReportModal">
                <i class="fas fa-eye mr-1"></i> Interactive PDF Preview
            </button>
            <button type="submit" form="form-reports" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Report Rules
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" id="form-reports" class="settings-form" data-section="reports">
    @csrf
    <input type="hidden" name="_section" value="reports">

    <div class="row">
        <!-- Left: Configuration Form -->
        <div class="col-xl-6 mb-4">
            <!-- Section A: Report Identity & Header/Footer -->
            <div class="card settings-card mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-heading text-secondary mr-2"></i>Header & Footer Architecture
                    </h6>
                    <span class="text-muted small">Standard letterhead vs software-generated header layout</span>
                </div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        <label for="report_header_style" class="form-label-custom">Header Print Mode</label>
                        @php
                            $headerStyle = \App\Models\Setting::get('report_header_style', 'letterhead');
                        @endphp
                        <select name="report_header_style" id="report_header_style" class="form-control form-control-custom">
                            <option value="letterhead" {{ in_array($headerStyle, ['letterhead', 'without_header']) ? 'selected' : '' }}>
                                Without Header
                            </option>
                            <option value="standard" {{ in_array($headerStyle, ['standard', 'letterhead_report']) ? 'selected' : '' }}>
                                Letterhead Report
                            </option>
                        </select>
                        <small class="form-text text-muted">Choose <strong>Without Header</strong> for pre-printed A4 stationery or <strong>Letterhead Report</strong> for complete digital letterhead.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="report_footer" class="form-label-custom">Default Report Footer Disclaimer</label>
                        <textarea name="report_footer" id="report_footer" rows="2" class="form-control form-control-custom" placeholder="e.g. Computer Generated Clinical Report — Authentic only with authorized verification QR code.">{{ old('report_footer', \App\Models\Setting::get('report_footer', 'Computer Generated Invoice — No Signature Required')) }}</textarea>
                        <small class="form-text text-muted">Printed at the very bottom of every released diagnostic report page.</small>
                    </div>
                </div>
            </div>

            <!-- Section B: Clinical Report Content Switches -->
            <div class="card settings-card mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-sliders-h text-secondary mr-2"></i>Clinical Content Switches
                    </h6>
                    <span class="text-muted small">Control dynamic clinical components rendered on report bodies</span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <!-- Switch 1: Patient Information -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Patient Demographics Banner</h6>
                                <small class="text-muted">Displays Patient Name, MRN/ID, Age, Gender, and Accession Date</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_patient_info_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_patient_info" name="report_show_patient_info" value="1" {{ \App\Models\Setting::get('report_show_patient_info', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_patient_info"></label>
                            </div>
                        </li>

                        <!-- Switch 2: Referral Doctor / Centre -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Referral Doctor & Centre</h6>
                                <small class="text-muted">Print referring physician and collection facility credentials</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_doctor_info_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_doctor_info" name="report_show_doctor_info" value="1" {{ \App\Models\Setting::get('report_show_doctor_info', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_doctor_info"></label>
                            </div>
                        </li>

                        <!-- Switch 3: Biological Reference Ranges -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Biological Reference Intervals</h6>
                                <small class="text-muted">Include reference range & measurement units column beside test values</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_ref_range_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_ref_range" name="report_show_ref_range" value="1" {{ \App\Models\Setting::get('report_show_ref_range', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_ref_range"></label>
                            </div>
                        </li>

                        <!-- Switch 4: Abnormal Flags -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Abnormal & Critical Value Badges</h6>
                                <small class="text-muted">Visually highlight results outside standard clinical biological limits (L, H, !)</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_abnormal_flags_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_abnormal_flags" name="report_show_abnormal_flags" value="1" {{ \App\Models\Setting::get('report_show_abnormal_flags', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_abnormal_flags"></label>
                            </div>
                        </li>

                        <!-- Switch: Automatically Bold Abnormal Result Values -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Automatically Bold Abnormal Result Values</h6>
                                <small class="text-muted">Automatically render a result value in bold when its evaluated result falls outside the applicable configured reference range.</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_bold_abnormal_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_bold_abnormal" name="report_bold_abnormal" value="1" {{ \App\Models\Setting::get('report_bold_abnormal', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_bold_abnormal"></label>
                            </div>
                        </li>

                        <!-- Switch 5: Pathologist Electronic Signature -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Pathologist Digital Signature</h6>
                                <small class="text-muted">Attach approved medical signatory signature block at report footer</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_signature_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_signature" name="report_show_signature" value="1" {{ \App\Models\Setting::get('report_show_signature', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_signature"></label>
                            </div>
                        </li>

                        <!-- Switch 6: QR Code for Verification -->
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Online Verification QR Code</h6>
                                <small class="text-muted">Render mobile-scannable cryptographic verification badge on report bottom</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="hidden" name="report_show_qr_code_present" value="1">
                                <input type="checkbox" class="custom-control-input" id="report_show_qr_code" name="report_show_qr_code" value="1" {{ \App\Models\Setting::get('report_show_qr_code', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_show_qr_code"></label>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right: Interactive Realistic Report Preview -->
        <div class="col-xl-6 mb-4">
            <div class="card settings-card h-100 shadow-sm border">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-file-invoice text-primary mr-2"></i>Live Layout Visualizer
                        </h6>
                        <span class="text-muted small">Real-time simulation using your active lab configurations</span>
                    </div>
                    <span class="badge badge-light border text-muted">A4 Sheet Simulation</span>
                </div>
                <div class="card-body p-3 bg-light d-flex justify-content-center">
                    <!-- Miniature A4 Sheet Paper Mockup -->
                    <div class="mock-sheet shadow rounded bg-white p-4" style="width: 100%; max-width: 480px; min-height: 580px; font-family: 'Inter', sans-serif; font-size: 11px; color: #1e293b; border: 1px solid #e2e8f0; position: relative;">
                        
                        <!-- Watermark Overlay if active -->
                        @if(\App\Models\Setting::get('report_watermark'))
                            <div style="position: absolute; top: 35%; left: 25%; width: 50%; opacity: 0.08; pointer-events: none; z-index: 1;">
                                <img src="{{ asset('storage/' . \App\Models\Setting::get('report_watermark')) }}" style="width: 100%;" alt="Watermark">
                            </div>
                        @endif

                        <!-- Header Mockup -->
                        @if($headerStyle === 'standard' || $headerStyle === 'letterhead_report')
                        <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom" id="preview-header-block">
                            <div class="d-flex align-items-center">
                                @php $previewLogo = \App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'); @endphp
                                @if($previewLogo)
                                    <img src="{{ asset('storage/' . $previewLogo) }}" alt="Logo" style="height: 38px; max-width: 80px; object-fit: contain;" class="mr-2">
                                @else
                                    <div class="badge badge-primary px-2 py-1 mr-2 font-weight-bold">BLP</div>
                                @endif
                                <div>
                                    <div class="font-weight-bold text-uppercase" style="font-size: 12px; color: #0f172a;">
                                        {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                                    </div>
                                    <div class="text-muted" style="font-size: 9px;">
                                        {{ Str::limit(\App\Models\Setting::get('lab_address', '123 Medical Blvd, Health City'), 40) }}
                                    </div>
                                    <div class="text-muted" style="font-size: 9px;">
                                        Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="badge badge-dark" style="font-size: 8px;">ISO 15189:2022</span>
                            </div>
                        </div>
                        @else
                        <div class="border border-dashed rounded p-2 mb-2 text-center text-muted" id="preview-header-block" style="background-color: #f8fafc; font-size: 9px;">
                            <i class="fas fa-file-alt mr-1 text-secondary"></i>
                            <span class="font-weight-bold">Pre-Printed Letterhead Clearance (Without Header)</span>
                            <div class="text-muted" style="font-size: 8px;">Top margin left clear for physical stationery. Software header & footer omitted.</div>
                        </div>
                        @endif

                        <!-- Patient Metadata Mockup -->
                        <div class="p-2 mb-2 rounded bg-light border" style="font-size: 9.5px; line-height: 1.4;">
                            <div class="row">
                                <div class="col-7">
                                    <div><strong>Patient:</strong> Mrs. Jane Doe (32 Y / F)</div>
                                    <div><strong>Ref By:</strong> Dr. A. K. Sharma, MD</div>
                                </div>
                                <div class="col-5 text-right">
                                    <div><strong>ID:</strong> BLS/26/08/001</div>
                                    <div><strong>Date:</strong> 04-Oct-2026</div>
                                </div>
                            </div>
                        </div>

                        <!-- Pathology Test Title -->
                        <div class="bg-secondary text-white font-weight-bold px-2 py-1 mb-2 text-uppercase text-center rounded" style="font-size: 10px;">
                            HEMATOLOGY & CLINICAL PATHOLOGY
                        </div>

                        <!-- Test Results Table -->
                        @php
                            $previewBoldAbnormal = \App\Models\Setting::get('report_bold_abnormal', '1') == '1';
                            $previewShowFlags = \App\Models\Setting::get('report_show_abnormal_flags', '1') == '1';
                            $previewShowRanges = \App\Models\Setting::get('report_show_ref_range', '1') == '1';
                        @endphp
                        <table class="table table-sm table-borderless mb-2" style="font-size: 9.5px;">
                            <thead>
                                <tr class="border-bottom" style="color: #64748b; font-size: 9px;">
                                    <th>TEST PARAMETER</th>
                                    <th>RESULT</th>
                                    <th>UNIT</th>
                                    @if($previewShowRanges)
                                        <th>REF. RANGE</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                {{-- 1. Normal result: regular font weight --}}
                                <tr class="border-bottom">
                                    <td class="font-weight-bold">Hemoglobin (Hb)</td>
                                    <td class="text-dark" style="font-weight: normal;">13.5</td>
                                    <td>g/dL</td>
                                    @if($previewShowRanges)
                                        <td>12.0 – 15.0</td>
                                    @endif
                                </tr>
                                {{-- 2. Low result: bold when setting enabled --}}
                                <tr class="border-bottom">
                                    <td class="font-weight-bold">Platelet Count</td>
                                    <td class="text-dark" style="font-weight: {{ $previewBoldAbnormal ? 'bold' : 'normal' }};">
                                        110,000
                                        @if($previewShowFlags)
                                            <span class="badge badge-warning text-dark p-0 px-1 font-weight-normal ml-1" style="font-size: 8px;">LOW</span>
                                        @endif
                                    </td>
                                    <td>/cu.mm</td>
                                    @if($previewShowRanges)
                                        <td>150,000 – 450,000</td>
                                    @endif
                                </tr>
                                {{-- 3. High result: bold when setting enabled --}}
                                <tr class="border-bottom">
                                    <td class="font-weight-bold">Fasting Blood Sugar</td>
                                    <td class="text-dark" style="font-weight: {{ $previewBoldAbnormal ? 'bold' : 'normal' }};">
                                        145.0
                                        @if($previewShowFlags)
                                            <span class="badge badge-danger p-0 px-1 font-weight-normal ml-1" style="font-size: 8px;">HIGH</span>
                                        @endif
                                    </td>
                                    <td>mg/dL</td>
                                    @if($previewShowRanges)
                                        <td>70.0 – 100.0</td>
                                    @endif
                                </tr>
                                {{-- 4. Result manually marked bold without reference range --}}
                                <tr class="border-bottom">
                                    <td class="font-weight-bold">C-Reactive Protein (CRP)</td>
                                    <td class="text-dark" style="font-weight: {{ $previewBoldAbnormal ? 'bold' : 'normal' }};">
                                        Reactive
                                    </td>
                                    <td>—</td>
                                    @if($previewShowRanges)
                                        <td>—</td>
                                    @endif
                                </tr>
                                {{-- 5. Critical result retaining critical indicator --}}
                                <tr class="border-bottom">
                                    <td class="font-weight-bold">Serum Potassium</td>
                                    <td class="text-dark" style="font-weight: {{ $previewBoldAbnormal ? 'bold' : 'normal' }};">
                                        2.4
                                        @if($previewShowFlags)
                                            <span class="badge badge-danger p-0 px-1 font-weight-bold ml-1" style="font-size: 8px;">! CRITICAL</span>
                                        @endif
                                    </td>
                                    <td>mmol/L</td>
                                    @if($previewShowRanges)
                                        <td>3.5 – 5.1</td>
                                    @endif
                                </tr>
                            </tbody>
                        </table>
                        <div class="text-muted small text-center mb-2 font-italic" style="font-size: 8px;">
                            * Illustrative simulation reflecting active formatting & clinical indicator toggles
                        </div>

                        <!-- Signatory & QR Block -->
                        <div class="d-flex justify-content-between align-items-end pt-3 mt-4 border-top">
                            <div>
                                <div class="d-inline-block border p-1 bg-light text-center" style="font-size: 8px;">
                                    <i class="fas fa-qrcode fa-2x text-dark"></i>
                                    <div style="font-size: 7px;" class="text-muted mt-1">VERIFIED</div>
                                </div>
                            </div>
                            <div class="text-right">
                                @php $sigPreview = \App\Models\Setting::get('signatory_signature'); @endphp
                                @if($sigPreview)
                                    <img src="{{ asset('storage/' . $sigPreview) }}" alt="Signature" style="max-height: 32px; max-width: 90px; object-fit: contain;">
                                @else
                                    <div class="text-muted font-italic" style="font-size: 9px;">[ Digital Signature ]</div>
                                @endif
                                <div class="font-weight-bold" style="font-size: 10px;">
                                    {{ \App\Models\Setting::get('signatory_name', 'Dr. Authorized Signatory') }}
                                </div>
                                <div class="text-muted" style="font-size: 8px;">
                                    {{ \App\Models\Setting::get('signatory_designation', 'Consultant Pathologist') }}
                                </div>
                            </div>
                        </div>

                        <!-- Footer Legal Disclaimer -->
                        @if($headerStyle === 'standard' || $headerStyle === 'letterhead_report')
                        <div class="text-center text-muted mt-3 pt-1 border-top" id="preview-footer-block" style="font-size: 8px;">
                            {{ \App\Models\Setting::get('report_footer', 'Computer Generated Clinical Report — Authentic only with authorized verification QR code.') }}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
