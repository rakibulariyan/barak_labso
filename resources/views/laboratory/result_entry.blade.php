@extends('layouts.app')

@section('title', 'Enter Results')
@section('page-title')
    Result Entry: {{ $order->order_number }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('results.entry') }}">Result Queue</a></li>
    <li class="breadcrumb-item active">{{ $order->order_number }}</li>
@endsection

@section('content')
<!-- Patient Header Card -->
<div class="card card-primary card-outline bg-white mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <span class="info-box-icon bg-light img-circle p-2" style="font-size: 1.8rem;"><i class="fas fa-user-injured text-primary"></i></span>
            </div>
            <div class="col">
                <h5 class="font-weight-bold mb-1">{{ $order->patient->name }}</h5>
                <p class="text-muted text-sm mb-0">
                    <span class="badge badge-info mr-2">Patient ID: {{ $order->patient->patient_id }}</span>
                    <span>{{ ucfirst($order->patient->gender) }} ({{ $order->patient->getAgeDisplayOn($order->created_at) }})</span> | 
                    <span>Mobile: {{ $order->patient->mobile }}</span> | 
                    <span>Referral Doctor: {{ $order->referralPartner->name ?? 'Direct' }}</span>
                </p>
            </div>
        </div>
    </div>
</div>

<form action="{{ route('results.store', $order->id) }}" method="POST" id="resultForm">
    @csrf

    <!-- Hidden field for correction audit reason -->
    <input type="hidden" name="correction_reason" id="correction_reason_field" value="">

    @foreach($order->orderTests as $ot)
        <div class="card card-outline card-success mb-4">
            <div class="card-header bg-light">
                <h5 class="m-0 font-weight-bold text-success">
                    <i class="fas fa-flask mr-2"></i> {{ $ot->test->test_name }} ({{ $ot->test->test_code }})
                </h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Parameter Name</th>
                            <th style="width: 250px;">Entered Value</th>
                            <th style="width: 100px;">Unit</th>
                            <th>Reference Range (Age/Gender Configured)</th>
                            <th>Parameter Remarks / Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ot->results as $res)
                            @php
                                // Attempt to find configured range to show as guide helper
                                $gender = $order->patient->gender ?: 'all';
                                $age = $order->patient->getAgeDetailOn($order->created_at)['years'];
                                $range = \App\Models\ReferenceRange::where('test_parameter_id', $res->test_parameter_id)
                                    ->where(function($q) use ($gender) {
                                        $q->where('gender', $gender)->orWhere('gender', 'all');
                                    })
                                    ->where(function($q) use ($age) {
                                        $q->where(function($sq) use ($age) {
                                            $sq->where('age_min', '<=', $age)->where('age_max', '>=', $age);
                                        })->orWhere(function($sq) {
                                            $sq->whereNull('age_min')->whereNull('age_max');
                                        });
                                    })
                                    ->first();

                                $guide = 'N/A';
                                if($range) {
                                    if($range->normal_min !== null) {
                                        $guide = floatval($range->normal_min) . ' - ' . floatval($range->normal_max);
                                    } else {
                                        $guide = $range->text_reference;
                                    }
                                }
                            @endphp
                            <tr>
                                <td class="align-middle font-weight-bold">{{ $res->parameter->parameter_name }}</td>
                                <td>
                                    <!-- Keep track of original value using data attribute for correction audit tracking -->
                                    <input type="text" name="results[{{ $res->id }}][value]" class="form-control result-value-input" value="{{ $res->value }}" data-original-value="{{ $res->value }}" placeholder="Enter diagnostic value">
                                </td>
                                <td class="align-middle text-muted">{{ $res->parameter->unit }}</td>
                                <td class="align-middle font-weight-bold text-info">{{ $guide }}</td>
                                <td>
                                    <input type="text" name="results[{{ $res->id }}][comment]" class="form-control" value="{{ $res->comment }}" placeholder="Add parameter comment">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    <div class="row mb-5">
        <div class="col-12 text-right">
            <a href="{{ route('results.entry') }}" class="btn btn-secondary mr-2">Cancel</a>
            <button type="button" class="btn btn-success px-5 font-weight-bold" id="saveResultBtn">
                <i class="fas fa-save mr-1"></i> Save & Submit Results
            </button>
        </div>
    </div>
</form>

<!-- Modal: Prompt for Correction Reason -->
<div class="modal fade" id="auditModal" tabindex="-1" role="dialog" aria-labelledby="auditModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold" id="auditModalLabel"><i class="fas fa-exclamation-triangle mr-2"></i>Result Correction Reason Required</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <p>You are modifying clinical results that were previously entered. Please provide an audit reason for this correction:</p>
                <div class="form-group">
                    <label for="modal_correction_reason">Reason for Correction <span class="text-danger">*</span></label>
                    <textarea id="modal_correction_reason" rows="3" class="form-control" placeholder="Typo correction, re-run test values, patient parameters updated, etc." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger" id="confirmAuditBtn">Confirm & Submit</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#saveResultBtn').click(function() {
        var isModified = false;
        
        $('.result-value-input').each(function() {
            var original = $(this).data('original-value');
            var current = $(this).val();
            
            // Check if value is changed from a previously set non-empty value
            if (original !== "" && original !== undefined && original !== null && original.toString() !== current.toString()) {
                isModified = true;
            }
        });
        
        if (isModified) {
            // Show modal to capture audit correction reason
            $('#auditModal').modal('show');
        } else {
            // Submit form directly
            $('#resultForm').submit();
        }
    });

    $('#confirmAuditBtn').click(function() {
        var reason = $('#modal_correction_reason').val();
        if(!reason) {
            alert('Please enter a correction reason to proceed.');
            return;
        }
        $('#correction_reason_field').val(reason);
        $('#auditModal').modal('hide');
        $('#resultForm').submit();
    });
});
</script>
@endpush
