@extends('layouts.app')

@section('title', 'Referral Partners')
@section('page-title', 'Referral Partners')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Referral Partners</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Top Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Track referring doctors, clinics, and hospitals, monitor accrued commissions, and manage payouts.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @can('referrals.view')
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                            id="partnersExportDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="partnersExportDropdown">
                        @php
                            $initialPartnerExportQuery = array_merge(['date_range' => $filters['date_range']], request()->query());
                        @endphp
                        <a class="dropdown-item js-partner-export-link"
                           data-base-href="{{ route('partners.export.pdf') }}"
                           href="{{ route('partners.export.pdf', $initialPartnerExportQuery) }}">
                            <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                        </a>
                        <a class="dropdown-item js-partner-export-link"
                           data-base-href="{{ route('partners.export.excel') }}"
                           href="{{ route('partners.export.excel', $initialPartnerExportQuery) }}">
                            <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                        </a>
                    </div>
                </div>
            @endcan

            @can('referrals.manage')
                <button type="button"
                        id="openRegisterPartnerModalBtn"
                        class="btn btn-primary btn-sm font-weight-semibold shadow-sm"
                        data-toggle="modal"
                        data-target="#registerPartnerModal">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> Register Partner
                </button>
            @endcan
        </div>
    </div>

    <!-- 6 Dynamic KPI Cards (Single Row on Wide Desktop) -->
    <div class="row mb-3">
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Referring Partners</div>
                    <div class="lis-kpi-value" id="kpiReferringPartners">{{ number_format($kpis['referringPartners']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-handshake"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Patients Referred</div>
                    <div class="lis-kpi-value" id="kpiPatientsReferred">{{ number_format($kpis['patientsReferred']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-secondary" aria-hidden="true"><i class="fas fa-users"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Total Test Amt</div>
                    <div class="lis-kpi-value" id="kpiTotalTestAmount">₹{{ number_format($kpis['totalTestAmount'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-vials"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2 mb-2 mb-md-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Comm. Accrued</div>
                    <div class="lis-kpi-value text-info" id="kpiCommissionAccrued">₹{{ number_format($kpis['commissionAccrued'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-coins"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Settled Payouts</div>
                    <div class="lis-kpi-value text-success" id="kpiSettledPayouts">₹{{ number_format($kpis['settledPayouts'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Outstanding</div>
                    <div class="lis-kpi-value text-danger" id="kpiOutstandingCommission">₹{{ number_format($kpis['outstandingCommission'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-exclamation-circle"></i></div>
            </div>
        </div>
    </div>

    <!-- Automatic AJAX Filter Toolbar -->
    <div class="card lis-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="partnersFilterForm" action="{{ route('partners.index') }}" method="GET" role="search" aria-label="Filter referral partners">
                <div class="form-row align-items-end">
                    <!-- Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2">
                        <label for="partnerSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="lis-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="partnerSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $filters['search'] }}"
                                   placeholder="ID, Name, Contact, Mobile, Email..."
                                   autocomplete="off"
                                   aria-label="Search by partner ID, name, contact person, mobile, or email">
                            <button type="button"
                                    id="partnerSearchClearBtn"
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
                        select-id="partnerDateRange"
                        from-id="partnerDateFrom"
                        to-id="partnerDateTo"
                        custom-wrap-id="partnerCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2"
                    />

                    <!-- Partner Type -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="partnerTypeFilter" class="small text-muted font-weight-semibold mb-1 d-block">Partner Type</label>
                        <select name="partner_type_id" id="partnerTypeFilter" class="custom-select" aria-label="Filter by partner type">
                            <option value="all" {{ $filters['partner_type_id'] === 'all' ? 'selected' : '' }}>All Types</option>
                            @foreach($types as $type)
                                <option value="{{ $type->id }}" {{ (string) $filters['partner_type_id'] === (string) $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Partner Status -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="partnerStatusFilter" class="small text-muted font-weight-semibold mb-1 d-block">Status</label>
                        <select name="status" id="partnerStatusFilter" class="custom-select" aria-label="Filter by partner status">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <!-- Commission Config -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="partnerCommissionFilter" class="small text-muted font-weight-semibold mb-1 d-block">Commission</label>
                        <select name="commission_status" id="partnerCommissionFilter" class="custom-select" aria-label="Filter by commission configuration">
                            <option value="all" {{ $filters['commission_status'] === 'all' ? 'selected' : '' }}>All Partners</option>
                            <option value="configured" {{ $filters['commission_status'] === 'configured' ? 'selected' : '' }}>Configured</option>
                            <option value="unconfigured" {{ $filters['commission_status'] === 'unconfigured' ? 'selected' : '' }}>Not Configured</option>
                        </select>
                    </div>

                    <!-- Reset -->
                    <div class="col-12 col-md-4 col-lg-auto ml-lg-auto mb-2 d-flex justify-content-end">
                        <button type="button" id="resetPartnersBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Directory Table Card -->
    <div class="card lis-table-card shadow-none">
        <div class="lis-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-handshake text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">Referral Partners Directory</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="partnersTotalBadge">{{ number_format($partners->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="partnersAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="partners-table-wrapper" class="ajax-table-wrapper">
            @include('referrals.partials.partners_table', ['partners' => $partners, 'sortBy' => $sortBy, 'sortDir' => $sortDir, 'filters' => $filters])
        </div>
    </div>
</div>

<!-- Modal: Delete Referral Partner Confirmation -->
@can('referrals.manage')
<div class="modal fade" id="deletePartnerModal" tabindex="-1" role="dialog" aria-labelledby="deletePartnerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="deletePartnerForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deletePartnerModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i> Delete Referral Partner
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to delete the partner <strong class="text-danger" id="delete_partner_name"></strong> (<span id="delete_partner_code"></span>)?
                    </p>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-shield-alt mr-1" aria-hidden="true"></i>
                        Partners with existing patient referrals, commissions, or payout settlements cannot be deleted to protect financial audit integrity. Deactivate the partner instead.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Confirm Delete
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<x-register_partner_modal :types="$types" />
@endcan
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var currentPerPage = {{ (int) $perPage }};
    var currentPage = {{ (int) $partners->currentPage() }};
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
            search: $('#partnerSearchInput').val().trim(),
            date_range: $('#partnerDateRange').val(),
            partner_type_id: $('#partnerTypeFilter').val(),
            status: $('#partnerStatusFilter').val(),
            commission_status: $('#partnerCommissionFilter').val(),
            sort_by: currentSortBy,
            sort_dir: currentSortDir,
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#partnerDateFrom').val();
            params.date_to = $('#partnerDateTo').val();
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
        if (params.partner_type_id && params.partner_type_id !== 'all') exportParams.set('partner_type_id', params.partner_type_id);
        if (params.status && params.status !== 'all') exportParams.set('status', params.status);
        if (params.commission_status && params.commission_status !== 'all') exportParams.set('commission_status', params.commission_status);
        if (params.sort_by && params.sort_by !== 'created_at') exportParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') exportParams.set('sort_dir', params.sort_dir);

        var qs = exportParams.toString();
        $('.js-partner-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'partner_type_id', 'status', 'commission_status', 'sort_by', 'sort_dir', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.partner_type_id && params.partner_type_id !== 'all') url.searchParams.set('partner_type_id', params.partner_type_id);
        if (params.status && params.status !== 'all') url.searchParams.set('status', params.status);
        if (params.commission_status && params.commission_status !== 'all') url.searchParams.set('commission_status', params.commission_status);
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
        $('#partners-table-wrapper').addClass('is-loading');
        $('#partnersAjaxSpinner').removeClass('d-none');

        activeXhr = $.ajax({
            url: "{{ route('partners.index') }}",
            method: 'GET',
            data: $.extend({}, params, { ajax: 1 }),
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"]').tooltip('dispose');
                    $('#partners-table-wrapper').html(res.html);
                    initTooltips();
                }
                if (res && res.kpis) {
                    $('#kpiReferringPartners').text(res.kpis.referringPartnersFormatted);
                    $('#kpiPatientsReferred').text(res.kpis.patientsReferredFormatted);
                    $('#kpiTotalTestAmount').text('₹' + res.kpis.totalTestAmountFormatted);
                    $('#kpiCommissionAccrued').text('₹' + res.kpis.commissionAccruedFormatted);
                    $('#kpiSettledPayouts').text('₹' + res.kpis.settledPayoutsFormatted);
                    $('#kpiOutstandingCommission').text('₹' + res.kpis.outstandingCommissionFormatted);
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#partnersTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#partners-table-wrapper').removeClass('is-loading');
                $('#partnersAjaxSpinner').addClass('d-none');
            }
        });
    };

    $('#partnerSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#partnerSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() { window.performSearch(1, currentPerPage); }, 300);
    });
    $('#partnerSearchClearBtn').on('click', function() {
        $('#partnerSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });
    $('#partnersFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });
    $('#partnerDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#partnerCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) window.performSearch(1, currentPerPage);
    });
    $('#partnerDateFrom, #partnerDateTo, #partnerTypeFilter, #partnerStatusFilter, #partnerCommissionFilter').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    $('#resetPartnersBtn').on('click', function() {
        $('#partnerSearchInput').val('');
        $('#partnerSearchClearBtn').addClass('d-none');
        $('#partnerDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#partnerDateFrom').val('');
        $('#partnerDateTo').val('');
        $('#partnerCustomDatesWrap').addClass('d-none');
        $('#partnerTypeFilter').val('all');
        $('#partnerStatusFilter').val('all');
        $('#partnerCommissionFilter').val('all');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    $(document).on('click', '.js-partner-sort', function(e) {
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

    $(document).on('click', '#partners-table-wrapper .custom-pagination-container a[href]', function(e) {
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

    // Activate / Deactivate Partner
    $(document).on('click', '.btn-toggle-partner-status', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        $.ajax({
            url: "{{ url('/partners') }}/" + id + "/toggle-status",
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            dataType: 'json',
            success: function(res) {
                if (res && res.success) {
                    window.performSearch(currentPage, currentPerPage);
                }
            },
            error: function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Unable to update partner status.';
                alert(msg);
            }
        });
    });

    // Delegated Delete Modal
    $(document).on('click', '.btn-delete-partner', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        $('#deletePartnerForm').attr('action', "{{ url('/partners') }}/" + id);
        $('#delete_partner_name').text($(this).data('name'));
        $('#delete_partner_code').text($(this).data('code'));
        $('#deletePartnerModal').modal('show');
    });

    // Refresh directory and KPIs after AJAX partner registration
    document.addEventListener('partnerRegistered', function(e) {
        if (e.detail && e.detail.modalId === 'registerPartnerModal') {
            window.performSearch(currentPage, currentPerPage);
        }
    });

    @if(request()->boolean('register') && auth()->user()->can('referrals.manage'))
        $('#registerPartnerModal').modal('show');
    @endif
});
</script>
@endpush
