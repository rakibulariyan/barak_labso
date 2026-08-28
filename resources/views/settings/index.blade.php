@extends('layouts.app')

@section('title', 'Lab Configurations')
@section('page-title', 'Global Laboratory & System Configurations')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" id="settingsForm">
    @csrf
    
    <div class="row">
        <!-- Left Column: Identity & Branding Assets -->
        <div class="col-lg-7">
            <!-- 1. Site & Laboratory Identity Card -->
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-id-card mr-2 text-primary"></i>Site & Laboratory Identity
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Configure separate identities for the web application portal and diagnostic documents.</p>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_title" class="font-weight-bold">Site Title <span class="text-danger">*</span></label>
                                <input type="text" name="site_title" id="site_title" class="form-control" value="{{ old('site_title', \App\Models\Setting::get('site_title', \App\Models\Setting::get('lab_name', 'Barak Pathology Lab'))) }}" required placeholder="e.g. Suraksha Diagnostics">
                                <small class="form-text text-muted">Used for application sidebar, login page, and browser titles.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lab_name" class="font-weight-bold">Diagnostic Lab Branding Name <span class="text-danger">*</span></label>
                                <input type="text" name="lab_name" id="lab_name" class="form-control" value="{{ old('lab_name', \App\Models\Setting::get('lab_name', 'Barak Pathology Lab')) }}" required placeholder="e.g. Suraksha Medical & Diagnostics Centre">
                                <small class="form-text text-muted">Used for clinical reports, invoices, and diagnostic documents.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lab_phone" class="font-weight-bold">Contact Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="lab_phone" id="lab_phone" class="form-control" value="{{ old('lab_phone', \App\Models\Setting::get('lab_phone', '+91 98765 43210')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lab_email" class="font-weight-bold">Support Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="lab_email" id="lab_email" class="form-control" value="{{ old('lab_email', \App\Models\Setting::get('lab_email', 'contact@baraklab.com')) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lab_address" class="font-weight-bold">Clinic Full Address <span class="text-danger">*</span></label>
                        <textarea name="lab_address" id="lab_address" rows="3" class="form-control" required>{{ old('lab_address', \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi')) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-0">
                                <label for="currency_symbol" class="font-weight-bold">Currency Symbol <span class="text-danger">*</span></label>
                                <input type="text" name="currency_symbol" id="currency_symbol" class="form-control" value="{{ old('currency_symbol', \App\Models\Setting::get('currency_symbol', '₹')) }}" required style="max-width: 120px;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Branding Assets Card -->
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-images mr-2 text-primary"></i>Branding Assets
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Manage graphical logos, favicons, and document background watermarks.</p>
                </div>
                <div class="card-body">
                    <!-- Primary Logo & Favicon Row -->
                    <div class="row align-items-center mb-4 border-bottom pb-3">
                        <!-- Primary Logo -->
                        <div class="col-md-6 border-right">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-1">Primary Logo</label>
                                    @if(\App\Models\Setting::get('lab_logo'))
                                        <img src="{{ asset('storage/' . \App\Models\Setting::get('lab_logo')) }}" alt="Primary Logo" class="img-thumbnail bg-light" style="max-height: 65px; max-width: 85px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light font-weight-bold" style="height: 60px; width: 60px; font-size: 1.1rem;">
                                            {{ strtoupper(substr(\App\Models\Setting::get('site_title', \App\Models\Setting::get('lab_name', 'BL')), 0, 2)) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="lab_logo" class="font-weight-bold small">Primary Logo</label>
                                        <div class="custom-file">
                                            <input type="file" name="lab_logo" id="lab_logo" class="custom-file-input" accept="image/*">
                                            <label class="custom-file-label" for="lab_logo">Choose file...</label>
                                        </div>
                                        <small class="text-muted d-block mt-1">Application UI & Sidebar. Max 2MB.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Favicon -->
                        <div class="col-md-6">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-1">Favicon</label>
                                    @if(\App\Models\Setting::get('lab_favicon'))
                                        <img src="{{ asset('storage/' . \App\Models\Setting::get('lab_favicon')) }}" alt="Favicon" class="img-thumbnail bg-light" style="max-height: 48px; max-width: 48px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light font-weight-bold" style="height: 48px; width: 48px; font-size: 0.9rem;">
                                            FAV
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="lab_favicon" class="font-weight-bold small">Favicon</label>
                                        <div class="custom-file">
                                            <input type="file" name="lab_favicon" id="lab_favicon" class="custom-file-input" accept="image/*,.ico">
                                            <label class="custom-file-label" for="lab_favicon">Choose icon...</label>
                                        </div>
                                        <small class="text-muted d-block mt-1">Browser tab icon. Max 512KB.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Report Logo & Watermark Row -->
                    <div class="row align-items-center">
                        <!-- Report & Invoice Logo -->
                        <div class="col-md-6 border-right">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-1">Report Logo</label>
                                    @php
                                        $reportLogo = \App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo');
                                    @endphp
                                    @if($reportLogo)
                                        <img src="{{ asset('storage/' . $reportLogo) }}" alt="Report Logo" class="img-thumbnail bg-light" style="max-height: 65px; max-width: 85px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light font-weight-bold" style="height: 60px; width: 60px; font-size: 1.1rem;">
                                            {{ strtoupper(substr(\App\Models\Setting::get('lab_name', 'BL'), 0, 2)) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="report_logo" class="font-weight-bold small">Report & Invoice Logo</label>
                                        <div class="custom-file">
                                            <input type="file" name="report_logo" id="report_logo" class="custom-file-input" accept="image/*">
                                            <label class="custom-file-label" for="report_logo">Choose file...</label>
                                        </div>
                                        <small class="text-muted d-block mt-1">Falls back to Primary Logo if empty.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Watermark -->
                        <div class="col-md-6">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-1">Watermark</label>
                                    @if(\App\Models\Setting::get('report_watermark'))
                                        <img src="{{ asset('storage/' . \App\Models\Setting::get('report_watermark')) }}" alt="Watermark" class="img-thumbnail bg-light" style="max-height: 48px; max-width: 60px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light small" style="height: 48px; width: 60px; font-size: 0.75rem;">
                                            None
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="report_watermark" class="font-weight-bold small">Report Watermark</label>
                                        <div class="custom-file">
                                            <input type="file" name="report_watermark" id="report_watermark" class="custom-file-input" accept="image/*">
                                            <label class="custom-file-label" for="report_watermark">Choose image...</label>
                                        </div>
                                        <small class="text-muted d-block mt-1">Optional transparent background watermark.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Authorized Signatory & Signature Card -->
            <div class="card card-outline card-success shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-file-signature mr-2 text-success"></i>Authorized Signatory & Signature
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Configure the official lab signatory name, designation, and signature for Employee ID cards.</p>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="signatory_name" class="font-weight-bold">Signatory Name</label>
                                <input type="text" name="signatory_name" id="signatory_name" class="form-control" value="{{ old('signatory_name', \App\Models\Setting::get('signatory_name', '')) }}" placeholder="e.g. Dr. R. K. Sharma">
                                <small class="form-text text-muted">Full name of the proprietor or authorized signatory.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="signatory_designation" class="font-weight-bold">Signatory Designation</label>
                                <input type="text" name="signatory_designation" id="signatory_designation" class="form-control" value="{{ old('signatory_designation', \App\Models\Setting::get('signatory_designation', 'Proprietor / Authorized Signatory')) }}" placeholder="e.g. Proprietor / Managing Director">
                                <small class="form-text text-muted">Title displayed below the signatory name.</small>
                            </div>
                        </div>
                    </div>

                    <div class="row align-items-center mt-2 pt-2 border-top">
                        <div class="col-md-4 text-center mb-3 mb-md-0">
                            <label class="d-block small text-muted font-weight-bold mb-1">Current Signature</label>
                            @php
                                $sigImage = \App\Models\Setting::get('signatory_signature');
                            @endphp
                            @if($sigImage)
                                <div class="p-2 border rounded bg-light d-inline-block">
                                    <img src="{{ asset('storage/' . $sigImage) }}" alt="Signatory Signature" style="max-height: 55px; max-width: 130px; object-fit: contain;">
                                </div>
                            @else
                                <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light small" style="height: 55px; width: 130px; font-size: 0.75rem;">
                                    No Signature Uploaded
                                </div>
                            @endif
                        </div>
                        <div class="col-md-8">
                            <div class="form-group mb-2">
                                <label for="signatory_signature" class="font-weight-bold small">Upload Signature Image</label>
                                <div class="custom-file">
                                    <input type="file" name="signatory_signature" id="signatory_signature" class="custom-file-input" accept="image/png,image/jpeg,image/jpg,image/webp">
                                    <label class="custom-file-label" for="signatory_signature">Choose signature image...</label>
                                </div>
                                <small class="text-muted d-block mt-1">PNG with transparent background recommended. JPG/WebP accepted (Max 2MB).</small>
                            </div>
                            <div class="custom-control custom-checkbox mt-2">
                                <input type="checkbox" class="custom-control-input" id="signatory_signature_enabled" name="signatory_signature_enabled" value="1" {{ \App\Models\Setting::get('signatory_signature_enabled', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold text-dark" for="signatory_signature_enabled">
                                    Show signature on Employee ID Cards
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Report Print Configuration & Report Footer -->
        <div class="col-lg-5">
            <!-- 3. Report Print Configuration Card -->
            <div class="card card-outline card-info shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-info">
                        <i class="fas fa-print mr-2"></i>Report Print Calibration
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Configure paper geometry, margins, and typography for printed pathology reports.</p>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_paper_size" class="font-weight-bold">Paper Size</label>
                                <select name="print_paper_size" id="print_paper_size" class="form-control" required>
                                    <option value="A4" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'A4' ? 'selected' : '' }}>A4 (210 × 297 mm)</option>
                                    <option value="Letter" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'Letter' ? 'selected' : '' }}>Letter (8.5 × 11 in)</option>
                                    <option value="Legal" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'Legal' ? 'selected' : '' }}>Legal (8.5 × 14 in)</option>
                                    <option value="A5" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'A5' ? 'selected' : '' }}>A5 (148 × 210 mm)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_orientation" class="font-weight-bold">Orientation</label>
                                <select name="print_orientation" id="print_orientation" class="form-control" required>
                                    <option value="portrait" {{ old('print_orientation', \App\Models\Setting::get('print_orientation', 'portrait')) == 'portrait' ? 'selected' : '' }}>Portrait</option>
                                    <option value="landscape" {{ old('print_orientation', \App\Models\Setting::get('print_orientation', 'portrait')) == 'landscape' ? 'selected' : '' }}>Landscape</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_top_offset" class="font-weight-bold">Top Margin (mm) <span class="text-danger">*</span></label>
                                <input type="number" name="print_top_offset" id="print_top_offset" class="form-control" value="{{ old('print_top_offset', \App\Models\Setting::get('print_top_offset', '45')) }}" min="0" max="150" required>
                                <small class="text-muted">Space for letterhead</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_bottom_offset" class="font-weight-bold">Bottom Margin (mm) <span class="text-danger">*</span></label>
                                <input type="number" name="print_bottom_offset" id="print_bottom_offset" class="form-control" value="{{ old('print_bottom_offset', \App\Models\Setting::get('print_bottom_offset', '30')) }}" min="0" max="150" required>
                                <small class="text-muted">Space for sign/footer</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_left_offset" class="font-weight-bold">Left Margin (mm) <span class="text-danger">*</span></label>
                                <input type="number" name="print_left_offset" id="print_left_offset" class="form-control" value="{{ old('print_left_offset', \App\Models\Setting::get('print_left_offset', '15')) }}" min="0" max="100" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_right_offset" class="font-weight-bold">Right Margin (mm) <span class="text-danger">*</span></label>
                                <input type="number" name="print_right_offset" id="print_right_offset" class="form-control" value="{{ old('print_right_offset', \App\Models\Setting::get('print_right_offset', '15')) }}" min="0" max="100" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_font_size" class="font-weight-bold">Body Font Size (pt) <span class="text-danger">*</span></label>
                                <input type="number" name="print_font_size" id="print_font_size" class="form-control" value="{{ old('print_font_size', \App\Models\Setting::get('print_font_size', '11')) }}" min="6" max="30" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="print_line_height" class="font-weight-bold">Line Height <span class="text-danger">*</span></label>
                                <input type="number" step="0.1" name="print_line_height" id="print_line_height" class="form-control" value="{{ old('print_line_height', \App\Models\Setting::get('print_line_height', '1.4')) }}" min="0.5" max="3.0" required>
                            </div>
                        </div>
                    </div>

                    <!-- Calibration Actions Bar -->
                    <div class="border-top pt-3 mt-2 d-flex flex-wrap align-items-center justify-content-between">
                        <div class="btn-group mb-2">
                            <a href="{{ route('settings.test-print') }}" target="_blank" class="btn btn-outline-info btn-sm font-weight-bold" id="btnTestPrint" title="Print a non-persistent mock sample calibration report">
                                <i class="fas fa-print mr-1"></i> Test Print
                            </a>
                            <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold ml-1" id="btnPreviewReport" title="View interactive sample layout preview">
                                <i class="fas fa-eye mr-1"></i> Preview Report
                            </button>
                        </div>
                        <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold mb-2" id="btnResetDefaults" title="Reset calibration fields to system recommended values">
                            <i class="fas fa-undo mr-1"></i> Reset Defaults
                        </button>
                    </div>
                </div>
            </div>

            <!-- 4. Report Configuration Card -->
            <div class="card card-outline card-secondary shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-file-signature mr-2 text-secondary"></i>Report Configuration
                    </h5>
                    <p class="text-muted small mb-0 mt-1">Configure default legal notices and disclaimers appearing on reports.</p>
                </div>
                <div class="card-body">
                    <div class="form-group mb-0">
                        <label for="report_footer" class="font-weight-bold">Default Report Footer Note</label>
                        <input type="text" name="report_footer" id="report_footer" class="form-control" value="{{ old('report_footer', \App\Models\Setting::get('report_footer', 'Computer Generated Invoice — No Signature Required')) }}" placeholder="e.g. Computer Generated Report — No Signature Required">
                        <small class="form-text text-muted">Printed at the bottom of pathology test result documents.</small>
                    </div>
                </div>
            </div>

            <!-- Global Action Submission Card -->
            <div class="card shadow-sm border-0 bg-light mb-4">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <span class="text-muted small font-weight-bold"><i class="fas fa-shield-alt text-success mr-1"></i> Changes are audited in activity trail</span>
                    @can('settings.edit')
                        <button type="submit" class="btn btn-primary font-weight-bold px-4 shadow-sm">
                            <i class="fas fa-save mr-1"></i> Save Configurations
                        </button>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal: Interactive Report Live Preview -->
<div class="modal fade" id="previewReportModal" tabindex="-1" role="dialog" aria-labelledby="previewReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 90vw; height: 90vh;" role="document">
        <div class="modal-content h-100 shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title font-weight-bold" id="previewReportModalLabel">
                    <i class="fas fa-file-medical-alt mr-2 text-info"></i>Sample Pathology Report Print Calibration Preview
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 bg-secondary position-relative" style="height: calc(90vh - 120px);">
                <div id="previewSpinner" class="position-absolute w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light" style="z-index: 10;">
                    <div class="spinner-border text-primary mb-2" role="status" style="width: 3rem; height: 3rem;">
                        <span class="sr-only">Loading Preview...</span>
                    </div>
                    <p class="font-weight-bold text-muted">Rendering Sample Report Layout...</p>
                </div>
                <iframe id="reportPreviewIframe" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-between">
                <div class="small text-muted">
                    <i class="fas fa-info-circle mr-1 text-primary"></i> Preview reflects sample clinical data (CBC + LFT + FBS) without saving to database.
                </div>
                <div>
                    <a href="{{ route('settings.test-print') }}" target="_blank" class="btn btn-info btn-sm font-weight-bold mr-2" id="modalBtnDownload">
                        <i class="fas fa-external-link-alt mr-1"></i> Open in Tab
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm font-weight-bold px-3" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Custom file input file-name reflection
    $('.custom-file-input').on('change', function() {
        var fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName || 'Choose file...');
    });

    // Reset Defaults Action with Confirmation
    $('#btnResetDefaults').click(function(e) {
        e.preventDefault();
        if (confirm('Are you sure you want to reset report calibration fields to system recommended defaults?\n\n- Paper Size: A4\n- Orientation: Portrait\n- Top Margin: 45 mm\n- Bottom Margin: 30 mm\n- Left Margin: 15 mm\n- Right Margin: 15 mm\n- Body Font Size: 11 pt\n- Line Height: 1.4\n\n(Database settings will only be updated when you click "Save Configurations".)')) {
            $('#print_paper_size').val('A4');
            $('#print_orientation').val('portrait');
            $('#print_top_offset').val('45');
            $('#print_bottom_offset').val('30');
            $('#print_left_offset').val('15');
            $('#print_right_offset').val('15');
            $('#print_font_size').val('11');
            $('#print_line_height').val('1.4');
        }
    });

    // Test Print dynamic link builder
    $('#btnTestPrint, #modalBtnDownload').click(function(e) {
        var paperSize = $('#print_paper_size').val();
        var orientation = $('#print_orientation').val();
        var url = "{{ route('settings.test-print') }}?paper_size=" + encodeURIComponent(paperSize) + "&orientation=" + encodeURIComponent(orientation);
        $(this).attr('href', url);
    });

    // Preview Report Modal Launcher
    $('#btnPreviewReport').click(function(e) {
        e.preventDefault();
        var paperSize = $('#print_paper_size').val();
        var orientation = $('#print_orientation').val();
        var previewUrl = "{{ route('settings.preview') }}?paper_size=" + encodeURIComponent(paperSize) + "&orientation=" + encodeURIComponent(orientation) + "&t=" + new Date().getTime();
        
        $('#previewSpinner').show();
        $('#reportPreviewIframe').attr('src', previewUrl);
        $('#previewReportModal').modal('show');

        $('#reportPreviewIframe').on('load', function() {
            $('#previewSpinner').fadeOut(200);
        });
    });
});
</script>
@endpush
