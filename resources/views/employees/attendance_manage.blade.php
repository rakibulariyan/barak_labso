@extends('layouts.app')

@section('title', 'Manage Attendance')
@section('page-title', 'Daily Attendance Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
    <li class="breadcrumb-item active">Manage Attendance</li>
@endsection

@section('content')
<div class="card card-primary card-outline mb-4">
    <div class="card-body">
        <form action="{{ route('attendance.manage') }}" method="GET" class="form-inline">
            <div class="form-group mr-3">
                <label for="date" class="mr-2 font-weight-bold">Select Date:</label>
                <input type="date" name="date" id="date" class="form-control" value="{{ $date }}">
            </div>
            
            <div class="form-group mr-3">
                <label for="department_id" class="mr-2 font-weight-bold">Department:</label>
                <select name="department_id" id="department_id" class="form-control">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ $departmentId == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter mr-1"></i> Filter</button>
        </form>
    </div>
</div>

<form action="{{ route('attendance.store') }}" method="POST">
    @csrf
    <input type="hidden" name="date" value="{{ $date }}">

    <div class="card card-outline card-success">
        <div class="card-header">
            <h5 class="m-0 font-weight-bold text-success">
                <i class="fas fa-calendar-check mr-2"></i> Marking for date: {{ date('d-M-Y', strtotime($date)) }}
            </h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Full Name</th>
                        <th>Department</th>
                        <th style="width: 200px;">Status</th>
                        <th style="width: 150px;">Check In</th>
                        <th style="width: 150px;">Check Out</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $att = $emp->attendances->first();
                            $statusId = $att ? $att->status_id : '';
                            $checkIn = $att ? $att->check_in : '';
                            $checkOut = $att ? $att->check_out : '';
                            $remarks = $att ? $att->remarks : '';
                        @endphp
                        <tr>
                            <td class="align-middle font-weight-bold">{{ $emp->user->employee_id }}</td>
                            <td class="align-middle">{{ $emp->full_name }}</td>
                            <td class="align-middle text-muted">{{ $emp->department->name ?? 'N/A' }}</td>
                            <td>
                                <select name="attendance[{{ $emp->id }}][status_id]" class="form-control status-select" required>
                                    <option value="">Select Status</option>
                                    @foreach($statuses as $st)
                                        <option value="{{ $st->id }}" {{ $statusId == $st->id ? 'selected' : '' }} data-counts-present="{{ $st->counts_as_present ? 1 : 0 }}">
                                            {{ $st->name }} ({{ $st->code }})
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="time" name="attendance[{{ $emp->id }}][check_in]" class="form-control check-in-input" value="{{ $checkIn ? date('H:i', strtotime($checkIn)) : '' }}">
                            </td>
                            <td>
                                <input type="time" name="attendance[{{ $emp->id }}][check_out]" class="form-control check-out-input" value="{{ $checkOut ? date('H:i', strtotime($checkOut)) : '' }}">
                            </td>
                            <td>
                                <input type="text" name="attendance[{{ $emp->id }}][remarks]" class="form-control" value="{{ $remarks }}" placeholder="Note">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No employees matching search filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->isNotEmpty())
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-success px-5 font-weight-bold"><i class="fas fa-save mr-1"></i> Save Attendance Changes</button>
            </div>
        @endif
    </div>
</form>
@endsection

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

    // Run trigger on page load
    $('.status-select').trigger('change');
});
</script>
@endpush
