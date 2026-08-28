@extends('layouts.app')

@section('title', 'My Leave')
@section('page-title', 'My Leave Portal')

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<!-- Top Policy & Action Header -->
@if(!$currentPolicy)
    <div class="alert alert-warning shadow-sm mb-4">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle fa-2x mr-3 text-warning"></i>
            <div>
                <h6 class="font-weight-bold mb-1">No Leave Policy Assigned</h6>
                <p class="mb-0 text-sm">Your account does not currently have an active leave policy. Please contact human resources or your laboratory administrator.</p>
            </div>
        </div>
    </div>
@else
    <div class="card card-outline card-primary shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div class="mb-2 mb-md-0">
                    <div class="d-flex align-items-center mb-1">
                        <h4 class="font-weight-bold text-dark mb-0 mr-2">My Leave Portal</h4>
                        <span class="badge badge-light border text-primary font-weight-bold px-2 py-1">
                            <i class="fas fa-book-reader mr-1"></i> {{ $currentPolicy->name }}
                        </span>
                    </div>
                    <div class="text-xs text-muted">
                        <span class="mr-3"><i class="fas fa-calendar-alt text-info mr-1"></i> Leave Year: <strong>{{ $year }}</strong></span>
                        <span><i class="fas fa-percent text-success mr-1"></i> Pro-Rata Allocation: <strong>{{ $currentPolicy->is_pro_rata ? 'Enabled' : 'Disabled' }}</strong></span>
                    </div>
                </div>

                <div>
                    <button type="button" class="btn btn-primary font-weight-bold px-4 py-2 shadow-sm" data-toggle="modal" data-target="#applyLeaveModal">
                        <i class="fas fa-paper-plane mr-2"></i> Apply for Leave
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Current Leave Balances Cards -->
    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-3 pb-2 border-bottom" style="letter-spacing: 0.5px;">
        <i class="fas fa-umbrella-beach mr-1"></i> Current Leave Balances — {{ $year }}
    </h6>
    <div class="row mb-4">
        @forelse($balances as $bal)
            <div class="col-md-6 col-lg-4 mb-3">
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
            <div class="col-12 text-muted text-sm py-2">No leave allocations found for current policy year.</div>
        @endforelse
    </div>
@endif

<!-- My Leave Request History -->
<div class="card card-outline card-success shadow-sm mb-4">
    <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-history mr-2 text-success"></i> My Leave Request History
        </h5>
        @if($currentPolicy)
            <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" data-toggle="modal" data-target="#applyLeaveModal">
                <i class="fas fa-plus mr-1"></i> New Request
            </button>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                <thead class="bg-light">
                    <tr>
                        <th>Leave Type</th>
                        <th>Date Range</th>
                        <th style="width: 120px;">Total Days</th>
                        <th style="width: 130px;">Status</th>
                        <th>Reason / Remarks</th>
                        <th style="width: 140px;">Applied On</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applications as $appl)
                        <tr>
                            <td class="font-weight-600 align-middle">
                                {{ $appl->leaveType->name ?? 'N/A' }}
                                <span class="badge badge-light border text-xs ml-1">{{ $appl->leaveType->code ?? '' }}</span>
                            </td>
                            <td class="align-middle">
                                <i class="far fa-calendar-alt text-muted mr-1"></i>
                                {{ $appl->from_date->format('d-M-Y') }} 
                                @if(!$appl->from_date->isSameDay($appl->to_date))
                                    <span class="text-muted">to</span> {{ $appl->to_date->format('d-M-Y') }}
                                @endif
                            </td>
                            <td class="align-middle font-weight-bold font-monospace text-primary">
                                {{ \App\Services\LeaveBalanceService::formatDays($appl->total_days) }}
                            </td>
                            <td class="align-middle">
                                @php
                                    $lbl = 'warning text-dark';
                                    if($appl->status === 'approved') $lbl = 'success';
                                    if($appl->status === 'rejected') $lbl = 'danger';
                                    if($appl->status === 'cancelled') $lbl = 'secondary';
                                @endphp
                                <span class="badge badge-{{ $lbl }} px-2 py-1 font-weight-bold text-uppercase" style="letter-spacing: 0.5px;">
                                    {{ ucfirst($appl->status) }}
                                </span>
                            </td>
                            <td class="align-middle">
                                <span class="text-dark">{{ $appl->reason ?: '—' }}</span>
                                @if($appl->admin_remarks)
                                    <small class="d-block text-muted mt-1">
                                        <strong>Admin Note:</strong> {{ $appl->admin_remarks }}
                                    </small>
                                @endif
                            </td>
                            <td class="align-middle text-muted text-xs">
                                {{ $appl->created_at->format('d-M-Y h:i A') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                No leave requests submitted yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Apply for Leave -->
@if($currentPolicy)
<div class="modal fade" id="applyLeaveModal" tabindex="-1" role="dialog" aria-labelledby="applyLeaveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('portal.leave.apply') }}" method="POST" enctype="multipart/form-data" id="leaveApplicationForm">
            @csrf
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="applyLeaveModalLabel">
                        <i class="fas fa-paper-plane mr-2"></i> Apply for Leave
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <!-- 1. Leave Type * -->
                    <div class="form-group mb-3">
                        <label for="leave_type_id" class="font-weight-bold text-sm">Leave Type <span class="text-danger">*</span></label>
                        @if($leaveTypes->isEmpty())
                            <div class="alert alert-warning text-xs mb-0">No leave types are currently available under your assigned policy.</div>
                        @else
                            <select name="leave_type_id" id="leave_type_id" class="form-control font-weight-bold" required>
                                <option value="">Select Leave Type</option>
                                @foreach($leaveTypes as $type)
                                    <option value="{{ $type->id }}" 
                                            data-req-file="{{ $type->requires_attachment ? 1 : 0 }}"
                                            data-remaining="{{ $type->available_remaining }}"
                                            data-allow-half="{{ $type->allow_half_day_rule ? 1 : 0 }}">
                                        {{ $type->name }} (Available: {{ \App\Services\LeaveBalanceService::formatDays($type->available_remaining) }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1" id="availableBalanceNotice">
                                <i class="fas fa-info-circle text-info mr-1"></i> Choose a leave category to check available balance.
                            </small>
                        @endif
                    </div>

                    <!-- 2. From Date * & 3. To Date * -->
                    <div class="form-row mb-3">
                        <div class="col-6">
                            <label for="from_date" class="font-weight-bold text-sm">From Date <span class="text-danger">*</span></label>
                            <input type="date" name="from_date" id="from_date" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-6">
                            <label for="to_date" class="font-weight-bold text-sm">To Date <span class="text-danger">*</span></label>
                            <input type="date" name="to_date" id="to_date" class="form-control" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <!-- Half Day Option (Only when supported and from_date == to_date) -->
                    <div class="form-group mb-3" id="halfDayContainer" style="display: none;">
                        <label class="font-weight-bold text-sm d-block">Duration</label>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="duration_full" name="duration_type" value="full_day" class="custom-control-input" checked>
                            <label class="custom-control-label font-weight-normal text-sm" for="duration_full">Full Day</label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" id="duration_half" name="duration_type" value="half_day" class="custom-control-input">
                            <label class="custom-control-label font-weight-normal text-sm" for="duration_half">Half Day (0.5 day)</label>
                        </div>
                    </div>

                    <!-- 4. Total Days (Calculated) -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-sm text-muted d-block mb-1">Total Days</label>
                        <div class="p-2 bg-light rounded border d-flex justify-content-between align-items-center">
                            <span class="text-xs text-muted">Estimated Duration:</span>
                            <span class="font-weight-bold text-primary font-monospace" style="font-size: 1.05rem;" id="totalDaysDisplay">
                                1 Day
                            </span>
                        </div>
                        <small class="text-danger d-none mt-1" id="dateOrderError">
                            <i class="fas fa-exclamation-circle mr-1"></i> To date cannot be earlier than the from date.
                        </small>
                    </div>

                    <!-- 5. Reason / Statement * -->
                    <div class="form-group mb-3">
                        <label for="reason" class="font-weight-bold text-sm">Reason / Statement <span class="text-danger">*</span></label>
                        <textarea name="reason" id="reason" rows="3" class="form-control" placeholder="Specify reason for leave request..." required minlength="5" maxlength="1000"></textarea>
                    </div>

                    <!-- Supporting Document (Conditional) -->
                    <div class="form-group mb-0" id="attachment_block" style="display: none;">
                        <label for="attachment" class="font-weight-bold text-sm">Supporting Document / Certificate <span class="text-danger">*</span></label>
                        <input type="file" name="attachment" id="attachment" class="form-control-file border p-2 rounded">
                        <small class="text-muted d-block mt-1">Medical certificate/Proof (PDF, JPG, PNG - Max: 3MB)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm" id="btnSubmitLeave">
                        <i class="fas fa-paper-plane mr-1"></i> Submit Leave Request
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function calculateDays() {
        var fromVal = $('#from_date').val();
        var toVal = $('#to_date').val();

        if (!fromVal || !toVal) return;

        var fromDate = new Date(fromVal);
        var toDate = new Date(toVal);

        if (toDate < fromDate) {
            $('#dateOrderError').removeClass('d-none');
            $('#totalDaysDisplay').text('Invalid Range').removeClass('text-primary').addClass('text-danger');
            $('#btnSubmitLeave').prop('disabled', true);
            return;
        }

        $('#dateOrderError').addClass('d-none');
        $('#btnSubmitLeave').prop('disabled', false);

        var diffTime = Math.abs(toDate - fromDate);
        var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

        // Check if half-day applies
        var isSingleDay = (fromVal === toVal);
        var selectedOpt = $('#leave_type_id').find('option:selected');
        var allowHalf = selectedOpt.data('allow-half') == 1;

        if (isSingleDay && allowHalf) {
            $('#halfDayContainer').slideDown(150);
            if ($('#duration_half').is(':checked')) {
                diffDays = 0.5;
            }
        } else {
            $('#halfDayContainer').slideUp(150);
            $('#duration_full').prop('checked', true);
        }

        var label = (diffDays === 1) ? '1 Day' : (diffDays + ' Days');
        $('#totalDaysDisplay').text(label).removeClass('text-danger').addClass('text-primary');
    }

    $('#from_date, #to_date').on('change', calculateDays);
    $('input[name="duration_type"]').on('change', calculateDays);

    $('#leave_type_id').on('change', function() {
        var selectedOpt = $(this).find('option:selected');
        var requiresFile = selectedOpt.data('req-file');
        var remaining = selectedOpt.data('remaining');

        if (remaining !== undefined && $(this).val()) {
            $('#availableBalanceNotice').html('<i class="fas fa-check-circle text-success mr-1"></i> Available Balance: <strong>' + remaining + ' days</strong>');
        } else {
            $('#availableBalanceNotice').html('<i class="fas fa-info-circle text-info mr-1"></i> Choose a leave category to check available balance.');
        }

        if (requiresFile === 1) {
            $('#attachment_block').slideDown();
            $('#attachment').prop('required', true);
        } else {
            $('#attachment_block').slideUp();
            $('#attachment').prop('required', false);
        }

        calculateDays();
    });

    // Initialize initial calculation
    calculateDays();
});
</script>
@endpush
