@extends('layouts.app')

@section('title', 'Pathology Reports Release Directory')
@section('page-title', 'Released Pathology Reports')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Reports Directory</li>
@endsection

@section('content')
<div class="card card-outline card-info">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-info"><i class="fas fa-print mr-2"></i>Released Reports Queue</h5>
        <div class="card-tools">
            <form action="{{ route('reports.index') }}" method="GET" class="input-group input-group-sm" style="width: 250px;">
                <input type="text" name="search" class="form-control float-right" placeholder="Search Patient/Request ID..." value="{{ $search }}">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Age/Gender</th>
                    <th>Report Version</th>
                    <th>Verification Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $ord)
                    @php
                        $report = $ord->currentReport;
                    @endphp
                    <tr>
                        <td class="font-weight-bold align-middle">{{ $ord->order_number }}</td>
                        <td class="align-middle font-weight-bold">{{ $ord->patient->name ?? 'Unknown Patient' }}</td>
                        <td class="align-middle text-muted">{{ $ord->patient ? $ord->patient->getAgeDisplayOn($ord->created_at) : 'N/A' }} / {{ ucfirst($ord->patient->gender ?? '-') }}</td>
                        <td class="align-middle">
                            @if($report)
                                <span class="badge badge-success px-2 py-1 font-weight-bold">Version {{ $report->version }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="align-middle text-muted">{{ $report ? $report->released_at->format('d-M-Y H:i') : '-' }}</td>
                        <td class="align-middle text-center">
                            @if($report)
                                <div class="d-inline-flex align-items-center">
                                    @can('results.enter')
                                        <a href="{{ route('results.edit', $ord->id) }}" class="btn btn-xs btn-warning font-weight-bold mr-1" title="Edit Results">
                                            <i class="fas fa-edit mr-1"></i> Edit
                                        </a>
                                    @endcan
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-primary dropdown-toggle font-weight-bold" data-toggle="dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-print mr-1"></i> Print Report
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right shadow-sm" style="font-size: 13px;">
                                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', $ord->id) }}" target="_blank">
                                                <i class="fas fa-file-pdf text-danger mr-2" style="width: 16px;"></i> Print All
                                            </a>
                                            <a class="dropdown-item py-1 btn-custom-print" href="javascript:void(0);"
                                               data-order-id="{{ $ord->id }}"
                                               data-order-number="{{ $ord->order_number }}"
                                               data-patient-name="{{ $ord->patient->name ?? 'Unknown Patient' }}"
                                               data-fetch-url="{{ route('reports.eligible-tests', $ord->id) }}"
                                               data-print-url="{{ route('reports.pdf', $ord->id) }}">
                                                <i class="fas fa-sliders-h text-primary mr-2" style="width: 16px;"></i> Custom Print
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No released reports found matching search queries.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $orders, 'itemName' => 'reports'])
</div>

<!-- Custom Print Modal -->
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
                    <!-- Search & Selection Controls Toolbar -->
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

                    <!-- Loading State -->
                    <div id="modalLoadingState" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading eligible tests...</span>
                        </div>
                        <p class="text-muted mt-2 mb-0 small">Retrieving eligible released tests from database...</p>
                    </div>

                    <!-- Error State -->
                    <div id="modalErrorState" class="alert alert-danger d-none my-3" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i> <span id="modalErrorMessage">Unable to load tests.</span>
                    </div>

                    <!-- Empty State -->
                    <div id="modalEmptyState" class="text-center py-4 d-none text-muted">
                        <i class="fas fa-file-medical-alt fa-3x mb-2 text-secondary"></i>
                        <h6>No Eligible Tests Found</h6>
                        <p class="small text-muted mb-0">There are no completed or released tests eligible for printing in this request.</p>
                    </div>

                    <!-- Tests List Container -->
                    <div id="modalTestsContainer" class="d-none border rounded" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover table-striped mb-0 text-sm">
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
                            <tbody id="testsTableBody">
                                <!-- Populated dynamically via JS -->
                            </tbody>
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
@endsection

@push('scripts')
<script>
$(document).ready(function() {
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

    // Click Custom Print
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

        // Reset UI states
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

        // Fetch eligible tests dynamically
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
                var msg = 'Failed to load eligible tests for this request.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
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

            var tdChk = $('<td class="text-center align-middle">');
            var chkDiv = $('<div class="custom-control custom-checkbox ml-1">');
            var chkInput = $('<input type="checkbox" class="custom-control-input test-checkbox" name="test_ids[]">')
                .attr('id', rowId)
                .val(t.id);
            var chkLabel = $('<label class="custom-control-label" style="cursor: pointer;">').attr('for', rowId);
            chkDiv.append(chkInput).append(chkLabel);
            tdChk.append(chkDiv);

            var tdName = $('<td class="align-middle font-weight-bold">').append(
                $('<label class="mb-0" style="cursor: pointer; font-weight: 600;">').attr('for', rowId).text(t.test_name)
            );
            var tdCode = $('<td class="align-middle text-muted font-weight-bold">').text(t.test_code || '—');
            var tdDept = $('<td class="align-middle text-muted">').text(t.department || 'General');
            var tdStatus = $('<td class="align-middle text-center">').append(
                $('<span class="badge badge-success px-2 py-1">').text('Verified')
            );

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

    // Individual checkbox change
    $(document).on('change', '.test-checkbox', function() {
        updateSelectionState();
    });

    // Master checkbox in header
    $masterCheckbox.on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.test-checkbox').prop('checked', isChecked);
        updateSelectionState();
    });

    // Select All button
    $('#selectAllBtn').on('click', function() {
        $('.test-checkbox').prop('checked', true);
        updateSelectionState();
    });

    // Deselect All button
    $('#deselectAllBtn').on('click', function() {
        $('.test-checkbox').prop('checked', false);
        updateSelectionState();
    });

    // Search filter
    $searchInput.on('input keyup', function() {
        var q = $(this).val().trim().toLowerCase();
        var visibleCount = 0;

        $('.test-row').each(function() {
            var name = $(this).attr('data-test-name') || '';
            var code = $(this).attr('data-test-code') || '';
            if (!q || name.indexOf(q) !== -1 || code.indexOf(q) !== -1) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount === 0 && currentTests.length > 0) {
            $noMatchMsg.removeClass('d-none');
        } else {
            $noMatchMsg.addClass('d-none');
        }
    });

    $('#clearSearchBtn').on('click', function() {
        $searchInput.val('').trigger('input');
    });

    // Form submission validation & duplicate prevention
    $form.on('submit', function(e) {
        var checked = $('.test-checkbox:checked').length;
        if (checked === 0) {
            e.preventDefault();
            alert('Please select at least one test to generate the custom report.');
            return false;
        }

        // Temporary disable to prevent double clicks, re-enable after 2 seconds
        $generateBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Generating...');
        setTimeout(function() {
            $generateBtn.prop('disabled', false).html('<i class="fas fa-print mr-1"></i> Generate Report');
        }, 2000);
    });
});
</script>
@endpush
