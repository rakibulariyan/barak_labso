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
    <input type="hidden" name="correction_reason" id="correction_reason_field" value="">

    @foreach($order->orderTests as $ot)
        @php
            $reportType = $ot->test->report_type ?? 'standard';
            $testName = $ot->test->test_name;
            $testCode = $ot->test->test_code;
            $hasCodeInName = !empty($testCode) && stripos($testName, $testCode) !== false;
            $displayHeading = $hasCodeInName || empty($testCode) ? $testName : "{$testName} ({$testCode})";
        @endphp
        <div class="card card-outline card-success mb-4">
            <div class="card-header bg-light">
                <h5 class="m-0 font-weight-bold text-success">
                    <i class="fas fa-flask mr-2"></i> {{ $displayHeading }}
                    @if($reportType === 'matrix')
                        <span class="badge badge-primary ml-2" style="font-size:0.75rem;">Slide Method / Matrix</span>
                    @endif
                </h5>
            </div>
            <div class="card-body p-0">

            @if($reportType === 'matrix')
                {{-- ===== MATRIX RESULT ENTRY ===== --}}
                @php
                    $matrixCols = $ot->test->matrixColumns()->orderBy('display_order')->get();
                    $antigenResults = [];
                    foreach($ot->results as $res) {
                        $pid = $res->test_parameter_id;
                        if (!isset($antigenResults[$pid])) {
                            $antigenResults[$pid] = ['param' => $res->parameter, 'cols' => []];
                        }
                        $antigenResults[$pid]['cols'][$res->matrix_column_id] = $res;
                    }
                    uasort($antigenResults, fn($a, $b) => ($a['param']->sort_order ?? 0) <=> ($b['param']->sort_order ?? 0));
                @endphp
                <div class="table-responsive">
                    <table class="table table-bordered mb-0 text-sm matrix-table" id="matrix-table-{{ $ot->id }}">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:50px;" class="text-center">S.No</th>
                                <th>Antigen</th>
                                @foreach($matrixCols as $col)
                                    <th class="text-center" style="width:90px;">{{ $col->header_name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($antigenResults as $antigenRow)
                                @php
                                    $antigenParam = $antigenRow['param'];
                                    $colResults   = $antigenRow['cols'];
                                @endphp
                                <tr>
                                    <td class="align-middle text-center font-weight-bold text-muted">{{ $antigenParam->sort_order ?? '—' }}</td>
                                    <td class="align-middle font-weight-bold">{{ $antigenParam->parameter_name }}</td>
                                    @foreach($matrixCols as $col)
                                        @php
                                            $cellResult = $colResults[$col->id] ?? null;
                                            $cellValue  = $cellResult ? ($cellResult->value ?? '') : '';
                                            $cellId     = $cellResult ? $cellResult->id : null;
                                        @endphp
                                        <td class="text-center align-middle p-1">
                                            @if($cellId)
                                                <input type="hidden"
                                                       name="results[{{ $cellId }}][value]"
                                                       class="matrix-cell-value"
                                                       value="{{ $cellValue }}"
                                                       data-original-value="{{ $cellValue }}"
                                                       data-result-id="{{ $cellId }}">
                                                <div class="btn-group matrix-toggle" data-result-id="{{ $cellId }}" role="group">
                                                    <button type="button"
                                                            class="btn btn-sm matrix-btn-pos {{ $cellValue === '+' ? 'btn-success active' : 'btn-outline-secondary' }}"
                                                            data-value="+" tabindex="0">+</button>
                                                    <button type="button"
                                                            class="btn btn-sm matrix-btn-neg {{ $cellValue === '−' ? 'btn-danger active' : 'btn-outline-secondary' }}"
                                                            data-value="−" tabindex="0">−</button>
                                                </div>
                                            @else
                                                <span class="text-muted small">N/A</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="px-3 py-2 bg-light border-top">
                    <small class="text-muted">
                        <i class="fas fa-keyboard mr-1"></i>
                        Click <strong>[+]</strong> or <strong>[−]</strong> to record.
                        Keyboard shortcuts while focused on a button: <kbd>P</kbd> = Positive &nbsp;|&nbsp; <kbd>N</kbd> = Negative.
                        <kbd>Tab</kbd> to move between cells.
                    </small>
                </div>

            @else
                {{-- ===== STANDARD / GROUPED RESULT ENTRY ===== --}}
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Parameter / Test Name</th>
                            <th style="width: 250px;">Entered Value</th>
                            <th style="width: 100px;">Unit</th>
                            <th>Reference Range (Age/Gender Configured)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $resultsSorted = $ot->results->sortBy(function($res) {
                                $secOrder = 999999; $paramOrder = 999999;
                                if ($res->parameter) {
                                    $secOrder   = $res->parameter->reportSection ? (int)$res->parameter->reportSection->display_order : 999998;
                                    $paramOrder = (int)$res->parameter->sort_order;
                                }
                                return $secOrder * 100000 + $paramOrder;
                            });
                            $groupedResults = [];
                            foreach($resultsSorted as $res) {
                                $sec = $res->display_section ?: '';
                                $groupedResults[$sec][] = $res;
                            }
                        @endphp
                        @foreach($groupedResults as $secName => $results)
                            @if($secName)
                                <tr class="bg-light">
                                    <td colspan="4" class="font-weight-bold text-dark py-2" style="font-size: 1.05rem; border-top: 2px solid #ccc; background-color: #f4f6f9 !important;">
                                        <i class="fas fa-folder-open text-primary mr-1"></i> {{ $secName }}
                                    </td>
                                </tr>
                            @endif
                            @foreach($results as $res)
                                @php
                                    $gender = $order->patient->gender ?: 'all';
                                    $age    = $order->patient->getAgeDetailOn($order->created_at)['years'];
                                    $range  = $res->matchingRange($gender, $age);
                                    $guide  = $range ? $range->formatted_range : '—';
                                @endphp
                                <tr>
                                    <td class="align-middle font-weight-bold {{ $secName ? 'pl-4' : '' }}">{{ $res->display_name }}</td>
                                    <td>
                                        <input type="text" name="results[{{ $res->id }}][value]" class="form-control result-value-input"
                                               value="{{ $res->value }}" data-original-value="{{ $res->value }}" placeholder="Enter diagnostic value">
                                    </td>
                                    <td class="align-middle text-muted">{{ $res->display_unit }}</td>
                                    <td class="align-middle font-weight-bold text-info">{{ $guide }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif

                {{-- ===== CENTRALIZED TEST-LEVEL COMMENTS / REMARKS ===== --}}
                <div class="p-3 bg-light border-top">
                    <label class="font-weight-bold text-xs text-uppercase text-muted mb-1" for="test_comment_{{ $ot->id }}">
                        <i class="fas fa-comment-medical mr-1 text-primary"></i> Test Comments / Remarks
                    </label>
                    <textarea name="test_comments[{{ $ot->id }}]" id="test_comment_{{ $ot->id }}" class="form-control text-sm bg-white" rows="3" style="min-height: 80px; resize: vertical;" placeholder="Enter test-specific comments, findings, or laboratory remarks...">{{ old('test_comments.'.$ot->id, $ot->comments ?? '') }}</textarea>
                </div>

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

<!-- Modal: Correction Reason -->
<div class="modal fade" id="auditModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Result Correction Reason Required</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p>You are modifying clinical results that were previously entered. Please provide an audit reason:</p>
                <div class="form-group">
                    <label for="modal_correction_reason">Reason for Correction <span class="text-danger">*</span></label>
                    <textarea id="modal_correction_reason" rows="3" class="form-control" placeholder="Typo correction, re-run test values, etc." required></textarea>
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

    // ===== Matrix toggle buttons =====
    $(document).on('click', '.matrix-btn-pos, .matrix-btn-neg', function() {
        var $btn     = $(this);
        var $toggle  = $btn.closest('.matrix-toggle');
        var resultId = $toggle.data('result-id');
        var val      = $btn.data('value');

        $('input.matrix-cell-value[data-result-id="' + resultId + '"]').val(val);

        $toggle.find('.matrix-btn-pos').removeClass('btn-success active').addClass('btn-outline-secondary');
        $toggle.find('.matrix-btn-neg').removeClass('btn-danger active').addClass('btn-outline-secondary');

        if (val === '+') {
            $btn.removeClass('btn-outline-secondary').addClass('btn-success active');
        } else {
            $btn.removeClass('btn-outline-secondary').addClass('btn-danger active');
        }

        // Move focus to next sibling + button
        var $allBtns = $('.matrix-btn-pos, .matrix-btn-neg').filter(':visible');
        var idx = $allBtns.index($btn);
        if (idx >= 0 && idx < $allBtns.length - 2) {
            $allBtns.eq(idx + 2).focus();
        }
    });

    // Keyboard shortcuts P = +, N = −
    $(document).on('keydown', '.matrix-btn-pos, .matrix-btn-neg', function(e) {
        if (e.key === 'p' || e.key === 'P') {
            $(this).closest('.matrix-toggle').find('.matrix-btn-pos').trigger('click');
            e.preventDefault();
        } else if (e.key === 'n' || e.key === 'N') {
            $(this).closest('.matrix-toggle').find('.matrix-btn-neg').trigger('click');
            e.preventDefault();
        }
    });

    // ===== Submit =====
    $('#saveResultBtn').click(function() {
        // Validate matrix completeness
        var missingMatrix = false;
        $('.matrix-table').each(function() {
            $(this).find('input.matrix-cell-value').each(function() {
                if (!$(this).val()) {
                    missingMatrix = true;
                    $(this).closest('td').addClass('table-warning');
                } else {
                    $(this).closest('td').removeClass('table-warning');
                }
            });
        });

        if (missingMatrix) {
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Matrix',
                text: 'Please complete all agglutination observations before submitting. Highlighted cells are missing.',
            });
            return;
        }

        var isModified = false;
        $('.result-value-input').each(function() {
            var original = $(this).data('original-value');
            var current  = $(this).val();
            if (original !== "" && original !== undefined && original !== null && original.toString() !== current.toString()) {
                isModified = true;
            }
        });

        if (isModified) {
            $('#auditModal').modal('show');
        } else {
            $('#resultForm').submit();
        }
    });

    $('#confirmAuditBtn').click(function() {
        var reason = $('#modal_correction_reason').val();
        if (!reason) { alert('Please enter a correction reason.'); return; }
        $('#correction_reason_field').val(reason);
        $('#auditModal').modal('hide');
        $('#resultForm').submit();
    });
});
</script>
<style>
.matrix-btn-pos, .matrix-btn-neg {
    font-size: 1.1rem; font-weight: bold; min-width: 36px; padding: 4px 8px; line-height: 1;
}
.matrix-btn-pos.active { background-color: #28a745 !important; border-color: #28a745 !important; color: #fff !important; }
.matrix-btn-neg.active { background-color: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
</style>
@endpush
