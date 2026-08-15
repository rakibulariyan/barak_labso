@extends('layouts.app')

@section('title', 'Leave Portal')
@section('page-title', 'Apply & Manage Leaves')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('portal.dashboard') }}">My Portal</a></li>
    <li class="breadcrumb-item active">Leave Management</li>
@endsection

@section('content')
<div class="row">
    <!-- Leave balances widgets -->
    @foreach($balances as $bal)
        <div class="col-md-4 col-sm-6">
            <div class="card card-outline card-info text-center py-2">
                <div class="card-body p-2">
                    <h6 class="font-weight-bold text-info mb-1">{{ $bal->leaveType->name }}</h6>
                    <div class="row">
                        <div class="col-6 border-right">
                            <span class="d-block text-xs text-muted">Allocated</span>
                            <span class="font-weight-bold" style="font-size: 1.2rem;">{{ $bal->allocated }}</span>
                        </div>
                        <div class="col-6">
                            <span class="d-block text-xs text-muted">Remaining</span>
                            <span class="font-weight-bold text-success" style="font-size: 1.2rem;">
                                {{ $bal->allocated - $bal->used }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row mt-3">
    <!-- Apply Leave Form -->
    <div class="col-md-5">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-paper-plane mr-2 text-primary"></i>Submit Leave Application</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('portal.leave.apply') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="form-group">
                        <label for="leave_type_id">Leave Type <span class="text-danger">*</span></label>
                        <select name="leave_type_id" id="leave_type_id" class="form-control" required>
                            <option value="">Select Leave Type</option>
                            @foreach($leaveTypes as $type)
                                <option value="{{ $type->id }}" data-req-file="{{ $type->requires_attachment ? 1 : 0 }}">
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="from_date">From Date <span class="text-danger">*</span></label>
                                <input type="date" name="from_date" id="from_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="to_date">To Date <span class="text-danger">*</span></label>
                                <input type="date" name="to_date" id="to_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reason">Reason / Statement <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Write leave statement details here..." required></textarea>
                    </div>

                    <div class="form-group" id="attachment_block" style="display: none;">
                        <label for="attachment">Upload Supporting Document/Certificate <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" id="attachment" class="form-control-file">
                        <small class="text-muted d-block mt-1">Medical certificate/Proof required (Max: 2MB)</small>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-check-circle mr-1"></i> Submit Application</button>
                </form>
            </div>
        </div>
    </div>

    <!-- My Leave Applications -->
    <div class="col-md-7">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>My Leave History</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Leave Type</th>
                            <th>Date Range</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $appl)
                            <tr>
                                <td>{{ $appl->leaveType->name }}</td>
                                <td>{{ $appl->from_date->format('d-M-Y') }} to {{ $appl->to_date->format('d-M-Y') }}</td>
                                <td>{{ $appl->total_days }}</td>
                                <td>
                                    @php
                                        $lbl = 'warning';
                                        if($appl->status === 'approved') $lbl = 'success';
                                        if($appl->status === 'rejected') $lbl = 'danger';
                                    @endphp
                                    <span class="badge badge-{{ $lbl }}">{{ ucfirst($appl->status) }}</span>
                                </td>
                                <td>{{ $appl->admin_remarks ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No leave applications logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#leave_type_id').change(function() {
        var selectedOpt = $(this).find('option:selected');
        var requiresFile = selectedOpt.data('req-file');
        
        if (requiresFile === 1) {
            $('#attachment_block').slideDown();
            $('#attachment').prop('required', true);
        } else {
            $('#attachment_block').slideUp();
            $('#attachment').prop('required', false);
        }
    });
});
</script>
@endpush
