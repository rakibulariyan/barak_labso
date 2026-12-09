@extends('layouts.app')

@section('title', 'Test Requests')
@section('page-title', 'Test Requests Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Test Requests</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Page Header Actions -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Monitor patient registrations, laboratory workflow status, billing, and diagnostic reports.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @if(auth()->user()->hasRole('admin') || auth()->user()->hasPermission('orders.delete'))
                <button type="button"
                        class="btn btn-danger btn-sm font-weight-semibold d-none"
                        id="btnBulkDelete"
                        aria-label="Bulk delete selected test requests">
                    <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Bulk Delete (<span id="bulkDeleteCount">0</span>)
                </button>
            @endif

            <div class="dropdown">
                <button type="button"
                        class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                        id="ordersExportDropdown"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="ordersExportDropdown">
                    @php
                        $initialOrderExportQuery = array_merge(['date_range' => $filters['date_range']], request()->query());
                    @endphp
                    <a class="dropdown-item js-order-export-link"
                       data-base-href="{{ route('orders.export.pdf') }}"
                       href="{{ route('orders.export.pdf', $initialOrderExportQuery) }}">
                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                    </a>
                    <a class="dropdown-item js-order-export-link"
                       data-base-href="{{ route('orders.export.excel') }}"
                       href="{{ route('orders.export.excel', $initialOrderExportQuery) }}">
                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                    </a>
                </div>
            </div>

            @can('orders.create')
                <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm font-weight-semibold shadow-sm">
                    <i class="fas fa-user-plus mr-1" aria-hidden="true"></i> New Registration
                </a>
            @endcan
        </div>
    </div>

    <!-- Dynamic KPI Strip -->
    <div class="row mb-3">
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'all' ? 'is-active' : '' }}" data-status="all" role="button" tabindex="0" aria-label="Filter all requests">
                <div>
                    <div class="lis-kpi-label">Total Requests</div>
                    <div class="lis-kpi-value" id="kpiTotalRequests">{{ number_format($kpis['totalRequests']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-file-medical"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'pending' ? 'is-active' : '' }}" data-status="pending" role="button" tabindex="0" aria-label="Filter registered requests">
                <div>
                    <div class="lis-kpi-label">Registered</div>
                    <div class="lis-kpi-value" id="kpiRegistered">{{ number_format($kpis['registered']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-secondary" aria-hidden="true"><i class="fas fa-clipboard-list"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'processing' ? 'is-active' : '' }}" data-status="processing" role="button" tabindex="0" aria-label="Filter processing requests">
                <div>
                    <div class="lis-kpi-label">Processing</div>
                    <div class="lis-kpi-value" id="kpiProcessing">{{ number_format($kpis['processing']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-vial"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-md-0">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'resulted' ? 'is-active' : '' }}" data-status="resulted" role="button" tabindex="0" aria-label="Filter pending verification requests">
                <div>
                    <div class="lis-kpi-label">Pending Verif.</div>
                    <div class="lis-kpi-value" id="kpiPendingVerification">{{ number_format($kpis['pendingVerification']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-user-check"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'released' ? 'is-active' : '' }}" data-status="released" role="button" tabindex="0" aria-label="Filter released requests">
                <div>
                    <div class="lis-kpi-label">Released</div>
                    <div class="lis-kpi-value text-success" id="kpiReleased">{{ number_format($kpis['released']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="lis-kpi-card is-clickable js-kpi-filter {{ $filters['status'] === 'cancelled' ? 'is-active' : '' }}" data-status="cancelled" role="button" tabindex="0" aria-label="Filter cancelled requests">
                <div>
                    <div class="lis-kpi-label">Cancelled</div>
                    <div class="lis-kpi-value text-danger" id="kpiCancelled">{{ number_format($kpis['cancelled']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-ban"></i></div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Toolbar -->
    <div class="card lis-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="ordersFilterForm" action="{{ route('orders.index') }}" method="GET" role="search" aria-label="Filter test requests">
                <div class="form-row align-items-end">
                    <!-- Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2">
                        <label for="orderSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="lis-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="orderSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Name, Mobile, PID or Request ID..."
                                   autocomplete="off"
                                   aria-label="Search by patient name, mobile number, patient ID, or test request ID">
                            <button type="button"
                                    id="orderSearchClearBtn"
                                    class="lis-search-clear {{ $filters['search'] === '' ? 'd-none' : '' }}"
                                    title="Clear search"
                                    aria-label="Clear search">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Unified Date Range Filter -->
                    <x-date_range_filter
                        :date-range="$filters['date_range']"
                        :date-from="$filters['date_from']"
                        :date-to="$filters['date_to']"
                        select-id="orderDateRange"
                        from-id="orderDateFrom"
                        to-id="orderDateTo"
                        custom-wrap-id="orderCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2"
                    />

                    <!-- Request Status -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="orderStatusFilter" class="small text-muted font-weight-semibold mb-1 d-block">Lab Status</label>
                        <select name="status" id="orderStatusFilter" class="custom-select" aria-label="Filter by request status">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Registered</option>
                            <option value="processing" {{ $filters['status'] === 'processing' ? 'selected' : '' }}>Processing</option>
                            <option value="resulted" {{ $filters['status'] === 'resulted' ? 'selected' : '' }}>Pending Verification</option>
                            <option value="verified" {{ $filters['status'] === 'verified' ? 'selected' : '' }}>Verified</option>
                            <option value="released" {{ $filters['status'] === 'released' ? 'selected' : '' }}>Released</option>
                            <option value="cancelled" {{ $filters['status'] === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>

                    <!-- Payment Status -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="orderPaymentStatusFilter" class="small text-muted font-weight-semibold mb-1 d-block">Payment</label>
                        <select name="payment_status" id="orderPaymentStatusFilter" class="custom-select" aria-label="Filter by payment status">
                            <option value="all" {{ $filters['payment_status'] === 'all' ? 'selected' : '' }}>All Payments</option>
                            <option value="paid" {{ $filters['payment_status'] === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ $filters['payment_status'] === 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="pending" {{ $filters['payment_status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>

                    <!-- Referral Partner -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="orderReferralFilter" class="small text-muted font-weight-semibold mb-1 d-block">Referral Partner</label>
                        <select name="referral_partner_id" id="orderReferralFilter" class="custom-select" aria-label="Filter by referral partner">
                            <option value="all" {{ $filters['referral_partner_id'] === 'all' ? 'selected' : '' }}>All Partners</option>
                            <option value="direct" {{ $filters['referral_partner_id'] === 'direct' ? 'selected' : '' }}>Direct</option>
                            @foreach($referralPartners as $partner)
                                <option value="{{ $partner->id }}" {{ (string) $filters['referral_partner_id'] === (string) $partner->id ? 'selected' : '' }}>
                                    {{ $partner->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Registered By -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="orderCreatorFilter" class="small text-muted font-weight-semibold mb-1 d-block">Registered By</label>
                        <select name="created_by" id="orderCreatorFilter" class="custom-select" aria-label="Filter by registered by user">
                            <option value="all" {{ $filters['created_by'] === 'all' ? 'selected' : '' }}>All Users</option>
                            @foreach($registeredByUsers as $creator)
                                <option value="{{ $creator->id }}" {{ (string) $filters['created_by'] === (string) $creator->id ? 'selected' : '' }}>
                                    {{ $creator->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Reset -->
                    <div class="col-12 col-md-4 col-lg-auto ml-lg-auto mb-2 d-flex justify-content-end">
                        <button type="button" id="resetOrderFiltersBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Orders Table Card -->
    <div class="card lis-table-card shadow-none">
        <div class="lis-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-vials text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">All Registrations</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="ordersTotalBadge">{{ number_format($orders->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="ordersAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="orders-table-wrapper" class="ajax-table-wrapper">
            @include('orders.partials.orders_table', ['orders' => $orders, 'sortBy' => $sortBy, 'sortDir' => $sortDir])
        </div>
    </div>
</div>

<!-- Bulk / Single Delete Modal -->
<div class="modal fade" id="bulkDeleteModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="bulkDeleteModalLabel">
                    <i class="fas fa-trash-alt mr-2" aria-hidden="true"></i> Delete Test Request(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkDeleteForm" method="POST" action="{{ route('orders.bulk-delete') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-left-warning shadow-sm mb-3">
                        <div class="d-flex align-items-center mb-1">
                            <i class="fas fa-exclamation-triangle fa-lg text-warning mr-2" aria-hidden="true"></i>
                            <strong class="text-dark">Permanent Deletion Warning</strong>
                        </div>
                        <p class="mb-0 text-xs text-dark">
                            You are about to permanently delete <strong id="modal_bulk_count">0</strong> selected test request(s).
                            All associated test line items, results, report records, and request billing/payment details will be permanently removed.
                            <strong>Master test catalogue (tests table) and patient identity records (name, profile, contact) will NOT be deleted.</strong>
                        </p>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Selected Requests (<span id="modal_preview_count">0</span>)</label>
                        <div id="modal_selected_list" class="border rounded p-2 bg-light text-sm d-flex flex-wrap" style="max-height: 100px; overflow-y: auto;"></div>
                    </div>

                    <div id="bulk_hidden_inputs"></div>

                    <div class="form-group mb-3">
                        <label for="bulk_deletion_reason" class="font-weight-bold text-sm">
                            Reason for Deletion <span class="text-danger">*</span>
                        </label>
                        <select name="deletion_reason" id="bulk_deletion_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Duplicate registration">Duplicate registration</option>
                            <option value="Incorrect patient registration">Incorrect patient registration</option>
                            <option value="Test request entered by mistake">Test request entered by mistake</option>
                            <option value="Request cancelled by the patient">Request cancelled by the patient</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="bulk_reason_error">Please select a reason for deletion.</div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="bulk_deletion_remarks" class="font-weight-bold text-sm">
                            Remarks / Explanation <span class="text-danger d-none" id="bulk_remarks_star">*</span>
                        </label>
                        <textarea name="deletion_remarks" id="bulk_deletion_remarks" rows="2" class="form-control text-sm" placeholder="Provide justification or context for this deletion..."></textarea>
                        <div class="invalid-feedback d-none" id="bulk_remarks_error">Remarks are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-times mr-1" aria-hidden="true"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="btnConfirmBulkDelete">
                        <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Confirm Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Test(s) Modal -->
<div class="modal fade" id="cancelTestsModal" tabindex="-1" role="dialog" aria-labelledby="cancelTestsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="cancelTestsModalLabel">
                    <i class="fas fa-times-circle mr-2" aria-hidden="true"></i> Cancel Test(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="cancelTestsForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Test Request:</span>
                            <span class="font-weight-bold text-dark" id="modal_order_number">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Patient:</span>
                            <span class="font-weight-bold text-dark" id="modal_patient_name">—</span>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-0">Select Tests to Cancel</label>
                            <div>
                                <button type="button" class="btn btn-xs btn-outline-primary mr-1" id="modalSelectAllBtn">Select All</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="modalClearBtn">Clear Selection</button>
                            </div>
                        </div>

                        <div id="modal_tests_container" class="border rounded p-2" style="max-height: 220px; overflow-y: auto; background-color: #fafbfc;">
                            <div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Loading tests...</div>
                        </div>

                        <div class="d-flex flex-column mt-2">
                            <span class="text-xs font-weight-bold text-muted" id="modal_selected_counter">Selected: 0 of 0 tests</span>
                            <span class="text-xs text-danger font-weight-bold mt-1 d-none" id="modal_all_warning">You are about to cancel all tests in this request.</span>
                            <span class="text-xs text-warning text-dark font-weight-bold mt-1 d-none" id="modal_partial_warning"></span>
                        </div>
                    </div>

                    <hr class="my-3">

                    <div class="form-group mb-3">
                        <label for="modal_cancellation_reason" class="font-weight-bold text-sm">
                            Cancellation Reason <span class="text-danger">*</span>
                        </label>
                        <select name="cancellation_reason" id="modal_cancellation_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Patient requested cancellation">Patient requested cancellation</option>
                            <option value="Duplicate registration">Duplicate registration</option>
                            <option value="Incorrect test/order">Incorrect test/order</option>
                            <option value="Sample not collected">Sample not collected</option>
                            <option value="Patient did not attend">Patient did not attend</option>
                            <option value="Payment issue">Payment issue</option>
                            <option value="Test unavailable">Test unavailable</option>
                            <option value="Registered by mistake">Registered by mistake</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="reason_error">Please select a cancellation reason.</div>
                    </div>

                    <div class="form-group mb-0 d-none" id="reason_details_group">
                        <label for="modal_cancellation_details" class="font-weight-bold text-sm">
                            Reason Details <span class="text-danger" id="details_req_star">*</span>
                        </label>
                        <textarea name="cancellation_details" id="modal_cancellation_details" rows="2" class="form-control text-sm" placeholder="Please specify the cancellation reason..."></textarea>
                        <div class="invalid-feedback d-none" id="details_error">Reason details are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="modalConfirmBtn">
                        <i class="fas fa-times mr-1" aria-hidden="true"></i> Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var currentPerPage = {{ (int) $perPage }};
    var currentPage = {{ (int) $orders->currentPage() }};
    var currentSortBy = @json($sortBy);
    var currentSortDir = @json($sortDir);
    var searchDebounceTimer = null;
    var activeXhr = null;
    var selectedOrders = {};

    function initTooltips() {
        $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({
            trigger: 'hover focus',
            container: 'body'
        });
    }
    initTooltips();

    function updateBulkDeleteUI() {
        var count = Object.keys(selectedOrders).length;
        $('#bulkDeleteCount').text(count);
        $('#btnBulkDelete').toggleClass('d-none', count === 0);

        var visibleCheckboxes = $('#orders-table tbody input.order-row-checkbox:not(:disabled)');
        if (visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleCheckboxes.filter(':checked').length) {
            $('#selectAllOrders').prop('checked', true);
        } else {
            $('#selectAllOrders').prop('checked', false);
        }
    }

    function restoreSelections() {
        $('#orders-table tbody input.order-row-checkbox').each(function() {
            var id = $(this).val();
            $(this).prop('checked', selectedOrders.hasOwnProperty(id));
        });
        updateBulkDeleteUI();
    }

    function buildFilterParams(page, perPage) {
        var params = {
            search: $('#orderSearchInput').val().trim(),
            date_range: $('#orderDateRange').val(),
            status: $('#orderStatusFilter').val(),
            payment_status: $('#orderPaymentStatusFilter').val(),
            referral_partner_id: $('#orderReferralFilter').val(),
            created_by: $('#orderCreatorFilter').val(),
            sort_by: currentSortBy,
            sort_dir: currentSortDir,
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#orderDateFrom').val();
            params.date_to = $('#orderDateTo').val();
        }
        return params;
    }

    function syncExportLinks(params) {
        var exportParams = new URLSearchParams();
        if (params.search) exportParams.set('search', params.search);
        if (params.date_range) exportParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) exportParams.set('date_from', params.date_from);
            if (params.date_to) exportParams.set('date_to', params.date_to);
        }
        if (params.status && params.status !== 'all') exportParams.set('status', params.status);
        if (params.payment_status && params.payment_status !== 'all') exportParams.set('payment_status', params.payment_status);
        if (params.referral_partner_id && params.referral_partner_id !== 'all') exportParams.set('referral_partner_id', params.referral_partner_id);
        if (params.created_by && params.created_by !== 'all') exportParams.set('created_by', params.created_by);
        if (params.sort_by && params.sort_by !== 'created_at') exportParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') exportParams.set('sort_dir', params.sort_dir);

        var qs = exportParams.toString();
        $('.js-order-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'status', 'payment_status', 'referral_partner_id', 'created_by', 'sort_by', 'sort_dir', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.status && params.status !== 'all') url.searchParams.set('status', params.status);
        if (params.payment_status && params.payment_status !== 'all') url.searchParams.set('payment_status', params.payment_status);
        if (params.referral_partner_id && params.referral_partner_id !== 'all') url.searchParams.set('referral_partner_id', params.referral_partner_id);
        if (params.created_by && params.created_by !== 'all') url.searchParams.set('created_by', params.created_by);
        if (params.sort_by && params.sort_by !== 'created_at') url.searchParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') url.searchParams.set('sort_dir', params.sort_dir);
        if (params.per_page && parseInt(params.per_page, 10) !== 15) url.searchParams.set('per_page', params.per_page);
        if (params.page && parseInt(params.page, 10) > 1) url.searchParams.set('page', params.page);

        window.history.replaceState({}, '', url.toString());
    }

    function syncActiveKpiCard(statusVal) {
        $('.js-kpi-filter').removeClass('is-active');
        $('.js-kpi-filter[data-status="' + statusVal + '"]').addClass('is-active');
    }

    window.performSearch = function(page, perPage) {
        currentPage = page || 1;
        if (perPage) {
            currentPerPage = parseInt(perPage, 10) || 15;
        }
        var params = buildFilterParams(currentPage, currentPerPage);
        syncExportLinks(params);
        syncBrowserUrl(params);
        syncActiveKpiCard(params.status);

        if (activeXhr && activeXhr.readyState !== 4) {
            activeXhr.abort();
        }

        $('#orders-table-wrapper').addClass('is-loading');
        $('#ordersAjaxSpinner').removeClass('d-none');

        var ajaxParams = $.extend({}, params, { ajax: 1 });
        activeXhr = $.ajax({
            url: "{{ route('orders.index') }}",
            method: 'GET',
            data: ajaxParams,
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"]').tooltip('dispose');
                    $('#orders-table-wrapper').html(res.html);
                    initTooltips();
                    restoreSelections();
                }
                if (res && res.kpis) {
                    $('#kpiTotalRequests').text(Number(res.kpis.totalRequests).toLocaleString());
                    $('#kpiRegistered').text(Number(res.kpis.registered).toLocaleString());
                    $('#kpiProcessing').text(Number(res.kpis.processing).toLocaleString());
                    $('#kpiPendingVerification').text(Number(res.kpis.pendingVerification).toLocaleString());
                    $('#kpiReleased').text(Number(res.kpis.released).toLocaleString());
                    $('#kpiCancelled').text(Number(res.kpis.cancelled).toLocaleString());
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#ordersTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#orders-table-wrapper').removeClass('is-loading');
                $('#ordersAjaxSpinner').addClass('d-none');
            }
        });
    };

    // Debounced Search
    $('#orderSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#orderSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() {
            window.performSearch(1, currentPerPage);
        }, 300);
    });

    $('#orderSearchClearBtn').on('click', function() {
        $('#orderSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });

    $('#ordersFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });

    $('#orderDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#orderCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) {
            window.performSearch(1, currentPerPage);
        }
    });

    $('#orderDateFrom, #orderDateTo, #orderStatusFilter, #orderPaymentStatusFilter, #orderReferralFilter, #orderCreatorFilter').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    // Clickable KPI Cards
    $('.js-kpi-filter').on('click keydown', function(e) {
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
        e.preventDefault();
        var status = $(this).data('status');
        $('#orderStatusFilter').val(status);
        window.performSearch(1, currentPerPage);
    });

    $('#resetOrderFiltersBtn').on('click', function() {
        $('#orderSearchInput').val('');
        $('#orderSearchClearBtn').addClass('d-none');
        $('#orderDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#orderDateFrom').val('');
        $('#orderDateTo').val('');
        $('#orderCustomDatesWrap').addClass('d-none');
        $('#orderStatusFilter').val('all');
        $('#orderPaymentStatusFilter').val('all');
        $('#orderReferralFilter').val('all');
        $('#orderCreatorFilter').val('all');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    // Sorting
    $(document).on('click', '.js-order-sort', function(e) {
        e.preventDefault();
        var col = $(this).data('sort');
        if (currentSortBy === col) {
            currentSortDir = (currentSortDir === 'asc') ? 'desc' : 'asc';
        } else {
            currentSortBy = col;
            currentSortDir = 'asc';
        }
        window.performSearch(1, currentPerPage);
    });

    // AJAX Pagination
    $(document).on('click', '#orders-table-wrapper .custom-pagination-container a[href]', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');
        if (!href) return;
        try {
            var targetUrl = new URL(href, window.location.origin);
            var targetPage = parseInt(targetUrl.searchParams.get('page') || '1', 10);
            window.performSearch(targetPage, currentPerPage);
        } catch (err) {
            window.location.href = href;
        }
    });

    // Selection & Bulk Delete
    $(document).on('change', '#selectAllOrders', function() {
        var isChecked = $(this).is(':checked');
        $('#orders-table tbody input.order-row-checkbox:not(:disabled)').each(function() {
            var id = $(this).val();
            var orderNum = $(this).data('order-number');
            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedOrders[id] = orderNum;
            } else {
                delete selectedOrders[id];
            }
        });
        updateBulkDeleteUI();
    });

    $(document).on('change', '.order-row-checkbox', function() {
        var id = $(this).val();
        var orderNum = $(this).data('order-number');
        if ($(this).is(':checked')) {
            selectedOrders[id] = orderNum;
        } else {
            delete selectedOrders[id];
        }
        updateBulkDeleteUI();
    });

    $('#btnBulkDelete').on('click', function(e) {
        e.preventDefault();
        if (Object.keys(selectedOrders).length === 0) return;
        openDeleteModal(selectedOrders);
    });

    $(document).on('click', '.btn-delete-single-order', function(e) {
        e.preventDefault();
        var singleOrder = {};
        singleOrder[$(this).data('id')] = $(this).data('order-number');
        openDeleteModal(singleOrder);
    });

    function openDeleteModal(ordersMap) {
        var ids = Object.keys(ordersMap);
        var count = ids.length;
        $('#modal_bulk_count').text(count);
        $('#modal_preview_count').text(count);

        var badgesHtml = '';
        var hiddenInputsHtml = '';
        $.each(ordersMap, function(id, orderNumber) {
            badgesHtml += '<span class="badge badge-secondary m-1 py-1 px-2 font-weight-normal"><i class="fas fa-file-alt mr-1"></i>' + orderNumber + '</span>';
            hiddenInputsHtml += '<input type="hidden" name="order_ids[]" value="' + id + '">';
        });

        $('#modal_selected_list').html(badgesHtml);
        $('#bulk_hidden_inputs').html(hiddenInputsHtml);
        $('#bulk_deletion_reason').val('').removeClass('is-invalid');
        $('#bulk_deletion_remarks').val('').removeClass('is-invalid').removeAttr('required');
        $('#bulk_reason_error').addClass('d-none');
        $('#bulk_remarks_error').addClass('d-none');
        $('#bulk_remarks_star').addClass('d-none');
        $('#btnConfirmBulkDelete').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');
        $('#bulkDeleteModal').modal('show');
    }

    $('#bulk_deletion_reason').on('change', function() {
        var reason = $(this).val();
        $(this).removeClass('is-invalid');
        $('#bulk_reason_error').addClass('d-none');
        if (reason === 'Other') {
            $('#bulk_remarks_star').removeClass('d-none');
            $('#bulk_deletion_remarks').attr('required', true);
        } else {
            $('#bulk_remarks_star').addClass('d-none');
            $('#bulk_deletion_remarks').removeAttr('required');
        }
    });

    $('#bulk_deletion_remarks').on('input', function() {
        $(this).removeClass('is-invalid');
        $('#bulk_remarks_error').addClass('d-none');
    });

    $('#bulkDeleteForm').on('submit', function(e) {
        e.preventDefault();
        var reason = $('#bulk_deletion_reason').val();
        if (!reason) {
            $('#bulk_deletion_reason').addClass('is-invalid');
            $('#bulk_reason_error').removeClass('d-none');
            $('#bulk_deletion_reason').focus();
            return false;
        }
        var remarks = $.trim($('#bulk_deletion_remarks').val());
        if (reason === 'Other' && !remarks) {
            $('#bulk_deletion_remarks').addClass('is-invalid');
            $('#bulk_remarks_error').removeClass('d-none');
            $('#bulk_deletion_remarks').focus();
            return false;
        }
        if ($('#bulk_hidden_inputs input[name="order_ids[]"]').length === 0) {
            Swal.fire({ icon: 'warning', title: 'No Requests Selected', text: 'Please select at least one test request to delete.' });
            return false;
        }

        $('#btnConfirmBulkDelete').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Deleting...');
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                $('#bulkDeleteModal').modal('hide');
                selectedOrders = {};
                updateBulkDeleteUI();
                window.performSearch(currentPage, currentPerPage);
                Swal.fire({ icon: 'success', title: 'Deleted Successfully', text: response.message, timer: 3000, showConfirmButton: false });
            },
            error: function(xhr) {
                $('#btnConfirmBulkDelete').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');
                var htmlContent = 'An unexpected server error occurred. No records were modified.';
                if (xhr.responseJSON) {
                    var data = xhr.responseJSON;
                    if (data.ineligible_errors && data.ineligible_errors.length > 0) {
                        htmlContent = '<p class="text-danger font-weight-bold mb-2">' + data.message + '</p>' +
                                      '<div class="text-left bg-light p-3 rounded border text-xs text-dark" style="max-height: 200px; overflow-y: auto;">' +
                                      data.ineligible_errors.join('<br>') + '</div>';
                    } else if (data.message) {
                        htmlContent = '<p class="text-dark">' + data.message + '</p>';
                    }
                }
                Swal.fire({ icon: 'error', title: 'Deletion Blocked', html: htmlContent, confirmButtonText: 'Understood' });
            }
        });
    });

    // Cancel Test(s) Modal Logic
    var currentTotalActive = 0;

    function updateCancelSelectedCounters() {
        var checkedCount = $('#modal_tests_container input.modal-test-checkbox:checked').length;
        $('#modal_selected_counter').text('Selected: ' + checkedCount + ' of ' + currentTotalActive + ' tests');
        if (checkedCount === currentTotalActive && currentTotalActive > 0) {
            $('#modal_all_warning').removeClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        } else if (checkedCount > 0) {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').text('You are about to cancel ' + checkedCount + ' of ' + currentTotalActive + ' tests.').removeClass('d-none');
        } else {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        }
    }

    $(document).on('click', '.btn-cancel-order', function(e) {
        e.preventDefault();
        var orderId = $(this).data('id');
        $('#cancelTestsForm').attr('action', "{{ url('orders') }}/" + orderId + "/cancel");
        $('#modal_order_number').text('Loading...');
        $('#modal_patient_name').text('Loading...');
        $('#modal_tests_container').html('<div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading tests...</div>');
        $('#modal_cancellation_reason').val('');
        $('#modal_cancellation_details').val('');
        $('#reason_details_group').addClass('d-none');
        $('#modal_all_warning').addClass('d-none');
        $('#modal_partial_warning').addClass('d-none');
        $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');
        $('#cancelTestsModal').modal('show');

        $.ajax({
            url: "{{ url('orders') }}/" + orderId + "/cancellation-info",
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                $('#modal_order_number').text(res.order_number);
                $('#modal_patient_name').text(res.patient_name + ' (ID: ' + res.patient_id + ')');
                var html = '';
                var activeCount = 0;
                if (res.tests && res.tests.length > 0) {
                    $.each(res.tests, function(i, t) {
                        var isEnabled = t.can_cancel;
                        if (isEnabled) activeCount++;
                        var statusBadge = t.is_cancelled
                            ? '<span class="badge badge-danger float-right">Cancelled</span>'
                            : (t.is_verified ? '<span class="badge badge-success float-right">Verified</span>' : '<span class="text-muted float-right">₹' + parseFloat(t.price).toFixed(2) + '</span>');

                        html += '<div class="custom-control custom-checkbox py-2 px-3 mb-1 bg-white border rounded test-item-row' + (!isEnabled ? ' opacity-75' : '') + '">' +
                                    '<input type="checkbox" name="order_test_ids[]" value="' + t.id + '" class="custom-control-input modal-test-checkbox" id="modal_test_' + t.id + '"' + (!isEnabled ? ' disabled' : '') + '>' +
                                    '<label class="custom-control-label font-weight-normal text-sm w-100' + (isEnabled ? ' cursor-pointer' : ' text-muted') + '" for="modal_test_' + t.id + '">' +
                                        '<strong>' + t.test_code + '</strong> — ' + t.test_name + ' ' + statusBadge +
                                    '</label>' +
                                '</div>';
                    });
                } else {
                    html = '<div class="text-center py-3 text-muted">No tests found for this order.</div>';
                }
                currentTotalActive = activeCount;
                $('#modal_tests_container').html(html);
                updateCancelSelectedCounters();
                if (currentTotalActive === 0) {
                    $('#modalConfirmBtn').prop('disabled', true);
                    $('#modal_tests_container').append('<div class="alert alert-warning py-1 px-2 mt-2 mb-0 text-xs">All tests in this order are already cancelled or verified.</div>');
                }
            },
            error: function() {
                $('#modal_tests_container').html('<div class="text-center py-3 text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Failed to load tests.</div>');
            }
        });
    });

    $(document).on('change', '.modal-test-checkbox', updateCancelSelectedCounters);
    $('#modalSelectAllBtn').on('click', function() {
        $('#modal_tests_container input.modal-test-checkbox:not(:disabled)').prop('checked', true);
        updateCancelSelectedCounters();
    });
    $('#modalClearBtn').on('click', function() {
        $('#modal_tests_container input.modal-test-checkbox').prop('checked', false);
        updateCancelSelectedCounters();
    });

    $('#modal_cancellation_reason').on('change', function() {
        var isOther = $(this).val() === 'Other';
        $('#reason_details_group').toggleClass('d-none', !isOther);
        if (isOther) {
            $('#modal_cancellation_details').attr('required', true);
        } else {
            $('#modal_cancellation_details').removeAttr('required');
        }
        $('#reason_error').addClass('d-none');
    });

    $('#cancelTestsForm').on('submit', function(e) {
        e.preventDefault();
        if ($('#modal_tests_container input.modal-test-checkbox:checked').length === 0) {
            Swal.fire({ icon: 'warning', title: 'No Tests Selected', text: 'Please select at least one test to cancel.' });
            return false;
        }
        var reason = $('#modal_cancellation_reason').val();
        if (!reason) {
            $('#reason_error').removeClass('d-none');
            $('#modal_cancellation_reason').focus();
            return false;
        }
        if (reason === 'Other' && !$.trim($('#modal_cancellation_details').val())) {
            $('#details_error').removeClass('d-none');
            $('#modal_cancellation_details').focus();
            return false;
        }

        $('#modalConfirmBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Cancelling...');
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                $('#cancelTestsModal').modal('hide');
                window.performSearch(currentPage, currentPerPage);
                Swal.fire({ icon: 'success', title: 'Cancelled Successfully', text: response.message, timer: 2500, showConfirmButton: false });
            },
            error: function(xhr) {
                $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to cancel test(s). Please try again.';
                Swal.fire({ icon: 'error', title: 'Cancellation Failed', text: msg });
            }
        });
    });
});
</script>
<style>
.cursor-pointer { cursor: pointer; }
.opacity-75 { opacity: 0.65; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
</style>
@endpush
