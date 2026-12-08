@extends('layouts.app')

@section('title', 'Released Reports')
@section('page-title', 'Released Reports')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Released Reports</li>
@endsection

@push('styles')
<style>
    :root {
        --rr-surface: #ffffff;
        --rr-surface-muted: #f8fafc;
        --rr-border: #e2e8f0;
        --rr-text: #0f172a;
        --rr-text-muted: #64748b;
        --rr-hover: #f1f5f9;
        --rr-badge-v1-bg: #dcfce7;
        --rr-badge-v1-text: #166534;
        --rr-badge-v2-bg: #fef3c7;
        --rr-badge-v2-text: #92400e;
    }

    body.dark-mode,
    .dark-mode {
        --rr-surface: #1e293b;
        --rr-surface-muted: #0f172a;
        --rr-border: #334155;
        --rr-text: #f1f5f9;
        --rr-text-muted: #94a3b8;
        --rr-hover: rgba(148, 163, 184, 0.08);
        --rr-badge-v1-bg: rgba(34, 197, 94, 0.18);
        --rr-badge-v1-text: #86efac;
        --rr-badge-v2-bg: rgba(245, 158, 11, 0.18);
        --rr-badge-v2-text: #fcd34d;
    }

    .rr-stat-card {
        background: var(--rr-surface);
        border: 1px solid var(--rr-border);
        border-radius: 10px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: box-shadow 0.15s ease, transform 0.15s ease;
    }
    .rr-stat-card:hover {
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
    }
    .rr-stat-label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--rr-text-muted);
        font-weight: 600;
        margin-bottom: 2px;
    }
    .rr-stat-value {
        font-size: 1.45rem;
        font-weight: 700;
        color: var(--rr-text);
        line-height: 1.2;
    }
    .rr-stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .rr-directory-card {
        background: var(--rr-surface);
        border: 1px solid var(--rr-border);
        border-radius: 10px;
        overflow: hidden;
    }
    .rr-toolbar {
        background: var(--rr-surface);
        border-bottom: 1px solid var(--rr-border);
        padding: 14px 16px;
    }
    .rr-table {
        margin-bottom: 0;
        color: var(--rr-text);
    }
    .rr-table thead th {
        background: var(--rr-surface-muted);
        border-top: none;
        border-bottom: 1px solid var(--rr-border);
        font-size: 0.73rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--rr-text-muted);
        font-weight: 700;
        padding: 10px 12px;
        white-space: nowrap;
    }
    .rr-table tbody td {
        border-top: 1px solid var(--rr-border);
        padding: 11px 12px;
        vertical-align: middle;
    }
    .rr-table tbody tr.rr-row {
        transition: background-color 0.12s ease;
    }
    .rr-table tbody tr.rr-row:hover {
        background-color: var(--rr-hover);
    }
    .rr-patient-name {
        font-size: 0.92rem;
        color: var(--rr-text);
        line-height: 1.25;
    }
    .rr-meta {
        font-size: 0.76rem;
        color: var(--rr-text-muted) !important;
    }
    .rr-req-id {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-weight: 600;
        color: var(--rr-text);
        opacity: 0.85;
    }
    .rr-version-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .rr-version-initial {
        background: var(--rr-badge-v1-bg);
        color: var(--rr-badge-v1-text);
    }
    .rr-version-amended {
        background: var(--rr-badge-v2-bg);
        color: var(--rr-badge-v2-text);
    }
    .rr-date-primary {
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--rr-text);
    }
    .rr-date-secondary {
        font-size: 0.73rem;
        color: var(--rr-text-muted) !important;
    }
    .rr-status-pill {
        display: inline-flex;
        align-items: center;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(16, 185, 129, 0.12);
        color: #059669;
    }
    body.dark-mode .rr-status-pill,
    .dark-mode .rr-status-pill {
        color: #6ee7b7;
    }

    .rr-icon-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 7px;
        border: 1px solid var(--rr-border);
        background: var(--rr-surface);
        color: var(--rr-text-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none !important;
    }
    .rr-icon-btn:hover {
        transform: translateY(-1px);
    }
    .rr-btn-edit:hover {
        background: rgba(245, 158, 11, 0.12);
        border-color: #f59e0b;
        color: #d97706;
    }
    .rr-btn-print:hover {
        background: rgba(37, 99, 235, 0.12);
        border-color: #3b82f6;
        color: #2563eb;
    }
    .rr-btn-share:hover {
        background: rgba(16, 185, 129, 0.12);
        border-color: #10b981;
        color: #059669;
    }
    .rr-btn-more:hover {
        background: var(--rr-hover);
        color: var(--rr-text);
    }
    .rr-no-caret::after {
        display: none !important;
    }
    .rr-dropdown-menu {
        font-size: 0.82rem;
        border-radius: 8px;
        border-color: var(--rr-border);
    }

    .rr-channel-card {
        border: 1px solid var(--rr-border);
        border-radius: 8px;
        padding: 10px 12px;
        cursor: pointer;
        transition: all 0.15s ease;
        background: var(--rr-surface);
    }
    .rr-channel-card.active {
        border-color: #2563eb;
        background: rgba(37, 99, 235, 0.06);
        box-shadow: 0 0 0 1px #2563eb;
    }
    .rr-loading-overlay {
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.65);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 5;
    }
    body.dark-mode .rr-loading-overlay,
    .dark-mode .rr-loading-overlay {
        background: rgba(15, 23, 42, 0.65);
    }
</style>
@endpush

@section('content')
<!-- Summary Stats Row -->
<div class="row mb-3">
    <div class="col-12 col-sm-4 mb-2 mb-sm-0">
        <div class="rr-stat-card">
            <div>
                <div class="rr-stat-label">Released Today</div>
                <div class="rr-stat-value" id="statReleasedToday">{{ number_format($releasedTodayCount) }}</div>
            </div>
            <div class="rr-stat-icon bg-primary-light text-primary" style="background: rgba(37, 99, 235, 0.12);">
                <i class="fas fa-calendar-check"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4 mb-2 mb-sm-0">
        <div class="rr-stat-card">
            <div>
                <div class="rr-stat-label">Total Released Reports</div>
                <div class="rr-stat-value" id="statTotalReleased">{{ number_format($totalReleasedCount) }}</div>
            </div>
            <div class="rr-stat-icon text-success" style="background: rgba(16, 185, 129, 0.12);">
                <i class="fas fa-file-medical-alt"></i>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-4">
        <div class="rr-stat-card">
            <div>
                <div class="rr-stat-label">Shared Today</div>
                <div class="rr-stat-value" id="statSharedToday">{{ number_format($sharedTodayCount) }}</div>
            </div>
            <div class="rr-stat-icon text-info" style="background: rgba(14, 165, 233, 0.12);">
                <i class="fas fa-paper-plane"></i>
            </div>
        </div>
    </div>
</div>

<!-- Released Reports Directory Card -->
<div class="rr-directory-card shadow-sm">
    <div class="rr-toolbar">
        <form id="reportsFilterForm" action="{{ route('reports.index') }}" method="GET">
            <div class="row align-items-end">
                <div class="col-12 col-md-4 mb-2 mb-md-0">
                    <label for="rrSearchInput" class="small font-weight-bold text-muted mb-1">Search Directory</label>
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-search text-muted"></i></span>
                        </div>
                        <input type="text"
                               id="rrSearchInput"
                               name="search"
                               class="form-control"
                               placeholder="Patient name, Patient ID, mobile, or Request ID..."
                               value="{{ $search }}"
                               autocomplete="off">
                    </div>
                </div>
                <div class="col-6 col-md-2 mb-2 mb-md-0">
                    <label for="rrDateFrom" class="small font-weight-bold text-muted mb-1">From Date</label>
                    <input type="date" id="rrDateFrom" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>
                <div class="col-6 col-md-2 mb-2 mb-md-0">
                    <label for="rrDateTo" class="small font-weight-bold text-muted mb-1">To Date</label>
                    <input type="date" id="rrDateTo" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>
                <div class="col-7 col-md-2 mb-2 mb-md-0">
                    <label for="rrVersionFilter" class="small font-weight-bold text-muted mb-1">Version</label>
                    <select id="rrVersionFilter" name="version" class="form-control form-control-sm">
                        <option value="">All Versions</option>
                        <option value="1" {{ ($versionFilter ?? '') === '1' ? 'selected' : '' }}>v1 (Initial)</option>
                        <option value="amended" {{ ($versionFilter ?? '') === 'amended' ? 'selected' : '' }}>v2+ (Amended)</option>
                    </select>
                </div>
                <div class="col-5 col-md-2 text-right">
                    <button type="button" id="rrResetFiltersBtn" class="btn btn-outline-secondary btn-sm btn-block font-weight-bold">
                        <i class="fas fa-undo mr-1"></i> Reset
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="position-relative">
        <div id="rrTableLoading" class="rr-loading-overlay d-none">
            <div class="spinner-border text-primary spinner-border-sm mr-2" role="status"></div>
            <span class="small font-weight-bold text-muted">Updating reports...</span>
        </div>

        <div class="table-responsive">
            <table class="table rr-table">
                <thead>
                    <tr>
                        <th class="pl-3">Patient &amp; Request</th>
                        <th>Version</th>
                        <th>Released</th>
                        <th class="d-none d-lg-table-cell">Status</th>
                        <th class="text-right pr-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="rrTableBody">
                    @include('laboratory.partials.reports_table_rows', ['orders' => $orders])
                </tbody>
            </table>
        </div>
    </div>

    <div id="rrPaginationContainer">
        @include('components.pagination', ['paginator' => $orders, 'itemName' => 'reports'])
    </div>
</div>

<!-- Custom Print Modal (Preserved) -->
<div class="modal fade" id="customPrintModal" tabindex="-1" role="dialog" aria-labelledby="customPrintModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="customPrintModalLabel">
                        <i class="fas fa-sliders-h mr-2"></i> Custom Print Report
                    </h5>
                    <div class="text-white-50 text-xs mt-1">
                        Request ID: <span class="font-weight-bold text-white" id="modalOrderNumber">—</span>
                        &nbsp;|&nbsp;
                        Patient: <span class="font-weight-bold text-white" id="modalPatientName">—</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="customPrintForm" method="GET" target="_blank" action="">
                <div class="modal-body p-3">
                    <div class="row align-items-center mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="testSearchInput" class="form-control" placeholder="Search by test name or code...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" title="Clear search">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-right">
                            <div class="btn-group btn-group-sm mr-2">
                                <button type="button" class="btn btn-outline-primary font-weight-bold" id="selectAllBtn">
                                    <i class="fas fa-check-square mr-1"></i> Select All
                                </button>
                                <button type="button" class="btn btn-outline-secondary font-weight-bold" id="deselectAllBtn">
                                    <i class="fas fa-square mr-1"></i> Deselect All
                                </button>
                            </div>
                            <span class="badge badge-info py-2 px-2" style="font-size: 11px;">
                                Selected: <strong id="selectedCount">0</strong> / <span id="totalEligibleCount">0</span>
                            </span>
                        </div>
                    </div>

                    <div id="modalLoadingState" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading eligible tests...</span>
                        </div>
                        <p class="text-muted mt-2 mb-0 small">Retrieving eligible released tests from database...</p>
                    </div>

                    <div id="modalErrorState" class="alert alert-danger d-none my-3" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i> <span id="modalErrorMessage">Unable to load tests.</span>
                    </div>

                    <div id="modalEmptyState" class="text-center py-4 d-none text-muted">
                        <i class="fas fa-file-medical-alt fa-3x mb-2 text-secondary"></i>
                        <h6>No Eligible Tests Found</h6>
                        <p class="small text-muted mb-0">There are no completed or released tests eligible for printing in this request.</p>
                    </div>

                    <div id="modalTestsContainer" class="d-none border rounded" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0 text-sm">
                            <thead class="thead-light sticky-top" style="z-index: 1;">
                                <tr>
                                    <th style="width: 45px;" class="text-center">
                                        <div class="custom-control custom-checkbox ml-1">
                                            <input type="checkbox" class="custom-control-input" id="masterCheckbox">
                                            <label class="custom-control-label" for="masterCheckbox"></label>
                                        </div>
                                    </th>
                                    <th>Test Name</th>
                                    <th style="width: 120px;">Test Code</th>
                                    <th style="width: 150px;">Department</th>
                                    <th style="width: 110px;" class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="testsTableBody"></tbody>
                        </table>
                    </div>

                    <div id="noMatchMessage" class="text-center py-3 text-muted d-none small">
                        <i class="fas fa-search mr-1"></i> No tests match your search filter.
                    </div>
                </div>

                <div class="modal-footer justify-content-between py-2 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3" id="generateReportBtn" disabled>
                            <i class="fas fa-print mr-1"></i> Generate Report
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Share Report Modal -->
<div class="modal fade" id="shareReportModal" tabindex="-1" role="dialog" aria-labelledby="shareReportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-dark text-white py-2">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="shareReportModalLabel">
                        <i class="fas fa-share-nodes mr-2 text-success"></i> Share Verified Report
                    </h5>
                    <div class="text-white-50 small mt-1">
                        <span class="text-white font-weight-bold" id="sharePatientName">—</span>
                        &nbsp;|&nbsp;
                        Request: <span class="text-white font-weight-bold" id="shareOrderNumber">—</span>
                        &nbsp;|&nbsp;
                        <span class="badge badge-success" id="shareVersionStatus">v1 &bull; Verified &amp; Released</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="shareReportForm">
                <div class="modal-body p-3">
                    <div id="shareLoadingState" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="small text-muted mt-2 mb-0">Loading patient contact &amp; eligible tests...</p>
                    </div>

                    <div id="shareErrorAlert" class="alert alert-danger d-none small py-2"></div>
                    <div id="shareSuccessAlert" class="alert alert-success d-none small py-2"></div>

                    <div id="shareFormBody" class="d-none">
                        <!-- Channel Selection -->
                        <div class="mb-3">
                            <label class="small font-weight-bold text-muted d-block mb-2">1. Sharing Channel</label>
                            <div class="row">
                                <div class="col-12 col-sm-6 mb-2 mb-sm-0">
                                    <div class="rr-channel-card active" data-channel="whatsapp">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div>
                                                <i class="fab fa-whatsapp text-success mr-2"></i>
                                                <strong class="small">WhatsApp</strong>
                                            </div>
                                            <span class="badge badge-light border small" id="waModeBadge">Click-to-Chat</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 11px;">Opens WhatsApp Web / Mobile with secure link</div>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <div class="rr-channel-card" data-channel="email">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div>
                                                <i class="fas fa-envelope text-primary mr-2"></i>
                                                <strong class="small">Email (SMTP)</strong>
                                            </div>
                                            <span class="badge badge-light border small">Queued</span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 11px;">Sends secure link &amp; optional consolidated PDF</div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="shareChannelInput" name="channel" value="whatsapp">
                        </div>

                        <!-- Recipient Contact -->
                        <div class="row mb-3">
                            <div class="col-md-7 mb-2 mb-md-0">
                                <label for="shareRecipientInput" class="small font-weight-bold text-muted mb-1" id="shareRecipientLabel">
                                    2. Recipient Mobile Number
                                </label>
                                <input type="text" id="shareRecipientInput" name="recipient" class="form-control form-control-sm" required>
                                <small class="text-muted" id="shareRecipientHint">Auto-populated from registered patient profile. Editable if authorized.</small>
                            </div>
                            <div class="col-md-5 d-flex align-items-end">
                                <div class="custom-control custom-checkbox pb-1">
                                    <input type="checkbox" class="custom-control-input" id="shareRecipientConfirmed" name="recipient_confirmed" value="1">
                                    <label class="custom-control-label small" for="shareRecipientConfirmed">
                                        I confirm the recipient contact is accurate
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Scope & Test Selection -->
                        <div class="mb-3">
                            <label class="small font-weight-bold text-muted d-block mb-1">3. Report Scope</label>
                            <div class="d-flex flex-wrap align-items-center mb-2">
                                <div class="custom-control custom-radio mr-4">
                                    <input type="radio" id="shareScopeAll" name="scope" value="all" class="custom-control-input" checked>
                                    <label class="custom-control-label small font-weight-bold" for="shareScopeAll">All Released Reports</label>
                                </div>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="shareScopeSelected" name="scope" value="selected" class="custom-control-input">
                                    <label class="custom-control-label small font-weight-bold" for="shareScopeSelected">Selected Tests Only</label>
                                </div>
                            </div>

                            <div id="shareTestsBox" class="border rounded p-2 d-none" style="max-height: 170px; overflow-y: auto;">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" id="shareSelectAllTests">
                                        <label class="custom-control-label small font-weight-bold" for="shareSelectAllTests">Select All Tests</label>
                                    </div>
                                    <span class="badge badge-info" id="shareSelectedTestsCount">0 selected</span>
                                </div>
                                <div id="shareTestsList"></div>
                            </div>

                            <div id="sharePdfAttachBox" class="mt-2 d-none">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="shareAttachPdf" name="attach_pdf" value="1">
                                    <label class="custom-control-label small font-weight-bold" for="shareAttachPdf">
                                        Attach consolidated PDF report to email (authorized recipient only)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Message Preview -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="shareMessagePreview" class="small font-weight-bold text-muted mb-0">
                                    4. Message Preview <span class="font-weight-normal">(Do not include clinical results)</span>
                                </label>
                                <button type="button" class="btn btn-link btn-xs p-0 small" id="shareResetTemplateBtn">Reset Template</button>
                            </div>
                            <textarea id="shareMessagePreview" name="custom_message" rows="6" class="form-control form-control-sm" style="font-size: 12px;"></textarea>
                        </div>

                        <!-- Patient Consent -->
                        <div class="p-2 rounded border bg-light">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="shareConsentConfirmed" name="consent_confirmed" value="1">
                                <label class="custom-control-label small font-weight-bold" for="shareConsentConfirmed">
                                    Patient / authorized guardian consent confirmed for secure electronic report sharing
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer justify-content-between py-2 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal">
                        Close
                    </button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold px-3" id="shareSubmitBtn" disabled>
                        <i class="fas fa-paper-plane mr-1"></i> Share Report
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Share History Modal -->
<div class="modal fade" id="shareHistoryModal" tabindex="-1" role="dialog" aria-labelledby="shareHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-info text-white py-2">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="shareHistoryModalLabel">
                        <i class="fas fa-history mr-2"></i> Report Sharing History
                    </h5>
                    <div class="text-white-50 small mt-1">
                        Request: <span class="text-white font-weight-bold" id="historyOrderNumber">—</span>
                        &nbsp;|&nbsp;
                        Patient: <span class="text-white font-weight-bold" id="historyPatientName">—</span>
                    </div>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div id="historyLoadingState" class="text-center py-5">
                    <div class="spinner-border text-info" role="status"></div>
                    <p class="small text-muted mt-2 mb-0">Loading sharing audit log...</p>
                </div>
                <div id="historyEmptyState" class="text-center py-5 d-none text-muted">
                    <i class="fas fa-share-alt fa-2x mb-2 opacity-50"></i>
                    <div class="font-weight-bold">No sharing history yet</div>
                    <div class="small">This report has not been shared electronically.</div>
                </div>
                <div id="historyTableContainer" class="table-responsive d-none">
                    <table class="table table-sm table-hover mb-0 text-sm">
                        <thead class="thead-light">
                            <tr>
                                <th class="pl-3">Channel</th>
                                <th>Recipient</th>
                                <th>Version</th>
                                <th>Shared By</th>
                                <th>Date &amp; Time</th>
                                <th>Status</th>
                                <th class="text-right pr-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var csrfToken = $('meta[name="csrf-token"]').attr('content');
    $('[data-toggle="tooltip"]').tooltip({ trigger: 'hover' });

    // =========================================================================
    // 1. AJAX Search, Filters & Pagination
    // =========================================================================
    var searchDebounce = null;

    function fetchReportsDirectory(url) {
        var targetUrl = url || "{{ route('reports.index') }}";
        var params = url ? {} : {
            search: $('#rrSearchInput').val(),
            date_from: $('#rrDateFrom').val(),
            date_to: $('#rrDateTo').val(),
            version: $('#rrVersionFilter').val(),
            per_page: $('.per-page-selector').val() || 15
        };

        $('#rrTableLoading').removeClass('d-none');

        $.ajax({
            url: targetUrl,
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function(res) {
                $('#rrTableLoading').addClass('d-none');
                if (res.success) {
                    $('#rrTableBody').html(res.rows_html);
                    $('#rrPaginationContainer').html(res.pagination_html);
                    if (res.stats) {
                        $('#statReleasedToday').text(Number(res.stats.released_today).toLocaleString());
                        $('#statTotalReleased').text(Number(res.stats.total_released).toLocaleString());
                        $('#statSharedToday').text(Number(res.stats.shared_today).toLocaleString());
                    }
                    $('[data-toggle="tooltip"]').tooltip({ trigger: 'hover' });
                }
            },
            error: function() {
                $('#rrTableLoading').addClass('d-none');
            }
        });
    }

    $('#rrSearchInput').on('input', function() {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(function() {
            fetchReportsDirectory();
        }, 300);
    });

    $('#rrDateFrom, #rrDateTo, #rrVersionFilter').on('change', function() {
        fetchReportsDirectory();
    });

    $('#rrResetFiltersBtn').on('click', function() {
        $('#rrSearchInput').val('');
        $('#rrDateFrom').val('');
        $('#rrDateTo').val('');
        $('#rrVersionFilter').val('');
        fetchReportsDirectory();
    });

    $(document).on('click', '#rrPaginationContainer .pagination a', function(e) {
        var href = $(this).attr('href');
        if (href && href !== '#') {
            e.preventDefault();
            fetchReportsDirectory(href);
        }
    });

    // =========================================================================
    // 2. Preserved Custom Print Modal Logic
    // =========================================================================
    var currentTests = [];
    var $modal = $('#customPrintModal');
    var $form = $('#customPrintForm');
    var $loadingState = $('#modalLoadingState');
    var $errorState = $('#modalErrorState');
    var $emptyState = $('#modalEmptyState');
    var $testsContainer = $('#modalTestsContainer');
    var $tbody = $('#testsTableBody');
    var $selectedCount = $('#selectedCount');
    var $totalCount = $('#totalEligibleCount');
    var $generateBtn = $('#generateReportBtn');
    var $searchInput = $('#testSearchInput');
    var $noMatchMsg = $('#noMatchMessage');
    var $masterCheckbox = $('#masterCheckbox');

    $(document).on('click', '.btn-custom-print', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var orderId = $btn.data('order-id');
        var orderNumber = $btn.data('order-number');
        var patientName = $btn.data('patient-name');
        var fetchUrl = $btn.data('fetch-url');
        var printUrl = $btn.data('print-url');

        $('#modalOrderNumber').text(orderNumber || ('#' + orderId));
        $('#modalPatientName').text(patientName || 'Unknown Patient');
        $form.attr('action', printUrl);

        $searchInput.val('');
        $noMatchMsg.addClass('d-none');
        $loadingState.removeClass('d-none');
        $errorState.addClass('d-none');
        $emptyState.addClass('d-none');
        $testsContainer.addClass('d-none');
        $tbody.empty();
        $generateBtn.prop('disabled', true);
        $masterCheckbox.prop('checked', false).prop('indeterminate', false);
        $selectedCount.text('0');
        $totalCount.text('0');
        currentTests = [];

        $modal.modal('show');

        $.ajax({
            url: fetchUrl,
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                $loadingState.addClass('d-none');
                if (!response.success || !response.tests || response.tests.length === 0) {
                    $emptyState.removeClass('d-none');
                    return;
                }
                currentTests = response.tests;
                $totalCount.text(currentTests.length);
                renderTestsTable(currentTests);
                $testsContainer.removeClass('d-none');
                updateSelectionState();
            },
            error: function(xhr) {
                $loadingState.addClass('d-none');
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to load eligible tests.';
                $('#modalErrorMessage').text(msg);
                $errorState.removeClass('d-none');
            }
        });
    });

    function renderTestsTable(tests) {
        $tbody.empty();
        $.each(tests, function(idx, t) {
            var rowId = 'test_chk_' + t.id;
            var tr = $('<tr class="test-row">')
                .attr('data-test-id', t.id)
                .attr('data-test-name', (t.test_name || '').toLowerCase())
                .attr('data-test-code', (t.test_code || '').toLowerCase());

            var tdChk = $('<td class="text-center align-middle">').append(
                $('<div class="custom-control custom-checkbox ml-1">')
                    .append($('<input type="checkbox" class="custom-control-input test-checkbox" name="test_ids[]">').attr('id', rowId).val(t.id))
                    .append($('<label class="custom-control-label" style="cursor:pointer;">').attr('for', rowId))
            );
            var tdName = $('<td class="align-middle font-weight-bold">').append(
                $('<label class="mb-0" style="cursor:pointer;font-weight:600;">').attr('for', rowId).text(t.test_name)
            );
            var tdCode = $('<td class="align-middle text-muted font-weight-bold">').text(t.test_code || '—');
            var tdDept = $('<td class="align-middle text-muted">').text(t.department || 'General');
            var tdStatus = $('<td class="align-middle text-center">').append($('<span class="badge badge-success px-2 py-1">').text('Verified'));

            tr.append(tdChk).append(tdName).append(tdCode).append(tdDept).append(tdStatus);
            $tbody.append(tr);
        });
    }

    function updateSelectionState() {
        var total = $('.test-checkbox').length;
        var checked = $('.test-checkbox:checked').length;
        $selectedCount.text(checked);
        if (checked === 0) {
            $generateBtn.prop('disabled', true);
            $masterCheckbox.prop('checked', false).prop('indeterminate', false);
        } else {
            $generateBtn.prop('disabled', false);
            if (checked === total && total > 0) {
                $masterCheckbox.prop('checked', true).prop('indeterminate', false);
            } else {
                $masterCheckbox.prop('checked', false).prop('indeterminate', true);
            }
        }
    }

    $(document).on('change', '.test-checkbox', updateSelectionState);
    $masterCheckbox.on('change', function() {
        $('.test-checkbox').prop('checked', $(this).is(':checked'));
        updateSelectionState();
    });
    $('#selectAllBtn').on('click', function() { $('.test-checkbox').prop('checked', true); updateSelectionState(); });
    $('#deselectAllBtn').on('click', function() { $('.test-checkbox').prop('checked', false); updateSelectionState(); });
    $searchInput.on('input keyup', function() {
        var q = $(this).val().trim().toLowerCase();
        var visibleCount = 0;
        $('.test-row').each(function() {
            var name = $(this).attr('data-test-name') || '';
            var code = $(this).attr('data-test-code') || '';
            if (!q || name.indexOf(q) !== -1 || code.indexOf(q) !== -1) {
                $(this).show(); visibleCount++;
            } else { $(this).hide(); }
        });
        $noMatchMsg.toggleClass('d-none', !(visibleCount === 0 && currentTests.length > 0));
    });
    $('#clearSearchBtn').on('click', function() { $searchInput.val('').trigger('input'); });
    $form.on('submit', function(e) {
        if ($('.test-checkbox:checked').length === 0) {
            e.preventDefault();
            alert('Please select at least one test to generate the custom report.');
            return false;
        }
        $generateBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Generating...');
        setTimeout(function() {
            $generateBtn.prop('disabled', false).html('<i class="fas fa-print mr-1"></i> Generate Report');
        }, 2000);
    });

    // =========================================================================
    // 3. Share Report Modal Logic
    // =========================================================================
    var shareState = {
        shareUrl: '',
        data: null,
        channel: 'whatsapp',
        messageEdited: false
    };

    function applyChannelUi(channel) {
        shareState.channel = channel;
        $('#shareChannelInput').val(channel === 'whatsapp' && shareState.data && shareState.data.whatsapp_cloud_configured ? 'whatsapp_api' : channel);
        $('.rr-channel-card').removeClass('active');
        $('.rr-channel-card[data-channel="' + channel + '"]').addClass('active');

        if (!shareState.data) return;

        if (channel === 'email') {
            $('#shareRecipientLabel').text('2. Recipient Email Address');
            $('#shareRecipientInput').attr('type', 'email').attr('placeholder', 'patient@example.com').val(shareState.data.order.email || '');
            $('#sharePdfAttachBox').removeClass('d-none');
            if (!shareState.messageEdited) {
                $('#shareMessagePreview').val(shareState.data.templates.email_body);
            }
        } else {
            $('#shareRecipientLabel').text('2. Recipient WhatsApp Mobile Number');
            $('#shareRecipientInput').attr('type', 'text').attr('placeholder', '+91 9876543210').val(shareState.data.order.mobile || '');
            $('#sharePdfAttachBox').addClass('d-none');
            $('#shareAttachPdf').prop('checked', false);
            if (!shareState.messageEdited) {
                $('#shareMessagePreview').val(shareState.data.templates.whatsapp);
            }
        }
        $('#shareRecipientConfirmed').prop('checked', false);
    }

    function updateShareTestsCount() {
        var count = $('.share-test-chk:checked').length;
        var total = $('.share-test-chk').length;
        $('#shareSelectedTestsCount').text(count + ' selected');
        $('#shareSelectAllTests').prop('checked', total > 0 && count === total);
    }

    $(document).on('click', '.btn-share-report', function() {
        var $btn = $(this);
        var prepareUrl = $btn.data('prepare-url');
        shareState.shareUrl = $btn.data('share-url');
        shareState.messageEdited = false;

        $('#shareLoadingState').removeClass('d-none');
        $('#shareFormBody').addClass('d-none');
        $('#shareErrorAlert').addClass('d-none');
        $('#shareSuccessAlert').addClass('d-none');
        $('#shareSubmitBtn').prop('disabled', true).html('<i class="fas fa-paper-plane mr-1"></i> Share Report');
        $('#shareRecipientConfirmed').prop('checked', false);
        $('#shareConsentConfirmed').prop('checked', false);
        $('#shareScopeAll').prop('checked', true);
        $('#shareTestsBox').addClass('d-none');

        $('#shareReportModal').modal('show');

        $.getJSON(prepareUrl, function(res) {
            $('#shareLoadingState').addClass('d-none');
            if (!res.success) {
                $('#shareErrorAlert').text(res.message || 'Unable to prepare report sharing.').removeClass('d-none');
                return;
            }
            shareState.data = res;
            $('#sharePatientName').text(res.order.patient_name);
            $('#shareOrderNumber').text(res.order.order_number);
            $('#shareVersionStatus').text('v' + res.report.version + ' • Verified & Released');
            $('#waModeBadge').text(res.whatsapp_cloud_configured ? 'Cloud API Ready' : 'Click-to-Chat');

            var $list = $('#shareTestsList').empty();
            $.each(res.tests, function(i, t) {
                var id = 'share_test_' + t.id;
                $list.append(
                    '<div class="custom-control custom-checkbox mb-1">' +
                    '<input type="checkbox" class="custom-control-input share-test-chk" id="' + id + '" name="test_ids[]" value="' + t.id + '">' +
                    '<label class="custom-control-label small" for="' + id + '">' + $('<div>').text(t.test_name + ' (' + t.test_code + ')').html() + '</label>' +
                    '</div>'
                );
            });
            updateShareTestsCount();

            applyChannelUi('whatsapp');
            $('#shareFormBody').removeClass('d-none');
            $('#shareSubmitBtn').prop('disabled', false);
        }).fail(function(xhr) {
            $('#shareLoadingState').addClass('d-none');
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to load sharing details.';
            $('#shareErrorAlert').text(msg).removeClass('d-none');
        });
    });

    $(document).on('click', '.rr-channel-card', function() {
        shareState.messageEdited = false;
        applyChannelUi($(this).data('channel'));
    });

    $('#shareMessagePreview').on('input', function() {
        shareState.messageEdited = true;
    });

    $('#shareResetTemplateBtn').on('click', function() {
        shareState.messageEdited = false;
        applyChannelUi(shareState.channel);
    });

    $('input[name="scope"]').on('change', function() {
        var isSelected = $('#shareScopeSelected').is(':checked');
        $('#shareTestsBox').toggleClass('d-none', !isSelected);
    });

    $('#shareSelectAllTests').on('change', function() {
        $('.share-test-chk').prop('checked', $(this).is(':checked'));
        updateShareTestsCount();
    });

    $(document).on('change', '.share-test-chk', updateShareTestsCount);

    $('#shareReportForm').on('submit', function(e) {
        e.preventDefault();
        $('#shareErrorAlert').addClass('d-none');
        $('#shareSuccessAlert').addClass('d-none');

        var recipient = $.trim($('#shareRecipientInput').val());
        if (!recipient) {
            $('#shareErrorAlert').text('Please enter a valid recipient contact.').removeClass('d-none');
            return;
        }
        if (!$('#shareRecipientConfirmed').is(':checked')) {
            $('#shareErrorAlert').text('Please confirm the recipient contact information.').removeClass('d-none');
            return;
        }
        if (!$('#shareConsentConfirmed').is(':checked')) {
            $('#shareErrorAlert').text('Please confirm patient consent before sharing.').removeClass('d-none');
            return;
        }
        if ($('#shareScopeSelected').is(':checked') && $('.share-test-chk:checked').length === 0) {
            $('#shareErrorAlert').text('Please select at least one test to share.').removeClass('d-none');
            return;
        }

        var testIds = [];
        $('.share-test-chk:checked').each(function() { testIds.push($(this).val()); });

        var payload = {
            _token: csrfToken,
            channel: $('#shareChannelInput').val(),
            recipient: recipient,
            scope: $('input[name="scope"]:checked').val(),
            test_ids: testIds,
            attach_pdf: $('#shareAttachPdf').is(':checked') ? 1 : 0,
            custom_message: $('#shareMessagePreview').val(),
            recipient_confirmed: 1,
            consent_confirmed: 1
        };

        $('#shareSubmitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Processing...');

        $.ajax({
            url: shareState.shareUrl,
            type: 'POST',
            data: payload,
            dataType: 'json',
            success: function(res) {
                $('#shareSubmitBtn').prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Share Report');
                if (res.success) {
                    $('#shareSuccessAlert').text(res.message).removeClass('d-none');
                    if (res.whatsapp_url) {
                        window.open(res.whatsapp_url, '_blank', 'noopener,noreferrer');
                        $.post('/reports/shares/' + res.share_id + '/opened', { _token: csrfToken });
                    }
                    fetchReportsDirectory();
                } else {
                    $('#shareErrorAlert').text(res.message || 'Sharing failed.').removeClass('d-none');
                }
            },
            error: function(xhr) {
                $('#shareSubmitBtn').prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Share Report');
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to share report.';
                $('#shareErrorAlert').text(msg).removeClass('d-none');
            }
        });
    });

    // =========================================================================
    // 4. Share History Modal Logic
    // =========================================================================
    function renderStatusBadge(status, errorMessage) {
        var map = {
            link_generated: '<span class="badge badge-secondary">Link Generated</span>',
            whatsapp_opened: '<span class="badge badge-info">WhatsApp Opened</span>',
            email_submitted: '<span class="badge badge-primary">Email Submitted</span>',
            delivered: '<span class="badge badge-success">Delivered</span>',
            failed: '<span class="badge badge-danger" title="' + $('<div>').text(errorMessage || '').html() + '">Failed</span>',
            revoked: '<span class="badge badge-dark">Revoked</span>',
            expired: '<span class="badge badge-warning">Expired</span>'
        };
        return map[status] || '<span class="badge badge-light">' + status + '</span>';
    }

    function loadShareHistory(historyUrl) {
        $('#historyLoadingState').removeClass('d-none');
        $('#historyEmptyState').addClass('d-none');
        $('#historyTableContainer').addClass('d-none');
        $('#historyTableBody').empty();

        $.getJSON(historyUrl, function(res) {
            $('#historyLoadingState').addClass('d-none');
            $('#historyOrderNumber').text(res.order_number || '—');
            $('#historyPatientName').text(res.patient_name || '—');

            if (!res.shares || res.shares.length === 0) {
                $('#historyEmptyState').removeClass('d-none');
                return;
            }

            var $tbody = $('#historyTableBody').empty();
            $.each(res.shares, function(i, s) {
                var actions = '';
                if (s.can_resend) {
                    actions += '<button type="button" class="btn btn-xs btn-outline-primary mr-1 btn-history-resend" data-share-id="' + s.id + '" title="Resend"><i class="fas fa-redo"></i></button>';
                }
                if (s.can_revoke) {
                    actions += '<button type="button" class="btn btn-xs btn-outline-danger btn-history-revoke" data-share-id="' + s.id + '" title="Revoke Link"><i class="fas fa-ban"></i></button>';
                }
                if (!actions) actions = '<span class="text-muted small">—</span>';

                $tbody.append(
                    '<tr>' +
                    '<td class="pl-3 align-middle font-weight-bold">' + $('<div>').text(s.channel_label).html() + '</td>' +
                    '<td class="align-middle">' + $('<div>').text(s.recipient_masked).html() + '</td>' +
                    '<td class="align-middle"><span class="badge badge-light border">v' + s.report_version + '</span></td>' +
                    '<td class="align-middle">' + $('<div>').text(s.employee_name).html() + '</td>' +
                    '<td class="align-middle small text-muted">' + $('<div>').text(s.created_at).html() + '</td>' +
                    '<td class="align-middle">' + renderStatusBadge(s.status, s.error_message) + '</td>' +
                    '<td class="text-right pr-3 align-middle">' + actions + '</td>' +
                    '</tr>'
                );
            });

            $('#historyTableContainer').removeClass('d-none');
            $('#shareHistoryModal').data('current-history-url', historyUrl);
        });
    }

    $(document).on('click', '.btn-share-history', function(e) {
        e.preventDefault();
        var historyUrl = $(this).data('history-url');
        $('#shareHistoryModal').modal('show');
        loadShareHistory(historyUrl);
    });

    $(document).on('click', '.btn-history-resend', function() {
        var shareId = $(this).data('share-id');
        $.post('/reports/shares/' + shareId + '/resend', { _token: csrfToken }, function(res) {
            if (res.whatsapp_url) {
                window.open(res.whatsapp_url, '_blank', 'noopener,noreferrer');
                $.post('/reports/shares/' + res.share_id + '/opened', { _token: csrfToken });
            }
            alert(res.message || 'Report resent.');
            loadShareHistory($('#shareHistoryModal').data('current-history-url'));
            fetchReportsDirectory();
        }).fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to resend.');
        });
    });

    $(document).on('click', '.btn-history-revoke', function() {
        var shareId = $(this).data('share-id');
        $.post('/reports/shares/' + shareId + '/revoke', { _token: csrfToken }, function(res) {
            alert(res.message || 'Share link revoked.');
            loadShareHistory($('#shareHistoryModal').data('current-history-url'));
            fetchReportsDirectory();
        }).fail(function(xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to revoke link.');
        });
    });
});
</script>
@endpush
