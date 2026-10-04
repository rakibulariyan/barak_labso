<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-palette text-primary mr-2"></i>Branding
            </h4>
            <p class="text-muted small mb-0">Manage visual assets used across the application, reports, invoices and employee documents.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="submit" form="form-branding" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Branding Assets
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" id="form-branding" class="settings-form" data-section="branding">
    @csrf
    <input type="hidden" name="_section" value="branding">

    <div class="row">
        <!-- 1. Primary Logo Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-image text-primary mr-2"></i>Primary Logo
                        </h6>
                        <span class="text-muted small">Application navigation, sidebar, and web portal header</span>
                    </div>
                    <span class="badge badge-light border text-muted">Web UI</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="upload-dropzone mb-3 text-center p-3 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-2" style="min-height: 100px; max-height: 120px;">
                            @php $labLogo = \App\Models\Setting::get('lab_logo'); @endphp
                            @if($labLogo)
                                <img src="{{ asset('storage/' . $labLogo) }}" alt="Primary Logo" class="img-fluid rounded brand-preview-img" style="max-height: 90px; max-width: 180px; object-fit: contain;">
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center">
                                    <i class="fas fa-image fa-2x mb-1 text-secondary opacity-50"></i>
                                    <span>No Logo Uploaded (Default Fallback Active)</span>
                                </div>
                            @endif
                        </div>
                        <p class="small text-muted mb-0">Recommended: Transparent PNG or SVG (Minimum 300 × 80 px)</p>
                    </div>

                    <div>
                        <input type="file" name="lab_logo" id="lab_logo" class="d-none branding-file-input" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                        <input type="hidden" name="remove_lab_logo" id="remove_lab_logo" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">PNG, JPG, WebP</span> • Max 2 MB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#lab_logo">
                                    <i class="fas fa-upload mr-1"></i> {{ $labLogo ? 'Replace' : 'Upload Logo' }}
                                </button>
                                @if($labLogo)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_lab_logo" title="Remove asset">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Application Favicon Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-bookmark text-info mr-2"></i>Favicon
                        </h6>
                        <span class="text-muted small">Browser tab icon, bookmark badge, and mobile shortcuts</span>
                    </div>
                    <span class="badge badge-light border text-muted">Tab Icon</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="upload-dropzone mb-3 text-center p-3 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-2" style="min-height: 100px; max-height: 120px;">
                            @php $favicon = \App\Models\Setting::get('lab_favicon'); @endphp
                            @if($favicon)
                                <img src="{{ asset('storage/' . $favicon) }}" alt="Favicon" class="img-thumbnail rounded brand-preview-img" style="max-height: 56px; max-width: 56px; object-fit: contain;">
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center">
                                    <i class="fas fa-globe fa-2x mb-1 text-secondary opacity-50"></i>
                                    <span>Default Browser Icon (/favicon.ico)</span>
                                </div>
                            @endif
                        </div>
                        <p class="small text-muted mb-0">Recommended: Square 64 × 64 px or 32 × 32 px (.ico, .png)</p>
                    </div>

                    <div>
                        <input type="file" name="lab_favicon" id="lab_favicon" class="d-none branding-file-input" accept=".ico,image/png,image/x-icon,image/svg+xml">
                        <input type="hidden" name="remove_lab_favicon" id="remove_lab_favicon" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">ICO, PNG, SVG</span> • Max 512 KB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#lab_favicon">
                                    <i class="fas fa-upload mr-1"></i> {{ $favicon ? 'Replace' : 'Upload Favicon' }}
                                </button>
                                @if($favicon)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_lab_favicon" title="Remove asset">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Report & Diagnostics Logo Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-file-medical text-success mr-2"></i>Report Logo
                        </h6>
                        <span class="text-muted small">High-resolution logo printed on top of Pathology Reports</span>
                    </div>
                    <span class="badge badge-light border text-muted">PDF Reports</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="upload-dropzone mb-3 text-center p-3 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-2" style="min-height: 100px; max-height: 120px;">
                            @php 
                                $reportLogo = \App\Models\Setting::get('report_logo');
                                $displayReportLogo = $reportLogo ?: \App\Models\Setting::get('lab_logo');
                            @endphp
                            @if($displayReportLogo)
                                <img src="{{ asset('storage/' . $displayReportLogo) }}" alt="Report Logo" class="img-fluid rounded brand-preview-img" style="max-height: 90px; max-width: 180px; object-fit: contain;">
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center">
                                    <i class="fas fa-file-medical-alt fa-2x mb-1 text-secondary opacity-50"></i>
                                    <span>Falls back to Primary Logo if empty</span>
                                </div>
                            @endif
                        </div>
                        <p class="small text-muted mb-0">High-DPI logo for 300 DPI laser printing on reports</p>
                    </div>

                    <div>
                        <input type="file" name="report_logo" id="report_logo" class="d-none branding-file-input" accept="image/png,image/jpeg,image/webp">
                        <input type="hidden" name="remove_report_logo" id="remove_report_logo" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">PNG, JPG, WebP</span> • Max 2 MB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#report_logo">
                                    <i class="fas fa-upload mr-1"></i> {{ $reportLogo ? 'Replace' : 'Upload Report Logo' }}
                                </button>
                                @if($reportLogo)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_report_logo" title="Remove asset">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Invoice & Billing Logo Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-file-invoice-dollar text-primary mr-2"></i>Invoice Logo
                        </h6>
                        <span class="text-muted small">Logo printed on customer receipts and billing statements</span>
                    </div>
                    <span class="badge badge-light border text-muted">Invoices</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="upload-dropzone mb-3 text-center p-3 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-2" style="min-height: 100px; max-height: 120px;">
                            @php 
                                $invoiceLogo = \App\Models\Setting::get('invoice_logo');
                                $displayInvoiceLogo = $invoiceLogo ?: (\App\Models\Setting::get('report_logo') ?: \App\Models\Setting::get('lab_logo'));
                            @endphp
                            @if($displayInvoiceLogo)
                                <img src="{{ asset('storage/' . $displayInvoiceLogo) }}" alt="Invoice Logo" class="img-fluid rounded brand-preview-img" style="max-height: 90px; max-width: 180px; object-fit: contain;">
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center">
                                    <i class="fas fa-receipt fa-2x mb-1 text-secondary opacity-50"></i>
                                    <span>Falls back to Report / Primary Logo</span>
                                </div>
                            @endif
                        </div>
                        <p class="small text-muted mb-0">Recommended: Transparent PNG or SVG (Compact for invoice header)</p>
                    </div>

                    <div>
                        <input type="file" name="invoice_logo" id="invoice_logo" class="d-none branding-file-input" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                        <input type="hidden" name="remove_invoice_logo" id="remove_invoice_logo" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">PNG, JPG, WebP</span> • Max 2 MB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#invoice_logo">
                                    <i class="fas fa-upload mr-1"></i> {{ $invoiceLogo ? 'Replace' : 'Upload Invoice Logo' }}
                                </button>
                                @if($invoiceLogo)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_invoice_logo" title="Remove asset">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Report Watermark Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-stamp text-warning mr-2"></i>Report Background Watermark
                        </h6>
                        <span class="text-muted small">Subtle security watermark embedded behind diagnostic test tables</span>
                    </div>
                    <span class="badge badge-light border text-muted">Security</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="upload-dropzone mb-3 text-center p-3 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-2" style="min-height: 100px; max-height: 120px;">
                            @php $watermark = \App\Models\Setting::get('report_watermark'); @endphp
                            @if($watermark)
                                <img src="{{ asset('storage/' . $watermark) }}" alt="Watermark" class="img-fluid rounded brand-preview-img" style="max-height: 80px; max-width: 140px; object-fit: contain; opacity: 0.65;">
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center">
                                    <i class="fas fa-fingerprint fa-2x mb-1 text-secondary opacity-50"></i>
                                    <span>No Background Watermark Configured</span>
                                </div>
                            @endif
                        </div>
                        <p class="small text-muted mb-0">Recommended: Light grayscale transparent PNG (Opacity 8-12%)</p>
                    </div>

                    <div>
                        <input type="file" name="report_watermark" id="report_watermark" class="d-none branding-file-input" accept="image/png,image/jpeg,image/webp">
                        <input type="hidden" name="remove_report_watermark" id="remove_report_watermark" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">PNG, JPG, WebP</span> • Max 2 MB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#report_watermark">
                                    <i class="fas fa-upload mr-1"></i> {{ $watermark ? 'Replace' : 'Upload Watermark' }}
                                </button>
                                @if($watermark)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_report_watermark" title="Remove asset">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
