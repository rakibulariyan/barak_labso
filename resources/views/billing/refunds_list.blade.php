@extends('layouts.app')

@section('title', 'Refunds')
@section('page-title', 'Refunds')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
    <li class="breadcrumb-item active">Refunds</li>
@endsection

@push('styles')
<style>
    .lis-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.35);
        z-index: 1045;
        display: none;
    }
    .lis-drawer-backdrop.is-open {
        display: block;
    }
    .lis-drawer {
        position: fixed;
        top: 0;
        right: -460px;
        width: 440px;
        max-width: 100vw;
        height: 100vh;
        background: #ffffff;
        z-index: 1050;
        box-shadow: -6px 0 24px rgba(15, 23, 42, 0.16);
        display: flex;
        flex-direction: column;
        transition: right 0.22s ease;
    }
    .lis-drawer.is-open {
        right: 0;
    }
    .lis-drawer-header {
        padding: 0.9rem 1.15rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .lis-drawer-body {
        padding: 1rem 1.15rem;
        overflow-y: auto;
        flex: 1 1 auto;
    }
    .lis-drawer-footer {
        padding: 0.75rem 1.15rem;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
    }
</style>
@endpush

@section('content')
<div class="lis-directory">
    <!-- Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Audit issued refunds, track cash and digital reversals, and generate official refund receipts.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @can('billing.refund')
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-primary btn-sm dropdown-toggle font-weight-semibold"
                            id="refundsExportDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="refundsExportDropdown">
                        @php
                            $initialExportQuery = array_merge(['date_range' => $filters['date_range']], request()->query());
                        @endphp
                        <a class="dropdown-item js-refund-export-link"
                           data-base-href="{{ route('refunds.export.pdf') }}"
                           href="{{ route('refunds.export.pdf', $initialExportQuery) }}">
                            <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                        </a>
                        <a class="dropdown-item js-refund-export-link"
                           data-base-href="{{ route('refunds.export.excel') }}"
                           href="{{ route('refunds.export.excel', $initialExportQuery) }}">
                            <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                        </a>
                    </div>
                </div>
            @endcan
        </div>
    </div>

    <!-- Compact KPI Cards (Single Row on Desktop) -->
    <div class="row mb-3">
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Total Refunded</div>
                    <div class="lis-kpi-value text-dark" id="kpiTotalRefunded">₹{{ number_format($kpis['totalRefunded'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-undo"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Refund Transactions</div>
                    <div class="lis-kpi-value" id="kpiRefundTransactions">{{ number_format($kpis['refundTransactions']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Cash Refunds</div>
                    <div class="lis-kpi-value" id="kpiCashRefunds">₹{{ number_format($kpis['cashRefunds'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-money-bill-wave"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Online Refunds</div>
                    <div class="lis-kpi-value" id="kpiOnlineRefunds">₹{{ number_format($kpis['onlineRefunds'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-secondary" aria-hidden="true"><i class="fas fa-globe"></i></div>
            </div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="card lis-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="refundsFilterForm" action="{{ route('refunds.index') }}" method="GET" role="search" aria-label="Filter refunds">
                <div class="form-row align-items-end">
                    <!-- Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2">
                        <label for="refundSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="lis-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="refundSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Name, PID, Invoice or Refund Ref..."
                                   autocomplete="off"
                                   aria-label="Search by patient name, patient ID, invoice number, or refund reference">
                            <button type="button"
                                    id="refundSearchClearBtn"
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
                        select-id="refundDateRange"
                        from-id="refundDateFrom"
                        to-id="refundDateTo"
                        custom-wrap-id="refundCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2"
                    />

                    <!-- Refund Mode -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="refundModeFilter" class="small text-muted font-weight-semibold mb-1 d-block">Refund Mode</label>
                        <select name="refund_mode" id="refundModeFilter" class="custom-select" aria-label="Filter by refund mode">
                            <option value="all" {{ $filters['refund_mode'] === 'all' ? 'selected' : '' }}>All Modes</option>
                            <option value="cash" {{ $filters['refund_mode'] === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="online" {{ $filters['refund_mode'] === 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>

                    <!-- Refund Type -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="refundTypeFilter" class="small text-muted font-weight-semibold mb-1 d-block">Refund Type</label>
                        <select name="refund_type" id="refundTypeFilter" class="custom-select" aria-label="Filter by refund type">
                            <option value="all" {{ $filters['refund_type'] === 'all' ? 'selected' : '' }}>All Types</option>
                            <option value="full" {{ $filters['refund_type'] === 'full' ? 'selected' : '' }}>Full Refund</option>
                            <option value="partial" {{ $filters['refund_type'] === 'partial' ? 'selected' : '' }}>Partial Refund</option>
                        </select>
                    </div>

                    <!-- Processed By -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="refundProcessorFilter" class="small text-muted font-weight-semibold mb-1 d-block">Processed By</label>
                        <select name="processed_by" id="refundProcessorFilter" class="custom-select" aria-label="Filter by processed by staff">
                            <option value="all" {{ $filters['processed_by'] === 'all' ? 'selected' : '' }}>All Staff</option>
                            @foreach($staffUsers as $staff)
                                <option value="{{ $staff->id }}" {{ (string) $filters['processed_by'] === (string) $staff->id ? 'selected' : '' }}>
                                    {{ $staff->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Reset -->
                    <div class="col-12 col-md-4 col-lg-auto ml-lg-auto mb-2 d-flex justify-content-end">
                        <button type="button" id="resetRefundsBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Refunds Table Card -->
    <div class="card lis-table-card shadow-none">
        <div class="lis-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-undo text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">Refund Transactions</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="refundsTotalBadge">{{ number_format($refunds->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="refundsAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="refunds-table-wrapper" class="ajax-table-wrapper">
            @include('billing.partials.refunds_table', ['refunds' => $refunds, 'sortBy' => $sortBy, 'sortDir' => $sortDir])
        </div>
    </div>
</div>

<!-- Right-Side Refund Details Drawer -->
<div class="lis-drawer-backdrop" id="refundDrawerBackdrop"></div>
<aside class="lis-drawer" id="refundDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerRefundTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <div class="small text-muted text-uppercase font-weight-bold" style="font-size: 0.68rem;">Refund Transaction</div>
            <h5 class="m-0 font-weight-bold text-dark lis-mono" id="drawerRefundTitle">—</h5>
        </div>
        <button type="button" class="close" id="closeRefundDrawerBtn" aria-label="Close refund details">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>

    <div class="lis-drawer-body small">
        <div class="p-3 rounded border bg-light mb-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.68rem;">Amount Refunded</div>
                <div class="h4 m-0 font-weight-bold text-dark lis-mono" id="drawerAmount">₹0.00</div>
            </div>
            <div class="text-right">
                <span class="lis-badge lis-badge-success d-inline-flex mb-1" id="drawerStatus">Completed</span>
                <div class="text-muted font-weight-semibold" id="drawerType">—</div>
            </div>
        </div>

        <table class="table table-sm table-borderless mb-3">
            <tr><td class="text-muted w-40">Refund Date:</td><td class="font-weight-semibold text-dark" id="drawerDate"></td></tr>
            <tr><td class="text-muted">Refund Mode:</td><td class="font-weight-semibold text-dark" id="drawerMode"></td></tr>
            <tr><td class="text-muted">External Ref:</td><td class="font-weight-semibold text-dark lis-mono" id="drawerExtRef"></td></tr>
            <tr><td class="text-muted">Processed By:</td><td class="font-weight-semibold text-dark" id="drawerProcessor"></td></tr>
            <tr><td class="text-muted">Reason:</td><td class="text-dark" id="drawerReason"></td></tr>
        </table>

        <h6 class="font-weight-bold text-uppercase text-muted border-top pt-3 mb-2" style="font-size: 0.72rem;">Patient &amp; Invoice</h6>
        <table class="table table-sm table-borderless mb-3">
            <tr><td class="text-muted w-40">Patient:</td><td class="font-weight-semibold text-dark" id="drawerPatient"></td></tr>
            <tr><td class="text-muted">Patient ID:</td><td class="lis-mono text-dark" id="drawerPatientId"></td></tr>
            <tr><td class="text-muted">Invoice No.:</td><td class="font-weight-semibold text-dark lis-mono" id="drawerInvoiceNo"></td></tr>
            <tr><td class="text-muted">Test Request:</td><td class="font-weight-semibold text-dark lis-mono" id="drawerOrderNo"></td></tr>
            <tr><td class="text-muted">Invoice Total:</td><td class="lis-mono text-dark" id="drawerInvTotal"></td></tr>
            <tr><td class="text-muted">Net Paid / Due:</td><td class="lis-mono text-dark" id="drawerInvBalance"></td></tr>
        </table>

        <h6 class="font-weight-bold text-uppercase text-muted border-top pt-3 mb-2" style="font-size: 0.72rem;">Original Payment(s)</h6>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
                <thead class="bg-light text-muted">
                    <tr>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Ref</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody id="drawerPaymentsBody"></tbody>
            </table>
        </div>
    </div>

    <div class="lis-drawer-footer">
        <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary font-weight-semibold" id="drawerViewReceiptBtn">
            <i class="fas fa-receipt mr-1" aria-hidden="true"></i> View Receipt
        </a>
        <a href="#" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary font-weight-semibold" id="drawerPrintReceiptBtn">
            <i class="fas fa-print mr-1" aria-hidden="true"></i> Print
        </a>
        <a href="#" class="btn btn-sm btn-primary font-weight-semibold" id="drawerDownloadReceiptBtn">
            <i class="fas fa-download mr-1" aria-hidden="true"></i> Download PDF
        </a>
    </div>
</aside>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var currentPerPage = {{ (int) $perPage }};
    var currentPage = {{ (int) $refunds->currentPage() }};
    var currentSortBy = @json($sortBy);
    var currentSortDir = @json($sortDir);
    var searchDebounceTimer = null;
    var activeXhr = null;

    function initTooltips() {
        $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({ trigger: 'hover focus', container: 'body' });
    }
    initTooltips();

    function buildFilterParams(page, perPage) {
        var params = {
            search: $('#refundSearchInput').val().trim(),
            date_range: $('#refundDateRange').val(),
            refund_mode: $('#refundModeFilter').val(),
            refund_type: $('#refundTypeFilter').val(),
            processed_by: $('#refundProcessorFilter').val(),
            sort_by: currentSortBy,
            sort_dir: currentSortDir,
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#refundDateFrom').val();
            params.date_to = $('#refundDateTo').val();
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
        if (params.refund_mode && params.refund_mode !== 'all') exportParams.set('refund_mode', params.refund_mode);
        if (params.refund_type && params.refund_type !== 'all') exportParams.set('refund_type', params.refund_type);
        if (params.processed_by && params.processed_by !== 'all') exportParams.set('processed_by', params.processed_by);
        if (params.sort_by && params.sort_by !== 'created_at') exportParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') exportParams.set('sort_dir', params.sort_dir);

        var qs = exportParams.toString();
        $('.js-refund-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'refund_mode', 'refund_type', 'processed_by', 'sort_by', 'sort_dir', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.refund_mode && params.refund_mode !== 'all') url.searchParams.set('refund_mode', params.refund_mode);
        if (params.refund_type && params.refund_type !== 'all') url.searchParams.set('refund_type', params.refund_type);
        if (params.processed_by && params.processed_by !== 'all') url.searchParams.set('processed_by', params.processed_by);
        if (params.sort_by && params.sort_by !== 'created_at') url.searchParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') url.searchParams.set('sort_dir', params.sort_dir);
        if (params.per_page && parseInt(params.per_page, 10) !== 15) url.searchParams.set('per_page', params.per_page);
        if (params.page && parseInt(params.page, 10) > 1) url.searchParams.set('page', params.page);

        window.history.replaceState({}, '', url.toString());
    }

    window.performSearch = function(page, perPage) {
        currentPage = page || 1;
        if (perPage) currentPerPage = parseInt(perPage, 10) || 15;
        var params = buildFilterParams(currentPage, currentPerPage);
        syncExportLinks(params);
        syncBrowserUrl(params);

        if (activeXhr && activeXhr.readyState !== 4) activeXhr.abort();
        $('#refunds-table-wrapper').addClass('is-loading');
        $('#refundsAjaxSpinner').removeClass('d-none');

        activeXhr = $.ajax({
            url: "{{ route('refunds.index') }}",
            method: 'GET',
            data: $.extend({}, params, { ajax: 1 }),
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"]').tooltip('dispose');
                    $('#refunds-table-wrapper').html(res.html);
                    initTooltips();
                }
                if (res && res.kpis) {
                    $('#kpiTotalRefunded').text('₹' + res.kpis.totalRefundedFormatted);
                    $('#kpiRefundTransactions').text(res.kpis.refundTransactionsFormatted);
                    $('#kpiCashRefunds').text('₹' + res.kpis.cashRefundsFormatted);
                    $('#kpiOnlineRefunds').text('₹' + res.kpis.onlineRefundsFormatted);
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#refundsTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#refunds-table-wrapper').removeClass('is-loading');
                $('#refundsAjaxSpinner').addClass('d-none');
            }
        });
    };

    $('#refundSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#refundSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() { window.performSearch(1, currentPerPage); }, 300);
    });
    $('#refundSearchClearBtn').on('click', function() {
        $('#refundSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });
    $('#refundsFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });
    $('#refundDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#refundCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) window.performSearch(1, currentPerPage);
    });
    $('#refundDateFrom, #refundDateTo, #refundModeFilter, #refundTypeFilter, #refundProcessorFilter').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    $('#resetRefundsBtn').on('click', function() {
        $('#refundSearchInput').val('');
        $('#refundSearchClearBtn').addClass('d-none');
        $('#refundDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#refundDateFrom').val('');
        $('#refundDateTo').val('');
        $('#refundCustomDatesWrap').addClass('d-none');
        $('#refundModeFilter').val('all');
        $('#refundTypeFilter').val('all');
        $('#refundProcessorFilter').val('all');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    $(document).on('click', '.js-refund-sort', function(e) {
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

    $(document).on('click', '#refunds-table-wrapper .custom-pagination-container a[href]', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');
        if (!href) return;
        try {
            var targetUrl = new URL(href, window.location.origin);
            window.performSearch(parseInt(targetUrl.searchParams.get('page') || '1', 10), currentPerPage);
        } catch (err) {
            window.location.href = href;
        }
    });

    // Right-Side Refund Details Drawer
    function openRefundDrawer(data) {
        $('#drawerRefundTitle').text(data.refund_code || '—');
        $('#drawerAmount').text('₹' + (data.amount || '0.00'));
        $('#drawerType').text(data.refund_type || '—');
        $('#drawerDate').text(data.refund_date || '—');
        $('#drawerMode').text(data.payment_method || '—');
        $('#drawerExtRef').text(data.reference_number || '—');
        $('#drawerProcessor').text(data.processed_by || 'System');
        $('#drawerReason').text(data.reason || '—');
        $('#drawerPatient').text(data.patient_name || '—');
        $('#drawerPatientId').text(data.patient_id || '—');
        $('#drawerInvoiceNo').text(data.invoice_number || '—');
        $('#drawerOrderNo').text(data.order_number || '—');
        $('#drawerInvTotal').text('₹' + (data.invoice_total || '0.00'));
        $('#drawerInvBalance').text('Paid: ₹' + (data.invoice_paid || '0.00') + ' / Due: ₹' + (data.invoice_due || '0.00'));

        $('#drawerViewReceiptBtn').attr('href', data.receipt_url || '#');
        $('#drawerPrintReceiptBtn').attr('href', data.receipt_url || '#');
        $('#drawerDownloadReceiptBtn').attr('href', data.download_url || '#');

        var tbody = $('#drawerPaymentsBody').empty();
        if (data.payments && data.payments.length > 0) {
            data.payments.forEach(function(p) {
                tbody.append(
                    '<tr>' +
                    '<td>' + $('<div>').text(p.date).html() + '</td>' +
                    '<td>' + $('<div>').text(p.method).html() + '</td>' +
                    '<td class="lis-mono">' + $('<div>').text(p.reference).html() + '</td>' +
                    '<td class="text-right font-weight-semibold lis-mono">₹' + $('<div>').text(p.amount).html() + '</td>' +
                    '</tr>'
                );
            });
        } else {
            tbody.append('<tr><td colspan="4" class="text-center text-muted py-2">No payment records found.</td></tr>');
        }

        $('#refundDrawerBackdrop').addClass('is-open');
        $('#refundDetailsDrawer').addClass('is-open').focus();
    }

    function closeRefundDrawer() {
        $('#refundDrawerBackdrop').removeClass('is-open');
        $('#refundDetailsDrawer').removeClass('is-open');
    }

    $(document).on('click', '.btn-view-refund', function(e) {
        e.preventDefault();
        var payload = $(this).data('refund');
        if (typeof payload === 'string') {
            try { payload = JSON.parse(payload); } catch (err) { payload = {}; }
        }
        openRefundDrawer(payload || {});
    });

    $('#closeRefundDrawerBtn, #refundDrawerBackdrop').on('click', closeRefundDrawer);
    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('#refundDetailsDrawer').hasClass('is-open')) {
            closeRefundDrawer();
        }
    });
});
</script>
@endpush
