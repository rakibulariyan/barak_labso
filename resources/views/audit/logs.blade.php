@extends('layouts.app')

@section('title', 'Security Audit Trail Log')
@section('page-title', 'Security Audit Trail Log')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Audit Trail</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <!-- Filter Card -->
        <div class="card shadow-sm border-0 mb-3">
            <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap">
                <span class="font-weight-bold text-dark text-sm">
                    <i class="fas fa-filter mr-1 text-danger"></i> Filter & Search Audit Trail
                </span>
                <span class="text-xs text-muted">
                    Total Records: <strong>{{ $logs->total() }}</strong>
                </span>
            </div>
            <div class="card-body p-3 bg-light-50">
                <form action="{{ route('audit.logs') }}" method="GET" id="auditFilterForm">
                    <!-- Filter Row 1 -->
                    <div class="row">
                        <!-- Date Range -->
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Date Range</label>
                            <select name="date_range" id="date_range" class="form-control form-control-sm">
                                <option value="all" {{ request('date_range', 'all') === 'all' ? 'selected' : '' }}>All Time</option>
                                <option value="today" {{ request('date_range') === 'today' ? 'selected' : '' }}>Today</option>
                                <option value="yesterday" {{ request('date_range') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                                <option value="this_week" {{ request('date_range') === 'this_week' ? 'selected' : '' }}>This Week</option>
                                <option value="this_month" {{ request('date_range') === 'this_month' ? 'selected' : '' }}>This Month</option>
                                <option value="last_month" {{ request('date_range') === 'last_month' ? 'selected' : '' }}>Last Month</option>
                                <option value="custom" {{ request('date_range') === 'custom' ? 'selected' : '' }}>Custom Range...</option>
                            </select>
                        </div>

                        <!-- User / Employee -->
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">User / Employee</label>
                            <select name="user_id" id="user_id" class="form-control form-control-sm">
                                <option value="all">All Users & System</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                        {{ $u->name }} ({{ $u->employee_id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Component -->
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Component</label>
                            <select name="component" id="component" class="form-control form-control-sm">
                                <option value="all">All Components</option>
                                @foreach($components as $compKey => $compLabel)
                                    <option value="{{ $compKey }}" {{ request('component') === $compKey ? 'selected' : '' }}>
                                        {{ $compLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Action / Event -->
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Action / Event</label>
                            <select name="action" id="action" class="form-control form-control-sm">
                                <option value="all">All Actions</option>
                                <option value="created" {{ request('action') === 'created' ? 'selected' : '' }}>Created</option>
                                <option value="updated" {{ request('action') === 'updated' ? 'selected' : '' }}>Updated</option>
                                <option value="deleted" {{ request('action') === 'deleted' ? 'selected' : '' }}>Deleted</option>
                                <option value="status" {{ request('action') === 'status' ? 'selected' : '' }}>Status Changed</option>
                                <option value="configuration" {{ request('action') === 'configuration' ? 'selected' : '' }}>Configuration Updated</option>
                                <option value="reset" {{ request('action') === 'reset' ? 'selected' : '' }}>Sequence Reset</option>
                            </select>
                        </div>
                    </div>

                    <!-- Custom Date Range Row (Shown conditionally) -->
                    <div class="row" id="custom-date-row" style="{{ request('date_range') === 'custom' ? '' : 'display: none;' }}">
                        <div class="col-md-3 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">From Date</label>
                            <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">To Date</label>
                            <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                        </div>
                    </div>

                    <!-- Filter Row 2: Search & Buttons -->
                    <div class="row align-items-end mt-1">
                        <div class="col-lg-8 col-md-7 mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Search Keyword</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" id="search" class="form-control" placeholder="Search activity description, record ID (e.g. BLS/26/08/00015), employee name..." value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-5 mb-2 text-right">
                            <a href="{{ route('audit.logs') }}" class="btn btn-sm btn-light border px-3 mr-1">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </a>
                            <button type="submit" class="btn btn-sm btn-danger px-4 font-weight-bold shadow-xs">
                                <i class="fas fa-filter mr-1"></i> Apply Filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Audit Log Table Card -->
        <div class="card card-outline card-danger shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <div class="d-flex align-items-center">
                    <h5 class="m-0 font-weight-bold text-danger mr-3">
                        <i class="fas fa-shield-alt mr-2"></i>System Operations Activity Logs
                    </h5>
                    <span id="bulk-selected-badge" class="badge badge-light border text-muted px-2 py-1" style="display: none;">
                        <span id="bulk-count">0</span> Selected
                    </span>
                </div>
                <div class="d-flex align-items-center">
                    <!-- Bulk Delete Button -->
                    <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold mr-2" id="btn-bulk-delete" style="display: none;">
                        <i class="fas fa-trash-alt mr-1"></i> Delete Selected (<span id="btn-bulk-count">0</span>)
                    </button>
                    <span class="text-xs text-muted">Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }}</span>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 text-sm">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th style="width: 3%;" class="text-center">
                                    <input type="checkbox" id="check-all-logs" title="Select all visible logs" style="cursor: pointer;">
                                </th>
                                <th style="width: 14%;">Timestamp</th>
                                <th style="width: 36%;">Activity / Log Description</th>
                                <th style="width: 15%;">Component</th>
                                <th style="width: 20%;">Performed By</th>
                                <th style="width: 12%;" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                @php
                                    $componentLabel = \App\Http\Controllers\AuditController::getComponentDisplayName($log->subject_type, $log->log_name);
                                    $payload = $log->properties ? $log->properties->toArray() : [];
                                @endphp
                                <tr id="audit-row-{{ $log->id }}">
                                    <td class="text-center align-middle">
                                        <input type="checkbox" class="log-row-check" value="{{ $log->id }}" style="cursor: pointer;">
                                    </td>
                                    <td>
                                        <strong class="d-block text-dark">{{ $log->created_at->format('d-M-Y') }}</strong>
                                        <small class="text-muted">{{ $log->created_at->format('h:i:s A') }}</small>
                                    </td>
                                    <td>
                                        <span class="font-weight-bold text-dark d-block">
                                            {{ $log->description }}
                                        </span>
                                        @if($log->subject_id)
                                            <small class="text-muted">Record ID: <code>#{{ $log->subject_id }}</code></small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-light border text-dark font-weight-normal px-2 py-1">
                                            <i class="fas fa-cube text-muted mr-1"></i> {{ $componentLabel }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($log->causer)
                                            <span class="font-weight-bold text-dark d-block">{{ $log->causer->name }}</span>
                                            <small class="text-muted"><i class="fas fa-id-badge mr-1"></i>{{ $log->causer->employee_id }}</small>
                                        @else
                                            <span class="badge badge-light border text-muted">System Scheduler</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold btn-view-audit"
                                                    data-id="{{ $log->id }}"
                                                    data-description="{{ $log->description }}"
                                                    data-timestamp="{{ $log->created_at->format('d-M-Y H:i:s') }}"
                                                    data-component="{{ $componentLabel }}"
                                                    data-model="{{ $log->subject_type ?: 'System Configuration' }}"
                                                    data-subject-id="{{ $log->subject_id ?: '—' }}"
                                                    data-user-name="{{ $log->causer ? $log->causer->name : 'System Scheduler' }}"
                                                    data-employee-id="{{ $log->causer ? $log->causer->employee_id : '—' }}"
                                                    data-payload="{{ json_encode($payload) }}"
                                                    title="View Details">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold btn-delete-single"
                                                    data-id="{{ $log->id }}"
                                                    data-desc="{{ $log->description }}"
                                                    title="Delete Log">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="fas fa-search fa-2x mb-2 text-muted opacity-5"></i>
                                        <p class="mb-0 font-weight-bold">No audit records found matching your filters.</p>
                                        <span class="text-xs">Try changing the date range, user, component, action, or search criteria.</span>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination Footer -->
            @if($logs->hasPages())
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center flex-wrap">
                    <div class="text-muted small">
                        Showing {{ $logs->firstItem() }} to {{ $logs->lastItem() }} of {{ $logs->total() }} audit records
                    </div>
                    <div>
                        {{ $logs->links('pagination::bootstrap-4') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- View Details Modal -->
<div class="modal fade" id="auditDetailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-shield-alt mr-2"></i>Audit Log Details <span id="modal-log-id"></span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <!-- Meta Info Summary -->
                <div class="bg-light border rounded p-3 mb-3">
                    <div class="row">
                        <div class="col-md-8 mb-2">
                            <span class="text-xs text-muted text-uppercase font-weight-bold d-block">Activity Description</span>
                            <strong class="text-dark h6 font-weight-bold mb-0 d-block" id="modal-desc"></strong>
                        </div>
                        <div class="col-md-4 mb-2 text-md-right">
                            <span class="text-xs text-muted text-uppercase font-weight-bold d-block">Timestamp</span>
                            <span class="font-weight-bold text-dark" id="modal-time"></span>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div class="row text-xs">
                        <div class="col-6 col-md-3">
                            <span class="text-muted d-block font-weight-bold">Performed By:</span>
                            <strong id="modal-user" class="text-dark"></strong>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted d-block font-weight-bold">Employee ID:</span>
                            <code id="modal-emp-id"></code>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted d-block font-weight-bold">Component:</span>
                            <span id="modal-comp" class="badge badge-light border"></span>
                        </div>
                        <div class="col-6 col-md-3">
                            <span class="text-muted d-block font-weight-bold">Record / Subject ID:</span>
                            <span id="modal-record-id"></span>
                        </div>
                    </div>
                </div>

                <!-- Changes Comparison Table -->
                <div id="changes-container" style="display: none;">
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="fas fa-exchange-alt mr-1 text-primary"></i> Modified Properties Comparison
                    </h6>
                    <div class="table-responsive border rounded mb-3">
                        <table class="table table-sm table-striped mb-0 text-xs">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 30%;">Field / Attribute</th>
                                    <th style="width: 35%;">Previous Value</th>
                                    <th style="width: 35%;">New Value</th>
                                </tr>
                            </thead>
                            <tbody id="changes-table-body">
                                <!-- Populated dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Additional Metadata (e.g. tests_added, etc.) -->
                <div id="extra-meta-container" style="display: none;" class="mb-3">
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="fas fa-info-circle mr-1 text-info"></i> Additional Event Data
                    </h6>
                    <div id="extra-meta-body" class="border rounded p-2 bg-light text-xs"></div>
                </div>

                <!-- Collapsible Raw Payload -->
                <details class="border rounded p-2 bg-light-50">
                    <summary class="cursor-pointer font-weight-bold text-muted text-xs">
                        <i class="fas fa-code mr-1"></i> View Raw Audit Payload (JSON)
                    </summary>
                    <pre class="bg-white border rounded p-2 mt-2 mb-0 text-xs" id="modal-raw-json" style="max-height: 200px; overflow-y: auto;"></pre>
                </details>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden Single Delete Form -->
<form action="" method="POST" id="singleDeleteForm" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<!-- Hidden Bulk Delete Form -->
<form action="{{ route('audit.logs.bulk_destroy') }}" method="POST" id="bulkDeleteForm" style="display: none;">
    @csrf
    <div id="bulk-inputs-container"></div>
</form>
@endsection

@push('styles')
<style>
.bg-light-50 {
    background-color: #fbfcfd !important;
}
.shadow-xs {
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.cursor-pointer {
    cursor: pointer;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('#date_range').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#custom-date-row').slideDown(200);
        } else {
            $('#custom-date-row').slideUp(200);
            $('#date_from, #date_to').val('');
        }
    });

    function updateBulkState() {
        const checkedCount = $('.log-row-check:checked').length;
        const totalRows = $('.log-row-check').length;

        if (checkedCount > 0) {
            $('#bulk-selected-badge').show();
            $('#bulk-count').text(checkedCount);
            $('#btn-bulk-delete').show();
            $('#btn-bulk-count').text(checkedCount);
        } else {
            $('#bulk-selected-badge').hide();
            $('#btn-bulk-delete').hide();
        }

        $('#check-all-logs').prop('checked', totalRows > 0 && checkedCount === totalRows);
    }

    $('#check-all-logs').on('change', function() {
        $('.log-row-check').prop('checked', $(this).is(':checked'));
        updateBulkState();
    });

    $(document).on('change', '.log-row-check', function() {
        updateBulkState();
    });

    // Single Delete
    $('.btn-delete-single').on('click', function(e) {
        e.preventDefault();
        const id = $(this).data('id');
        const desc = $(this).data('desc');

        if (confirm(`Are you sure you want to permanently delete audit log record #${id} ("${desc}")?`)) {
            const form = $('#singleDeleteForm');
            form.attr('action', `/audit/logs/${id}`);
            form.submit();
        }
    });

    // Bulk Delete
    $('#btn-bulk-delete').on('click', function(e) {
        e.preventDefault();
        const checkedBoxes = $('.log-row-check:checked');
        const count = checkedBoxes.length;

        if (count === 0) return;

        if (confirm(`Are you sure you want to permanently delete the ${count} selected audit log record(s)? This action cannot be undone.`)) {
            let inputsHtml = '';
            checkedBoxes.each(function() {
                inputsHtml += `<input type="hidden" name="ids[]" value="${$(this).val()}">`;
            });

            $('#bulk-inputs-container').html(inputsHtml);
            $('#bulkDeleteForm').submit();
        }
    });

    function formatDisplayValue(val) {
        if (val === null || val === undefined || val === '') {
            return '<span class="text-muted font-italic">—</span>';
        }
        if (typeof val === 'boolean') {
            return val ? '<span class="badge badge-success">Yes</span>' : '<span class="badge badge-secondary">No</span>';
        }
        if (typeof val === 'object') {
            return `<pre class="mb-0 text-xs bg-light p-1 rounded">${JSON.stringify(val, null, 2)}</pre>`;
        }
        return `<strong>${String(val)}</strong>`;
    }

    function humanizeKey(str) {
        return str
            .replace(/_/g, ' ')
            .replace(/([A-Z])/g, ' $1')
            .replace(/^./, function(s){ return s.toUpperCase(); })
            .trim();
    }

    $('.btn-view-audit').on('click', function() {
        const id = $(this).data('id');
        const desc = $(this).data('description');
        const time = $(this).data('timestamp');
        const comp = $(this).data('component');
        const user = $(this).data('user-name');
        const empId = $(this).data('employee-id');
        const subjectId = $(this).data('subject-id');
        const payload = $(this).data('payload') || {};

        $('#modal-log-id').text(`#${id}`);
        $('#modal-desc').text(desc);
        $('#modal-time').text(time);
        $('#modal-comp').text(comp);
        $('#modal-user').text(user);
        $('#modal-emp-id').text(empId);
        $('#modal-record-id').text(subjectId);
        $('#modal-raw-json').text(JSON.stringify(payload, null, 2));

        const oldVals = payload.old || {};
        const newVals = payload.new || {};
        const allKeys = Array.from(new Set([...Object.keys(oldVals), ...Object.keys(newVals)]));

        let rowsHtml = '';
        let hasChanges = false;

        allKeys.forEach(function(k) {
            const oldV = oldVals[k];
            const newV = newVals[k];
            const isDifferent = JSON.stringify(oldV) !== JSON.stringify(newV);

            if (isDifferent || Object.keys(oldVals).length === 0) {
                hasChanges = true;
                rowsHtml += `
                    <tr>
                        <td class="font-weight-bold text-dark">${humanizeKey(k)}</td>
                        <td class="text-danger bg-light-50">${formatDisplayValue(oldV)}</td>
                        <td class="text-success bg-light-50">${formatDisplayValue(newV)}</td>
                    </tr>
                `;
            }
        });

        if (hasChanges) {
            $('#changes-table-body').html(rowsHtml);
            $('#changes-container').show();
        } else {
            $('#changes-container').hide();
        }

        // Check for extra keys like tests_added, tests_removed, etc.
        const ignoredKeys = ['old', 'new'];
        let extraHtml = '';
        Object.keys(payload).forEach(function(k) {
            if (!ignoredKeys.includes(k) && payload[k] !== null && payload[k] !== undefined) {
                extraHtml += `<div class="mb-1"><strong>${humanizeKey(k)}:</strong> ${formatDisplayValue(payload[k])}</div>`;
            }
        });

        if (extraHtml) {
            $('#extra-meta-body').html(extraHtml);
            $('#extra-meta-container').show();
        } else {
            $('#extra-meta-container').hide();
        }

        $('#auditDetailModal').modal('show');
    });
});
</script>
@endpush
