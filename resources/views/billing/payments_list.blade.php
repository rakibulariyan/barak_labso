@extends('layouts.app')

@section('title', 'Collections')
@section('page-title', 'Collections')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
    <li class="breadcrumb-item active">Collections</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Monitor gross cash and online collections, processed refunds, net receipts, and transaction logs.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button"
                    class="btn btn-outline-secondary btn-sm font-weight-semibold"
                    data-toggle="collapse"
                    data-target="#collectionAnalyticsCollapse"
                    aria-expanded="true"
                    aria-controls="collectionAnalyticsCollapse"
                    id="toggleAnalyticsBtn">
                <i class="fas fa-chart-area mr-1" aria-hidden="true"></i> Analytics
            </button>

            @can('billing.view')
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-primary btn-sm dropdown-toggle font-weight-semibold"
                            id="collectionsExportDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="collectionsExportDropdown">
                        @php
                            $initialExportQuery = array_merge(['date_range' => $dateRange], request()->query());
                        @endphp
                        <a class="dropdown-item js-collection-export-link"
                           data-base-href="{{ route('payments.export.pdf') }}"
                           href="{{ route('payments.export.pdf', $initialExportQuery) }}">
                            <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                        </a>
                        <a class="dropdown-item js-collection-export-link"
                           data-base-href="{{ route('payments.export.excel') }}"
                           href="{{ route('payments.export.excel', $initialExportQuery) }}">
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
                    <div class="lis-kpi-label">Net Collection</div>
                    <div class="lis-kpi-value text-success" id="kpiNetCollection">₹{{ number_format($netCollection, 2) }}</div>
                    <div class="lis-subtext text-muted">Gross minus refunds</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-wallet"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Cash Collection</div>
                    <div class="lis-kpi-value" id="kpiCashCollection">₹{{ number_format($cashCollection, 2) }}</div>
                    <div class="lis-subtext text-muted">Gross cash receipts</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-money-bill-wave"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Online Collection</div>
                    <div class="lis-kpi-value text-primary" id="kpiOnlineCollection">₹{{ number_format($onlineCollection, 2) }}</div>
                    <div class="lis-subtext text-muted">Gross digital receipts</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-globe"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Total Refunds</div>
                    <div class="lis-kpi-value text-danger" id="kpiTotalRefunds">₹{{ number_format($totalRefunds, 2) }}</div>
                    <div class="lis-subtext text-muted">Processed in period</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-undo"></i></div>
            </div>
        </div>
    </div>

    <!-- Collapsible Analytics Charts (Balanced Two-Column Layout) -->
    <div class="collapse show mb-3" id="collectionAnalyticsCollapse">
        <div class="row">
            <div class="col-12 col-lg-8 mb-2 mb-lg-0">
                <div class="card lis-filter-card shadow-none h-100">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small font-weight-bold text-dark text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="fas fa-chart-line text-primary mr-1" aria-hidden="true"></i> Collection Trend
                            </span>
                            <span class="small text-muted">Gross vs Refunds vs Net</span>
                        </div>
                        <div style="height: 175px; position: relative;">
                            <canvas id="collectionTrendChart" aria-label="Collection Trend Chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card lis-filter-card shadow-none h-100">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small font-weight-bold text-dark text-uppercase" style="letter-spacing: 0.03em;">
                                <i class="fas fa-chart-pie text-info mr-1" aria-hidden="true"></i> Payment Breakdown
                            </span>
                            <span class="small text-muted">Cash vs Online (Gross)</span>
                        </div>
                        <div style="height: 175px; position: relative;">
                            <canvas id="paymentBreakdownChart" aria-label="Cash vs Online Breakdown Chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Automatic AJAX Filter Toolbar -->
    <div class="card lis-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="collectionsFilterForm" action="{{ route('payments.index') }}" method="GET" role="search" aria-label="Filter collection transactions">
                <div class="form-row align-items-end">
                    <!-- Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2">
                        <label for="collectionSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="lis-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="collectionSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $search }}"
                                   placeholder="Name, PID, Invoice, Req ID or Ref..."
                                   autocomplete="off"
                                   aria-label="Search by patient name, patient ID, invoice number, test request ID, or payment reference">
                            <button type="button"
                                    id="collectionSearchClearBtn"
                                    class="lis-search-clear {{ $search === '' ? 'd-none' : '' }}"
                                    title="Clear search"
                                    aria-label="Clear search">
                                <i class="fas fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Unified Date Range Filter -->
                    <x-date_range_filter
                        :date-range="$dateRange"
                        :date-from="$dateFromStr"
                        :date-to="$dateToStr"
                        select-id="collectionDateRange"
                        from-id="collectionDateFrom"
                        to-id="collectionDateTo"
                        custom-wrap-id="collectionCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2"
                    />

                    <!-- Payment Method -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="collectionMethodFilter" class="small text-muted font-weight-semibold mb-1 d-block">Payment Method</label>
                        <select name="payment_method" id="collectionMethodFilter" class="custom-select" aria-label="Filter by payment method">
                            <option value="all" {{ $method === 'all' ? 'selected' : '' }}>All Methods</option>
                            <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="online" {{ $method === 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>

                    <!-- Transaction Status -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="collectionTxStatusFilter" class="small text-muted font-weight-semibold mb-1 d-block">Tx Status</label>
                        <select name="transaction_status" id="collectionTxStatusFilter" class="custom-select" aria-label="Filter by transaction status">
                            <option value="all" {{ $transactionStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="completed" {{ $transactionStatus === 'completed' ? 'selected' : '' }}>Completed</option>
                            <option value="pending" {{ $transactionStatus === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="failed" {{ $transactionStatus === 'failed' ? 'selected' : '' }}>Failed</option>
                            <option value="cancelled" {{ $transactionStatus === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            <option value="refunded" {{ $transactionStatus === 'refunded' ? 'selected' : '' }}>Refunded</option>
                        </select>
                    </div>

                    <!-- Collected By Staff -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="collectionStaffFilter" class="small text-muted font-weight-semibold mb-1 d-block">Collected By</label>
                        <select name="collected_by" id="collectionStaffFilter" class="custom-select" aria-label="Filter by collected by staff">
                            <option value="all" {{ $collectedBy === 'all' ? 'selected' : '' }}>All Staff</option>
                            @foreach($staffUsers as $staff)
                                <option value="{{ $staff->id }}" {{ (string) $collectedBy === (string) $staff->id ? 'selected' : '' }}>
                                    {{ $staff->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Reset -->
                    <div class="col-12 col-md-4 col-lg-auto ml-lg-auto mb-2 d-flex justify-content-end">
                        <button type="button" id="resetCollectionsBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table Card -->
    <div class="card lis-table-card shadow-none">
        <div class="lis-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-list-alt text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">Collection Transactions</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="collectionsTotalBadge">{{ number_format($payments->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="collectionsAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="collections-table-wrapper" class="ajax-table-wrapper">
            @include('billing.partials.payments_table', ['payments' => $payments, 'sortBy' => $sortBy, 'sortDir' => $sortDir])
        </div>
    </div>
</div>

<!-- Modal: Collection Details -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title font-weight-bold" id="detailsModalLabel">
                    <i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Collection Transaction Details
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row">
                    <div class="col-md-6 border-right">
                        <h6 class="font-weight-bold text-uppercase text-primary small mb-3">Transaction Details</h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr><td class="text-muted font-weight-semibold w-50">Test Request ID:</td><td class="font-weight-bold text-dark" id="modal-order-number"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Patient ID:</td><td class="font-weight-bold text-dark lis-mono" id="modal-patient-id"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Patient Name:</td><td class="font-weight-bold text-dark" id="modal-patient-name"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Invoice No:</td><td class="font-weight-bold text-dark lis-mono" id="modal-invoice-number"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Collected By:</td><td class="font-weight-bold text-dark" id="modal-received-by"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Date &amp; Time:</td><td class="font-weight-bold text-dark" id="modal-created-at"></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6 pl-md-4 mt-3 mt-md-0">
                        <h6 class="font-weight-bold text-uppercase text-primary small mb-3">Financial Summary</h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr><td class="text-muted font-weight-semibold w-50">Invoice Total:</td><td class="font-weight-bold text-dark lis-mono" id="modal-invoice-total"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Total Paid:</td><td class="font-weight-bold text-success lis-mono" id="modal-amount-paid"></td></tr>
                            <tr><td class="text-muted font-weight-semibold text-danger">Remaining Balance:</td><td class="font-weight-bold text-danger lis-mono" id="modal-amount-due"></td></tr>
                            <tr class="border-top"><td class="text-muted font-weight-semibold pt-2">This Transaction:</td><td class="font-weight-bold text-primary pt-2 lis-mono" id="modal-current-collection"></td></tr>
                            <tr><td class="text-muted font-weight-semibold">Method:</td><td><span class="lis-badge lis-badge-primary" id="modal-payment-method"></span></td></tr>
                            <tr id="modal-reference-row"><td class="text-muted font-weight-semibold">Reference ID:</td><td class="font-weight-bold text-dark lis-mono" id="modal-reference"></td></tr>
                        </table>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <h6 class="font-weight-bold text-uppercase text-muted small mb-2">
                        <i class="fas fa-history mr-1" aria-hidden="true"></i> Invoice Payment History
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0 small">
                            <thead class="bg-light text-muted">
                                <tr>
                                    <th>Date &amp; Time</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Received By</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody id="modal-history-body"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-secondary font-weight-semibold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(document).ready(function() {
    var currentPerPage = {{ (int) $perPage }};
    var currentPage = {{ (int) $payments->currentPage() }};
    var currentSortBy = @json($sortBy);
    var currentSortDir = @json($sortDir);
    var searchDebounceTimer = null;
    var activeXhr = null;

    var initialCharts = @json($charts);
    var trendChart = null;
    var breakdownChart = null;

    function initTooltips() {
        $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({ trigger: 'hover focus', container: 'body' });
    }
    initTooltips();

    function renderCharts(chartsData) {
        if (typeof Chart === 'undefined' || !chartsData) return;

        var trendCtx = document.getElementById('collectionTrendChart');
        if (trendCtx) {
            var labels = (chartsData.trend && chartsData.trend.labels) ? chartsData.trend.labels : [];
            var gross = (chartsData.trend && chartsData.trend.gross) ? chartsData.trend.gross : [];
            var refunds = (chartsData.trend && chartsData.trend.refunds) ? chartsData.trend.refunds : [];
            var net = (chartsData.trend && chartsData.trend.net) ? chartsData.trend.net : [];

            if (trendChart) trendChart.destroy();
            trendChart = new Chart(trendCtx, {
                type: 'bar',
                data: {
                    labels: labels.length ? labels : ['No Data'],
                    datasets: [
                        { label: 'Gross', data: labels.length ? gross : [0], backgroundColor: 'rgba(0, 102, 204, 0.25)', borderColor: '#0066cc', borderWidth: 1, borderRadius: 3 },
                        { label: 'Refunds', data: labels.length ? refunds : [0], backgroundColor: 'rgba(220, 53, 69, 0.28)', borderColor: '#dc3545', borderWidth: 1, borderRadius: 3 },
                        { label: 'Net', data: labels.length ? net : [0], type: 'line', borderColor: '#16a34a', backgroundColor: '#16a34a', tension: 0.25, pointRadius: 3 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                    scales: { y: { beginAtZero: true, ticks: { font: { size: 10 } } }, x: { ticks: { font: { size: 10 } } } }
                }
            });
        }

        var brkCtx = document.getElementById('paymentBreakdownChart');
        if (brkCtx) {
            var cashVal = (chartsData.breakdown && chartsData.breakdown.cash) ? chartsData.breakdown.cash : 0;
            var onlineVal = (chartsData.breakdown && chartsData.breakdown.online) ? chartsData.breakdown.online : 0;

            if (breakdownChart) breakdownChart.destroy();
            breakdownChart = new Chart(brkCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Cash', 'Online'],
                    datasets: [{
                        data: [cashVal, onlineVal],
                        backgroundColor: ['#0284c7', '#2563eb'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } }
                }
            });
        }
    }
    renderCharts(initialCharts);

    function buildFilterParams(page, perPage) {
        var params = {
            search: $('#collectionSearchInput').val().trim(),
            date_range: $('#collectionDateRange').val(),
            payment_method: $('#collectionMethodFilter').val(),
            transaction_status: $('#collectionTxStatusFilter').val(),
            collected_by: $('#collectionStaffFilter').val(),
            sort_by: currentSortBy,
            sort_dir: currentSortDir,
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#collectionDateFrom').val();
            params.date_to = $('#collectionDateTo').val();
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
        if (params.payment_method && params.payment_method !== 'all') exportParams.set('payment_method', params.payment_method);
        if (params.transaction_status && params.transaction_status !== 'all') exportParams.set('transaction_status', params.transaction_status);
        if (params.collected_by && params.collected_by !== 'all') exportParams.set('collected_by', params.collected_by);
        if (params.sort_by && params.sort_by !== 'created_at') exportParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') exportParams.set('sort_dir', params.sort_dir);

        var qs = exportParams.toString();
        $('.js-collection-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'payment_method', 'transaction_status', 'collected_by', 'sort_by', 'sort_dir', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.payment_method && params.payment_method !== 'all') url.searchParams.set('payment_method', params.payment_method);
        if (params.transaction_status && params.transaction_status !== 'all') url.searchParams.set('transaction_status', params.transaction_status);
        if (params.collected_by && params.collected_by !== 'all') url.searchParams.set('collected_by', params.collected_by);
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
        $('#collections-table-wrapper').addClass('is-loading');
        $('#collectionsAjaxSpinner').removeClass('d-none');

        activeXhr = $.ajax({
            url: "{{ route('payments.index') }}",
            method: 'GET',
            data: $.extend({}, params, { ajax: 1 }),
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"]').tooltip('dispose');
                    $('#collections-table-wrapper').html(res.html);
                    initTooltips();
                }
                if (res && res.kpis) {
                    $('#kpiNetCollection').text('₹' + res.kpis.netCollectionFormatted);
                    $('#kpiCashCollection').text('₹' + res.kpis.cashCollectionFormatted);
                    $('#kpiOnlineCollection').text('₹' + res.kpis.onlineCollectionFormatted);
                    $('#kpiTotalRefunds').text('₹' + res.kpis.totalRefundsFormatted);
                }
                if (res && res.charts) {
                    renderCharts(res.charts);
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#collectionsTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#collections-table-wrapper').removeClass('is-loading');
                $('#collectionsAjaxSpinner').addClass('d-none');
            }
        });
    };

    $('#collectionSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#collectionSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() { window.performSearch(1, currentPerPage); }, 300);
    });
    $('#collectionSearchClearBtn').on('click', function() {
        $('#collectionSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });
    $('#collectionsFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });
    $('#collectionDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#collectionCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) window.performSearch(1, currentPerPage);
    });
    $('#collectionDateFrom, #collectionDateTo, #collectionMethodFilter, #collectionTxStatusFilter, #collectionStaffFilter').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    $('#resetCollectionsBtn').on('click', function() {
        $('#collectionSearchInput').val('');
        $('#collectionSearchClearBtn').addClass('d-none');
        $('#collectionDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#collectionDateFrom').val('');
        $('#collectionDateTo').val('');
        $('#collectionCustomDatesWrap').addClass('d-none');
        $('#collectionMethodFilter').val('all');
        $('#collectionTxStatusFilter').val('all');
        $('#collectionStaffFilter').val('all');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    $(document).on('click', '.js-collection-sort', function(e) {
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

    $(document).on('click', '#collections-table-wrapper .custom-pagination-container a[href]', function(e) {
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

    // Delegated Details Modal Handler
    $(document).on('click', '.btn-view-details', function() {
        var btn = $(this);
        $('#modal-order-number').text(btn.data('order-number') || '—');
        $('#modal-patient-id').text(btn.data('patient-id') || '—');
        $('#modal-patient-name').text(btn.data('patient-name') || '—');
        $('#modal-invoice-number').text(btn.data('invoice-number') || '—');
        $('#modal-invoice-total').text('₹' + btn.data('invoice-total'));
        $('#modal-amount-paid').text('₹' + btn.data('amount-paid'));
        $('#modal-amount-due').text('₹' + btn.data('amount-due'));
        $('#modal-current-collection').text('₹' + btn.data('current-collection'));

        var method = btn.data('payment-method');
        $('#modal-payment-method').text(method);
        var ref = btn.data('reference');
        if (!ref || ref === '—') {
            $('#modal-reference-row').hide();
        } else {
            $('#modal-reference-row').show();
            $('#modal-reference').text(ref);
        }
        $('#modal-received-by').text(btn.data('received-by'));
        $('#modal-created-at').text(btn.data('created-at'));

        var history = btn.data('history') || [];
        var tbody = $('#modal-history-body').empty();
        if (history.length > 0) {
            history.forEach(function(h) {
                tbody.append(
                    '<tr>' +
                    '<td>' + $('<div>').text(h.date).html() + '</td>' +
                    '<td>' + $('<div>').text(h.method).html() + '</td>' +
                    '<td class="lis-mono">' + $('<div>').text(h.reference).html() + '</td>' +
                    '<td>' + $('<div>').text(h.by).html() + '</td>' +
                    '<td class="text-right font-weight-bold text-success lis-mono">₹' + $('<div>').text(h.amount).html() + '</td>' +
                    '</tr>'
                );
            });
        } else {
            tbody.append('<tr><td colspan="5" class="text-center text-muted py-2">No transaction history available.</td></tr>');
        }
        $('#detailsModal').modal('show');
    });
});
</script>
@endpush
