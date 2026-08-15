@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'Global Laboratory Configurations')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    
<div class="row">
    <div class="col-md-7">
        <div class="card card-primary card-outline">
            <div class="card-header bg-light">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-cogs mr-2 text-primary"></i>Branding & Contact Information</h5>
            </div>
            <div class="card-body">
                    
                    <div class="row align-items-center mb-4 border-bottom pb-3">
                        <div class="col-md-6 border-right">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center text-md-left mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-2">Current Logo</label>
                                    @if(\App\Models\Setting::get('lab_logo'))
                                        <img src="{{ asset('storage/' . \App\Models\Setting::get('lab_logo')) }}" alt="Logo" class="img-thumbnail bg-light" style="max-height: 70px; max-width: 90px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light font-weight-bold" style="height: 70px; width: 70px; font-size: 1.2rem;">
                                            {{ strtoupper(substr(\App\Models\Setting::get('lab_name', 'BL'), 0, 2)) }}
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="lab_logo">Upload Brand Logo</label>
                                        <div class="custom-file">
                                            <input type="file" name="lab_logo" id="lab_logo" class="custom-file-input">
                                            <label class="custom-file-label" for="lab_logo">Choose image...</label>
                                        </div>
                                        <small class="text-muted">Square logo up to 2MB.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="row align-items-center">
                                <div class="col-md-4 text-center text-md-left mb-2 mb-md-0">
                                    <label class="d-block small text-muted font-weight-bold mb-2">Current Favicon</label>
                                    @if(\App\Models\Setting::get('lab_favicon'))
                                        <img src="{{ asset('storage/' . \App\Models\Setting::get('lab_favicon')) }}" alt="Favicon" class="img-thumbnail bg-light" style="max-height: 48px; max-width: 48px; object-fit: contain;">
                                    @else
                                        <div class="border rounded text-muted d-inline-flex align-items-center justify-content-center bg-light font-weight-bold" style="height: 48px; width: 48px; font-size: 1rem;">
                                            FA
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group mb-0">
                                        <label for="lab_favicon">Upload Favicon</label>
                                        <div class="custom-file">
                                            <input type="file" name="lab_favicon" id="lab_favicon" class="custom-file-input">
                                            <label class="custom-file-label" for="lab_favicon">Choose icon...</label>
                                        </div>
                                        <small class="text-muted">ICO/PNG format up to 512KB.</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lab_name">Diagnostic Lab Branding Name <span class="text-danger">*</span></label>
                        <input type="text" name="lab_name" id="lab_name" class="form-control" value="{{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lab_phone">Contact Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="lab_phone" id="lab_phone" class="form-control" value="{{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="lab_email">Support Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="lab_email" class="form-control" value="{{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}" name="lab_email" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lab_address">Clinic Full Address <span class="text-danger">*</span></label>
                        <textarea name="lab_address" id="lab_address" rows="3" class="form-control" required>{{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="report_footer">Reports Default Footer Note</label>
                        <input type="text" name="report_footer" id="report_footer" class="form-control" value="{{ \App\Models\Setting::get('report_footer', 'Computer Generated Invoice — No Signature Required') }}">
                    </div>

                    <div class="form-group">
                        <label for="currency_symbol">Currency Symbol <span class="text-danger">*</span></label>
                        <input type="text" name="currency_symbol" id="currency_symbol" class="form-control" value="{{ \App\Models\Setting::get('currency_symbol', '₹') }}" required>
                    </div>

                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save mr-1"></i> Save Configurations</button>
            </div>
        </div>
    </div>

    <!-- Side configurations & metadata details card -->
    <div class="col-md-5">
        <!-- Print Calibration Card -->
        <div class="card card-outline card-info mb-4">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-info"><i class="fas fa-print mr-2"></i>Report Print Calibration</h6>
            </div>
            <div class="card-body text-sm">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_paper_size" class="font-weight-bold mb-1">Paper Size</label>
                            <select name="print_paper_size" id="print_paper_size" class="form-control form-control-sm" required>
                                <option value="A4" {{ \App\Models\Setting::get('print_paper_size', 'A4') == 'A4' ? 'selected' : '' }}>A4</option>
                                <option value="Letter" {{ \App\Models\Setting::get('print_paper_size', 'A4') == 'Letter' ? 'selected' : '' }}>Letter</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_orientation" class="font-weight-bold mb-1">Orientation</label>
                            <select name="print_orientation" id="print_orientation" class="form-control form-control-sm" required>
                                <option value="portrait" {{ \App\Models\Setting::get('print_orientation', 'portrait') == 'portrait' ? 'selected' : '' }}>Portrait</option>
                                <option value="landscape" {{ \App\Models\Setting::get('print_orientation', 'portrait') == 'landscape' ? 'selected' : '' }}>Landscape</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_top_offset" class="font-weight-bold mb-1">Top Offset (mm) <span class="text-danger">*</span></label>
                            <input type="number" name="print_top_offset" id="print_top_offset" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_top_offset', '45') }}" min="0" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_bottom_offset" class="font-weight-bold mb-1">Bottom Offset (mm) <span class="text-danger">*</span></label>
                            <input type="number" name="print_bottom_offset" id="print_bottom_offset" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_bottom_offset', '30') }}" min="0" required>
                        </div>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_left_offset" class="font-weight-bold mb-1">Left Offset (mm) <span class="text-danger">*</span></label>
                            <input type="number" name="print_left_offset" id="print_left_offset" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_left_offset', '15') }}" min="0" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="print_right_offset" class="font-weight-bold mb-1">Right Offset (mm) <span class="text-danger">*</span></label>
                            <input type="number" name="print_right_offset" id="print_right_offset" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_right_offset', '15') }}" min="0" required>
                        </div>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label for="print_font_size" class="font-weight-bold mb-1">Body Font Size (pt) <span class="text-danger">*</span></label>
                            <input type="number" name="print_font_size" id="print_font_size" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_font_size', '11') }}" min="6" max="30" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label for="print_line_height" class="font-weight-bold mb-1">Line Height <span class="text-danger">*</span></label>
                            <input type="number" step="0.1" name="print_line_height" id="print_line_height" class="form-control form-control-sm" value="{{ \App\Models\Setting::get('print_line_height', '1.4') }}" min="0.5" max="3" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Environmental Details Card -->
        <div class="card card-outline card-secondary">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-secondary"><i class="fas fa-info-circle mr-2"></i>Environment Details</h6>
            </div>
            <div class="card-body text-sm font-weight-normal">
                <div class="mb-2"><strong>Timezone Configured:</strong> <span class="float-right text-muted">{{ config('app.timezone') }}</span></div>
                <div class="mb-2"><strong>Laravel Environment:</strong> <span class="float-right text-muted">{{ config('app.env') }}</span></div>
                <div class="mb-2"><strong>System Currency:</strong> <span class="float-right text-muted">INR (₹)</span></div>
                <div class="mb-2"><strong>Database Server Port:</strong> <span class="float-right text-muted">3306</span></div>
            </div>
        </div>
    </div>
</div>
</form>
@endsection
