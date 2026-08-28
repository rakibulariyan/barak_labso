@extends('layouts.app')

@section('title', 'My Leave')
@section('page-title', 'My Leave Portal')

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<!-- Policy Banner & Balance Widgets -->
@if(!$currentPolicy)
    <div class="alert alert-warning shadow-sm mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle fa-2x mr-3 text-warning"></i>
            <div>
                <h6 class="font-weight-bold mb-1">No Leave Policy Assigned</h6>
                <p class="mb-0 text-sm">You do not currently have an active leave policy assigned to your profile. Please contact human resources or your laboratory administrator.</p>
            </div>
        </div>
    </div>
@else
    <div class="card card-outline card-primary shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <span class="font-weight-bold text-dark text-sm">
                    <i class="fas fa-book-reader mr-1 text-primary"></i> Active Policy: <strong>{{ $currentPolicy->name }} (Year {{ $year }})</strong>
                </span>
                <span class="text-xs text-muted">
                    Pro-Rata: <strong>{{ $currentPolicy->is_pro_rata ? 'Enabled' : 'Standard' }}</strong>
                </span>
            </div>

            <div class="row">
                @forelse($balances as $bal)
                    <div class="col-md-4 col-sm-6 mb-3">
                        <div class="card shadow-none border bg-light h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                    <h6 class="font-weight-bold text-dark mb-0 text-sm">
                                        <i class="fas fa-umbrella-beach text-primary mr-1"></i> {{ $bal->leaveType->name ?? 'N/A' }}
                                    </h6>
                                    <span class="badge badge-light border text-xs">{{ $bal->leaveType->code ?? '' }}</span>
                                </div>
                                <div class="row text-xs text-muted text-center pt-1">
                                    <div class="col-4 border-right">
                                        <span class="d-block text-muted">Accrued</span>
                                        <strong class="text-dark font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->accrued) }}</strong>
                                    </div>
                                    <div class="col-4 border-right">
                                        <span class="d-block text-muted">Used</span>
                                        <strong class="text-danger font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->used) }}</strong>
                                    </div>
                                    <div class="col-4">
                                        <span class="d-block text-muted">Remaining</span>
                                        <strong class="text-success font-monospace" style="font-size: 0.95rem;">{{ \App\Services\LeaveBalanceService::formatDays($bal->remaining) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-muted text-sm py-2">No leave allocations found for current year.</div>
                @endforelse
            </div>
        </div>
    </div>
@endif

<div class="row">
    <!-- Apply Leave Form -->
    <div class="col-md-5 mb-4">
        <div class="card card-primary card-outline shadow-sm h-100">
            <div class="card-header bg-light py-3">
                <h5 class="m-0 font-weight-bold text-primary">
                    <i class="fas fa-paper-plane mr-2"></i> Submit Leave Request
                </h5>
            </div>
            <div class="card-body p-4">
                @if(!$currentPolicy)
                    <div class="text-center py-4 text-muted">
                        <i class="fas fa-lock fa-2x mb-2 text-secondary"></i>
                        <p class="text-sm mb-0">Leave requests are disabled until a policy is assigned.</p>
                    </div>
                @else
                    <form action="{{ route('portal.leave.apply') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="form-group">
                            <label for="leave_type_id" class="font-weight-bold text-sm">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type_id" id="leave_type_id" class="form-control" required>
                                <option value="">Select Leave Type</option>
                                @foreach($leaveTypes as $type)
                                    <option value="{{ $type->id }}" data-req-file="{{ $type->requires_attachment ? 1 : 0 }}">
                                        {{ $type->name }} ({{ $type->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="from_date" class="font-weight-bold text-sm">From Date <span class="text-danger">*</span></label>
                                    <input type="date" name="from_date" id="from_date" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="to_date" class="font-weight-bold text-sm">To Date <span class="text-danger">*</span></label>
                                    <input type="date" name="to_date" id="to_date" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="reason" class="font-weight-bold text-sm">Reason / Statement <span class="text-danger">*</span></label>
                            <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Specify reason for leave request..." required minlength="5"></textarea>
                        </div>

                        <div class="form-group" id="attachment_block" style="display: none;">
                            <label for="attachment" class="font-weight-bold text-sm">Upload Supporting Document</label>
                            <input type="file" name="attachment" id="attachment" class="form-control-file border p-2 rounded">
                            <small class="text-muted d-block mt-1">Medical certificate/Proof (PDF, JPG, PNG - Max: 3MB)</small>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold py-2 shadow-sm">
                            <i class="fas fa-paper-plane mr-1"></i> Submit Leave Request
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- My Leave Applications History -->
    <div class="col-md-7 mb-4">
        <div class="card card-outline card-success shadow-sm h-100">
            <div class="card-header bg-light py-3">
                <h5 class="m-0 font-weight-bold text-success">
                    <i class="fas fa-history mr-2"></i> My Leave Request History
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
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
                                    <td class="font-weight-600 align-middle">{{ $appl->leaveType->name ?? 'N/A' }}</td>
                                    <td class="align-middle">{{ $appl->from_date->format('d-M-Y') }} to {{ $appl->to_date->format('d-M-Y') }}</td>
                                    <td class="align-middle font-weight-bold font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($appl->total_days) }}</td>
                                    <td class="align-middle">
                                        @php
                                            $lbl = 'warning text-dark';
                                            if($appl->status === 'approved') $lbl = 'success';
                                            if($appl->status === 'rejected') $lbl = 'danger';
                                            if($appl->status === 'cancelled') $lbl = 'secondary';
                                        @endphp
                                        <span class="badge badge-{{ $lbl }} px-2 py-1 font-weight-bold">{{ ucfirst($appl->status) }}</span>
                                    </td>
                                    <td class="align-middle text-muted">{{ $appl->admin_remarks ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No leave requests submitted yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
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
        } else {
            $('#attachment_block').slideUp();
        }
    });
});
</script>
@endpush
