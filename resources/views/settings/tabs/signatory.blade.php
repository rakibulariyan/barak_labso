<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-file-signature text-primary mr-2"></i>Authorized Signatory
            </h4>
            <p class="text-muted small mb-0">Configure the authorized medical officer or proprietor whose name, credentials and electronic signature appear on diagnostic reports and employee credentials.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <button type="submit" form="form-signatory" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-check mr-1"></i> Save Signatory
            </button>
        </div>
    </div>
</div>

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data" id="form-signatory" class="settings-form" data-section="signatory">
    @csrf
    <input type="hidden" name="_section" value="signatory">

    <div class="row">
        <!-- Left: Signatory Profile & Scope -->
        <div class="col-lg-6 mb-4">
            <!-- Signatory Details Card -->
            <div class="card settings-card mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-user-tie text-secondary mr-2"></i>Signatory Identity & Credentials
                    </h6>
                    <span class="text-muted small">Medical authority and organizational title</span>
                </div>
                <div class="card-body">
                    <div class="form-group mb-3">
                        <label for="signatory_name" class="form-label-custom">Signatory Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="signatory_name" id="signatory_name" class="form-control form-control-custom" value="{{ old('signatory_name', \App\Models\Setting::get('signatory_name', 'Dr. Authorized Signatory')) }}" required placeholder="e.g. Dr. R. K. Sharma">
                        <small class="form-text text-muted">Full doctor / pathologist name printed below the signature block.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label for="signatory_qualification" class="form-label-custom">Qualification</label>
                        <input type="text" name="signatory_qualification" id="signatory_qualification" class="form-control form-control-custom" value="{{ old('signatory_qualification', \App\Models\Setting::get('signatory_qualification', '')) }}" placeholder="e.g. MBBS, MD (Pathology)">
                        <small class="form-text text-muted">Academic & medical degrees.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label for="signatory_designation" class="form-label-custom">Signatory Designation <span class="text-danger">*</span></label>
                        <input type="text" name="signatory_designation" id="signatory_designation" class="form-control form-control-custom" value="{{ old('signatory_designation', \App\Models\Setting::get('signatory_designation', 'Proprietor / Authorized Signatory')) }}" required placeholder="e.g. Consultant Pathologist & Medical Director">
                        <small class="form-text text-muted">Official organizational or regulatory title.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="signatory_reg_number" class="form-label-custom">Medical Registration Number</label>
                        <input type="text" name="signatory_reg_number" id="signatory_reg_number" class="form-control form-control-custom" value="{{ old('signatory_reg_number', \App\Models\Setting::get('signatory_reg_number', '')) }}" placeholder="e.g. MCI / SMC Reg. No. 12345">
                        <small class="form-text text-muted">State Medical Council or NMC registration number.</small>
                    </div>
                </div>
            </div>

            <!-- Document Usage Settings -->
            <div class="card settings-card">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-toggle-on text-secondary mr-2"></i>Document Visibility Scope
                    </h6>
                    <span class="text-muted small">Select which document types automatically embed this signature</span>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Embed on Pathology Diagnostic Reports</h6>
                                <small class="text-muted">Print authorized signatory block on released patient test results</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="report_signature_enabled" name="report_signature_enabled" value="1" {{ \App\Models\Setting::get('report_signature_enabled', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="report_signature_enabled"></label>
                            </div>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3 px-4">
                            <div>
                                <h6 class="font-weight-bold mb-0 text-dark">Embed on Staff PVC ID Cards</h6>
                                <small class="text-muted">Print authorized signature on official employee identity badges</small>
                            </div>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="signatory_signature_enabled" name="signatory_signature_enabled" value="1" {{ \App\Models\Setting::get('signatory_signature_enabled', '1') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="signatory_signature_enabled"></label>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Right: Digital Signature Asset Card -->
        <div class="col-lg-6 mb-4">
            <div class="card settings-card h-100 shadow-sm border">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-signature text-success mr-2"></i>Signature Asset
                        </h6>
                        <span class="text-muted small">High-resolution electronic signature image file</span>
                    </div>
                    <span class="badge badge-light border text-muted">Security Asset</span>
                </div>
                <div class="card-body d-flex flex-column justify-content-between p-4">
                    <div class="upload-dropzone mb-3 text-center p-4 rounded" style="background: #f8fafc; border: 2px dashed #cbd5e1;">
                        <div class="preview-box d-flex align-items-center justify-content-center mx-auto mb-3" style="min-height: 120px;">
                            @php $sigImage = \App\Models\Setting::get('signatory_signature'); @endphp
                            @if($sigImage)
                                <div class="p-3 bg-white border rounded shadow-xs d-inline-block">
                                    <img src="{{ asset('storage/' . $sigImage) }}" alt="Signatory Signature" class="img-fluid rounded brand-preview-img" style="max-height: 80px; max-width: 220px; object-fit: contain;">
                                </div>
                            @else
                                <div class="text-muted small d-flex flex-column align-items-center justify-content-center py-3">
                                    <i class="fas fa-signature fa-3x mb-2 text-secondary opacity-50"></i>
                                    <span>No Digital Signature Uploaded</span>
                                </div>
                            @endif
                        </div>
                        <div class="alert alert-info py-2 px-3 small text-left mb-0" style="border-radius: 6px;">
                            <i class="fas fa-lightbulb mr-1"></i>
                            <strong>Best Practice:</strong> Use a transparent background PNG cropped tightly to the signature line with high resolution ($500 \times 180\text{ px}$).
                        </div>
                    </div>

                    <div>
                        <input type="file" name="signatory_signature" id="signatory_signature" class="d-none branding-file-input" accept="image/png,image/jpeg,image/jpg,image/webp">
                        <input type="hidden" name="remove_signatory_signature" id="remove_signatory_signature" value="0">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-3 border-top">
                            <div class="small text-muted">
                                <span class="font-weight-bold">PNG, JPG, WebP</span> • Max 2 MB
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary btn-sm px-3 trigger-file-upload" data-target="#signatory_signature">
                                    <i class="fas fa-upload mr-1"></i> {{ $sigImage ? 'Replace Signature' : 'Upload Signature' }}
                                </button>
                                @if($sigImage)
                                    <button type="button" class="btn btn-outline-danger btn-sm px-2 remove-asset-btn" data-input="#remove_signatory_signature" title="Remove signature">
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
