@extends('layouts.app')

@section('title', 'Review Results')
@section('page-title')
    Review & Verify: {{ $order->order_number }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('reports.verification') }}">Verification Queue</a></li>
    <li class="breadcrumb-item active">{{ $order->order_number }}</li>
@endsection

@section('content')
<!-- Patient Demo Header Card -->
<div class="card card-primary card-outline bg-white mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <span class="info-box-icon bg-light img-circle p-2" style="font-size: 1.8rem;"><i class="fas fa-user-injured text-primary"></i></span>
            </div>
            <div class="col">
                <h5 class="font-weight-bold mb-1">{{ $order->patient->name ?? 'Unknown Patient' }}</h5>
                <p class="text-muted text-sm mb-0">
                    <span class="badge badge-info mr-2">Patient ID: {{ $order->patient->patient_id ?? 'N/A' }}</span>
                    <span>{{ ucfirst($order->patient->gender ?? 'N/A') }} ({{ $order->patient ? $order->patient->getAgeDisplayOn($order->created_at) : 'N/A' }})</span> | 
                    <span>Mobile: {{ $order->patient->mobile ?? 'N/A' }}</span> | 
                    <span>Referral Doctor: {{ $order->referralPartner->name ?? 'Direct' }}</span>
                </p>
            </div>
        </div>
    </div>
</div>

@foreach($order->orderTests as $ot)
    @if($ot->result_status === 'cancelled')
        @continue
    @endif
    @if($ot->test && $ot->test->test_type === 'manual_external')
        @continue
    @endif
    @php
        $testName = $ot->test->test_name;
        $testCode = $ot->test->test_code;
        $hasCodeInName = !empty($testCode) && stripos($testName, $testCode) !== false;
        $displayHeading = $hasCodeInName || empty($testCode) ? $testName : "{$testName} ({$testCode})";
    @endphp
    <div class="card card-outline card-success mb-4">
        <div class="card-header bg-light">
            <h5 class="m-0 font-weight-bold text-success">
                <i class="fas fa-flask mr-2"></i> {{ $displayHeading }}
            </h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                <thead>
                    <tr>
                        <th>Parameter Name</th>
                        <th style="width: 250px;">Entered Value</th>
                        <th style="width: 100px;">Unit</th>
                        <th>Reference Range</th>
                        <th>Flag Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        // Sort results by section display_order and parameter sort_order
                        $resultsSorted = $ot->results->sortBy(function($res) {
                            $secOrder = 999999;
                            $paramOrder = 999999;
                            if ($res->parameter) {
                                if ($res->parameter->reportSection) {
                                    $secOrder = (int)$res->parameter->reportSection->display_order;
                                } else {
                                    $secOrder = 999998;
                                }
                                $paramOrder = (int)$res->parameter->sort_order;
                            }
                            return $secOrder * 100000 + $paramOrder;
                        });

                        // Group results by display_section
                        $groupedResults = [];
                        foreach($resultsSorted as $res) {
                            $sec = $res->display_section ?: '';
                            $groupedResults[$sec][] = $res;
                        }
                    @endphp
                    
                    @foreach($groupedResults as $secName => $results)
                        @if($secName)
                            <tr class="bg-light">
                                <td colspan="5" class="font-weight-bold text-dark py-2" style="font-size: 1.05rem; border-top: 2px solid #ccc; background-color: #f4f6f9 !important;">
                                    <i class="fas fa-folder-open text-primary mr-1"></i> {{ $secName }}
                                </td>
                            </tr>
                        @endif
                        @foreach($results as $res)
                            @php
                                $badgeColor = 'success';
                                if ($res->flag === 'low' || $res->flag === 'high') $badgeColor = 'warning text-dark';
                                if ($res->flag === 'critical_low' || $res->flag === 'critical_high') $badgeColor = 'danger';
                            @endphp
                            <tr>
                                <td class="align-middle font-weight-bold {{ $secName ? 'pl-4' : '' }}">{{ $res->display_name }}</td>
                                <td class="align-middle font-weight-bold" style="font-size: 1.1rem;">{{ $res->value }}</td>
                                <td class="align-middle text-muted">{{ $res->display_unit }}</td>
                                <td class="align-middle font-weight-bold text-info">{{ $res->normal_range ?? 'N/A' }}</td>
                                <td class="align-middle">
                                    <span class="badge badge-{{ $badgeColor }} px-3 py-1 font-weight-bold">
                                        {{ strtoupper(str_replace('_', ' ', $res->flag)) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            @if(!empty($ot->comments))
                <div class="p-3 bg-light border-top">
                    <strong class="text-xs text-uppercase text-muted d-block mb-1">
                        <i class="fas fa-comment-medical text-primary mr-1"></i> Test Comments / Remarks
                    </strong>
                    <p class="text-sm mb-0 text-dark font-italic">{{ $ot->comments }}</p>
                </div>
            @endif
        </div>
    </div>
@endforeach

<!-- Action Section -->
<div class="card card-outline card-warning mb-5">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-user-shield mr-2"></i>Pathologist Action Panel</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <!-- Left: Reject / Correction -->
            <div class="col-md-6 border-right">
                <h6>Request Correction Rejection</h6>
                <p class="text-sm text-muted">If you find issues, request corrections. The order will be sent back to the technician queue.</p>
                <button type="button" class="btn btn-danger font-weight-bold" data-toggle="modal" data-target="#rejectModal">
                    <i class="fas fa-undo mr-1"></i> Request Correction Rejection
                </button>
            </div>
            
            <!-- Right: Approve / Sign -->
            <div class="col-md-6 pl-md-4">
                <h6>Approve & Release Report</h6>
                <p class="text-sm text-muted">Verify result values, sign and release versioned final pathology reports to reception desks.</p>
                <form action="{{ route('reports.approve', $order->id) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="pathologist_comment">Pathologist Global Comment (Prints on Report)</label>
                        <input type="text" name="pathologist_comment" id="pathologist_comment" class="form-control" placeholder="Results correlate clinically. Suggested follow-up...">
                    </div>
                    <button type="submit" class="btn btn-success px-5 font-weight-bold"><i class="fas fa-check-double mr-1"></i> Verify & Release Report</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Request Correction Rejection -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('reports.reject', $order->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="rejectModalLabel"><i class="fas fa-exclamation-triangle mr-2"></i>Correction Request Reasons</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="rejection_notes">Reason for Rejection <span class="text-danger">*</span></label>
                        <textarea name="rejection_notes" id="rejection_notes" rows="3" class="form-control" placeholder="Describe which parameter values look incorrect or require re-testing..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger font-weight-bold">Submit Rejection</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
