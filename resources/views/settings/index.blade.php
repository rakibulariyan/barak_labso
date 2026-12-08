@extends('layouts.app')

@section('title', 'Lab Configurations')
@section('page-title', 'Lab Configurations')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item active" id="activeBreadcrumbText">
        @switch($activeTab)
            @case('branding') Branding Assets @break
            @case('reports') Report Configuration @break
            @case('print') Print & Paper @break
            @case('signatory') Authorized Signatory @break
            @case('documents') Documents @break
            @case('numbering') Numbering @break
            @case('localization') Localization @break
            @case('notifications') Notifications @break
            @case('system') System Information @break
            @default Lab Identity
        @endswitch
    </li>
@endsection

@push('styles')
<style>
    /* ========================================================
       Enterprise Settings Workspace Design System
       ======================================================== */
    .settings-workspace {
        background-color: transparent;
    }

    .settings-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }

    .settings-nav-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        position: sticky;
        top: 20px;
        z-index: 10;
    }

    .settings-nav-header {
        font-size: 11px;
        letter-spacing: 0.05em;
        color: #94a3b8;
        font-weight: 700;
        padding: 12px 16px 4px 16px;
        text-transform: uppercase;
    }

    .settings-nav-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 16px;
        color: #475569;
        font-size: 13.5px;
        font-weight: 500;
        border-left: 3px solid transparent;
        border-radius: 0;
        transition: all 0.15s ease-in-out;
        text-decoration: none !important;
    }

    .settings-nav-link i {
        width: 20px;
        font-size: 14px;
        color: #64748b;
        margin-right: 8px;
        transition: color 0.15s ease;
    }

    .settings-nav-link:hover {
        background: #f8fafc;
        color: #1e293b;
    }

    .settings-nav-link:hover i {
        color: #2563eb;
    }

    .settings-nav-link.active {
        background: #f1f5f9;
        color: #0f172a;
        font-weight: 600;
        border-left-color: #2563eb;
    }

    .settings-nav-link.active i {
        color: #2563eb;
    }

    .form-label-custom {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 5px;
        display: block;
    }

    .form-control-custom {
        height: 42px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        font-size: 13.5px;
        color: #1e293b;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .form-control-custom:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }

    textarea.form-control-custom {
        height: auto;
    }

    /* Sticky Save Notification Bar */
    .sticky-save-bar {
        position: fixed;
        bottom: 24px;
        right: 30px;
        left: 280px; /* Offset for AdminLTE sidebar */
        background: #0f172a;
        color: #ffffff;
        border-radius: 10px;
        padding: 12px 20px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
        z-index: 1040;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        border: 1px solid #334155;
    }

    @media (max-width: 991.98px) {
        .sticky-save-bar {
            left: 20px;
            right: 20px;
            bottom: 15px;
        }
    }

    /* Custom Switch Modernization */
    .custom-switch .custom-control-label::before {
        height: 20px;
        width: 36px;
        border-radius: 10px;
        border-color: #cbd5e1;
    }

    .custom-switch .custom-control-label::after {
        width: 16px;
        height: 16px;
        border-radius: 50%;
        top: calc(0.25rem + 2px);
        left: calc(-2.25rem + 2px);
    }

    .custom-switch .custom-control-input:checked ~ .custom-control-label::before {
        background-color: #2563eb;
        border-color: #2563eb;
    }

    .custom-switch .custom-control-input:checked ~ .custom-control-label::after {
        transform: translateX(16px);
    }

    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }

    /* Mobile Horizontal Subnav Scroll */
    .mobile-subnav-scroll {
        overflow-x: auto;
        white-space: nowrap;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .mobile-subnav-scroll::-webkit-scrollbar {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="settings-workspace container-fluid pb-5">
    
    <!-- Top Workspace Header & Audit Badge Bar -->
    <div class="card settings-card border-0 mb-4 shadow-xs">
        <div class="card-body py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h3 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">Lab Configurations</h3>
                <p class="text-muted small mb-0">Configure laboratory identity, branding, reports and document preferences.</p>
            </div>
            
            <div class="d-flex align-items-center flex-wrap gap-2">
                <span class="badge badge-light border text-muted px-2 py-1 mr-2" id="saveStatusBadge">
                    <span class="status-dot bg-success mr-1"></span> All changes saved
                </span>
                
                @if($lastSetting)
                    <span class="text-muted small d-none d-sm-inline" id="lastUpdatedMetadata" title="Last updated timestamp from database">
                        <i class="far fa-clock text-muted mr-1"></i>Last updated: 
                        <strong class="text-dark">{{ $lastSetting->updated_at->format('d M Y, h:i A') }}</strong>
                        @if($lastActivity && $lastActivity->causer)
                            by <strong class="text-dark">{{ $lastActivity->causer->name }}</strong>
                        @endif
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Mobile / Tablet Quick Section Selector (< 992px) -->
    <div class="d-block d-lg-none mb-3">
        <div class="card settings-card p-2">
            <div class="input-group">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-white border-0 font-weight-bold text-muted small">
                        <i class="fas fa-bars mr-1"></i> SECTION:
                    </span>
                </div>
                <select class="form-control form-control-sm border-0 font-weight-bold text-primary" id="mobileSettingsNavSelect">
                    <optgroup label="CONFIGURATION">
                        <option value="identity" {{ $activeTab == 'identity' ? 'selected' : '' }}>Lab Identity</option>
                        <option value="branding" {{ $activeTab == 'branding' ? 'selected' : '' }}>Branding</option>
                        <option value="reports" {{ $activeTab == 'reports' ? 'selected' : '' }}>Report Configuration</option>
                        <option value="print" {{ $activeTab == 'print' ? 'selected' : '' }}>Print & Paper</option>
                        <option value="signatory" {{ $activeTab == 'signatory' ? 'selected' : '' }}>Authorized Signatory</option>
                        <option value="documents" {{ $activeTab == 'documents' ? 'selected' : '' }}>Documents</option>
                        <option value="numbering" {{ $activeTab == 'numbering' ? 'selected' : '' }}>Numbering</option>
                        <option value="localization" {{ $activeTab == 'localization' ? 'selected' : '' }}>Localization</option>
                        <option value="notifications" {{ $activeTab == 'notifications' ? 'selected' : '' }}>Notifications</option>
                    </optgroup>
                    <optgroup label="SYSTEM">
                        <option value="system" {{ $activeTab == 'system' ? 'selected' : '' }}>System Information</option>
                    </optgroup>
                </select>
            </div>
        </div>
    </div>

    <!-- Main Workspace Layout Grid -->
    <div class="row">
        
        <!-- ========================================================
             LEFT: Secondary Settings Navigation (Col 3)
             ======================================================== -->
        <div class="col-xl-3 col-lg-4 d-none d-lg-block">
            <div class="settings-nav-card shadow-xs">
                
                <!-- Group 1: Configuration -->
                <div class="settings-nav-header">Configuration</div>
                <nav class="nav flex-column">
                    <a href="?tab=identity" class="settings-nav-link {{ $activeTab == 'identity' ? 'active' : '' }}" data-tab="identity">
                        <span><i class="fas fa-id-card"></i>Lab Identity</span>
                    </a>
                    <a href="?tab=branding" class="settings-nav-link {{ $activeTab == 'branding' ? 'active' : '' }}" data-tab="branding">
                        <span><i class="fas fa-palette"></i>Branding</span>
                    </a>
                    <a href="?tab=reports" class="settings-nav-link {{ $activeTab == 'reports' ? 'active' : '' }}" data-tab="reports">
                        <span><i class="fas fa-file-medical-alt"></i>Report Configuration</span>
                    </a>
                    <a href="?tab=print" class="settings-nav-link {{ $activeTab == 'print' ? 'active' : '' }}" data-tab="print">
                        <span><i class="fas fa-print"></i>Print & Paper</span>
                    </a>
                    <a href="?tab=signatory" class="settings-nav-link {{ $activeTab == 'signatory' ? 'active' : '' }}" data-tab="signatory">
                        <span><i class="fas fa-file-signature"></i>Signatory</span>
                    </a>
                    <a href="?tab=documents" class="settings-nav-link {{ $activeTab == 'documents' ? 'active' : '' }}" data-tab="documents">
                        <span><i class="fas fa-file-alt"></i>Documents</span>
                    </a>
                    <a href="?tab=numbering" class="settings-nav-link {{ $activeTab == 'numbering' ? 'active' : '' }}" data-tab="numbering">
                        <span><i class="fas fa-hashtag"></i>Numbering</span>
                        <span class="badge badge-light border text-muted small">{{ $prefixConfigs->count() }}</span>
                    </a>
                    <a href="?tab=localization" class="settings-nav-link {{ $activeTab == 'localization' ? 'active' : '' }}" data-tab="localization">
                        <span><i class="fas fa-globe"></i>Localization</span>
                    </a>
                    <a href="?tab=notifications" class="settings-nav-link {{ $activeTab == 'notifications' ? 'active' : '' }}" data-tab="notifications">
                        <span><i class="fas fa-bell"></i>Notifications</span>
                    </a>
                </nav>

                <!-- Group 2: Laboratory Masters -->
                <div class="settings-nav-header border-top mt-2">Laboratory Masters</div>
                <nav class="nav flex-column">
                    <a href="{{ route('test-departments.index') }}" class="settings-nav-link">
                        <span><i class="fas fa-sitemap"></i>Departments</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                    <a href="{{ route('tests.index') }}" class="settings-nav-link">
                        <span><i class="fas fa-vial"></i>Test Master</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                    <a href="{{ route('tests.download-prices') }}" class="settings-nav-link">
                        <span><i class="fas fa-tags"></i>Pricing Catalog</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                </nav>

                <!-- Group 3: Employee Masters -->
                <div class="settings-nav-header border-top mt-2">Employee Masters</div>
                <nav class="nav flex-column">
                    <a href="{{ route('employees.index') }}" class="settings-nav-link">
                        <span><i class="fas fa-users-cog"></i>Staff Directory</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                    <a href="{{ route('leave-policies.index') }}" class="settings-nav-link">
                        <span><i class="fas fa-calendar-alt"></i>Leave Policies</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                </nav>

                <!-- Group 4: Access Control -->
                <div class="settings-nav-header border-top mt-2">Access Control</div>
                <nav class="nav flex-column">
                    <a href="{{ route('roles.index') }}" class="settings-nav-link">
                        <span><i class="fas fa-user-shield"></i>Roles</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                    <a href="{{ route('roles.matrix') }}" class="settings-nav-link">
                        <span><i class="fas fa-th"></i>Permissions Matrix</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                </nav>

                <!-- Group 5: System -->
                <div class="settings-nav-header border-top mt-2">System</div>
                <nav class="nav flex-column mb-2">
                    <a href="{{ route('audit.logs') }}" class="settings-nav-link">
                        <span><i class="fas fa-history"></i>Audit Logs</span>
                        <i class="fas fa-external-link-alt text-muted small mr-0" style="font-size: 10px;"></i>
                    </a>
                    <a href="?tab=system" class="settings-nav-link {{ $activeTab == 'system' ? 'active' : '' }}" data-tab="system">
                        <span><i class="fas fa-server"></i>System Information</span>
                    </a>
                </nav>

            </div>
        </div>

        <!-- ========================================================
             RIGHT: Current Configuration Workspace (Col 9)
             ======================================================== -->
        <div class="col-xl-9 col-lg-8">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-xs mb-3 border-0" role="alert" style="border-left: 4px solid #10b981 !important; border-radius: 8px;">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-lg text-success mr-2"></i>
                        <span class="font-weight-bold text-dark">{{ session('success') }}</span>
                    </div>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-xs mb-3 border-0" role="alert" style="border-left: 4px solid #ef4444 !important; border-radius: 8px;">
                    <div class="d-flex align-items-center mb-1">
                        <i class="fas fa-exclamation-triangle fa-lg text-danger mr-2"></i>
                        <span class="font-weight-bold text-dark">Please correct the following errors before continuing:</span>
                    </div>
                    <ul class="mb-0 pl-4 small text-danger font-weight-bold">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="tab-content" id="settingsTabContent">
                
                <!-- Tab: Identity -->
                <div class="tab-pane fade {{ $activeTab == 'identity' ? 'show active' : '' }}" id="pane-identity" role="tabpanel">
                    @include('settings.tabs.identity')
                </div>

                <!-- Tab: Branding -->
                <div class="tab-pane fade {{ $activeTab == 'branding' ? 'show active' : '' }}" id="pane-branding" role="tabpanel">
                    @include('settings.tabs.branding')
                </div>

                <!-- Tab: Reports -->
                <div class="tab-pane fade {{ $activeTab == 'reports' ? 'show active' : '' }}" id="pane-reports" role="tabpanel">
                    @include('settings.tabs.reports')
                </div>

                <!-- Tab: Print & Paper -->
                <div class="tab-pane fade {{ $activeTab == 'print' ? 'show active' : '' }}" id="pane-print" role="tabpanel">
                    @include('settings.tabs.print')
                </div>

                <!-- Tab: Signatory -->
                <div class="tab-pane fade {{ $activeTab == 'signatory' ? 'show active' : '' }}" id="pane-signatory" role="tabpanel">
                    @include('settings.tabs.signatory')
                </div>

                <!-- Tab: Documents -->
                <div class="tab-pane fade {{ $activeTab == 'documents' ? 'show active' : '' }}" id="pane-documents" role="tabpanel">
                    @include('settings.tabs.documents')
                </div>

                <!-- Tab: Numbering -->
                <div class="tab-pane fade {{ $activeTab == 'numbering' ? 'show active' : '' }}" id="pane-numbering" role="tabpanel">
                    @include('settings.tabs.numbering')
                </div>

                <!-- Tab: Localization -->
                <div class="tab-pane fade {{ $activeTab == 'localization' ? 'show active' : '' }}" id="pane-localization" role="tabpanel">
                    @include('settings.tabs.localization')
                </div>

                <!-- Tab: Notifications -->
                <div class="tab-pane fade {{ $activeTab == 'notifications' ? 'show active' : '' }}" id="pane-notifications" role="tabpanel">
                    @include('settings.tabs.notifications')
                </div>

                <!-- Tab: System Information -->
                <div class="tab-pane fade {{ $activeTab == 'system' ? 'show active' : '' }}" id="pane-system" role="tabpanel">
                    @include('settings.tabs.system')
                </div>

            </div>
        </div>

    </div>
</div>

<!-- ========================================================
     STICKY SAVE NOTIFICATION BAR (Appears on Unsaved Changes)
     ======================================================== -->
<div id="stickySaveBar" class="sticky-save-bar d-none">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center">
            <span class="badge badge-warning text-dark font-weight-bold mr-2 px-2 py-1">
                <i class="fas fa-exclamation-triangle mr-1"></i>Unsaved Changes
            </span>
            <span class="text-white small font-weight-bold" id="unsavedSectionText">
                You have unsaved changes in this configuration area.
            </span>
        </div>
        <div class="d-flex align-items-center">
            <button type="button" class="btn btn-sm btn-outline-light font-weight-bold mr-2" id="btnDiscardChanges">
                Discard
            </button>
            <button type="button" class="btn btn-sm btn-success font-weight-bold px-3 shadow-sm" id="btnStickySave">
                <i class="fas fa-save mr-1"></i> Save Changes
            </button>
        </div>
    </div>
</div>

<!-- ========================================================
     MODAL: Interactive Report Print Live Preview
     ======================================================== -->
<div class="modal fade" id="previewReportModal" tabindex="-1" role="dialog" aria-labelledby="previewReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 92vw; height: 90vh;" role="document">
        <div class="modal-content h-100 shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-dark text-white py-3">
                <h5 class="modal-title font-weight-bold" id="previewReportModalLabel" style="font-size: 16px;">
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
                    <p class="font-weight-bold text-muted small">Rendering Sample Diagnostic Report Layout...</p>
                </div>
                <div id="previewErrorMessage" class="position-absolute w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center bg-light p-4 text-center" style="z-index: 9;">
                    <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i>
                    <h6 class="font-weight-bold text-dark mb-1">Could not render preview</h6>
                    <p class="text-muted small err-text mb-3">An unexpected error occurred.</p>
                    <a href="{{ route('settings.test-print') }}" target="_blank" class="btn btn-primary btn-sm px-3 font-weight-bold">
                        <i class="fas fa-external-link-alt mr-1"></i> Open Calibration PDF in New Tab
                    </a>
                </div>
                <iframe id="reportPreviewIframe" src="about:blank" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
            <div class="modal-footer bg-light py-2 justify-content-between">
                <div class="small text-muted">
                    <i class="fas fa-info-circle mr-1 text-primary"></i> Preview renders pure in-memory mock clinical data (CBC + LFT + FBS) without saving to database.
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
    'use strict';

    var currentActiveSection = '{{ $activeTab }}';
    var isDirty = false;

    // Toast configuration using SweetAlert2
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true
    });

    // Warn user before leaving page if changes are unsaved
    window.addEventListener('beforeunload', function(e) {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Guard secondary navigation tab links against unsaved changes
    $('.settings-nav-link').on('click', function(e) {
        if (isDirty) {
            if (!confirm('You have unsaved changes in this configuration area. Discard changes and leave?')) {
                e.preventDefault();
                return false;
            }
            isDirty = false;
        }
    });

    // Handle Mobile Dropdown Navigation Change with guard
    $('#mobileSettingsNavSelect').on('change', function() {
        if (isDirty) {
            if (!confirm('You have unsaved changes in this configuration area. Discard changes and leave?')) {
                $(this).val(currentActiveSection);
                return false;
            }
            isDirty = false;
        }
        var selectedTab = $(this).val();
        window.location.href = "{{ route('settings.index') }}?tab=" + selectedTab;
    });

    // Track Form Input Changes (Dirty State)
    $('.settings-form').on('input change', 'input, select, textarea', function() {
        if (!isDirty) {
            isDirty = true;
            $('#stickySaveBar').removeClass('d-none');
            $('#saveStatusBadge').removeClass('badge-light text-muted').addClass('badge-warning text-dark')
                .html('<span class="status-dot bg-warning mr-1"></span> Unsaved changes');
        }
    });

    // Discard Changes Button
    $('#btnDiscardChanges, .reset-tab-btn').on('click', function(e) {
        e.preventDefault();
        if (confirm('Discard any unsaved changes in this configuration area?')) {
            isDirty = false;
            window.location.reload();
        }
    });

    // Sticky Bar Save Trigger
    $('#btnStickySave').on('click', function() {
        var activeForm = $('#form-' + currentActiveSection);
        if (activeForm.length) {
            activeForm.submit();
        }
    });

    // Form Submission with AJAX & Graceful Fallback
    $('.settings-form').on('submit', function(e) {
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var section = form.data('section');

        // If form has file uploads, submit via standard multipart AJAX
        e.preventDefault();

        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');
        $('#btnStickySave').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

        var formData = new FormData(this);

        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                isDirty = false;
                $('#stickySaveBar').addClass('d-none');
                $('#saveStatusBadge').removeClass('badge-warning text-dark').addClass('badge-light text-muted')
                    .html('<span class="status-dot bg-success mr-1"></span> All changes saved');

                if (response.last_updated) {
                    $('#lastUpdatedMetadata').html('<i class="far fa-clock text-muted mr-1"></i>Last updated: <strong class="text-dark">' + response.last_updated + '</strong> by <strong class="text-dark">' + (response.user || 'Administrator') + '</strong>');
                }

                Toast.fire({
                    icon: 'success',
                    title: response.message || 'Configurations saved successfully.'
                });

                if (response.warnings && response.warnings.length > 0) {
                    var $warnBox = $('#reportUploadWarnings');
                    if ($warnBox.length) {
                        $warnBox.html('<i class="fas fa-exclamation-triangle mr-1"></i> ' + response.warnings.join('<br>')).removeClass('d-none');
                    } else {
                        Swal.fire({ icon: 'warning', title: 'Image Quality Notice', html: response.warnings.join('<br>') });
                    }
                } else {
                    $('#reportUploadWarnings').addClass('d-none').empty();
                }
            },
            error: function(xhr) {
                var errorMsg = 'Failed to save configurations. Please verify inputs.';
                if (xhr.responseJSON) {
                    if (xhr.responseJSON.errors) {
                        var firstErrKey = Object.keys(xhr.responseJSON.errors)[0];
                        errorMsg = xhr.responseJSON.errors[firstErrKey][0];
                    } else if (xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                }
                Toast.fire({
                    icon: 'error',
                    title: errorMsg
                });
            },
            complete: function() {
                submitBtn.prop('disabled', false).html('<i class="fas fa-check mr-1"></i> Save ' + (section.charAt(0).toUpperCase() + section.slice(1)));
                $('#btnStickySave').prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Save Changes');
            }
        });
    });

    // Custom File Trigger Handling
    $('.trigger-file-upload').on('click', function() {
        var targetInput = $($(this).data('target'));
        targetInput.click();
    });

    // Instant Image Preview upon File Selection
    $('.branding-file-input').on('change', function() {
        var input = this;
        var card = $(this).closest('.card');
        var previewImg = card.find('.brand-preview-img');
        var previewBox = card.find('.preview-box');

        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                if (previewImg.length) {
                    previewImg.attr('src', e.target.result);
                } else {
                    previewBox.html('<img src="' + e.target.result + '" alt="Preview" class="img-fluid rounded brand-preview-img" style="max-height: 90px; max-width: 180px; object-fit: contain;">');
                }
            };
            reader.readAsDataURL(input.files[0]);

            isDirty = true;
            $('#stickySaveBar').removeClass('d-none');
        }
    });

    // Remove Asset Action
    $('.remove-asset-btn').on('click', function(e) {
        e.preventDefault();
        var removalInput = $($(this).data('input'));
        var card = $(this).closest('.card');
        var previewBox = card.find('.preview-box');

        if (confirm('Are you sure you want to remove this branding asset?')) {
            removalInput.val('1');
            previewBox.html('<div class="text-muted small py-3"><i class="fas fa-trash-alt fa-2x mb-1 text-danger"></i><div class="text-danger font-weight-bold">Marked for removal</div><small>Click "Save Branding Assets" to confirm.</small></div>');
            $(this).remove();

            isDirty = true;
            $('#stickySaveBar').removeClass('d-none');
        }
    });

    // Real-Time Visual Margin Diagram Synchronization
    $('.margin-input').on('input change', function() {
        $('#lblTopMargin').text($('#print_top_offset').val() || 45);
        $('#lblBottomMargin').text($('#print_bottom_offset').val() || 30);
        $('#lblLeftMargin').text($('#print_left_offset').val() || 15);
        $('#lblRightMargin').text($('#print_right_offset').val() || 15);
    });

    // Reset Defaults Action with Confirmation
    $('#btnResetDefaults').click(function(e) {
        e.preventDefault();
        if (confirm('Reset report print calibration values to recommended laboratory defaults?\n\n- Paper Size: A4\n- Orientation: Portrait\n- Top Margin: 45 mm\n- Bottom Margin: 30 mm\n- Left Margin: 15 mm\n- Right Margin: 15 mm\n- Body Font Size: 11 pt\n- Line Height: 1.4\n\n(Click Save to persist changes to the database).')) {
            $('#print_paper_size').val('A4');
            $('#print_orientation').val('portrait');
            $('#print_top_offset').val('45');
            $('#print_bottom_offset').val('30');
            $('#print_left_offset').val('15');
            $('#print_right_offset').val('15');
            $('#print_font_size').val('11');
            $('#print_line_height').val('1.4');

            // Trigger sync
            $('.margin-input').trigger('change');
        }
    });

    // Dynamic Test Print link builder
    $('#btnTestPrintDirect, #modalBtnDownload').click(function(e) {
        var paperSize = $('#print_paper_size').val() || 'A4';
        var orientation = $('#print_orientation').val() || 'portrait';
        var url = "{{ route('settings.test-print') }}?paper_size=" + encodeURIComponent(paperSize) + "&orientation=" + encodeURIComponent(orientation);
        $(this).attr('href', url);
    });

    var activePreviewBlobUrl = null;

    // Report Interactive Live Preview Modal
    $('#btnTriggerPreviewModal, #btnOpenReportModal').click(function(e) {
        e.preventDefault();
        var paperSize = $('#print_paper_size').val() || 'A4';
        var orientation = $('#print_orientation').val() || 'portrait';
        var previewUrl = "{{ route('settings.preview') }}?paper_size=" + encodeURIComponent(paperSize) + "&orientation=" + encodeURIComponent(orientation) + "&t=" + new Date().getTime();
        
        $('#previewSpinner').show();
        $('#previewErrorMessage').addClass('d-none');
        $('#reportPreviewIframe').attr('src', 'about:blank');
        $('#previewReportModal').modal('show');

        // Fetch PDF as Blob to reliably track load status and avoid iframe load event suppression
        fetch(previewUrl, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(res) {
            if (!res.ok) {
                throw new Error('HTTP ' + res.status + ': Failed to load calibration report.');
            }
            return res.blob();
        })
        .then(function(blob) {
            if (activePreviewBlobUrl) {
                URL.revokeObjectURL(activePreviewBlobUrl);
            }
            activePreviewBlobUrl = URL.createObjectURL(blob);
            $('#reportPreviewIframe').attr('src', activePreviewBlobUrl + '#toolbar=0&navpanes=0');
            setTimeout(function() {
                $('#previewSpinner').fadeOut(180);
            }, 300);
        })
        .catch(function(err) {
            console.error('PDF preview error:', err);
            // Fallback: assign direct URL if fetch was blocked (e.g. CORS/mixed content)
            $('#reportPreviewIframe').attr('src', previewUrl);
            setTimeout(function() {
                $('#previewSpinner').fadeOut(180);
            }, 1000);
        });
    });

    // Cleanup blob url when modal is closed
    $('#previewReportModal').on('hidden.bs.modal', function() {
        $('#reportPreviewIframe').attr('src', 'about:blank');
        if (activePreviewBlobUrl) {
            URL.revokeObjectURL(activePreviewBlobUrl);
            activePreviewBlobUrl = null;
        }
    });
});
</script>
@endpush
