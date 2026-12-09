@extends('layouts.app')

@section('title', 'Patient Management')
@section('page-title', 'Patient Management Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Patients</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Header Actions -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Search patient profiles, track returning visits, and manage laboratory registrations.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @if(auth()->user()->hasRole('admin') || auth()->user()->hasPermission('patients.delete'))
                <button type="button"
                        class="btn btn-danger btn-sm font-weight-semibold d-none"
                        id="btnBulkDeletePatients"
                        aria-label="Bulk delete selected patients">
                    <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Bulk Delete (<span id="bulkDeletePatientsCount">0</span>)
                </button>
            @endif

            @can('patients.view')
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                            id="patientsExportDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="patientsExportDropdown">
                        @php
                            $initialPatientExportQuery = array_merge(['date_range' => $filters['date_range']], request()->query());
                        @endphp
                        <a class="dropdown-item js-patient-export-link"
                           data-base-href="{{ route('patients.export.pdf') }}"
                           href="{{ route('patients.export.pdf', $initialPatientExportQuery) }}">
                            <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                        </a>
                        <a class="dropdown-item js-patient-export-link"
                           data-base-href="{{ route('patients.export.excel') }}"
                           href="{{ route('patients.export.excel', $initialPatientExportQuery) }}">
                            <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                        </a>
                    </div>
                </div>
            @endcan

            @can('patients.create')
                <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm font-weight-semibold shadow-sm">
                    <i class="fas fa-user-plus mr-1" aria-hidden="true"></i> Register Patient
                </a>
            @endcan
        </div>
    </div>

    <!-- Dynamic KPI Strip (Total, New, Returning, Total Visits) -->
    <div class="row mb-3">
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Total Patients</div>
                    <div class="lis-kpi-value" id="kpiTotalPatients">{{ number_format($kpis['totalPatients']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-users"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3 mb-2 mb-xl-0">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">New Patients</div>
                    <div class="lis-kpi-value text-info" id="kpiNewPatients">{{ number_format($kpis['newPatients']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-user-plus"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Returning Patients</div>
                    <div class="lis-kpi-value text-success" id="kpiReturningPatients">{{ number_format($kpis['returningPatients']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-redo"></i></div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="lis-kpi-card">
                <div>
                    <div class="lis-kpi-label">Total Visits</div>
                    <div class="lis-kpi-value" id="kpiTotalVisits">{{ number_format($kpis['totalVisits']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-clinic-medical"></i></div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Toolbar -->
    <div class="card lis-filter-card shadow-none mb-3">
        <div class="card-body py-2 px-3">
            <form id="patientsFilterForm" action="{{ route('patients.index') }}" method="GET" role="search" aria-label="Filter patients">
                <div class="form-row align-items-end">
                    <!-- Search -->
                    <div class="col-12 col-md-6 col-lg-3 mb-2">
                        <label for="patientSearchInput" class="small text-muted font-weight-semibold mb-1 d-block">Search</label>
                        <div class="lis-search-wrap">
                            <i class="fas fa-search search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="patientSearchInput"
                                   name="search"
                                   class="form-control"
                                   value="{{ $filters['search'] }}"
                                   placeholder="Name, Patient ID or Mobile..."
                                   autocomplete="off"
                                   aria-label="Search by patient name, patient ID, or mobile number">
                            <button type="button"
                                    id="patientSearchClearBtn"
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
                        select-id="patientDateRange"
                        from-id="patientDateFrom"
                        to-id="patientDateTo"
                        custom-wrap-id="patientCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2"
                    />

                    <!-- Gender -->
                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="patientGenderFilter" class="small text-muted font-weight-semibold mb-1 d-block">Gender</label>
                        <select name="gender" id="patientGenderFilter" class="custom-select" aria-label="Filter by gender">
                            <option value="all" {{ $filters['gender'] === 'all' ? 'selected' : '' }}>All Genders</option>
                            <option value="male" {{ $filters['gender'] === 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ $filters['gender'] === 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ $filters['gender'] === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <!-- Age Group -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="patientAgeGroupFilter" class="small text-muted font-weight-semibold mb-1 d-block">Age Group</label>
                        <select name="age_group" id="patientAgeGroupFilter" class="custom-select" aria-label="Filter by age group">
                            <option value="all" {{ $filters['age_group'] === 'all' ? 'selected' : '' }}>All Ages</option>
                            <option value="child" {{ $filters['age_group'] === 'child' ? 'selected' : '' }}>Child (0–12)</option>
                            <option value="teen" {{ $filters['age_group'] === 'teen' ? 'selected' : '' }}>Teen (13–19)</option>
                            <option value="adult" {{ $filters['age_group'] === 'adult' ? 'selected' : '' }}>Adult (20–59)</option>
                            <option value="senior" {{ $filters['age_group'] === 'senior' ? 'selected' : '' }}>Senior (60+)</option>
                        </select>
                    </div>

                    <!-- City -->
                    <div class="col-6 col-md-4 col-lg-2 mb-2">
                        <label for="patientCityFilter" class="small text-muted font-weight-semibold mb-1 d-block">City</label>
                        <select name="city" id="patientCityFilter" class="custom-select" aria-label="Filter by city">
                            <option value="all" {{ $filters['city'] === 'all' ? 'selected' : '' }}>All Cities</option>
                            @foreach($cities as $cityName)
                                <option value="{{ $cityName }}" {{ $filters['city'] === $cityName ? 'selected' : '' }}>{{ $cityName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Reset -->
                    <div class="col-12 col-md-4 col-lg-auto ml-lg-auto mb-2 d-flex justify-content-end">
                        <button type="button" id="resetPatientFiltersBtn" class="btn btn-sm btn-outline-secondary" style="height: 34px;" title="Reset all filters">
                            <i class="fas fa-redo-alt mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Patients Table Card -->
    <div class="card lis-table-card shadow-none">
        <div class="lis-table-card-header d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center">
                <i class="fas fa-user-injured text-primary mr-2" aria-hidden="true"></i>
                <h5 class="m-0 font-weight-bold text-dark" style="font-size: 0.95rem;">Patient Directory</h5>
                <span class="badge badge-light border text-muted ml-2 font-weight-semibold" id="patientsTotalBadge">{{ number_format($patients->total()) }}</span>
            </div>
            <div class="small text-muted d-none" id="patientsAjaxSpinner">
                <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Updating...
            </div>
        </div>

        <div id="patients-table-wrapper" class="ajax-table-wrapper">
            @include('patients.partials.patients_table', ['patients' => $patients, 'sortBy' => $sortBy, 'sortDir' => $sortDir])
        </div>
    </div>
</div>

<!-- Bulk / Single Delete Patient Modal -->
<div class="modal fade" id="bulkDeletePatientsModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeletePatientsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="bulkDeletePatientsModalLabel">
                    <i class="fas fa-user-times mr-2" aria-hidden="true"></i> Delete Patient Record(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkDeletePatientsForm" method="POST" action="{{ route('patients.bulk-delete') }}">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-left-warning shadow-sm mb-3">
                        <div class="d-flex align-items-center mb-1">
                            <i class="fas fa-exclamation-triangle fa-lg text-warning mr-2" aria-hidden="true"></i>
                            <strong class="text-dark">Permanent Deletion Warning</strong>
                        </div>
                        <p class="mb-0 text-xs text-dark">
                            You are about to permanently delete <strong id="modal_bulk_patients_count">0</strong> selected patient profile(s).
                            <strong>Patients with active test requests, released diagnostic reports, or financial payment records cannot be deleted under clinical data retention rules.</strong>
                        </p>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Selected Patients (<span id="modal_preview_patients_count">0</span>)</label>
                        <div id="modal_selected_patients_list" class="border rounded p-2 bg-light text-sm d-flex flex-wrap" style="max-height: 100px; overflow-y: auto;"></div>
                    </div>

                    <div id="bulk_patients_hidden_inputs"></div>

                    <div class="form-group mb-3">
                        <label for="patient_deletion_reason" class="font-weight-bold text-sm">
                            Reason for Deletion <span class="text-danger">*</span>
                        </label>
                        <select name="deletion_reason" id="patient_deletion_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Duplicate patient registration">Duplicate patient registration</option>
                            <option value="Registered by mistake">Registered by mistake</option>
                            <option value="Incorrect patient information">Incorrect patient information</option>
                            <option value="Patient record created for testing purposes">Patient record created for testing purposes</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="patient_reason_error">Please select a reason for deletion.</div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="patient_deletion_remarks" class="font-weight-bold text-sm">
                            Remarks / Explanation <span class="text-danger d-none" id="patient_remarks_star">*</span>
                        </label>
                        <textarea name="deletion_remarks" id="patient_deletion_remarks" rows="2" class="form-control text-sm" placeholder="Provide justification or context for this deletion..."></textarea>
                        <div class="invalid-feedback d-none" id="patient_remarks_error">Remarks are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-times mr-1" aria-hidden="true"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="btnConfirmBulkDeletePatients">
                        <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Confirm Delete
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
    var currentPage = {{ (int) $patients->currentPage() }};
    var currentSortBy = @json($sortBy);
    var currentSortDir = @json($sortDir);
    var searchDebounceTimer = null;
    var activeXhr = null;
    var selectedPatients = {};

    function initTooltips() {
        $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({
            trigger: 'hover focus',
            container: 'body'
        });
    }
    initTooltips();

    function updateBulkDeleteUI() {
        var count = Object.keys(selectedPatients).length;
        $('#bulkDeletePatientsCount').text(count);
        $('#btnBulkDeletePatients').toggleClass('d-none', count === 0);

        var visibleCheckboxes = $('#patients-table tbody input.patient-row-checkbox:not(:disabled)');
        if (visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleCheckboxes.filter(':checked').length) {
            $('#selectAllPatients').prop('checked', true);
        } else {
            $('#selectAllPatients').prop('checked', false);
        }
    }

    function restoreSelections() {
        $('#patients-table tbody input.patient-row-checkbox').each(function() {
            var id = $(this).val();
            $(this).prop('checked', selectedPatients.hasOwnProperty(id));
        });
        updateBulkDeleteUI();
    }

    function buildFilterParams(page, perPage) {
        var params = {
            search: $('#patientSearchInput').val().trim(),
            date_range: $('#patientDateRange').val(),
            gender: $('#patientGenderFilter').val(),
            age_group: $('#patientAgeGroupFilter').val(),
            city: $('#patientCityFilter').val(),
            sort_by: currentSortBy,
            sort_dir: currentSortDir,
            per_page: perPage || currentPerPage,
            page: page || 1
        };
        if (params.date_range === 'custom') {
            params.date_from = $('#patientDateFrom').val();
            params.date_to = $('#patientDateTo').val();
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
        if (params.gender && params.gender !== 'all') exportParams.set('gender', params.gender);
        if (params.age_group && params.age_group !== 'all') exportParams.set('age_group', params.age_group);
        if (params.city && params.city !== 'all') exportParams.set('city', params.city);
        if (params.sort_by && params.sort_by !== 'created_at') exportParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') exportParams.set('sort_dir', params.sort_dir);

        var qs = exportParams.toString();
        $('.js-patient-export-link').each(function() {
            var base = $(this).data('base-href');
            $(this).attr('href', qs ? (base + '?' + qs) : base);
        });
    }

    function syncBrowserUrl(params) {
        if (!window.history || !window.history.replaceState) return;
        var url = new URL(window.location.href);
        ['search', 'date_range', 'date_from', 'date_to', 'gender', 'age_group', 'city', 'sort_by', 'sort_dir', 'per_page', 'page'].forEach(function(k) {
            url.searchParams.delete(k);
        });
        if (params.search) url.searchParams.set('search', params.search);
        if (params.date_range && params.date_range !== '{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}') url.searchParams.set('date_range', params.date_range);
        if (params.date_range === 'custom') {
            if (params.date_from) url.searchParams.set('date_from', params.date_from);
            if (params.date_to) url.searchParams.set('date_to', params.date_to);
        }
        if (params.gender && params.gender !== 'all') url.searchParams.set('gender', params.gender);
        if (params.age_group && params.age_group !== 'all') url.searchParams.set('age_group', params.age_group);
        if (params.city && params.city !== 'all') url.searchParams.set('city', params.city);
        if (params.sort_by && params.sort_by !== 'created_at') url.searchParams.set('sort_by', params.sort_by);
        if (params.sort_dir && params.sort_dir !== 'desc') url.searchParams.set('sort_dir', params.sort_dir);
        if (params.per_page && parseInt(params.per_page, 10) !== 15) url.searchParams.set('per_page', params.per_page);
        if (params.page && parseInt(params.page, 10) > 1) url.searchParams.set('page', params.page);

        window.history.replaceState({}, '', url.toString());
    }

    window.performSearch = function(page, perPage) {
        currentPage = page || 1;
        if (perPage) {
            currentPerPage = parseInt(perPage, 10) || 15;
        }
        var params = buildFilterParams(currentPage, currentPerPage);
        syncExportLinks(params);
        syncBrowserUrl(params);

        if (activeXhr && activeXhr.readyState !== 4) {
            activeXhr.abort();
        }

        $('#patients-table-wrapper').addClass('is-loading');
        $('#patientsAjaxSpinner').removeClass('d-none');

        var ajaxParams = $.extend({}, params, { ajax: 1 });
        activeXhr = $.ajax({
            url: "{{ route('patients.index') }}",
            method: 'GET',
            data: ajaxParams,
            dataType: 'json',
            success: function(res) {
                if (res && typeof res.html === 'string') {
                    $('[data-toggle="tooltip"]').tooltip('dispose');
                    $('#patients-table-wrapper').html(res.html);
                    initTooltips();
                    restoreSelections();
                }
                if (res && res.kpis) {
                    $('#kpiTotalPatients').text(Number(res.kpis.totalPatients).toLocaleString());
                    $('#kpiNewPatients').text(Number(res.kpis.newPatients).toLocaleString());
                    $('#kpiReturningPatients').text(Number(res.kpis.returningPatients).toLocaleString());
                    $('#kpiTotalVisits').text(Number(res.kpis.totalVisits).toLocaleString());
                }
                if (res && typeof res.totalCount !== 'undefined') {
                    $('#patientsTotalBadge').text(Number(res.totalCount).toLocaleString());
                }
            },
            complete: function() {
                $('#patients-table-wrapper').removeClass('is-loading');
                $('#patientsAjaxSpinner').addClass('d-none');
            }
        });
    };

    // Debounced Search
    $('#patientSearchInput').on('input', function() {
        var val = $(this).val().trim();
        $('#patientSearchClearBtn').toggleClass('d-none', val === '');
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(function() {
            window.performSearch(1, currentPerPage);
        }, 300);
    });

    $('#patientSearchClearBtn').on('click', function() {
        $('#patientSearchInput').val('').focus();
        $(this).addClass('d-none');
        window.performSearch(1, currentPerPage);
    });

    $('#patientsFilterForm').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1, currentPerPage);
    });

    $('#patientDateRange').on('change', function() {
        var isCustom = $(this).val() === 'custom';
        $('#patientCustomDatesWrap').toggleClass('d-none', !isCustom);
        if (!isCustom) {
            window.performSearch(1, currentPerPage);
        }
    });

    $('#patientDateFrom, #patientDateTo, #patientGenderFilter, #patientAgeGroupFilter, #patientCityFilter').on('change', function() {
        window.performSearch(1, currentPerPage);
    });

    $('#resetPatientFiltersBtn').on('click', function() {
        $('#patientSearchInput').val('');
        $('#patientSearchClearBtn').addClass('d-none');
        $('#patientDateRange').val('{{ \App\Support\DateRangeFilter::DEFAULT_PRESET }}');
        $('#patientDateFrom').val('');
        $('#patientDateTo').val('');
        $('#patientCustomDatesWrap').addClass('d-none');
        $('#patientGenderFilter').val('all');
        $('#patientAgeGroupFilter').val('all');
        $('#patientCityFilter').val('all');
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        currentPerPage = 15;
        window.performSearch(1, currentPerPage);
    });

    // Sorting
    $(document).on('click', '.js-patient-sort', function(e) {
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
    $(document).on('click', '#patients-table-wrapper .custom-pagination-container a[href]', function(e) {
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
    $(document).on('change', '#selectAllPatients', function() {
        var isChecked = $(this).is(':checked');
        $('#patients-table tbody input.patient-row-checkbox:not(:disabled)').each(function() {
            var id = $(this).val();
            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedPatients[id] = {
                    patient_id: $(this).data('patient-id'),
                    name: $(this).data('name')
                };
            } else {
                delete selectedPatients[id];
            }
        });
        updateBulkDeleteUI();
    });

    $(document).on('change', '.patient-row-checkbox', function() {
        var id = $(this).val();
        if ($(this).is(':checked')) {
            selectedPatients[id] = {
                patient_id: $(this).data('patient-id'),
                name: $(this).data('name')
            };
        } else {
            delete selectedPatients[id];
        }
        updateBulkDeleteUI();
    });

    $('#btnBulkDeletePatients').on('click', function(e) {
        e.preventDefault();
        if (Object.keys(selectedPatients).length === 0) return;
        openDeletePatientsModal(selectedPatients);
    });

    $(document).on('click', '.btn-delete-single-patient', function(e) {
        e.preventDefault();
        var single = {};
        single[$(this).data('id')] = {
            patient_id: $(this).data('patient-id'),
            name: $(this).data('name')
        };
        openDeletePatientsModal(single);
    });

    function openDeletePatientsModal(patientsMap) {
        var count = Object.keys(patientsMap).length;
        $('#modal_bulk_patients_count').text(count);
        $('#modal_preview_patients_count').text(count);

        var badgesHtml = '';
        var hiddenInputsHtml = '';
        $.each(patientsMap, function(id, info) {
            badgesHtml += '<span class="badge badge-secondary m-1 py-1 px-2 font-weight-normal"><i class="fas fa-user mr-1"></i>' + info.name + ' (' + info.patient_id + ')</span>';
            hiddenInputsHtml += '<input type="hidden" name="patient_ids[]" value="' + id + '">';
        });

        $('#modal_selected_patients_list').html(badgesHtml);
        $('#bulk_patients_hidden_inputs').html(hiddenInputsHtml);
        $('#patient_deletion_reason').val('').removeClass('is-invalid');
        $('#patient_deletion_remarks').val('').removeClass('is-invalid').removeAttr('required');
        $('#patient_reason_error').addClass('d-none');
        $('#patient_remarks_error').addClass('d-none');
        $('#patient_remarks_star').addClass('d-none');
        $('#btnConfirmBulkDeletePatients').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');
        $('#bulkDeletePatientsModal').modal('show');
    }

    $('#patient_deletion_reason').on('change', function() {
        var reason = $(this).val();
        $(this).removeClass('is-invalid');
        $('#patient_reason_error').addClass('d-none');
        if (reason === 'Other') {
            $('#patient_remarks_star').removeClass('d-none');
            $('#patient_deletion_remarks').attr('required', true);
        } else {
            $('#patient_remarks_star').addClass('d-none');
            $('#patient_deletion_remarks').removeAttr('required');
        }
    });

    $('#patient_deletion_remarks').on('input', function() {
        $(this).removeClass('is-invalid');
        $('#patient_remarks_error').addClass('d-none');
    });

    $('#bulkDeletePatientsForm').on('submit', function(e) {
        e.preventDefault();
        var reason = $('#patient_deletion_reason').val();
        if (!reason) {
            $('#patient_deletion_reason').addClass('is-invalid');
            $('#patient_reason_error').removeClass('d-none');
            $('#patient_deletion_reason').focus();
            return false;
        }
        var remarks = $.trim($('#patient_deletion_remarks').val());
        if (reason === 'Other' && !remarks) {
            $('#patient_deletion_remarks').addClass('is-invalid');
            $('#patient_remarks_error').removeClass('d-none');
            $('#patient_deletion_remarks').focus();
            return false;
        }
        if ($('#bulk_patients_hidden_inputs input[name="patient_ids[]"]').length === 0) {
            Swal.fire({ icon: 'warning', title: 'No Patients Selected', text: 'Please select at least one patient profile to delete.' });
            return false;
        }

        $('#btnConfirmBulkDeletePatients').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Deleting...');
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(response) {
                $('#bulkDeletePatientsModal').modal('hide');
                selectedPatients = {};
                updateBulkDeleteUI();
                window.performSearch(currentPage, currentPerPage);
                Swal.fire({ icon: 'success', title: 'Deleted Successfully', text: response.message, timer: 3000, showConfirmButton: false });
            },
            error: function(xhr) {
                $('#btnConfirmBulkDeletePatients').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');
                var htmlContent = 'An unexpected server error occurred. No records were modified.';
                if (xhr.responseJSON) {
                    var data = xhr.responseJSON;
                    if (data.blocked_details && data.blocked_details.length > 0) {
                        var errList = $.map(data.blocked_details, function(item) {
                            return '<div class="mb-2 pb-2 border-bottom"><strong>' + item.name + ' (' + item.patient_id + '):</strong><br>' + item.error + '</div>';
                        }).join('');
                        htmlContent = '<p class="text-danger font-weight-bold mb-2">' + data.message + '</p>' +
                                      '<div class="text-left bg-light p-3 rounded border text-xs text-dark" style="max-height: 220px; overflow-y: auto;">' +
                                      errList + '</div>';
                    } else if (data.message) {
                        htmlContent = '<p class="text-dark">' + data.message + '</p>';
                    }
                }
                Swal.fire({ icon: 'error', title: 'Deletion Blocked', html: htmlContent, confirmButtonText: 'Understood' });
            }
        });
    });
});
</script>
<style>
.cursor-pointer { cursor: pointer; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
</style>
@endpush
