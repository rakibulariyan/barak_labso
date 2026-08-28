@extends('layouts.app')

@section('title', 'Attendance Management')
@section('page-title', 'Daily Attendance Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
    <li class="breadcrumb-item active">Attendance Management</li>
@endsection

@section('content')
<!-- 1. Real-Time Summary Metric Cards -->
<div class="row mb-3">
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-user-check text-success mr-1"></i> Present
            </span>
            <h4 class="font-weight-bold text-success mb-0">{{ $summary['present'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-user-clock text-warning mr-1"></i> Late
            </span>
            <h4 class="font-weight-bold text-warning mb-0">{{ $summary['late'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-adjust text-info mr-1"></i> Half Day
            </span>
            <h4 class="font-weight-bold text-info mb-0">{{ $summary['half_day'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-user-times text-danger mr-1"></i> Absent
            </span>
            <h4 class="font-weight-bold text-danger mb-0">{{ $summary['absent'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-umbrella-beach text-primary mr-1"></i> On Leave
            </span>
            <h4 class="font-weight-bold text-primary mb-0">{{ $summary['leave'] }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2 mb-2">
        <div class="p-3 bg-white rounded border shadow-sm text-center">
            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                <i class="fas fa-exclamation-triangle text-secondary mr-1"></i> Missing Out
            </span>
            <h4 class="font-weight-bold text-secondary mb-0">{{ $summary['missing_checkout'] }}</h4>
        </div>
    </div>
</div>

<!-- 2. Filter Bar -->
<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-body p-3">
        <form action="{{ route('attendance.manage') }}" method="GET" class="form-row align-items-center">
            <div class="col-md-3 mb-2 mb-md-0">
                <label for="date" class="text-xs font-weight-bold text-muted mb-1 d-block">Attendance Date</label>
                <input type="date" name="date" id="date" class="form-control form-control-sm" value="{{ $date }}">
            </div>
            
            <div class="col-md-3 mb-2 mb-md-0">
                <label for="department_id" class="text-xs font-weight-bold text-muted mb-1 d-block">Department</label>
                <select name="department_id" id="department_id" class="form-control form-control-sm">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $departmentId == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 mb-2 mb-md-0">
                <label for="employee_id" class="text-xs font-weight-bold text-muted mb-1 d-block">Employee</label>
                <select name="employee_id" id="employee_id" class="form-control form-control-sm">
                    <option value="">All Staff</option>
                    @foreach($allEmployees as $empOpt)
                        <option value="{{ $empOpt->id }}" {{ $employeeId == $empOpt->id ? 'selected' : '' }}>
                            {{ $empOpt->user->employee_id }} - {{ $empOpt->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 mb-2 mb-md-0">
                <label for="status_id" class="text-xs font-weight-bold text-muted mb-1 d-block">Status Filter</label>
                <select name="status_id" id="status_id" class="form-control form-control-sm">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->id }}" {{ $statusId == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-2 text-md-right mt-3 mt-md-0 d-flex align-items-end justify-content-end gap-1">
                <button type="submit" class="btn btn-primary btn-sm px-3 font-weight-bold mr-1">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('attendance.manage') }}" class="btn btn-outline-secondary btn-sm px-2 font-weight-bold" title="Reset Filters">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- 3. Attendance Records Table -->
<form action="{{ route('attendance.store') }}" method="POST" id="bulkAttendanceForm">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">

    <div class="card card-outline card-success shadow-sm mb-4">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center py-3">
            <h5 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-calendar-check mr-2 text-success"></i> Daily Log for {{ date('d-M-Y', strtotime($date)) }}
            </h5>
            <div>
                <a href="{{ route('attendance.settings') }}" class="btn btn-outline-info btn-xs px-2 py-1 font-weight-bold mr-2">
                    <i class="fas fa-cog mr-1"></i> Settings
                </a>
                <button type="submit" class="btn btn-success btn-xs px-3 py-1 font-weight-bold shadow-sm">
                    <i class="fas fa-save mr-1"></i> Quick Save Changes
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 100px;">Employee ID</th>
                            <th>Employee Name</th>
                            <th>Department</th>
                            <th style="width: 170px;">Status</th>
                            <th style="width: 120px;">Check In</th>
                            <th style="width: 120px;">Check Out</th>
                            <th>Work Hours</th>
                            <th>Source</th>
                            <th>Location / GPS</th>
                            <th style="width: 100px;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $emp)
                            @php
                                $att = $emp->attendances->first();
                                $leave = $emp->leaveApplications->first();
                                $statusId = $att ? $att->status_id : ($leave ? ($statuses->where('code', 'L')->first()->id ?? '') : '');
                                $checkIn = $att ? $att->check_in : '';
                                $checkOut = $att ? $att->check_out : '';
                                $remarks = $att ? $att->remarks : '';
                                $source = $att ? $att->source : ($leave ? 'system' : 'system');
                            @endphp
                            <tr>
                                <td class="align-middle font-weight-bold text-primary font-monospace">
                                    {{ $emp->user->employee_id }}
                                </td>
                                <td class="align-middle font-weight-600">
                                    {{ $emp->full_name }}
                                </td>
                                <td class="align-middle text-muted">
                                    {{ $emp->department->name ?? 'N/A' }}
                                </td>
                                <td class="align-middle">
                                    <select name="attendance[{{ $emp->id }}][status_id]" class="form-control form-control-sm font-weight-bold status-select" required>
                                        <option value="">Select Status</option>
                                        @foreach($statuses as $st)
                                            <option value="{{ $st->id }}" {{ $statusId == $st->id ? 'selected' : '' }} data-counts-present="{{ $st->counts_as_present ? 1 : 0 }}">
                                                {{ $st->name }} ({{ $st->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="align-middle">
                                    <input type="time" name="attendance[{{ $emp->id }}][check_in]" class="form-control form-control-sm check-in-input font-monospace" value="{{ $checkIn ? date('H:i', strtotime($checkIn)) : '' }}">
                                </td>
                                <td class="align-middle">
                                    <input type="time" name="attendance[{{ $emp->id }}][check_out]" class="form-control form-control-sm check-out-input font-monospace" value="{{ $checkOut ? date('H:i', strtotime($checkOut)) : '' }}">
                                </td>
                                <td class="align-middle font-weight-bold font-monospace text-primary">
                                    {{ $att ? $att->formatted_work_duration : '—' }}
                                </td>
                                <td class="align-middle">
                                    @if($source === 'employee')
                                        <span class="badge badge-light border text-success font-weight-bold">
                                            <i class="fas fa-mobile-alt mr-1"></i> Employee
                                        </span>
                                    @elseif($source === 'admin')
                                        <span class="badge badge-light border text-warning font-weight-bold">
                                            <i class="fas fa-user-shield mr-1"></i> Admin
                                        </span>
                                    @else
                                        <span class="badge badge-light border text-secondary font-weight-bold">
                                            <i class="fas fa-robot mr-1"></i> System
                                        </span>
                                    @endif
                                </td>
                                <td class="align-middle">
                                    @if($att && ($att->check_in_latitude || $att->check_out_latitude))
                                        @if($att->check_in_is_within_radius)
                                            <span class="badge badge-success px-2 py-1 font-weight-bold" title="Within Office Radius">
                                                <i class="fas fa-check-circle mr-1"></i> Within Office
                                            </span>
                                        @else
                                            <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" title="Outside Configured Geofence">
                                                <i class="fas fa-exclamation-triangle mr-1"></i> Outside Office
                                            </span>
                                        @endif
                                        @if($att->check_in_distance_meters !== null)
                                            <small class="text-muted d-block text-xs mt-1">{{ round($att->check_in_distance_meters) }}m</small>
                                        @endif
                                    @else
                                        <span class="text-muted text-xs">
                                            <i class="fas fa-minus text-muted mr-1"></i> Not Captured
                                        </span>
                                    @endif
                                </td>
                                <td class="align-middle text-center">
                                    <div class="btn-group btn-group-xs">
                                        @if($att && ($att->check_in_latitude || $att->check_out_latitude))
                                            <button type="button" class="btn btn-outline-info btn-xs inspect-location-btn" 
                                                    data-toggle="modal" data-target="#locationModal"
                                                    data-employee="{{ $emp->full_name }}"
                                                    data-empid="{{ $emp->user->employee_id }}"
                                                    data-inlat="{{ $att->check_in_latitude }}"
                                                    data-inlon="{{ $att->check_in_longitude }}"
                                                    data-inacc="{{ $att->check_in_accuracy }}"
                                                    data-indist="{{ $att->check_in_distance_meters }}"
                                                    data-outlat="{{ $att->check_out_latitude }}"
                                                    data-outlon="{{ $att->check_out_longitude }}"
                                                    data-outacc="{{ $att->check_out_accuracy }}"
                                                    data-outdist="{{ $att->check_out_distance_meters }}"
                                                    title="Inspect GPS Location">
                                                <i class="fas fa-map-marked-alt"></i>
                                            </button>
                                        @endif
                                        @if($att)
                                            <button type="button" class="btn btn-outline-warning btn-xs correct-attendance-btn"
                                                    data-toggle="modal" data-target="#correctionModal"
                                                    data-url="{{ route('attendance.correct', $att->id) }}"
                                                    data-employee="{{ $emp->full_name }}"
                                                    data-empid="{{ $emp->user->employee_id }}"
                                                    data-date="{{ date('d-M-Y', strtotime($date)) }}"
                                                    data-status="{{ $att->status_id }}"
                                                    data-in="{{ $att->check_in ? date('H:i', strtotime($att->check_in)) : '' }}"
                                                    data-out="{{ $att->check_out ? date('H:i', strtotime($att->check_out)) : '' }}"
                                                    data-reason="{{ $att->correction_reason }}"
                                                    title="Correct Attendance Record">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">No employees matching search filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($employees->isNotEmpty())
            <div class="card-footer bg-light d-flex justify-content-between align-items-center">
                <span class="text-xs text-muted">Showing {{ $employees->count() }} employee records for {{ date('d-M-Y', strtotime($date)) }}</span>
                <button type="submit" class="btn btn-success px-4 font-weight-bold">
                    <i class="fas fa-save mr-1"></i> Save Changes
                </button>
            </div>
        @endif
    </div>
</form>

<!-- Modal: Inspect GPS Location -->
<div class="modal fade" id="locationModal" tabindex="-1" role="dialog" aria-labelledby="locationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-info text-white py-3">
                <h5 class="modal-title font-weight-bold" id="locationModalLabel">
                    <i class="fas fa-map-marked-alt mr-2"></i> Attendance GPS Location Details
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 border-bottom pb-2">
                    <h6 class="font-weight-bold text-dark mb-0" id="loc_emp_name"></h6>
                    <span class="text-xs text-muted">ID: <span id="loc_emp_id"></span></span>
                </div>

                <!-- Check In Location Details -->
                <div class="p-3 bg-light rounded border mb-3">
                    <h6 class="font-weight-bold text-xs text-uppercase text-success mb-2">
                        <i class="fas fa-sign-in-alt mr-1"></i> Check In Location
                    </h6>
                    <div id="check_in_loc_details" class="text-xs">
                        <p class="mb-1"><strong>Coordinates:</strong> <span id="loc_in_coords" class="font-monospace"></span></p>
                        <p class="mb-1"><strong>GPS Accuracy:</strong> <span id="loc_in_acc"></span></p>
                        <p class="mb-2"><strong>Distance from Office:</strong> <span id="loc_in_dist" class="font-weight-bold"></span></p>
                        <a href="#" target="_blank" id="loc_in_map_link" class="btn btn-xs btn-outline-success font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> View on Google Maps
                        </a>
                    </div>
                </div>

                <!-- Check Out Location Details -->
                <div class="p-3 bg-light rounded border" id="checkout_loc_box" style="display: none;">
                    <h6 class="font-weight-bold text-xs text-uppercase text-danger mb-2">
                        <i class="fas fa-sign-out-alt mr-1"></i> Check Out Location
                    </h6>
                    <div id="check_out_loc_details" class="text-xs">
                        <p class="mb-1"><strong>Coordinates:</strong> <span id="loc_out_coords" class="font-monospace"></span></p>
                        <p class="mb-1"><strong>GPS Accuracy:</strong> <span id="loc_out_acc"></span></p>
                        <p class="mb-2"><strong>Distance from Office:</strong> <span id="loc_out_dist" class="font-weight-bold"></span></p>
                        <a href="#" target="_blank" id="loc_out_map_link" class="btn btn-xs btn-outline-danger font-weight-bold">
                            <i class="fas fa-external-link-alt mr-1"></i> View on Google Maps
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Correct Attendance Record -->
<div class="modal fade" id="correctionModal" tabindex="-1" role="dialog" aria-labelledby="correctionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="" method="POST" id="correctionForm">
            @csrf
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning py-3">
                    <h5 class="modal-title font-weight-bold text-dark" id="correctionModalLabel">
                        <i class="fas fa-edit mr-2"></i> Correct Attendance Record
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded border mb-3">
                        <h6 class="font-weight-bold text-dark mb-1" id="corr_emp_name"></h6>
                        <div class="text-xs text-muted">
                            <span>ID: <strong id="corr_emp_id"></strong></span> • 
                            <span>Date: <strong id="corr_date"></strong></span>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="corr_status" class="font-weight-bold text-xs text-uppercase text-muted">Status <span class="text-danger">*</span></label>
                        <select name="status_id" id="corr_status" class="form-control form-control-sm font-weight-bold" required>
                            @foreach($statuses as $st)
                                <option value="{{ $st->id }}">{{ $st->name }} ({{ $st->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-6">
                            <label for="corr_in" class="font-weight-bold text-xs text-uppercase text-muted">Check In Time</label>
                            <input type="time" name="check_in" id="corr_in" class="form-control form-control-sm font-monospace">
                        </div>
                        <div class="col-6">
                            <label for="corr_out" class="font-weight-bold text-xs text-uppercase text-muted">Check Out Time</label>
                            <input type="time" name="check_out" id="corr_out" class="form-control form-control-sm font-monospace">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="corr_reason" class="font-weight-bold text-xs text-uppercase text-danger">Correction Reason (Mandatory Audit Note) <span class="text-danger">*</span></label>
                        <textarea name="correction_reason" id="corr_reason" rows="3" class="form-control form-control-sm" placeholder="Explain the reason for manual administrative correction (e.g. Device issue, forgot to punch, manager approval...)" required minlength="5"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-4 font-weight-bold text-dark">Save Correction</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
.font-monospace { font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
.font-weight-600 { font-weight: 600; }
.btn-group-xs > .btn, .btn-xs {
    padding: .2rem .4rem;
    font-size: .75rem;
    line-height: 1.2;
    border-radius: .2rem;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Dynamic field toggle: disable check in/out if status does not count as present
    $('.status-select').change(function() {
        var row = $(this).closest('tr');
        var selectedOpt = $(this).find('option:selected');
        var countsPresent = selectedOpt.data('counts-present');
        
        if (countsPresent === 0) {
            row.find('.check-in-input, .check-out-input').val('').prop('disabled', true);
        } else {
            row.find('.check-in-input, .check-out-input').prop('disabled', false);
        }
    });

    // Inspect Location Modal populate
    $('.inspect-location-btn').click(function() {
        var btn = $(this);
        $('#loc_emp_name').text(btn.data('employee'));
        $('#loc_emp_id').text(btn.data('empid'));

        var inLat = btn.data('inlat');
        var inLon = btn.data('inlon');
        var inAcc = btn.data('inacc');
        var inDist = btn.data('indist');

        if (inLat && inLon) {
            $('#loc_in_coords').text(inLat + ', ' + inLon);
            $('#loc_in_acc').text(inAcc ? inAcc + ' meters' : 'N/A');
            $('#loc_in_dist').text(inDist !== '' ? Math.round(inDist) + ' meters' : 'N/A');
            $('#loc_in_map_link').attr('href', 'https://maps.google.com/?q=' + inLat + ',' + inLon);
            $('#check_in_loc_details').show();
        } else {
            $('#check_in_loc_details').html('<span class="text-muted">No Check-In GPS coordinates captured.</span>');
        }

        var outLat = btn.data('outlat');
        var outLon = btn.data('outlon');
        var outAcc = btn.data('outacc');
        var outDist = btn.data('outdist');

        if (outLat && outLon) {
            $('#loc_out_coords').text(outLat + ', ' + outLon);
            $('#loc_out_acc').text(outAcc ? outAcc + ' meters' : 'N/A');
            $('#loc_out_dist').text(outDist !== '' ? Math.round(outDist) + ' meters' : 'N/A');
            $('#loc_out_map_link').attr('href', 'https://maps.google.com/?q=' + outLat + ',' + outLon);
            $('#checkout_loc_box').show();
        } else {
            $('#checkout_loc_box').hide();
        }
    });

    // Correct Attendance Modal populate
    $('.correct-attendance-btn').click(function() {
        var btn = $(this);
        $('#correctionForm').attr('action', btn.data('url'));
        $('#corr_emp_name').text(btn.data('employee'));
        $('#corr_emp_id').text(btn.data('empid'));
        $('#corr_date').text(btn.data('date'));
        $('#corr_status').val(btn.data('status'));
        $('#corr_in').val(btn.data('in'));
        $('#corr_out').val(btn.data('out'));
        $('#corr_reason').val('');
    });
});
</script>
@endpush
