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
<!-- Compact LIS Patient Information Strip -->
<div class="card shadow-sm border mb-4 bg-white" style="border-radius: 6px;">
    <div class="card-body p-3">
        <!-- Row 1: Patient Identity & Status -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-1">
            <div class="d-flex align-items-center">
                <span class="mr-2 text-primary" style="font-size: 1.25rem;">
                    <i class="fas fa-user-circle"></i>
                </span>
                <span class="font-weight-bold text-dark text-uppercase" style="font-size: 1.12rem; letter-spacing: 0.3px;">
                    {{ $order->patient->name ?? 'Unknown Patient' }}
                </span>
            </div>
            <div class="mt-1 mt-md-0">
                @php
                    $statusBadgeClass = match($order->status) {
                        'pending' => 'badge-warning text-dark',
                        'sample_collected' => 'badge-info',
                        'processing' => 'badge-primary',
                        'resulted' => 'badge-purple text-white',
                        'verified', 'released' => 'badge-success',
                        'cancelled' => 'badge-danger',
                        default => 'badge-secondary'
                    };
                @endphp
                <span class="badge {{ $statusBadgeClass }} px-2 py-1 font-weight-bold text-uppercase" style="font-size: 0.78rem; letter-spacing: 0.5px;">
                    <i class="fas fa-circle mr-1" style="font-size: 0.55rem; vertical-align: middle;"></i> {{ str_replace('_', ' ', $order->status) }}
                </span>
            </div>
        </div>

        <!-- Row 2: Patient Summary -->
        <div class="text-muted text-sm mb-3 pl-md-4 ml-md-1">
            <span>Patient ID: <strong class="text-dark font-weight-600">{{ $order->patient->patient_id ?? 'N/A' }}</strong></span>
            <span class="mx-2 text-black-50">•</span>
            <span>{{ ucfirst($order->patient->gender ?? 'N/A') }}</span>
            <span class="mx-2 text-black-50">•</span>
            <span>{{ $order->patient ? $order->patient->getAgeDisplayOn($order->created_at) : 'N/A' }}</span>
            <span class="mx-2 text-black-50">•</span>
            <span>{{ $order->patient->mobile ?? 'N/A' }}</span>
        </div>

        <hr class="my-2" style="border-top: 1px solid #eef0f3;">

        <!-- Row 3: Order Metadata (4 Columns) -->
        <div class="row pt-1 text-sm">
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <div class="text-xs font-weight-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">REQUEST</div>
                <div class="font-weight-bold text-dark mt-1">{{ $order->order_number }}</div>
            </div>
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <div class="text-xs font-weight-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">REGISTERED</div>
                <div class="text-dark mt-1">
                    {{ ($order->registered_at ?? $order->created_at)->format('d M, h:i A') }}
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-xs font-weight-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">COLLECTED</div>
                <div class="text-dark mt-1">
                    @if($order->sample_collected_at)
                        {{ $order->sample_collected_at->format('d M, h:i A') }}
                    @elseif($order->registered_at ?? $order->created_at)
                        {{ ($order->registered_at ?? $order->created_at)->format('d M, h:i A') }}
                    @else
                        —
                    @endif
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="text-xs font-weight-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">REFERRAL</div>
                <div class="text-dark mt-1 text-truncate" title="{{ $order->referralPartner->name ?? 'Self' }}">
                    {{ $order->referralPartner->name ?? 'Self' }}
                </div>
            </div>
        </div>
    </div>
</div>

<form action="{{ route('results.store', $order->id) }}" method="POST" id="resultForm">
    @csrf
    <input type="hidden" name="correction_reason" id="correction_reason_field" value="">

    @foreach($order->orderTests as $ot)
        @if($ot->result_status === 'cancelled')
            @continue
        @endif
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
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead>
                            <tr>
                                <th>Parameter / Test Name</th>
                                <th style="width: 220px;">Entered Value</th>
                                <th style="width: 230px;">Bold Result</th>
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
                                    <td colspan="5" class="font-weight-bold text-dark py-2" style="font-size: 1.05rem; border-top: 2px solid #ccc; background-color: #f4f6f9 !important;">
                                        <i class="fas fa-folder-open text-primary mr-1"></i> {{ $secName }}
                                    </td>
                                </tr>
                            @endif
                            @foreach($results as $res)
                                @php
                                    $gender = $order->patient ? ($order->patient->gender ?: 'all') : 'all';
                                    $age    = $order->patient ? $order->patient->getAgeDetailOn($order->created_at)['years'] : 0;
                                    $range  = $res->matchingRange($gender, $age);
                                    $guide  = $range ? $range->formatted_range : '—';
                                    $calc   = $ot->test->calculators->firstWhere('target_parameter_id', $res->test_parameter_id);
                                    $isCalc = ($calc && $calc->is_active);
                                    $globalBoldSetting = \App\Models\Setting::get('report_bold_abnormal', '1') == '1';
                                    $effectiveBold = $res->isEffectivelyBold($globalBoldSetting, $gender, $age);
                                    $currentFormatMode = $res->result_format_mode ?: 'auto';
                                    $isAutoBold = $res->isAutomaticAbnormal($gender, $age);
                                @endphp
                                <tr id="result-row-{{ $res->id }}" class="{{ $isCalc ? 'table-calculated-row' : '' }}">
                                    <td class="align-middle font-weight-bold {{ $secName ? 'pl-4' : '' }}">
                                        {{ $res->display_name }}
                                        @if($isCalc)
                                            <span class="badge badge-info-soft ml-1 font-weight-bold" title="Formula: {{ $calc->display_expression }}">
                                                <i class="fas fa-calculator mr-1"></i> Auto-Calculated
                                            </span>
                                        @endif
                                    </td>
                                    <td class="align-middle" style="width: 220px;">
                                        <div class="position-relative">
                                            <input type="text"
                                                   name="results[{{ $res->id }}][value]"
                                                   id="result_input_{{ $res->id }}"
                                                   class="form-control result-value-input {{ $isCalc ? 'bg-light font-weight-bold text-primary border-info calculated-field' : '' }}"
                                                   style="{{ $effectiveBold ? 'font-weight: bold;' : '' }}"
                                                   value="{{ $res->value }}"
                                                   data-result-id="{{ $res->id }}"
                                                   data-param-id="{{ $res->test_parameter_id }}"
                                                   data-original-value="{{ $res->value }}"
                                                   data-is-calculated="{{ $isCalc ? '1' : '0' }}"
                                                   data-has-range="{{ $range ? '1' : '0' }}"
                                                   data-ref-type="{{ $range ? ($range->reference_type ?: 'between') : '' }}"
                                                   data-min="{{ $range && $range->normal_min !== null ? $range->normal_min : '' }}"
                                                   data-max="{{ $range && $range->normal_max !== null ? $range->normal_max : '' }}"
                                                   data-crit-low="{{ $range && $range->critical_low !== null ? $range->critical_low : '' }}"
                                                   data-crit-high="{{ $range && $range->critical_high !== null ? $range->critical_high : '' }}"
                                                   data-global-bold-setting="{{ $globalBoldSetting ? '1' : '0' }}"
                                                   @if($isCalc) readonly @endif
                                                   placeholder="{{ $isCalc ? 'Auto-calculated by engine' : 'Enter diagnostic value' }}">

                                            @if($isCalc)
                                                <div class="mt-1 d-flex align-items-center justify-content-between">
                                                    <span class="calc-indicator-badge text-xs" id="calc_indicator_{{ $res->id }}">
                                                        @if($res->value !== null && $res->value !== '')
                                                             <span class="badge badge-success-soft text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Calculated</span>
                                                        @else
                                                            <span class="badge badge-secondary-soft text-muted font-weight-bold"><i class="fas fa-clock mr-1"></i> Pending inputs</span>
                                                        @endif
                                                    </span>
                                                    <small class="text-muted text-xs" title="Formula Definition">
                                                        <code>{{ $calc->display_expression }}</code>
                                                    </small>
                                                </div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="align-middle" style="width: 230px; white-space: nowrap;">
                                        <div class="d-flex align-items-center">
                                            <select name="results[{{ $res->id }}][result_format_mode]"
                                                    id="format_mode_{{ $res->id }}"
                                                    class="form-control form-control-sm result-format-mode-select mr-2"
                                                    style="height: 31px; font-size: 12px; width: 115px; display: inline-block;"
                                                    data-result-id="{{ $res->id }}">
                                                <option value="auto" {{ $currentFormatMode === 'auto' ? 'selected' : '' }}>
                                                    Auto
                                                </option>
                                                <option value="force_bold" {{ $currentFormatMode === 'force_bold' ? 'selected' : '' }}>
                                                    Force Bold
                                                </option>
                                                <option value="force_regular" {{ $currentFormatMode === 'force_regular' ? 'selected' : '' }}>
                                                    Force Regular
                                                </option>
                                            </select>
                                            <span class="badge {{ $effectiveBold ? 'badge-primary' : 'badge-light border text-muted' }} font-weight-bold bold-status-indicator text-nowrap"
                                                  id="bold_status_{{ $res->id }}"
                                                  style="font-size: 10px; padding: 5px 7px;"
                                                  title="Effective Report Styling">
                                                {{ $effectiveBold ? ($currentFormatMode === 'force_bold' ? 'BOLD (Manual)' : 'BOLD (Auto)') : ($currentFormatMode === 'force_regular' ? 'REGULAR (Manual)' : 'REGULAR (Auto)') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="align-middle text-muted" style="width: 100px;">{{ $res->display_unit }}</td>
                                    <td class="align-middle font-weight-bold text-info" id="guide_display_{{ $res->id }}">{{ $guide }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
                </div>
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
            <a href="{{ route('results.entry') }}" class="btn btn-secondary mr-2 px-4 font-weight-bold">
                <i class="fas fa-arrow-left mr-1"></i> Back
            </a>
            <button type="button" class="btn btn-success px-4 font-weight-bold" id="saveResultBtn">
                <i class="fas fa-check mr-1"></i> Submit Results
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

    // ===== AJAX Auto-Calculation Engine Integration =====
    let calculationDebounceTimer = null;
    let calculationSequence = 0;
    let latestCompletedSequence = 0;

    // Detect changes on manually entered source fields
    $(document).on('input change', '.result-value-input:not([readonly])', function() {
        clearTimeout(calculationDebounceTimer);

        // Show brief calculating state indicator on calculated fields
        $('.calculated-field').each(function() {
            const resId = $(this).data('result-id');
            $('#calc_indicator_' + resId).html('<span class="badge badge-info-soft text-info"><i class="fas fa-spinner fa-spin mr-1"></i> Calculating...</span>');
        });

        calculationDebounceTimer = setTimeout(function() {
            triggerAjaxRecalculation();
        }, 350);
    });

    function triggerAjaxRecalculation() {
        const currentSeq = ++calculationSequence;

        // Serialize all current input values
        const payloadResults = {};
        $('.result-value-input').each(function() {
            const resId = $(this).data('result-id');
            payloadResults[resId] = {
                value: $(this).val()
            };
        });

        $.ajax({
            url: "{{ route('results.calculate-ajax', $order->id) }}",
            type: 'POST',
            data: {
                results: payloadResults,
                sequence: currentSeq
            },
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(response) {
                // Prevent race conditions: discard older AJAX response if a newer one finished
                if (currentSeq < latestCompletedSequence) {
                    return;
                }
                latestCompletedSequence = currentSeq;

                if (!response.success || !response.calculated_results) {
                    return;
                }

                // Update calculated fields dynamically
                for (const [resId, data] of Object.entries(response.calculated_results)) {
                    const $input = $('#result_input_' + resId);
                    const $indicator = $('#calc_indicator_' + resId);
                    const $guide = $('#guide_display_' + resId);

                    if (data.status === 'calculated') {
                        $input.val(data.value);
                        $indicator.html('<span class="badge badge-success-soft text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Calculated</span>');
                        $input.removeClass('border-danger border-warning').addClass('border-success');
                    } else if (data.status === 'pending') {
                        $input.val(''); // Invalidate dependent results: never leave stale calculated values!
                        $indicator.html('<span class="badge badge-warning-soft text-warning font-weight-bold" title="' + (data.error_message || '') + '"><i class="fas fa-clock mr-1"></i> Pending inputs</span>');
                        $input.removeClass('border-success border-danger').addClass('border-warning');
                    } else {
                        // Error (e.g. division by zero)
                        $input.val('');
                        $indicator.html('<span class="badge badge-danger-soft text-danger font-weight-bold" title="' + (data.error_message || '') + '"><i class="fas fa-exclamation-triangle mr-1"></i> ' + (data.error_message || 'Calculation Error') + '</span>');
                        $input.removeClass('border-success border-warning').addClass('border-danger');
                    }

                    if (data.range_guide) {
                        $guide.text(data.range_guide);
                    }

                    updateRowBoldDisplay(resId);
                }
            },
            error: function(xhr) {
                // Fallback offline indicator
                $('.calculated-field').each(function() {
                    const resId = $(this).data('result-id');
                    $('#calc_indicator_' + resId).html('<span class="badge badge-danger-soft text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Calculation Offline</span>');
                });
            }
        });
    }

    function evaluateAbnormal(valStr, hasRange, refType, min, max, critLow, critHigh) {
        if (!hasRange || valStr === '' || isNaN(valStr) || valStr === null) {
            return false;
        }
        var val = parseFloat(valStr);
        if (isNaN(val)) return false;

        if (critLow !== '' && val <= parseFloat(critLow)) return true;
        if (critHigh !== '' && val >= parseFloat(critHigh)) return true;

        refType = refType || 'between';
        if (refType === 'less_than') {
            return max !== '' && val >= parseFloat(max);
        } else if (refType === 'less_than_equal') {
            return max !== '' && val > parseFloat(max);
        } else if (refType === 'greater_than') {
            return min !== '' && val <= parseFloat(min);
        } else if (refType === 'greater_than_equal') {
            return min !== '' && val < parseFloat(min);
        } else if (refType === 'between') {
            if (min !== '' && val < parseFloat(min)) return true;
            if (max !== '' && val > parseFloat(max)) return true;
        }
        return false;
    }

    function updateRowBoldDisplay(resId) {
        var input = document.getElementById('result_input_' + resId);
        var select = document.getElementById('format_mode_' + resId);
        var badge = document.getElementById('bold_status_' + resId);
        if (!input || !select) return;

        var valStr = input.value.trim();
        var hasRange = input.dataset.hasRange === '1';
        var refType = input.dataset.refType;
        var min = input.dataset.min;
        var max = input.dataset.max;
        var critLow = input.dataset.critLow;
        var critHigh = input.dataset.critHigh;
        var globalSetting = input.dataset.globalBoldSetting === '1';

        var isAbnormal = evaluateAbnormal(valStr, hasRange, refType, min, max, critLow, critHigh);
        var isAutoBold = globalSetting && isAbnormal;

        var mode = select.value;
        var isEffectiveBold = false;
        if (mode === 'force_bold') {
            isEffectiveBold = true;
        } else if (mode === 'force_regular') {
            isEffectiveBold = false;
        } else {
            isEffectiveBold = isAutoBold;
        }

        // Apply visual bold styling to input field
        input.style.fontWeight = isEffectiveBold ? 'bold' : 'normal';

        // Update badge indicator
        if (badge) {
            badge.className = 'badge font-weight-bold bold-status-indicator text-nowrap ' +
                              (isEffectiveBold ? 'badge-primary' : 'badge-light border text-muted');
            if (mode === 'force_bold') {
                badge.textContent = 'BOLD (Manual)';
            } else if (mode === 'force_regular') {
                badge.textContent = 'REGULAR (Manual)';
            } else {
                badge.textContent = isEffectiveBold ? 'BOLD (Auto)' : 'REGULAR (Auto)';
            }
        }
    }

    // Bind event listeners for format mode select & result inputs
    $(document).on('change', '.result-format-mode-select', function() {
        var resId = $(this).data('result-id');
        updateRowBoldDisplay(resId);
    });

    $(document).on('input keyup change', '.result-value-input', function() {
        var resId = $(this).data('result-id');
        updateRowBoldDisplay(resId);
    });

    // Run initial format mode resolution on page load
    $('.result-format-mode-select').each(function() {
        updateRowBoldDisplay($(this).data('result-id'));
    });

    // Run initial calculation on page load if inputs exist
    if ($('.calculated-field').length > 0) {
        triggerAjaxRecalculation();
    }
});
</script>
<style>
.matrix-btn-pos, .matrix-btn-neg {
    font-size: 1.1rem; font-weight: bold; min-width: 36px; padding: 4px 8px; line-height: 1;
}
.matrix-btn-pos.active { background-color: #28a745 !important; border-color: #28a745 !important; color: #fff !important; }
.matrix-btn-neg.active { background-color: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }

.table-calculated-row {
    background-color: rgba(23, 162, 184, 0.03);
}
.badge-info-soft {
    background-color: #e0f2fe;
    color: #0369a1;
}
.badge-success-soft {
    background-color: #dcfce7;
    color: #15803d;
}
.badge-warning-soft {
    background-color: #fef9c3;
    color: #a16207;
}
.badge-danger-soft {
    background-color: #fee2e2;
    color: #b91c1c;
}
.badge-secondary-soft {
    background-color: #f1f5f9;
    color: #475569;
}
.calculated-field:focus {
    box-shadow: 0 0 0 0.2rem rgba(23, 162, 184, 0.25);
}
</style>
@endpush
