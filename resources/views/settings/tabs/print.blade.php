<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-print text-primary mr-2"></i>Print & Paper
            </h4>
            <p class="text-muted small mb-0">Configure report paper size, orientation, physical print margins and typography for diagnostic pathology reports.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="button" class="btn btn-outline-danger btn-sm px-3 mr-1 font-weight-bold" id="btnResetDefaults">
                <i class="fas fa-undo mr-1"></i> Reset Defaults
            </button>
            <a href="{{ route('settings.test-print') }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 mr-1 font-weight-bold" id="btnTestPrintDirect">
                <i class="fas fa-print mr-1"></i> Test Print
            </a>
            <button type="button" class="btn btn-info btn-sm px-3 mr-2 font-weight-bold shadow-sm" id="btnTriggerPreviewModal">
                <i class="fas fa-eye mr-1"></i> Preview Report
            </button>
            <button type="submit" form="form-print" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Calibration
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" id="form-print" class="settings-form" data-section="print">
    @csrf
    <input type="hidden" name="_section" value="print">

    <div class="row">
        <!-- Left: Paper & Typography Options -->
        <div class="col-lg-6 mb-4">
            <!-- Paper Geometry Card -->
            <div class="card settings-card mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-file text-secondary mr-2"></i>Paper Dimensions & Layout
                    </h6>
                    <span class="text-muted small">Standard sheet size and print feed orientation</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group mb-3 mb-sm-0">
                                <label for="print_paper_size" class="form-label-custom">Paper Size <span class="text-danger">*</span></label>
                                <select name="print_paper_size" id="print_paper_size" class="form-control form-control-custom" required>
                                    <option value="A4" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'A4' ? 'selected' : '' }}>A4 (210 × 297 mm) — Standard</option>
                                    <option value="Letter" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'Letter' ? 'selected' : '' }}>US Letter (8.5 × 11 in)</option>
                                    <option value="Legal" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'Legal' ? 'selected' : '' }}>US Legal (8.5 × 14 in)</option>
                                    <option value="A5" {{ old('print_paper_size', \App\Models\Setting::get('print_paper_size', 'A4')) == 'A5' ? 'selected' : '' }}>A5 (148 × 210 mm) — Compact</option>
                                </select>
                                <small class="form-text text-muted">Standard clinical diagnostic sheet format.</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group mb-0">
                                <label for="print_orientation" class="form-label-custom">Orientation <span class="text-danger">*</span></label>
                                <select name="print_orientation" id="print_orientation" class="form-control form-control-custom" required>
                                    <option value="portrait" {{ old('print_orientation', \App\Models\Setting::get('print_orientation', 'portrait')) == 'portrait' ? 'selected' : '' }}>Portrait (Vertical)</option>
                                    <option value="landscape" {{ old('print_orientation', \App\Models\Setting::get('print_orientation', 'portrait')) == 'landscape' ? 'selected' : '' }}>Landscape (Horizontal)</option>
                                </select>
                                <small class="form-text text-muted">Pathology reports are portrait by default.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Typography & Line Spacing Card -->
            <div class="card settings-card mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-font text-secondary mr-2"></i>Typography & Page Packing
                    </h6>
                    <span class="text-muted small">Control font sizing to prevent unwanted extra blank pages</span>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group mb-3 mb-sm-0">
                                <label for="print_font_size" class="form-label-custom">Body Font Size (pt) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" name="print_font_size" id="print_font_size" class="form-control form-control-custom" value="{{ old('print_font_size', \App\Models\Setting::get('print_font_size', '11')) }}" min="6" max="30" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text bg-light border-left-0 font-weight-bold text-muted small">pt</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Standard: 10–12 pt for clear readability.</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group mb-0">
                                <label for="print_line_height" class="form-label-custom">Line Height Ratio <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.1" name="print_line_height" id="print_line_height" class="form-control form-control-custom" value="{{ old('print_line_height', \App\Models\Setting::get('print_line_height', '1.4')) }}" min="0.5" max="3.0" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text bg-light border-left-0 font-weight-bold text-muted small">em</span>
                                    </div>
                                </div>
                                <small class="form-text text-muted">Vertical spacing between parameter rows.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Margin Input Controls -->
            <div class="card settings-card">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-arrows-alt text-secondary mr-2"></i>Margin Value Controls
                    </h6>
                    <span class="text-muted small">Exact physical clearance offsets specified in millimeters</span>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-6">
                            <label for="print_top_offset" class="form-label-custom">Top Margin <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="print_top_offset" id="print_top_offset" class="form-control form-control-custom margin-input" value="{{ old('print_top_offset', \App\Models\Setting::get('print_top_offset', '45')) }}" min="0" max="150" required>
                                <div class="input-group-append">
                                    <span class="input-group-text bg-light font-weight-bold text-muted small">mm</span>
                                </div>
                            </div>
                            <small class="text-muted">Clears physical letterhead header</small>
                        </div>
                        <div class="col-6">
                            <label for="print_bottom_offset" class="form-label-custom">Bottom Margin <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="print_bottom_offset" id="print_bottom_offset" class="form-control form-control-custom margin-input" value="{{ old('print_bottom_offset', \App\Models\Setting::get('print_bottom_offset', '30')) }}" min="0" max="150" required>
                                <div class="input-group-append">
                                    <span class="input-group-text bg-light font-weight-bold text-muted small">mm</span>
                                </div>
                            </div>
                            <small class="text-muted">Clears signatory/footer block</small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <label for="print_left_offset" class="form-label-custom">Left Margin <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="print_left_offset" id="print_left_offset" class="form-control form-control-custom margin-input" value="{{ old('print_left_offset', \App\Models\Setting::get('print_left_offset', '15')) }}" min="0" max="100" required>
                                <div class="input-group-append">
                                    <span class="input-group-text bg-light font-weight-bold text-muted small">mm</span>
                                </div>
                            </div>
                            <small class="text-muted">Side margin for binding/punch</small>
                        </div>
                        <div class="col-6">
                            <label for="print_right_offset" class="form-label-custom">Right Margin <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="print_right_offset" id="print_right_offset" class="form-control form-control-custom margin-input" value="{{ old('print_right_offset', \App\Models\Setting::get('print_right_offset', '15')) }}" min="0" max="100" required>
                                <div class="input-group-append">
                                    <span class="input-group-text bg-light font-weight-bold text-muted small">mm</span>
                                </div>
                            </div>
                            <small class="text-muted">Outer right margin</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Interactive Visual Margin Diagram -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100 shadow-sm border">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-ruler-combined text-primary mr-2"></i>Visual Margin Calibration Diagram
                        </h6>
                        <span class="text-muted small">Dynamic representation of physical page offsets</span>
                    </div>
                    <span class="badge badge-light border text-muted">Interactive</span>
                </div>
                <div class="card-body bg-light d-flex flex-column align-items-center justify-content-center p-4">
                    
                    <!-- Margin Diagram Container -->
                    <div class="margin-diagram-wrapper position-relative text-center" style="width: 100%; max-width: 380px;">
                        
                        <!-- Top Indicator -->
                        <div class="indicator-top mb-2">
                            <span class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size: 11px;">
                                TOP MARGIN: <span id="lblTopMargin">{{ \App\Models\Setting::get('print_top_offset', '45') }}</span> mm
                            </span>
                            <div class="text-primary mt-1"><i class="fas fa-arrow-down"></i></div>
                        </div>

                        <!-- Paper Sheet Simulation -->
                        <div class="d-flex align-items-center justify-content-between">
                            
                            <!-- Left Indicator -->
                            <div class="indicator-left text-right pr-2" style="width: 75px;">
                                <div class="text-primary mb-1"><i class="fas fa-arrow-right"></i></div>
                                <span class="badge badge-primary px-2 py-1 font-weight-bold" style="font-size: 10px;">
                                    <span id="lblLeftMargin">{{ \App\Models\Setting::get('print_left_offset', '15') }}</span> mm
                                </span>
                            </div>

                            <!-- Sheet Body Area -->
                            <div class="sheet-frame bg-white shadow rounded border p-3 flex-grow-1" style="min-height: 280px; border-color: #cbd5e1 !important; display: flex; flex-direction: column; justify-content: space-between;">
                                <!-- Top Letterhead Zone -->
                                <div class="letterhead-zone border-dashed p-2 rounded text-center" style="border: 2px dashed #94a3b8; background: #f1f5f9;">
                                    <small class="font-weight-bold text-muted text-uppercase" style="font-size: 9px;">
                                        <i class="fas fa-hospital mr-1"></i>Pre-Printed Letterhead Clearance Area
                                    </small>
                                </div>

                                <!-- Printable Clinical Body Zone -->
                                <div class="printable-body-zone border p-3 rounded text-center my-3 bg-white" style="border: 1px solid #3b82f6 !important; background: #eff6ff;">
                                    <div class="font-weight-bold text-primary mb-1" style="font-size: 11px;">
                                        <i class="fas fa-file-medical-alt mr-1"></i>REPORT CLINICAL CONTENT BODY
                                    </div>
                                    <small class="text-muted" style="font-size: 9px;">
                                        Patient Details • Test Tables • Reference Intervals
                                    </small>
                                </div>

                                <!-- Bottom Signatory Zone -->
                                <div class="signatory-zone border-dashed p-2 rounded text-center" style="border: 2px dashed #94a3b8; background: #f1f5f9;">
                                    <small class="font-weight-bold text-muted text-uppercase" style="font-size: 9px;">
                                        <i class="fas fa-signature mr-1"></i>Signatures & Legal Disclaimer Margin
                                    </small>
                                </div>
                            </div>

                            <!-- Right Indicator -->
                            <div class="indicator-right text-left pl-2" style="width: 75px;">
                                <div class="text-primary mb-1"><i class="fas fa-arrow-left"></i></div>
                                <span class="badge badge-primary px-2 py-1 font-weight-bold" style="font-size: 10px;">
                                    <span id="lblRightMargin">{{ \App\Models\Setting::get('print_right_offset', '15') }}</span> mm
                                </span>
                            </div>
                        </div>

                        <!-- Bottom Indicator -->
                        <div class="indicator-bottom mt-2">
                            <div class="text-primary mb-1"><i class="fas fa-arrow-up"></i></div>
                            <span class="badge badge-primary px-3 py-1 font-weight-bold" style="font-size: 11px;">
                                BOTTOM MARGIN: <span id="lblBottomMargin">{{ \App\Models\Setting::get('print_bottom_offset', '30') }}</span> mm
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-white rounded border text-muted small w-100" style="font-size: 11px;">
                        <i class="fas fa-info-circle text-primary mr-1"></i>
                        <strong>Clinical Recommendation:</strong> For labs feeding pre-printed letterheads into standard laser printers, maintain Top Margin $\ge 40\text{ mm}$ and Bottom Margin $\ge 25\text{ mm}$ to prevent text collisions.
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
