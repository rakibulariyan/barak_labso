@extends('layouts.app')

@section('title', 'Partner Profile - ' . $partner->name)
@section('page-title', 'Referral Partner Profile & Activity')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Referral Partners</a></li>
    <li class="breadcrumb-item active">{{ $partner->partner_id }}</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Compact Partner Profile Header -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
        <div class="card-body py-3 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 12px;">
                <div>
                    <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                        <h5 class="font-weight-bold text-dark mb-0">{{ $partner->name }}</h5>
                        <span class="lis-badge lis-badge-neutral lis-mono">{{ $partner->partner_id }}</span>
                        <span class="lis-badge lis-badge-info">{{ $partner->type?->name ?? 'Partner' }}</span>
                        @if($partner->is_active)
                            <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Active</span>
                        @else
                            <span class="lis-badge lis-badge-neutral">Inactive</span>
                        @endif
                        <span class="lis-badge {{ $partner->has_commission_configured ? 'lis-badge-primary' : 'lis-badge-warning' }}">
                            <i class="fas fa-percentage mr-1" aria-hidden="true"></i>
                            Rate: {{ ($partner->has_commission_configured && $partner->commission_rate_display) ? $partner->commission_rate_display : 'Not Configured' }}
                        </span>
                    </div>
                    <div class="text-muted small d-flex flex-wrap align-items-center" style="gap: 14px;">
                        @if($partner->contact_person)
                            <span><i class="fas fa-user mr-1 text-secondary" aria-hidden="true"></i>{{ $partner->contact_person }}</span>
                        @endif
                        @if($partner->mobile)
                            <span class="lis-mono"><i class="fas fa-phone mr-1 text-secondary" aria-hidden="true"></i>{{ $partner->mobile }}</span>
                        @endif
                        @if($partner->email)
                            <span><i class="fas fa-envelope mr-1 text-secondary" aria-hidden="true"></i>{{ $partner->email }}</span>
                        @endif
                        @if($partner->address)
                            <span><i class="fas fa-map-marker-alt mr-1 text-secondary" aria-hidden="true"></i>{{ $partner->address }}</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Directory
                    </a>

                    @can('referrals.manage')
                        <a href="{{ route('partners.edit', $partner->id) }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                            <i class="fas fa-cog mr-1" aria-hidden="true"></i> Edit Configuration
                        </a>
                    @endcan

                    @php
                        $initialQuery = array_filter([
                            'date_range' => $filters['date_range'],
                            'date_from' => $filters['date_from'],
                            'date_to' => $filters['date_to'],
                            'search' => $filters['search'],
                            'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                            'sort_by' => $sortBy !== 'created_at' ? $sortBy : null,
                            'sort_dir' => $sortDir !== 'desc' ? $sortDir : null,
                        ], fn($v) => $v !== null && $v !== '');
                    @endphp

                    <div class="dropdown">
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                                id="partnerHistoryExportDropdown"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false">
                            <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                        </button>
                        <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="partnerHistoryExportDropdown">
                            <a class="dropdown-item js-history-export-link"
                               data-base-href="{{ route('partners.history.export.pdf', $partner->id) }}"
                               href="{{ route('partners.history.export.pdf', array_merge(['id' => $partner->id], $initialQuery)) }}">
                                <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                            </a>
                            <a class="dropdown-item js-history-export-link"
                               data-base-href="{{ route('partners.history.export.excel', $partner->id) }}"
                               href="{{ route('partners.history.export.excel', array_merge(['id' => $partner->id], $initialQuery)) }}">
                                <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                            </a>
                        </div>
                    </div>

                    <a href="{{ route('partners.statement', array_merge(['id' => $partner->id, 'date_range' => $filters['date_range'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']])) }}"
                       target="_blank"
                       id="partnerStatementBtn"
                       data-base-href="{{ route('partners.statement', $partner->id) }}"
                       class="btn btn-primary btn-sm font-weight-semibold shadow-sm">
                        <i class="fas fa-print mr-1" aria-hidden="true"></i> Print Statement
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- 5 Dynamic KPI Cards (Single Row on Wide Desktop) -->
    @php $showFin = $kpis['showFinancial']; @endphp
    <div class="row mb-3">
        <div class="col-6 col-md-4 col-xl mb-2 mb-xl-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Patients Referred</div>
                    <div class="lis-kpi-value" id="kpiPatientsReferred">{{ number_format($kpis['patientsReferred']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-users"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl mb-2 mb-xl-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Test Amount</div>
                    <div class="lis-kpi-value" id="kpiTotalTestAmount">₹{{ number_format($kpis['totalTestAmount'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-vials"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl mb-2 mb-xl-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Commission Accrued</div>
                    <div class="lis-kpi-value {{ $showFin ? 'text-primary' : 'text-muted' }}" id="kpiCommissionAccrued">
                        {{ $showFin ? '₹' . number_format($kpis['commissionAccrued'], 2) : '—' }}
                    </div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-coins"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Settled Payouts</div>
                    <div class="lis-kpi-value {{ $showFin ? 'text-success' : 'text-muted' }}" id="kpiSettledPayouts">
                        {{ $showFin ? '₹' . number_format($kpis['settledPayouts'], 2) : '—' }}
                    </div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Outstanding Due</div>
                    <div class="lis-kpi-value {{ $showFin ? ($kpis['outstandingDue'] > 0 ? 'text-danger' : 'text-success') : 'text-muted' }}" id="kpiOutstandingDue">
                        {{ $showFin ? '₹' . number_format($kpis['outstandingDue'], 2) : '—' }}
                    </div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-balance-scale"></i></div>
            </div>
        </div>
    </div>

    <!-- Tab-Based Navigation -->
    <div class="card lis-table-card">
        <div class="card-header bg-white px-3 pt-2 pb-0 border-bottom">
            <ul class="nav nav-tabs card-header-tabs" id="partnerWorkspaceTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-semibold"
                       id="tab-link-history"
                       data-toggle="tab"
                       href="#tab-referral-history"
                       role="tab"
                       aria-controls="tab-referral-history"
                       aria-selected="true">
                        <i class="fas fa-list-alt mr-1 text-primary" aria-hidden="true"></i>
                        Referral History
                        <span class="badge badge-light border ml-1" id="tabHistoryCount">{{ number_format($orders->total()) }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-semibold js-lazy-tab"
                       id="tab-link-settlements"
                       data-toggle="tab"
                       data-url="{{ route('partners.history.settlements', $partner->id) }}"
                       data-target-pane="#settlementsTabContent"
                       href="#tab-settlements"
                       role="tab"
                       aria-controls="tab-settlements"
                       aria-selected="false">
                        <i class="fas fa-hand-holding-usd mr-1 text-success" aria-hidden="true"></i>
                        Settlements
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-semibold js-lazy-tab"
                       id="tab-link-commissions"
                       data-toggle="tab"
                       data-url="{{ route('partners.history.commissions', $partner->id) }}"
                       data-target-pane="#commissionsTabContent"
                       href="#tab-commission-history"
                       role="tab"
                       aria-controls="tab-commission-history"
                       aria-selected="false">
                        <i class="fas fa-sliders-h mr-1 text-info" aria-hidden="true"></i>
                        Commission History
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="partnerWorkspaceTabContent">
            <!-- Tab 1: Referral History (Default Active) -->
            <div class="tab-pane fade show active" id="tab-referral-history" role="tabpanel" aria-labelledby="tab-link-history">
                <!-- Unified Filter Toolbar -->
                <div class="p-3 border-bottom bg-light">
                    <form id="partnerHistoryFilterForm" onsubmit="return false;">
                        <div class="row align-items-end">
                            <div class="col-lg-3 col-md-6 mb-2 mb-lg-0">
                                <label for="partnerHistorySearch" class="lis-filter-label">Search Referral Activity</label>
                                <div class="input-group input-group-sm">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                                    </div>
                                    <input type="text"
                                           id="partnerHistorySearch"
                                           name="search"
                                           value="{{ $filters['search'] }}"
                                           class="form-control border-left-0"
                                           placeholder="Patient, ID, mobile, request # or invoice #...">
                                </div>
                            </div>

                            <x-date_range_filter
                                :date-range="$filters['date_range']"
                                :date-from="$filters['date_from']"
                                :date-to="$filters['date_to']"
                                select-id="partnerHistoryDateRange"
                                from-id="partnerHistoryDateFrom"
                                to-id="partnerHistoryDateTo"
                                custom-wrap-id="partnerHistoryCustomDatesWrap"
                                col-class="col-6 col-md-3 col-lg-2 mb-2 mb-lg-0"
                                custom-col-class="col-12 col-md-6 col-lg-3 mb-2 mb-lg-0" />

                            <div class="col-6 col-md-3 col-lg-2 mb-2 mb-lg-0">
                                <label for="partnerHistoryStatus" class="lis-filter-label">Settlement Status</label>
                                <select id="partnerHistoryStatus" name="status" class="form-control form-control-sm">
                                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                                    <option value="pending" {{ $filters['status'] === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="partially_settled" {{ $filters['status'] === 'partially_settled' ? 'selected' : '' }}>Partially Settled</option>
                                    <option value="settled" {{ $filters['status'] === 'settled' ? 'selected' : '' }}>Settled</option>
                                    <option value="no_commission" {{ $filters['status'] === 'no_commission' ? 'selected' : '' }}>No Commission</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-3 col-lg-2 mb-2 mb-lg-0">
                                <button type="button"
                                        id="partnerHistoryResetBtn"
                                        class="btn btn-outline-secondary btn-sm w-100"
                                        title="Reset filters to Last 3 Days">
                                    <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- AJAX Table Container -->
                <div class="ajax-table-wrapper" id="partnerHistoryTableWrapper" data-base-url="{{ route('partners.history', $partner->id) }}">
                    <div class="lis-loading-overlay">
                        <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                        <span class="small font-weight-semibold text-dark">Updating referral activity...</span>
                    </div>
                    <div id="partnerHistoryTableContainer">
                        @include('referrals.partials.partner_history_table')
                    </div>
                </div>
            </div>

            <!-- Tab 2: Settlements -->
            <div class="tab-pane fade" id="tab-settlements" role="tabpanel" aria-labelledby="tab-link-settlements">
                <div id="settlementsTabContent">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                        Loading settlement payouts...
                    </div>
                </div>
            </div>

            <!-- Tab 3: Commission History -->
            <div class="tab-pane fade" id="tab-commission-history" role="tabpanel" aria-labelledby="tab-link-commissions">
                <div id="commissionsTabContent">
                    <div class="text-center py-5 text-muted">
                        <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                        Loading commission configuration history...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Commission Details Modal -->
<div class="modal fade" id="commissionDetailsModal" tabindex="-1" role="dialog" aria-labelledby="commissionDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-2 px-3 bg-light border-bottom">
                <h6 class="modal-title font-weight-bold text-dark" id="commissionDetailsModalLabel">
                    <i class="fas fa-info-circle text-primary mr-1" aria-hidden="true"></i> Referral Commission Details
                </h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="row small mb-2">
                    <div class="col-6 mb-2">
                        <div class="text-muted">Request #</div>
                        <div class="font-weight-bold lis-mono" id="cdOrderNumber">—</div>
                    </div>
                    <div class="col-6 mb-2">
                        <div class="text-muted">Invoice #</div>
                        <div class="font-weight-bold lis-mono" id="cdInvoiceNumber">—</div>
                    </div>
                    <div class="col-6 mb-2">
                        <div class="text-muted">Patient</div>
                        <div class="font-weight-semibold" id="cdPatient">—</div>
                    </div>
                    <div class="col-6 mb-2">
                        <div class="text-muted">Referral Role &amp; Date</div>
                        <div class="font-weight-semibold" id="cdRoleDate">—</div>
                    </div>
                </div>
                <hr class="my-2">
                <div class="row small text-center mb-2">
                    <div class="col-3">
                        <div class="text-muted">Test Amt</div>
                        <div class="font-weight-bold lis-mono" id="cdTestAmount">—</div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted">Accrued (<span id="cdRate">—</span>)</div>
                        <div class="font-weight-bold text-primary lis-mono" id="cdAccrued">—</div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted">Settled</div>
                        <div class="font-weight-bold text-success lis-mono" id="cdSettled">—</div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted">Remaining</div>
                        <div class="font-weight-bold text-danger lis-mono" id="cdRemaining">—</div>
                    </div>
                </div>
                <div id="cdSettlementsSection" class="mt-3 d-none">
                    <div class="small font-weight-bold text-muted text-uppercase mb-1">Allocated Settlement Vouchers</div>
                    <table class="table table-sm table-bordered mb-0 small">
                        <thead class="bg-light">
                            <tr>
                                <th>Voucher #</th>
                                <th>Date</th>
                                <th>Mode</th>
                                <th class="text-right">Allocated</th>
                            </tr>
                        </thead>
                        <tbody id="cdSettlementsBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('partnerHistoryTableWrapper');
    const container = document.getElementById('partnerHistoryTableContainer');
    const searchInput = document.getElementById('partnerHistorySearch');
    const statusSelect = document.getElementById('partnerHistoryStatus');
    const resetBtn = document.getElementById('partnerHistoryResetBtn');
    const statementBtn = document.getElementById('partnerStatementBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $orders->perPage() }};
    let searchTimer = null;
    let activeController = null;

    function getDateValues() {
        const presetEl = document.getElementById('partnerHistoryDateRange');
        const fromEl = document.getElementById('partnerHistoryDateFrom');
        const toEl = document.getElementById('partnerHistoryDateTo');
        return {
            date_range: presetEl ? presetEl.value : 'last_3_days',
            date_from: fromEl ? fromEl.value : '',
            date_to: toEl ? toEl.value : '',
        };
    }

    function buildParams(page = 1, perPage = currentPerPage) {
        const params = new URLSearchParams();
        const dates = getDateValues();
        params.set('date_range', dates.date_range);
        if (dates.date_range === 'custom') {
            if (dates.date_from) params.set('date_from', dates.date_from);
            if (dates.date_to) params.set('date_to', dates.date_to);
        }
        const q = searchInput.value.trim();
        if (q) params.set('search', q);
        if (statusSelect.value && statusSelect.value !== 'all') {
            params.set('status', statusSelect.value);
        }
        if (currentSortBy && currentSortBy !== 'created_at') {
            params.set('sort_by', currentSortBy);
        }
        if (currentSortDir && currentSortDir !== 'desc') {
            params.set('sort_dir', currentSortDir);
        }
        params.set('per_page', String(perPage));
        params.set('page', String(page));
        return params;
    }

    function formatCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        document.getElementById('kpiPatientsReferred').textContent = Number(kpis.patientsReferred || 0).toLocaleString('en-IN');
        document.getElementById('kpiTotalTestAmount').textContent = formatCurrency(kpis.totalTestAmount);

        const accEl = document.getElementById('kpiCommissionAccrued');
        const setEl = document.getElementById('kpiSettledPayouts');
        const outEl = document.getElementById('kpiOutstandingDue');

        if (kpis.showFinancial) {
            accEl.textContent = formatCurrency(kpis.commissionAccrued);
            accEl.className = 'lis-kpi-value text-primary';
            setEl.textContent = formatCurrency(kpis.settledPayouts);
            setEl.className = 'lis-kpi-value text-success';
            outEl.textContent = formatCurrency(kpis.outstandingDue);
            outEl.className = 'lis-kpi-value ' + (Number(kpis.outstandingDue) > 0 ? 'text-danger' : 'text-success');
        } else {
            accEl.textContent = '—';
            accEl.className = 'lis-kpi-value text-muted';
            setEl.textContent = '—';
            setEl.className = 'lis-kpi-value text-muted';
            outEl.textContent = '—';
            outEl.className = 'lis-kpi-value text-muted';
        }
    }

    function syncActionLinks(params) {
        const exportQuery = new URLSearchParams(params);
        exportQuery.delete('page');
        exportQuery.delete('per_page');
        const qs = exportQuery.toString();

        document.querySelectorAll('.js-history-export-link').forEach(function (link) {
            link.href = link.dataset.baseHref + (qs ? '?' + qs : '');
        });

        if (statementBtn) {
            const stParams = new URLSearchParams();
            const dates = getDateValues();
            stParams.set('date_range', dates.date_range);
            if (dates.date_from) stParams.set('date_from', dates.date_from);
            if (dates.date_to) stParams.set('date_to', dates.date_to);
            statementBtn.href = statementBtn.dataset.baseHref + '?' + stParams.toString();
        }
    }

    function initTooltips() {
        if (window.jQuery && $.fn.tooltip) {
            $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({ trigger: 'hover' });
        }
    }

    window.performSearch = function (page = 1, perPage = currentPerPage) {
        currentPerPage = perPage || currentPerPage;
        const params = buildParams(page, currentPerPage);
        syncActionLinks(params);

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        wrapper.classList.add('is-loading');

        fetch(baseUrl + '?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            signal: activeController.signal,
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Network error');
            return res.json();
        })
        .then(function (data) {
            container.innerHTML = data.html;
            updateKpis(data.kpis);
            const countBadge = document.getElementById('tabHistoryCount');
            if (countBadge && typeof data.totalCount !== 'undefined') {
                countBadge.textContent = Number(data.totalCount).toLocaleString('en-IN');
            }
            initTooltips();
        })
        .catch(function (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        })
        .finally(function () {
            wrapper.classList.remove('is-loading');
        });
    };

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            window.performSearch(1, currentPerPage);
        }, 300);
    });

    statusSelect.addEventListener('change', function () {
        window.performSearch(1, currentPerPage);
    });

    const dateRangeSelect = document.getElementById('partnerHistoryDateRange');
    const dateFromInput = document.getElementById('partnerHistoryDateFrom');
    const dateToInput = document.getElementById('partnerHistoryDateTo');
    const customWrap = document.getElementById('partnerHistoryCustomDatesWrap');

    dateRangeSelect.addEventListener('change', function () {
        if (customWrap) {
            customWrap.classList.toggle('d-none', this.value !== 'custom');
        }
        window.performSearch(1, currentPerPage);
    });

    [dateFromInput, dateToInput].forEach(function (el) {
        if (el) {
            el.addEventListener('change', function () {
                if (dateRangeSelect.value === 'custom') {
                    window.performSearch(1, currentPerPage);
                }
            });
        }
    });

    resetBtn.addEventListener('click', function () {
        searchInput.value = '';
        statusSelect.value = 'all';
        dateRangeSelect.value = 'last_3_days';
        if (dateFromInput) dateFromInput.value = '';
        if (dateToInput) dateToInput.value = '';
        if (customWrap) customWrap.classList.add('d-none');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        window.performSearch(1, currentPerPage);
    });

    container.addEventListener('click', function (e) {
        const sortLink = e.target.closest('.js-sort-col');
        if (sortLink) {
            e.preventDefault();
            const col = sortLink.dataset.sort;
            if (currentSortBy === col) {
                currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = col;
                currentSortDir = 'desc';
            }
            window.performSearch(1, currentPerPage);
            return;
        }

        const toggleBtn = e.target.closest('.js-toggle-tests');
        if (toggleBtn) {
            const cell = toggleBtn.closest('td');
            const extraBox = cell ? cell.querySelector('.js-extra-tests') : null;
            if (extraBox) {
                const isHidden = extraBox.classList.contains('d-none');
                extraBox.classList.toggle('d-none');
                toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
                if (!toggleBtn.dataset.originalText) {
                    toggleBtn.dataset.originalText = toggleBtn.textContent.trim();
                }
                toggleBtn.textContent = isHidden ? 'Show less' : toggleBtn.dataset.originalText;
            }
            return;
        }

        const detailsBtn = e.target.closest('.js-view-commission-details');
        if (detailsBtn) {
            let payload = {};
            try {
                payload = JSON.parse(detailsBtn.dataset.details || '{}');
            } catch (err) {
                payload = {};
            }
            document.getElementById('cdOrderNumber').textContent = payload.order_number || '—';
            document.getElementById('cdInvoiceNumber').textContent = payload.invoice_number || '—';
            document.getElementById('cdPatient').textContent = (payload.patient_name || '—') + ' (' + (payload.patient_id || '—') + ')';
            document.getElementById('cdRoleDate').textContent = (payload.role || 'Primary') + ' • ' + (payload.date || '—');
            document.getElementById('cdTestAmount').textContent = '₹' + (payload.test_amount || '0.00');
            document.getElementById('cdRate').textContent = payload.rate || '—';
            document.getElementById('cdAccrued').textContent = payload.comm_accrued === 'Not Configured' ? 'Not Configured' : ('₹' + (payload.comm_accrued || '0.00'));
            document.getElementById('cdSettled').textContent = payload.settled_amount === '—' ? '—' : ('₹' + payload.settled_amount);
            document.getElementById('cdRemaining').textContent = payload.remaining_amount === '—' ? '—' : ('₹' + payload.remaining_amount);

            const sec = document.getElementById('cdSettlementsSection');
            const tbody = document.getElementById('cdSettlementsBody');
            tbody.innerHTML = '';
            if (Array.isArray(payload.settlements) && payload.settlements.length > 0) {
                payload.settlements.forEach(function (s) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td class="lis-mono font-weight-semibold"></td><td></td><td></td><td class="text-right lis-mono"></td>';
                    tr.children[0].textContent = s.voucher;
                    tr.children[1].textContent = s.date;
                    tr.children[2].textContent = s.mode;
                    tr.children[3].textContent = '₹' + s.amount;
                    tbody.appendChild(tr);
                });
                sec.classList.remove('d-none');
            } else {
                sec.classList.add('d-none');
            }

            if (window.jQuery && $.fn.modal) {
                $('#commissionDetailsModal').modal('show');
            }
        }
    });

    // On-demand lazy tab loading for Settlements & Commission History
    const loadedTabs = new Set();
    document.querySelectorAll('.js-lazy-tab').forEach(function (tabLink) {
        const loadTab = function () {
            const url = tabLink.dataset.url;
            const targetSelector = tabLink.dataset.targetPane;
            if (!url || !targetSelector || loadedTabs.has(url)) return;

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(function (res) { return res.text(); })
            .then(function (html) {
                const target = document.querySelector(targetSelector);
                if (target) target.innerHTML = html;
                loadedTabs.add(url);
            })
            .catch(function (err) {
                console.error(err);
            });
        };

        if (window.jQuery) {
            $(tabLink).on('shown.bs.tab', loadTab);
        } else {
            tabLink.addEventListener('click', loadTab);
        }
    });

    initTooltips();
})();
</script>
@endpush
