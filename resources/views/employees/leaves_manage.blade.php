@extends('layouts.app')

@section('title', 'Leave Management')
@section('page-title', 'Staff Leave Requests')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
    <li class="breadcrumb-item active">Leave Requests</li>
@endsection

@section('content')
<div class="row">
    <!-- Pending Requests -->
    <div class="col-md-12">
        <div class="card card-warning card-outline mb-4">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-hourglass-half mr-2"></i>Pending Approval Requests</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Staff Name</th>
                            <th>Leave Type</th>
                            <th>Date Range</th>
                            <th>Total Days</th>
                            <th>Reason</th>
                            <th>Attachment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pending as $appl)
                            <tr>
                                <td class="align-middle font-weight-bold">{{ $appl->employee->user->employee_id ?? ($appl->employee->id ?? 'N/A') }}</td>
                                <td class="align-middle">{{ $appl->employee->full_name ?? 'N/A' }}</td>
                                <td class="align-middle"><span class="badge badge-info">{{ $appl->leaveType->name }}</span></td>
                                <td class="align-middle font-weight-bold">
                                    {{ $appl->from_date->format('d-M-Y') }} to {{ $appl->to_date->format('d-M-Y') }}
                                </td>
                                <td class="align-middle">{{ $appl->total_days }} Days</td>
                                <td class="align-middle">{{ $appl->reason }}</td>
                                <td class="align-middle">
                                    @if($appl->attachment)
                                        <a href="{{ asset('storage/' . $appl->attachment) }}" target="_blank" class="btn btn-xs btn-outline-secondary">
                                            <i class="fas fa-paperclip"></i> View file
                                        </a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-xs btn-success approve-btn" data-id="{{ $appl->id }}" data-toggle="modal" data-target="#processModal"><i class="fas fa-check"></i> Approve</button>
                                    <button class="btn btn-xs btn-danger reject-btn ml-1" data-id="{{ $appl->id }}" data-toggle="modal" data-target="#processModal"><i class="fas fa-times"></i> Reject</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No pending leave requests found in the queue.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Processed Requests History -->
    <div class="col-md-12">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-secondary"><i class="fas fa-history mr-2"></i>Processed Requests History</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th>Leave Type</th>
                            <th>Date Range</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Admin Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($processed as $appl)
                            <tr>
                                <td>{{ $appl->employee->full_name }}</td>
                                <td><span class="badge badge-info">{{ $appl->leaveType->name }}</span></td>
                                <td>{{ $appl->from_date->format('d-M-Y') }} to {{ $appl->to_date->format('d-M-Y') }}</td>
                                <td>{{ $appl->total_days }}</td>
                                <td>
                                    @php
                                        $badge = 'success';
                                        if($appl->status === 'rejected') $badge = 'danger';
                                        if($appl->status === 'cancelled') $badge = 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $badge }}">{{ ucfirst($appl->status) }}</span>
                                </td>
                                <td>{{ $appl->reviewer->name ?? 'System' }}</td>
                                <td>{{ $appl->admin_remarks ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No processed history found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Approve/Reject Process -->
<div class="modal fade" id="processModal" tabindex="-1" role="dialog" aria-labelledby="processModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="processForm" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="processModalLabel">Process Leave Application</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="admin_remarks">Admin Review Remarks/Reason</label>
                        <textarea name="admin_remarks" id="admin_remarks" rows="3" class="form-control" placeholder="Write remarks here..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Confirm Action</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.approve-btn').click(function() {
        var id = $(this).data('id');
        $('#processForm').attr('action', "{{ url('employees/leaves') }}/" + id + "/approve");
        $('#processModalLabel').text('Approve Leave Request');
        $('#submitBtn').removeClass('btn-danger').addClass('btn-success').text('Approve');
    });

    $('.reject-btn').click(function() {
        var id = $(this).data('id');
        $('#processForm').attr('action', "{{ url('employees/leaves') }}/" + id + "/reject");
        $('#processModalLabel').text('Reject Leave Request');
        $('#submitBtn').removeClass('btn-success').addClass('btn-danger').text('Reject');
    });
});
</script>
@endpush
