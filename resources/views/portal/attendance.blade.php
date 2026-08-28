@extends('layouts.app')

@section('title', 'My Attendance')
@section('page-title', 'My Attendance & Work Hours')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('portal.dashboard') }}">My Portal</a></li>
    <li class="breadcrumb-item active">My Attendance</li>
@endsection

@section('content')
<div class="row">
    <!-- Today's Live Attendance Hero Card -->
    <div class="col-lg-6 mb-4">
        <div class="card card-outline card-primary shadow-sm h-100">
            <div class="card-header bg-light d-flex justify-content-between align-items-center py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-clock mr-2"></i> Today's Attendance
                </h5>
                <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                    <i class="fas fa-calendar-day mr-1 text-primary"></i> {{ now()->format('l, d F Y') }}
                </span>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                @if($approvedLeaveToday)
                    <!-- On Leave Notice -->
                    <div class="text-center py-4">
                        <div class="mb-3 text-info">
                            <i class="fas fa-umbrella-beach fa-4x"></i>
                        </div>
                        <h4 class="font-weight-bold text-dark mb-1">On Approved Leave</h4>
                        <p class="text-muted mb-2">Leave Type: <strong class="text-info">{{ $approvedLeaveToday->leaveType->name }}</strong></p>
                        <span class="badge badge-info px-3 py-2 text-sm font-weight-bold">
                            <i class="fas fa-check-circle mr-1"></i> Authorized Leave for Today
                        </span>
                    </div>
                @else
                    @php
                        $isCheckedIn = $todayAttendance && $todayAttendance->check_in;
                        $isCheckedOut = $todayAttendance && $todayAttendance->check_out;
                    @endphp

                    <!-- Current State Display -->
                    <div class="row align-items-center mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Current Status</span>
                            @if(!$isCheckedIn)
                                <span class="badge badge-secondary px-3 py-2 text-sm font-weight-bold" id="live_status_badge">
                                    <i class="fas fa-circle mr-1 text-xs"></i> Not Checked In
                                </span>
                            @else
                                <span class="badge badge-{{ $todayAttendance->status->color ?? 'success' }} px-3 py-2 text-sm font-weight-bold" id="live_status_badge">
                                    <i class="fas fa-circle mr-1 text-xs"></i> {{ $todayAttendance->status->name ?? 'Present' }}
                                </span>
                            @endif
                        </div>
                        <div class="col-md-6 text-md-right">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Work Duration Today</span>
                            <h3 class="font-weight-bold text-primary mb-0 font-monospace" id="live_work_duration" style="letter-spacing: -0.5px;">
                                @if($isCheckedOut)
                                    {{ $todayAttendance->formatted_work_duration }}
                                @elseif($isCheckedIn)
                                    <span id="running_timer">00h 00m 00s</span>
                                @else
                                    00h 00m
                                @endif
                            </h3>
                        </div>
                    </div>

                    <!-- Timestamps Strip -->
                    <div class="p-3 bg-light rounded border mb-4">
                        <div class="row text-center">
                            <div class="col-6 border-right">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-sign-in-alt text-success mr-1"></i> Check In Time
                                </span>
                                <h5 class="font-weight-bold text-dark mb-0 font-monospace" id="display_check_in">
                                    {{ $isCheckedIn ? date('h:i A', strtotime($todayAttendance->check_in)) : '—' }}
                                </h5>
                                @if($isCheckedIn && $todayAttendance->check_in_distance_meters !== null)
                                    <small class="text-xs text-muted d-block mt-1">
                                        <i class="fas fa-map-marker-alt text-success mr-1"></i> {{ round($todayAttendance->check_in_distance_meters) }}m from office
                                    </small>
                                @endif
                            </div>
                            <div class="col-6">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-sign-out-alt text-danger mr-1"></i> Check Out Time
                                </span>
                                <h5 class="font-weight-bold text-dark mb-0 font-monospace" id="display_check_out">
                                    {{ $isCheckedOut ? date('h:i A', strtotime($todayAttendance->check_out)) : '—' }}
                                </h5>
                                @if($isCheckedOut && $todayAttendance->check_out_distance_meters !== null)
                                    <small class="text-xs text-muted d-block mt-1">
                                        <i class="fas fa-map-marker-alt text-success mr-1"></i> {{ round($todayAttendance->check_out_distance_meters) }}m from office
                                    </small>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Geolocation Notice & State Alerts -->
                    <div id="attendance_alert_box" class="alert alert-info text-xs mb-4" style="{{ $isCheckedOut ? 'display:none;' : '' }}">
                        <i class="fas fa-location-arrow mr-1 text-primary"></i>
                        <span>Browser GPS location will be captured during Check-In/Check-Out to verify office geofence proximity (Max {{ $attendanceSettings['allowed_radius_meters'] }}m).</span>
                    </div>

                    <!-- Action Controls -->
                    <div class="text-center" id="action_buttons_container">
                        @if(!$isCheckedIn)
                            <button type="button" class="btn btn-success btn-lg px-5 font-weight-bold shadow-sm" id="checkInBtn">
                                <i class="fas fa-sign-in-alt mr-2"></i> Check In Now
                            </button>
                        @elseif(!$isCheckedOut)
                            <button type="button" class="btn btn-danger btn-lg px-5 font-weight-bold shadow-sm" id="checkOutBtn">
                                <i class="fas fa-sign-out-alt mr-2"></i> Check Out
                            </button>
                        @else
                            <div class="alert alert-success font-weight-bold mb-0 text-sm">
                                <i class="fas fa-check-circle mr-2"></i> Today's Attendance Session Completed
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Monthly Summary Metric Widgets -->
    <div class="col-lg-6 mb-4">
        <div class="card card-outline card-info shadow-sm h-100">
            <div class="card-header bg-light py-3">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-chart-pie mr-2 text-info"></i> {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }} Summary
                </h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="row">
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Present Days</span>
                            <h4 class="font-weight-bold text-success mb-0">{{ $stats['present'] }}</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Late Marks</span>
                            <h4 class="font-weight-bold text-warning mb-0">{{ $stats['late'] }}</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Half Days</span>
                            <h4 class="font-weight-bold text-info mb-0">{{ $stats['half_day'] }}</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Absent Days</span>
                            <h4 class="font-weight-bold text-danger mb-0">{{ $stats['absent'] }}</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Approved Leaves</span>
                            <h4 class="font-weight-bold text-primary mb-0">{{ $stats['leave'] }}</h4>
                        </div>
                    </div>
                    <div class="col-6 col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border text-center">
                            <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Total Hours</span>
                            <h4 class="font-weight-bold text-dark mb-0 font-monospace" style="font-size: 1.25rem;">
                                {{ floor($stats['total_minutes'] / 60) }}h {{ $stats['total_minutes'] % 60 }}m
                            </h4>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-light rounded border mt-2">
                    <h6 class="font-weight-bold text-xs text-uppercase text-muted mb-2">Shift Policy Quick Guide</h6>
                    <div class="d-flex flex-wrap justify-content-between text-xs text-muted">
                        <span><i class="fas fa-clock text-primary mr-1"></i> Shift: <strong>{{ date('h:i A', strtotime($attendanceSettings['shift_start_time'])) }} – {{ date('h:i A', strtotime($attendanceSettings['shift_end_time'])) }}</strong></span>
                        <span><i class="fas fa-hourglass-half text-warning mr-1"></i> Grace: <strong>{{ $attendanceSettings['grace_period_minutes'] }} mins</strong></span>
                        <span><i class="fas fa-map-pin text-success mr-1"></i> Radius: <strong>{{ $attendanceSettings['allowed_radius_meters'] }}m</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Attendance History Table -->
<div class="card card-outline card-primary shadow-sm mb-4">
    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center py-3">
        <h5 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-history mr-2 text-primary"></i> Monthly Attendance History
        </h5>
        
        <!-- Month / Year Selector -->
        <form action="{{ route('portal.attendance') }}" method="GET" class="form-inline mt-2 mt-md-0">
            <div class="form-group mr-2 mb-0">
                <select name="month" id="month" class="form-control form-control-sm">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ sprintf('%02d', $m) }}" {{ $month == sprintf('%02d', $m) ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endfor
                </select>
            </div>
            <div class="form-group mr-2 mb-0">
                <select name="year" id="year" class="form-control form-control-sm">
                    @for($y = date('Y') - 2; $y <= date('Y'); $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3">
                <i class="fas fa-filter mr-1"></i> View Log
            </button>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                <thead class="bg-light">
                    <tr>
                        <th style="width: 140px;">Date</th>
                        <th style="width: 130px;">Status</th>
                        <th>Check In</th>
                        <th>Check Out</th>
                        <th>Work Hours</th>
                        <th>Source</th>
                        <th>Remarks / Correction</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attendances as $att)
                        <tr>
                            <td class="font-weight-600 align-middle">{{ $att->date->format('d-M-Y') }} ({{ $att->date->format('D') }})</td>
                            <td class="align-middle">
                                <span class="badge badge-{{ $att->status->color ?? 'secondary' }} px-2 py-1 font-weight-bold">
                                    <i class="fas fa-circle mr-1" style="font-size: 0.55rem; vertical-align: middle;"></i> {{ $att->status->name }}
                                </span>
                            </td>
                            <td class="align-middle font-monospace">
                                {{ $att->check_in ? date('h:i A', strtotime($att->check_in)) : '—' }}
                                @if($att->check_in_distance_meters !== null)
                                    <small class="text-muted d-block text-xs">GPS: {{ round($att->check_in_distance_meters) }}m</small>
                                @endif
                            </td>
                            <td class="align-middle font-monospace">
                                {{ $att->check_out ? date('h:i A', strtotime($att->check_out)) : '—' }}
                                @if($att->check_out_distance_meters !== null)
                                    <small class="text-muted d-block text-xs">GPS: {{ round($att->check_out_distance_meters) }}m</small>
                                @endif
                            </td>
                            <td class="align-middle font-weight-bold text-primary font-monospace">
                                {{ $att->formatted_work_duration }}
                            </td>
                            <td class="align-middle">
                                @if($att->source === 'admin')
                                    <span class="badge badge-light border text-warning font-weight-bold">
                                        <i class="fas fa-user-shield mr-1"></i> Admin
                                    </span>
                                @elseif($att->source === 'system')
                                    <span class="badge badge-light border text-secondary">
                                        <i class="fas fa-robot mr-1"></i> System
                                    </span>
                                @else
                                    <span class="badge badge-light border text-success">
                                        <i class="fas fa-mobile-alt mr-1"></i> Portal
                                    </span>
                                @endif
                            </td>
                            <td class="align-middle text-muted">
                                @if($att->correction_reason)
                                    <span class="text-danger font-weight-bold d-block text-xs">
                                        <i class="fas fa-edit mr-1"></i> Corrected: {{ $att->correction_reason }}
                                    </span>
                                @endif
                                {{ $att->remarks ?: ($att->correction_reason ? '' : '—') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No attendance records logged for {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.font-monospace { font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }
.font-weight-600 { font-weight: 600; }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const checkInUrl = "{{ route('portal.attendance.checkin') }}";
    const checkOutUrl = "{{ route('portal.attendance.checkout') }}";
    const csrfToken = "{{ csrf_token() }}";

    // Running Work Duration Timer
    @if($todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out && $todayAttendance->date->isToday())
        const checkInTimestamp = new Date("{{ $todayAttendance->date->format('Y-m-d') }}T{{ $todayAttendance->check_in }}").getTime();

        function updateRunningTimer() {
            const now = new Date().getTime();
            const diff = Math.max(0, now - checkInTimestamp);
            const hours = Math.floor(diff / (1000 * 60 * 60));
            const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((diff % (1000 * 60)) / 1000);

            const pad = (n) => String(n).padStart(2, '0');
            $('#running_timer').text(`${pad(hours)}h ${pad(minutes)}m ${pad(seconds)}s`);
        }

        updateRunningTimer();
        setInterval(updateRunningTimer, 1000);
    @endif

    // Helper: Acquire GPS location
    function acquireLocation(callback) {
        if (!navigator.geolocation) {
            alert("Geolocation is not supported by your web browser.");
            return;
        }

        const options = {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        };

        navigator.geolocation.getCurrentPosition(
            function(position) {
                callback({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                    accuracy: position.coords.accuracy
                });
            },
            function(error) {
                let msg = "Unable to retrieve GPS location. ";
                if (error.code === error.PERMISSION_DENIED) {
                    msg += "Location permission was denied. Location access is required to mark attendance.";
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    msg += "Location information is unavailable. Please check your device GPS.";
                } else if (error.code === error.TIMEOUT) {
                    msg += "Location request timed out. Please try again.";
                }
                alert(msg);
            },
            options
        );
    }

    // Check In Button Handler
    $('#checkInBtn').click(function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Acquiring Location...');

        acquireLocation(function(coords) {
            btn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Verifying...');
            $.ajax({
                url: checkInUrl,
                type: 'POST',
                data: {
                    _token: csrfToken,
                    latitude: coords.latitude,
                    longitude: coords.longitude,
                    accuracy: coords.accuracy
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        window.location.reload();
                    } else {
                        alert(response.message);
                        btn.prop('disabled', false).html('<i class="fas fa-sign-in-alt mr-2"></i> Check In Now');
                    }
                },
                error: function(xhr) {
                    const err = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to record check-in. Please try again.';
                    alert(err);
                    btn.prop('disabled', false).html('<i class="fas fa-sign-in-alt mr-2"></i> Check In Now');
                }
            });
        });
    });

    // Check Out Button Handler
    $('#checkOutBtn').click(function() {
        const btn = $(this);
        if (!confirm("Are you sure you want to Check Out and conclude your attendance for today?")) {
            return;
        }

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Acquiring Location...');

        acquireLocation(function(coords) {
            btn.html('<i class="fas fa-spinner fa-spin mr-2"></i> Verifying...');
            $.ajax({
                url: checkOutUrl,
                type: 'POST',
                data: {
                    _token: csrfToken,
                    latitude: coords.latitude,
                    longitude: coords.longitude,
                    accuracy: coords.accuracy
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        window.location.reload();
                    } else {
                        alert(response.message);
                        btn.prop('disabled', false).html('<i class="fas fa-sign-out-alt mr-2"></i> Check Out');
                    }
                },
                error: function(xhr) {
                    const err = xhr.responseJSON ? xhr.responseJSON.message : 'Failed to record check-out. Please try again.';
                    alert(err);
                    btn.prop('disabled', false).html('<i class="fas fa-sign-out-alt mr-2"></i> Check Out');
                }
            });
        });
    });
});
</script>
@endpush
