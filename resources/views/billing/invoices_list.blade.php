@extends('layouts.app')

@section('title', 'Billing Invoices Directory')
@section('page-title', 'Billing Invoices Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Invoices</li>
@endsection

@push('styles')
<style>
    .billing-directory {
        --bill-border: #e2e8f0;
        --bill-surface: #ffffff;
        --bill-muted-bg: #f8fafc;
        --bill-text: #0f172a;
        --bill-subtext: #64748b;
    }

    /* Compact KPI Cards */
    .billing-kpi-card {
        background: var(--bill-surface);
        border: 1px solid var(--bill-border);
        border-radius: 0.5rem;
        padding: 0.85rem 1rem;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: box-shadow 0.15s ease, border-color 0.15s ease;
    }
    .billing-kpi-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
    }
    .billing-kpi-label {
        font-size: 0.72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--bill-subtext);
        margin-bottom: 0.2rem;
    }
    .billing-kpi-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--bill-text);
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }
    .billing-kpi-icon {
        width: 38px;
        height: 38px;
        border-radius: 0.45rem;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
        margin-left: 0.75rem;
    }
    .kpi-icon-primary { background: #eff6ff; color: #1d4ed8; }
    .kpi-icon-info { background: #f0f9ff; color: #0369a1; }
    .kpi-icon-success { background: #ecfdf5; color: #15803d; }
    .kpi-icon-danger { background: #fef2f2; color: #b91c1c; }

    /* Filter Toolbar */
    .billing-filter-card {
        border: 1px solid var(--bill-border);
        border-radius: 0.5rem;
        background: var(--bill-surface);
    }
    .billing-filter-card .form-control,
    .billing-filter-card .custom-select {
        height: 34px;
        font-size: 0.825rem;
        border-color: #cbd5e1;
        border-radius: 0.375rem;
    }
    .billing-filter-card .form-control:focus,
    .billing-filter-card .custom-select:focus {
        border-color: #0066cc;
        box-shadow: 0 0 0 2px rgba(0, 102, 204, 0.12);
    }
    .billing-search-wrap {
        position: relative;
    }
    .billing-search-wrap .search-icon {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .billing-search-wrap input {
        padding-left: 30px;
        padding-right: 28px;
    }
    .billing-search-clear {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #94a3b8;
        padding: 2px 5px;
        cursor: pointer;
        font-size: 0.78rem;
        line-height: 1;
    }
    .billing-search-clear:hover,
    .billing-search-clear:focus {
        color: #334155;
    }

    /* Enterprise Table */
    .billing-table-card {
        border: 1px solid var(--bill-border);
        border-radius: 0.5rem;
        background: var(--bill-surface);
        overflow: hidden;
    }
    .billing-table-card-header {
        background: var(--bill-surface);
        border-bottom: 1px solid var(--bill-border);
        padding: 0.65rem 1rem;
    }
    .billing-table {
        font-size: 0.835rem;
        color: var(--bill-text);
    }
    .billing-table thead th {
        background: var(--bill-muted-bg);
        color: #475569;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-top: 0;
        border-bottom: 1px solid var(--bill-border);
        padding: 0.6rem 0.75rem;
        white-space: nowrap;
    }
    .billing-table tbody td {
        padding: 0.55rem 0.75rem;
        border-top: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .billing-table tbody tr:hover {
        background-color: #f8fafc;
    }
    .billing-mono {
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.01em;
    }
    .billing-amount {
        font-variant-numeric: tabular-nums;
        font-size: 0.85rem;
    }
    .billing-subtext {
        font-size: 0.72rem;
        line-height: 1.25;
        margin-top: 1px;
    }
    .billing-patient-name {
        max-width: 210px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .billing-order-link {
        color: #0369a1;
        font-weight: 600;
        text-decoration: none;
    }
    .billing-order-link:hover,
    .billing-order-link:focus {
        color: #0052a3;
        text-decoration: underline;
    }
    .font-weight-semibold {
        font-weight: 600;
    }

    /* Subtle Modern Badges */
    .billing-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 0.2rem 0.55rem;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: 0.01em;
    }
    .billing-badge-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        display: inline-block;
    }
    .billing-badge-paid {
        background: #ecfdf5;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .billing-badge-paid .billing-badge-dot { background: #16a34a; }
    .billing-badge-partial {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .billing-badge-partial .billing-badge-dot { background: #d97706; }
    .billing-badge-pending {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .billing-badge-pending .billing-badge-dot { background: #dc2626; }

    .billing-mini-tag {
        display: inline-block;
        font-size: 0.65rem;
        font-weight: 600;
        padding: 1px 5px;
        border-radius: 3px;
        margin-top: 2px;
    }
    .billing-mini-tag-muted {
        background: #f1f5f9;
        color: #64748b;
        border: 1px solid #cbd5e1;
    }

    /* Compact Icon-Only Action Buttons */
    .billing-actions {
        gap: 4px;
    }
    .btn-icon-action {
        width: 28px;
        height: 28px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 0.35rem;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.78rem;
        transition: all 0.12s ease;
    }
    .btn-icon-action:hover,
    .btn-icon-action:focus-visible {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
        outline: 2px solid rgba(0, 102, 204, 0.25);
        outline-offset: 1px;
    }
    .btn-icon-action.btn-icon-collect {
        color: #b45309;
        border-color: #fde68a;
        background: #fffbeb;
    }
    .btn-icon-action.btn-icon-collect:hover,
    .btn-icon-action.btn-icon-collect:focus-visible {
        background: #fef3c7;
        border-color: #f59e0b;
        color: #92400e;
    }
    .billing-dropdown-menu {
        min-width: 190px;
        font-size: 0.82rem;
        border-radius: 0.45rem;
        padding: 0.3rem 0;
    }
    .billing-dropdown-menu .dropdown-item {
        padding: 0.42rem 0.9rem;
        font-weight: 500;
    }

    /* AJAX Loading Overlay */
    #invoices-table-wrapper {
        position: relative;
        min-height: 160px;
    }
    #invoices-table-wrapper.is-loading::after {
        content: "";
        position: absolute;
        inset: 0;
        background: rgba(255, 255, 255, 0.65);
        z-index: 5;
        pointer-events: all;
    }

    @media (max-width: 767.98px) {
        .billing-kpi-value {
            font-size: 1.05rem;
        }
        .billing-kpi-icon {
            width: 32px;
            height: 32px;
            font-size: 0.85rem;
        }
        .billing-patient-name {
            max-width: 150px;
        }
    }
</style>
@endpush

@section('content')
<div class="billing-directory">
    <!-- Compact KPI Strip -->
    <div class="row mb-3">
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="billing-kpi-card">
                <div>
                    <div class="billing-kpi-label">Total Invoices</div>
                    <div class="billing-kpi-value" id="kpiTotalInvoices">{{ number_format($kpis['totalInvoices']) }}</div>
                </div>
                <div class="billing-kpi-icon kpi-icon-primary" aria-hidden="true">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="billing-kpi-card">
                <div>
                    <div class="billing-kpi-label">Total Billed</div>
                    <div class="billing-kpi-value" id="kpiTotalBilled">₹{{ number_format($kpis['totalBilled'], 2) }}</div>
                </div>
                <div class="billing-kpi-icon kpi-icon-info" aria-hidden="true">
                    <i class="fas fa-rupee-sign"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="billing-kpi-card">
                <div>
                    <div class="billing-kpi-label">Total Received</div>
                    <div class="billing-kpi-value text-success" id="kpiTotalReceived">₹{{ number_format($kpis['totalReceived'], 2) }}</div>
                </div>
                <div class="billing-kpi-icon kpi-icon-success" aria-hidden="true">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="billing-kpi-card">
                <div>
                    <div class="billing-kpi-label">Outstanding Balance</div>
                    <div class="billing-kpi-value text-danger" id="kpiOutstandingBalance">₹{{ number_format($kpis['outstandingBalance'], 2) }}</div>
                </div>
                <div class="billing-kpi-icon kpi-icon-danger" aria-hidden="true">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search, Filters & Export Toolbar -->
    <div class="card billing-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="billingFilterForm" action="{{ route('invoices.index') }}" method="GET" role="search" aria-label="Filter billing invoices">
                <div class="form-row align-items-end">
                    <!-- Real-time Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2 mb-lg-0">
                        <label for="billingSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="billing-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="billingSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Patient, Invoice No. or Order ID..."
                                   autocomplete="off"
                                   aria-label="Search by patient name, invoice number, or test request ID">
                            <button type="button"
                                    id="billingSearchClearBtn"
                                    class="billing-search-clear {{ $filters['search'] === '' ? 'd-none' : '' }}"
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
                        select-id="billingDateRange"
                        from-id="billingDateFrom"
                        to-id="billingDateTo"
                        custom-wrap-id="billingCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2 mb-lg-0"
                        custom-col-class="col-6 col-md-3 col-lg-3 mb-2 mb-lg-0"
                    />

                    <!-- Payment Status -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2 mb-lg-0">
                        <label for="billingPaymentStatus" class="small text-muted font-weight-semibold mb-1 d-block">Status</label>
                        <select name="payment_status" id="billingPaymentStatus" class="custom-select" aria-label="Filter by payment status">
                            <option value="all" {{ $filters['payment_status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="paid" {{ $filters['payment_status'] === 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ $filters['payment_status'] === 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="pending" {{ $filters['payment_status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>

                    <!-- Payment Method -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2 mb-lg-0">
                        <label for="billingPaymentMethod" class="small text-muted font-weight-semibold mb-1 d-block">Method</label>
                        <select name="payment_method" id="billingPaymentMethod" class="custom-select" aria-label="Filter by payment method">
                            <option value="all" {{ $filters['payment_method'] === 'all' ? 'selected' : '' }}>All Methods</option>
                            <option value="cash" {{ $filters['payment_method'] === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="online" {{ $filters['payment_method'] === 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>

                    <!-- Reset & Export Actions -->
                    <div class="col-12 col-lg-auto ml-lg-auto d-flex align-items-center justify-content-end mt-1 mt-lg-0" style="gap: 6px;">
                        <button type="button" id="resetFiltersBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>

                        @can('billing.view')
                            <div class="dropdown">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary dropdown-toggle"
                                        style="height: 34px;"
                                        id="billingExportDropdown"
                                        data-toggle="dropdown"
                                        aria-haspopup="true"
                                        aria-expanded="false">
                                    <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                                </button>
                                <div class="dropdown-menu dropdown-menu-right billing-dropdown-menu shadow-sm border" aria-labelledby="billingExportDropdown">
                                    @php
                                        $initialExportQuery = array_merge(['date_range' => $filters['date_range']], request()->query());
                                    @endphp
                                    <a class="dropdown-item js-billing-export-link"
                                       data-base-href="{{ route('invoices.export.pdf') }}"
                                       href="{{ route('invoices.export.pdf', $initialExportQuery) }}">
                                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                                    </a>
                                    <a class="dropdown-item js-billing-export-link"
                                       data-base-href="{{ route('invoices.export.excel') }}"
                                       href="{{ route('invoices.export.excel', $initialExportQuery) }}">
                                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                                    </a>
                                </div>
                            </div>
                        @endcan
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Invoices Table Card -->
    <div class="card billing-table-card shadow-none">
        <div class="billing-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-receipt text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">Invoices &amp; Receipts</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="invoicesTotalBadge">{{ number_format($invoices->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="billingAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="invoices-table-wrapper" class="ajax-table-wrapper">
            @include('billing.partials.invoices_table', ['invoices' => $invoices])
        </div>
    </div>
</div>

<!-- Modal: Collect Payment -->
<div class="modal fade" id="payModal" tabindex="-1" role="dialog" aria-labelledby="payModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="payForm" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="payModalLabel">
                        Collect Payment <span class="text-muted font-weight-normal small" id="pay_inv_label"></span>
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Outstanding Due: <strong class="text-danger" id="due_text">₹0.00</strong></p>
                    <div class="form-group">
                        <label for="amount">Collect Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" required min="0.01">
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reference_number">Transaction Reference No.</label>
                        <input type="text" name="reference_number" id="reference_number" class="form-control" placeholder="UPI ID, Card Txn ID, Chq No.">
                    </div>
                    <div class="form-group mb-0">
                        <label for="notes">Notes</label>
                        <input type="text" name="notes" id="notes" class="form-control" placeholder="Collected during report collection, etc.">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning font-weight-bold text-dark">Record Payment</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Issue Refund -->
<div class="modal fade" id="refundModal" tabindex="-1" role="dialog" aria-labelledby="refundModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="refundForm" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="refundModalLabel">
                        <i class="fas fa-undo mr-2" aria-hidden="true"></i>Issue Refund <span class="small font-weight-normal" id="refund_inv_label"></span>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Maximum Refundable Amount: <strong class="text-success" id="paid_text">₹0.00</strong></p>
                    <div class="form-group">
                        <label for="refund_amount">Refund Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="refund_amount" class="form-control" required min="0.01">
                    </div>
                    <div class="form-group">
                        <label for="reason">Reason for Refund <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="reason" class="form-control" placeholder="Order cancellation, overpayment correction..." required>
                    </div>
                    <div class="form-group mb-0">
                        <label for="refund_method">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="refund_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger font-weight-bold">Approve Refund</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Apply / Modify Discount -->
<div class="modal fade" id="listDiscountModal" tabindex="-1" role="dialog" aria-labelledby="listDiscountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="listDiscountForm" method="POST">
            @csrf
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="listDiscountModalLabel"><i class="fas fa-percent mr-2" aria-hidden="true"></i>Apply / Modify Discount</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border shadow-sm mb-3 text-sm">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Invoice Number:</span>
                            <strong id="ld_inv_text">-</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Subtotal:</span>
                            <strong id="ld_subtotal_text">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Already Paid:</span>
                            <strong class="text-success" id="ld_paid_text">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Current Outstanding:</span>
                            <strong class="text-danger" id="ld_due_text">₹0.00</strong>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="ld_discount_amount" class="font-weight-bold text-sm">Discount Value &amp; Type <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="discount_amount" id="ld_discount_amount" class="form-control form-control-lg font-weight-bold text-center" value="0" required>
                            <div class="input-group-append">
                                <select name="discount_type" id="ld_discount_type" class="form-control form-control-lg font-weight-bold bg-light" style="max-width: 120px;">
                                    <option value="percentage">% Percent</option>
                                    <option value="flat">₹ Flat</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card bg-light border p-3 mb-3">
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">Calculated Discount:</span>
                            <strong class="text-danger" id="ld_preview_discount">- ₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">New Grand Total:</span>
                            <strong class="text-primary font-weight-bold" id="ld_preview_total">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between text-sm">
                            <span class="text-muted">New Outstanding Balance:</span>
                            <strong class="text-danger font-weight-bold" id="ld_preview_balance">₹0.00</strong>
                        </div>

                        <div class="mt-2 pt-2 border-top d-none" id="ld_overpayment_box">
                            <div class="alert alert-warning mb-2 py-1 px-2 text-xs">
                                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>
                                <strong>Overpayment Notice:</strong> Patient has paid more than the new grand total (<strong id="ld_excess_text">₹0.00</strong>).
                            </div>
                            <div class="custom-control custom-checkbox text-xs">
                                <input type="checkbox" class="custom-control-input" id="ld_issue_refund_chk" name="issue_refund" value="1">
                                <label class="custom-control-label font-weight-bold text-dark" for="ld_issue_refund_chk">
                                    Issue refund of <span id="ld_refund_val_text">₹0.00</span> to patient
                                </label>
                            </div>
                            <div class="row mt-2 d-none" id="ld_refund_fields">
                                <div class="col-6">
                                    <label class="text-xs font-weight-bold">Refund Method</label>
                                    <select name="refund_method" class="form-control form-control-sm">
                                        <option value="cash">Cash</option>
                                        <option value="online">Online</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="text-xs font-weight-bold">Ref / Txn No.</label>
                                    <input type="text" name="refund_reference" class="form-control form-control-sm" placeholder="Optional ref">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="ld_reason" class="font-weight-bold text-sm">Reason / Authorization <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="ld_reason" class="form-control" placeholder="e.g. Authorized by Billing Desk / Special concession" required>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Apply &amp; Recalculate
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var currentPerPage = {{ (int) $perPage }};
    var searchDebounceTimer = null;
    var activeXhr = null;

    function initTooltips() {
        $('[data-toggle="tooltip"], [data-tooltip="tooltip"]').tooltip('dispose').tooltip({
            trigger: 'hover focus',
            container: 'body'
        });
    }
    initTooltips();

    function buildFilterParams(page, perPage) {
        var params = {
            search: $('#billingSearchInput').val().trim(),
            date_range: $('#billingDateRange').val(),
            payment_status: $('#billingPaymentStatus').val(),
            payment_method: $('#billingPaymentMethod').val(),
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#billingDateFrom').val();
            params.date_to = $('#billingDateTo').val();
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
        if (params.payment_status && params.payment_status !== 'all') exportParams.set('payment_status', params.payment_status);
        if (params.payment_method && params.payment_method !== 'all') exportParams.set('payment_method', params.payment_method);

        var qs = exportParams.toString();
        $('.js-billing-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'payment_status', 'payment_method', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.payment_status && params.payment_status !== 'all') url.searchParams.set('payment_status', params.payment_status);
        if (params.payment_method && params.payment_method !== 'all') url.searchParams.set('payment_method', params.payment_method);
        if (params.per_page && parseInt(params.per_page, 10) !== 15) url.searchParams.set('per_page', params.per_page);
        if (params.page && parseInt(params.page, 10) > 1) url.searchParams.set('page', params.page);

        window.history.replaceState({}, '', url.toString());
    }

    window.performSearch = function(page, perPage) {
        if (perPage) {
            currentPerPage = parseInt(perPage, 10) || 15;
        }
        var params = buildFilterParams(page || 1, currentPerPage);
        syncExportLinks(params);
        syncBrowserUrl(params);

        if (activeXhr && activeXhr.readyState !== 4) {
            activeXhr.abort();
        }

        $('#invoices-table-wrapper').addClass('is-loading');
        $('#billingAjaxSpinner').removeClass('d-none');

        var ajaxParams = $.extend({}, params, { ajax: 1 });
        activeXhr = $.ajax({
            url: "{{ route('invoices.index') }}",
            method: 'GET',
            data: ajaxParams,
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"], [data-tooltip="tooltip"]').tooltip('dispose');
                    $('#invoices-table-wrapper').html(res.html);
                    initTooltips();
                }
                if (res && res.kpis) {
                    $('#kpiTotalInvoices').text(res.kpis.totalInvoicesFormatted);
                    $('#kpiTotalBilled').text('₹' + res.kpis.totalBilledFormatted);
                    $('#kpiTotalReceived').text('₹' + res.kpis.totalReceivedFormatted);
                    $('#kpiOutstandingBalance').text('₹' + res.kpis.outstandingBalanceFormatted);
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#invoicesTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#invoices-table-wrapper').removeClass('is-loading');
                $('#billingAjaxSpinner').addClass('d-none');
            }
        });
    };

    // Real-time debounced search
    $('#billingSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#billingSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() {
            window.performSearch(1, currentPerPage);
        }, 300);
    });

    $('#billingSearchClearBtn').on('click', function() {
        $('#billingSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });

    $('#billingFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });

    $('#billingDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#billingCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) {
            window.performSearch(1, currentPerPage);
        }
    });

    $('#billingDateFrom, #billingDateTo, #billingPaymentStatus, #billingPaymentMethod').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    $('#resetFiltersBtn').on('click', function() {
        $('#billingSearchInput').val('');
        $('#billingSearchClearBtn').addClass('d-none');
        $('#billingDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#billingDateFrom').val('');
        $('#billingDateTo').val('');
        $('#billingCustomDatesWrap').addClass('d-none');
        $('#billingPaymentStatus').val('all');
        $('#billingPaymentMethod').val('all');
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    // Intercept AJAX pagination links
    $(document).on('click', '#invoices-table-wrapper .custom-pagination-container a[href]', function(e) {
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

    // Delegated Modal Handlers (work seamlessly across AJAX reloads)
    $(document).on('click', '.pay-btn', function() {
        var id = $(this).data('id');
        var due = parseFloat($(this).data('due')) || 0;
        var invnum = $(this).data('invnum') || '';
        $('#payForm').attr('action', "{{ url('invoices') }}/" + id + "/pay");
        $('#pay_inv_label').text(invnum ? '(' + invnum + ')' : '');
        $('#due_text').text('₹' + due.toFixed(2));
        $('#amount').val(due.toFixed(2)).attr('max', due);
    });

    $(document).on('click', '.refund-btn', function() {
        var id = $(this).data('id');
        var paid = parseFloat($(this).data('paid')) || 0;
        var invnum = $(this).data('invnum') || '';
        $('#refundForm').attr('action', "{{ url('invoices') }}/" + id + "/refund");
        $('#refund_inv_label').text(invnum ? '(' + invnum + ')' : '');
        $('#paid_text').text('₹' + paid.toFixed(2));
        $('#refund_amount').val(paid.toFixed(2)).attr('max', paid);
    });

    var currentSubtotal = 0;
    var currentPaid = 0;

    function recalcListDiscount() {
        var rawVal = parseFloat($('#ld_discount_amount').val()) || 0;
        var dtype = $('#ld_discount_type').val();
        if (rawVal < 0) {
            rawVal = 0;
            $('#ld_discount_amount').val(0);
        }

        var calcDiscount = 0;
        if (dtype === 'percentage') {
            if (rawVal > 100) {
                rawVal = 100;
                $('#ld_discount_amount').val(100);
            }
            calcDiscount = (currentSubtotal * rawVal) / 100;
        } else {
            calcDiscount = rawVal;
        }

        calcDiscount = Math.min(calcDiscount, currentSubtotal);
        calcDiscount = Math.max(0, calcDiscount);

        var newTotal = Math.max(0, currentSubtotal - calcDiscount);
        var newDue = Math.max(0, newTotal - currentPaid);

        $('#ld_preview_discount').text('- ₹' + calcDiscount.toFixed(2));
        $('#ld_preview_total').text('₹' + newTotal.toFixed(2));
        $('#ld_preview_balance').text('₹' + newDue.toFixed(2));

        if (currentPaid > newTotal) {
            var excess = currentPaid - newTotal;
            $('#ld_excess_text').text('₹' + excess.toFixed(2));
            $('#ld_refund_val_text').text('₹' + excess.toFixed(2));
            $('#ld_overpayment_box').removeClass('d-none');
        } else {
            $('#ld_overpayment_box').addClass('d-none');
            $('#ld_issue_refund_chk').prop('checked', false);
            $('#ld_refund_fields').addClass('d-none');
        }
    }

    $(document).on('click', '.list-discount-btn', function() {
        var id = $(this).data('id');
        var invnum = $(this).data('invnum');
        currentSubtotal = parseFloat($(this).data('subtotal')) || 0;
        var currDiscount = parseFloat($(this).data('discount')) || 0;
        var dtype = $(this).data('type') || 'percentage';
        currentPaid = parseFloat($(this).data('paid')) || 0;
        var currDue = parseFloat($(this).data('due')) || 0;

        $('#listDiscountForm').attr('action', "{{ url('invoices') }}/" + id + "/discount");
        $('#ld_inv_text').text(invnum);
        $('#ld_subtotal_text').text('₹' + currentSubtotal.toFixed(2));
        $('#ld_paid_text').text('₹' + currentPaid.toFixed(2));
        $('#ld_due_text').text('₹' + currDue.toFixed(2));

        var initialInput = dtype === 'percentage'
            ? (currentSubtotal > 0 ? ((currDiscount / currentSubtotal) * 100).toFixed(2) : 0)
            : currDiscount.toFixed(2);

        $('#ld_discount_type').val(dtype);
        $('#ld_discount_amount').val(parseFloat(initialInput));
        $('#ld_reason').val('');

        recalcListDiscount();
    });

    $('#ld_discount_amount, #ld_discount_type').on('input keyup change', recalcListDiscount);

    $('#ld_issue_refund_chk').on('change', function() {
        $('#ld_refund_fields').toggleClass('d-none', !$(this).is(':checked'));
    });
});
</script>
@endpush
