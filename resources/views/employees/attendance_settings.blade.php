@extends('layouts.app')

@section('title', 'Attendance Settings')
@section('page-title', 'Attendance Rules & Geofence Settings')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
    <li class="breadcrumb-item"><a href="{{ route('attendance.manage') }}">Attendance</a></li>
    <li class="breadcrumb-item active">Settings</li>
@endsection

@section('content')
<form action="{{ route('attendance.settings.update') }}" method="POST">
    @csrf

    <div class="row">
        <!-- 1. Office Location & Geofence Rules Card -->
        <div class="col-lg-6 mb-4">
            <div class="card card-outline card-primary shadow-sm h-100">
                <div class="card-header bg-light py-3">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-map-marked-alt mr-2"></i> Office GPS & Geofence Policy
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="alert alert-info text-xs mb-4">
                        <i class="fas fa-info-circle mr-1"></i>
                        Employees will be verified against these office coordinates when checking in or checking out via the employee portal.
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="office_latitude" class="font-weight-bold text-sm">Office Latitude <span class="text-danger">*</span></label>
                            <input type="number" step="0.000001" name="office_latitude" id="office_latitude" class="form-control font-monospace @error('office_latitude') is-invalid @enderror" value="{{ old('office_latitude', $settings['office_latitude']) }}" required>
                            @error('office_latitude')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="office_longitude" class="font-weight-bold text-sm">Office Longitude <span class="text-danger">*</span></label>
                            <input type="number" step="0.000001" name="office_longitude" id="office_longitude" class="form-control font-monospace @error('office_longitude') is-invalid @enderror" value="{{ old('office_longitude', $settings['office_longitude']) }}" required>
                            @error('office_longitude')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="mb-3 text-right">
                        <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" id="getCurrentLocationBtn">
                            <i class="fas fa-crosshairs mr-1"></i> Set to Current Device Location
                        </button>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="allowed_radius_meters" class="font-weight-bold text-sm">Allowed Geofence Radius (Meters) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="allowed_radius_meters" id="allowed_radius_meters" class="form-control font-monospace @error('allowed_radius_meters') is-invalid @enderror" value="{{ old('allowed_radius_meters', $settings['allowed_radius_meters']) }}" required min="10" max="5000">
                                <div class="input-group-append">
                                    <span class="input-group-text text-xs font-weight-bold">meters</span>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1">Recommended: 50 – 150 meters for clinic premises</small>
                            @error('allowed_radius_meters')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="max_gps_accuracy_meters" class="font-weight-bold text-sm">Max Acceptable GPS Accuracy <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="max_gps_accuracy_meters" id="max_gps_accuracy_meters" class="form-control font-monospace @error('max_gps_accuracy_meters') is-invalid @enderror" value="{{ old('max_gps_accuracy_meters', $settings['max_gps_accuracy_meters']) }}" required min="10" max="1000">
                                <div class="input-group-append">
                                    <span class="input-group-text text-xs font-weight-bold">meters</span>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1">Rejects weak cell tower or low-precision GPS signals</small>
                            @error('max_gps_accuracy_meters')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded border">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="require_location" name="require_location" value="1" {{ $settings['require_location'] ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-sm" for="require_location">
                                Require GPS Location for Attendance Marking
                            </label>
                            <small class="text-muted d-block">Blocks check-in/out if browser location permission is denied</small>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="enforce_geofence" name="enforce_geofence" value="1" {{ $settings['enforce_geofence'] ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-sm" for="enforce_geofence">
                                Enforce Geofence Restriction
                            </label>
                            <small class="text-muted d-block">Rejects check-in/out if employee distance exceeds the allowed radius</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Shift Schedules & Grace Period Card -->
        <div class="col-lg-6 mb-4">
            <div class="card card-outline card-success shadow-sm h-100">
                <div class="card-header bg-light py-3">
                    <h5 class="m-0 font-weight-bold text-success">
                        <i class="fas fa-business-time mr-2"></i> Work Schedules & Shift Rules
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="shift_start_time" class="font-weight-bold text-sm">Shift Start Time <span class="text-danger">*</span></label>
                            <input type="time" name="shift_start_time" id="shift_start_time" class="form-control font-monospace @error('shift_start_time') is-invalid @enderror" value="{{ old('shift_start_time', $settings['shift_start_time']) }}" required>
                            @error('shift_start_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="shift_end_time" class="font-weight-bold text-sm">Shift End Time <span class="text-danger">*</span></label>
                            <input type="time" name="shift_end_time" id="shift_end_time" class="form-control font-monospace @error('shift_end_time') is-invalid @enderror" value="{{ old('shift_end_time', $settings['shift_end_time']) }}" required>
                            @error('shift_end_time')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label for="grace_period_minutes" class="font-weight-bold text-sm">Grace Period <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="grace_period_minutes" id="grace_period_minutes" class="form-control font-monospace @error('grace_period_minutes') is-invalid @enderror" value="{{ old('grace_period_minutes', $settings['grace_period_minutes']) }}" required min="0" max="120">
                                <div class="input-group-append">
                                    <span class="input-group-text text-xs font-weight-bold">mins</span>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1">Arrival after grace is marked <strong>Late</strong></small>
                            @error('grace_period_minutes')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="half_day_hours" class="font-weight-bold text-sm">Half Day Hours <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.5" name="half_day_hours" id="half_day_hours" class="form-control font-monospace @error('half_day_hours') is-invalid @enderror" value="{{ old('half_day_hours', $settings['half_day_hours']) }}" required min="1" max="12">
                                <div class="input-group-append">
                                    <span class="input-group-text text-xs font-weight-bold">hours</span>
                                </div>
                            </div>
                            @error('half_day_hours')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="min_full_day_hours" class="font-weight-bold text-sm">Full Day Hours <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" step="0.5" name="min_full_day_hours" id="min_full_day_hours" class="form-control font-monospace @error('min_full_day_hours') is-invalid @enderror" value="{{ old('min_full_day_hours', $settings['min_full_day_hours']) }}" required min="1" max="16">
                                <div class="input-group-append">
                                    <span class="input-group-text text-xs font-weight-bold">hours</span>
                                </div>
                            </div>
                            @error('min_full_day_hours')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold text-sm d-block mb-2">Weekly Off Days</label>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                                <div class="custom-control custom-checkbox mr-3 mb-2">
                                    <input type="checkbox" class="custom-control-input" id="day_{{ $day }}" name="weekly_off_days[]" value="{{ $day }}" {{ in_array($day, $settings['weekly_off_days']) ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold text-sm" for="day_{{ $day }}">{{ $day }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-5">
        <div class="col-12 text-right">
            <a href="{{ route('attendance.manage') }}" class="btn btn-secondary px-4 mr-2">Cancel</a>
            <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm">
                <i class="fas fa-save mr-1"></i> Save Attendance Settings
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#getCurrentLocationBtn').click(function() {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }

        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Detecting...');

        navigator.geolocation.getCurrentPosition(
            function(pos) {
                $('#office_latitude').val(pos.coords.latitude.toFixed(6));
                $('#office_longitude').val(pos.coords.longitude.toFixed(6));
                btn.prop('disabled', false).html('<i class="fas fa-crosshairs mr-1"></i> Set to Current Device Location');
                alert('Updated coordinates to device GPS: ' + pos.coords.latitude.toFixed(6) + ', ' + pos.coords.longitude.toFixed(6));
            },
            function(err) {
                btn.prop('disabled', false).html('<i class="fas fa-crosshairs mr-1"></i> Set to Current Device Location');
                alert('Could not retrieve location: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
});
</script>
@endpush
