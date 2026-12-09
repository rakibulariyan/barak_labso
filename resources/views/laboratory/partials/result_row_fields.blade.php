@php
    $gender = $order->patient ? ($order->patient->gender ?: 'all') : 'all';
    $age = $order->patient ? $order->patient->getAgeDetailOn($order->created_at)['years'] : 0;
    $range = $res->matchingRange($gender, $age);
    $guide = $range ? $range->formatted_range : '—';
    $autoInterpEnabled = true;
    if ($res->test_parameter_id && $res->parameter) {
        $autoInterpEnabled = $res->parameter->parameter_test_id && $res->parameter->parameterTest
            ? (bool) ($res->parameter->parameterTest->auto_interpretation_enabled ?? true)
            : (bool) ($res->parameter->auto_interpretation_enabled ?? true);
    } elseif ($ot->test) {
        $autoInterpEnabled = (bool) ($ot->test->auto_interpretation_enabled ?? true);
    }
    $applicableInterpRanges = \App\Services\InterpretationService::filterApplicableRanges($res->configured_ranges, $gender, $age)
        ->map(fn ($r) => [
            'min' => $r->normal_min !== null ? (float) $r->normal_min : null,
            'min_op' => $r->min_operator ?: '>=',
            'max' => $r->normal_max !== null ? (float) $r->normal_max : null,
            'max_op' => $r->max_operator ?: '<=',
            'label' => $r->interpretation_label,
            'flag' => $r->interpretation_flag,
        ])->values();
    $initialInterpEval = \App\Services\InterpretationService::evaluateForResult($res, $res->value, $gender, $age);
    $calc = $ot->test->calculators->firstWhere('target_parameter_id', $res->test_parameter_id);
    $isCalc = ($calc && $calc->is_active);
    $globalBoldSetting = \App\Models\Setting::get('report_bold_abnormal', '1') == '1';
    $effectiveBold = $res->isEffectivelyBold($globalBoldSetting, $gender, $age);
    $currentFormatMode = $res->result_format_mode ?: 'auto';

    $predefinedOptions = $res->getPredefinedOptions();
    $hasPredefined = ($res->result_type === 'text') && $predefinedOptions->isNotEmpty();
    $allowCustom = $res->allowsCustomText();
    $currentValInOptions = $predefinedOptions->pluck('option_value')->contains($res->value);
    $isCustomSelected = $hasPredefined && $allowCustom && ($res->value !== null && $res->value !== '' && !$currentValInOptions);

    $initialFlag = $range ? ($res->flag ?: 'normal') : 'na';
    $flagLabelMap = [
        'normal' => 'Normal',
        'low' => 'Low',
        'high' => 'High',
        'critical_low' => 'Crit Low',
        'critical_high' => 'Crit High',
        'abnormal' => 'Abnormal',
        'na' => 'N/A',
    ];
    $existingComment = $ot->comments ?? '';
    $hasExistingComment = trim((string) $existingComment) !== '';
@endphp

<tr id="result-row-{{ $res->id }}"
    class="re-result-row {{ $isCalc ? 'table-calculated-row' : '' }}"
    data-ot-id="{{ $ot->id }}"
    data-res-id="{{ $res->id }}">
    <td class="align-middle {{ !empty($secName) ? 'pl-4' : '' }}">
        <span class="font-weight-semibold text-dark">{{ $displayName }}</span>
        @if($isCalc)
            <span class="badge badge-info-soft ml-1" title="Formula: {{ $calc->display_expression }}">
                <i class="fas fa-calculator" aria-hidden="true"></i> Calc
            </span>
        @endif
        @if($hasPredefined)
            <span class="badge badge-light border text-primary ml-1" title="Predefined options">
                <i class="fas fa-list-ul" aria-hidden="true"></i>
            </span>
        @endif
    </td>

    <td class="align-middle" style="min-width: 195px;">
        @if($hasPredefined)
            <select name="results[{{ $res->id }}][value]"
                    id="result_input_{{ $res->id }}"
                    class="form-control result-value-input result-value-select re-nav-field"
                    style="{{ $effectiveBold ? 'font-weight: bold;' : '' }}"
                    data-ot-id="{{ $ot->id }}"
                    data-result-id="{{ $res->id }}"
                    data-param-id="{{ $res->test_parameter_id }}"
                    data-original-value="{{ $res->value }}"
                    data-is-calculated="0"
                    data-has-range="{{ $range ? '1' : '0' }}"
                    data-ref-type="{{ $range ? ($range->reference_type ?: 'text') : 'text' }}"
                    data-text-ref="{{ $range && $range->reference_type === 'text' ? $range->text_reference : '' }}"
                    data-global-bold-setting="{{ $globalBoldSetting ? '1' : '0' }}"
                    aria-label="{{ $displayName }} result">
                <option value="">-- Select --</option>
                @foreach($predefinedOptions as $opt)
                    <option value="{{ $opt->option_value }}" {{ ($res->value === $opt->option_value && !$isCustomSelected) ? 'selected' : '' }}>
                        {{ $opt->option_label }}
                    </option>
                @endforeach
                @if($res->value !== null && $res->value !== '' && !$currentValInOptions && !$allowCustom)
                    <option value="{{ $res->value }}" selected>{{ $res->value }} (Historical)</option>
                @endif
                @if($allowCustom)
                    <option value="__CUSTOM__" {{ $isCustomSelected ? 'selected' : '' }}>[Other / Custom Text]</option>
                @endif
            </select>
            @if($allowCustom)
                <div id="custom_input_container_{{ $res->id }}" class="mt-1" style="{{ $isCustomSelected ? '' : 'display: none;' }}">
                    <input type="text"
                           name="results[{{ $res->id }}][custom_value]"
                           id="result_custom_input_{{ $res->id }}"
                           class="form-control form-control-sm custom-result-text-input re-nav-field"
                           placeholder="Type custom result"
                           value="{{ $isCustomSelected ? $res->value : '' }}"
                           data-ot-id="{{ $ot->id }}"
                           data-result-id="{{ $res->id }}">
                </div>
            @endif
        @else
            <input type="text"
                   name="results[{{ $res->id }}][value]"
                   id="result_input_{{ $res->id }}"
                   class="form-control result-value-input re-nav-field {{ $isCalc ? 'bg-light font-weight-bold text-primary border-info calculated-field' : '' }}"
                   style="{{ $effectiveBold ? 'font-weight: bold;' : '' }}"
                   value="{{ $res->value }}"
                   data-ot-id="{{ $ot->id }}"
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
                   data-text-ref="{{ $range && $range->reference_type === 'text' ? $range->text_reference : '' }}"
                   data-auto-interp="{{ $autoInterpEnabled ? '1' : '0' }}"
                   data-interp-ranges='@json($applicableInterpRanges)'
                   data-global-bold-setting="{{ $globalBoldSetting ? '1' : '0' }}"
                   @if($isCalc) readonly tabindex="-1" @endif
                   placeholder="{{ $isCalc ? 'Auto-calculated' : 'Enter value' }}"
                   aria-label="{{ $displayName }} result">
            @if($isCalc)
                <div class="d-flex align-items-center justify-content-between mt-1">
                    <span class="calc-indicator-badge text-xs" id="calc_indicator_{{ $res->id }}">
                        @if($res->value !== null && $res->value !== '')
                            <span class="text-success font-weight-semibold"><i class="fas fa-check-circle" aria-hidden="true"></i> Calculated</span>
                        @else
                            <span class="text-muted"><i class="fas fa-clock" aria-hidden="true"></i> Pending</span>
                        @endif
                    </span>
                </div>
            @endif
        @endif

        <input type="hidden" name="results[{{ $res->id }}][flag_override]" id="flag_override_input_{{ $res->id }}" value="">
        <input type="hidden" name="results[{{ $res->id }}][flag_override_reason]" id="flag_override_reason_{{ $res->id }}" value="">

        <div id="interp_display_{{ $res->id }}" class="mt-1 small" style="{{ ($initialInterpEval['matched'] || $initialInterpEval['status'] === 'conflict') ? '' : 'display:none;' }}">
            @if($initialInterpEval['status'] === 'conflict')
                <span class="badge badge-warning text-dark"><i class="fas fa-exclamation-triangle mr-1"></i> Conflicting interpretations</span>
            @elseif($initialInterpEval['matched'])
                <span class="badge badge-light border text-dark font-weight-normal"><i class="fas fa-tag text-primary mr-1"></i> {{ $initialInterpEval['label'] }}</span>
            @endif
        </div>
    </td>

    <td class="align-middle text-nowrap">
        <div class="d-flex align-items-center" style="gap: 4px;">
            <span class="re-flag-pill re-flag-{{ $initialFlag }}" id="flag_pill_{{ $res->id }}">
                {{ $flagLabelMap[$initialFlag] ?? 'N/A' }}
            </span>
            <select name="results[{{ $res->id }}][result_format_mode]"
                    id="format_mode_{{ $res->id }}"
                    class="form-control form-control-sm result-format-mode-select"
                    style="height: 26px; font-size: 0.72rem; width: 88px; padding: 1px 4px;"
                    data-result-id="{{ $res->id }}"
                    title="Report bold formatting mode"
                    aria-label="Bold formatting mode for {{ $displayName }}">
                <option value="auto" {{ $currentFormatMode === 'auto' ? 'selected' : '' }}>Auto</option>
                <option value="force_bold" {{ $currentFormatMode === 'force_bold' ? 'selected' : '' }}>Bold</option>
                <option value="force_regular" {{ $currentFormatMode === 'force_regular' ? 'selected' : '' }}>Regular</option>
            </select>
            <span class="d-none bold-status-indicator" id="bold_status_{{ $res->id }}">
                {{ $effectiveBold ? ($currentFormatMode === 'force_bold' ? 'BOLD (Manual)' : 'BOLD (Auto)') : ($currentFormatMode === 'force_regular' ? 'REGULAR (Manual)' : 'REGULAR (Auto)') }}
            </span>
        </div>
    </td>

    <td class="align-middle text-muted text-nowrap">{{ $res->display_unit ?? '—' }}</td>

    <td class="align-middle font-weight-semibold text-info text-nowrap" id="guide_display_{{ $res->id }}">{{ $guide }}</td>

    <td class="align-middle text-right text-nowrap">
        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
            <button type="button"
                    class="btn btn-icon-action js-toggle-history"
                    data-order-id="{{ $order->id }}"
                    data-test-id="{{ $ot->test_id }}"
                    data-param-id="{{ $res->test_parameter_id }}"
                    data-unit="{{ $res->display_unit ?? '' }}"
                    data-res-id="{{ $res->id }}"
                    data-toggle="tooltip"
                    title="Previous Patient Results"
                    aria-label="View previous results for {{ $displayName }}">
                <i class="fas fa-history" aria-hidden="true"></i>
            </button>

            <button type="button"
                    class="btn btn-icon-action js-flag-override-btn"
                    data-res-id="{{ $res->id }}"
                    data-param-name="{{ $displayName }}"
                    data-toggle="tooltip"
                    title="Override Result Flag"
                    aria-label="Override flag for {{ $displayName }}">
                <i class="fas fa-flag" aria-hidden="true"></i>
            </button>

            @if(!empty($showInlineCommentBtn))
                <button type="button"
                        class="btn btn-icon-action js-toggle-comment {{ $hasExistingComment ? 'btn-icon-primary' : '' }}"
                        data-ot-id="{{ $ot->id }}"
                        data-toggle="tooltip"
                        title="{{ $hasExistingComment ? 'Edit Test Comment' : 'Add Test Comment (Alt+C)' }}"
                        aria-label="Toggle comment for {{ $displayName }}">
                    <i class="fas fa-comment-medical" aria-hidden="true"></i>
                </button>
            @endif
        </div>
    </td>
</tr>

<!-- On-demand Previous Results Row -->
<tr id="history-row-{{ $res->id }}" class="d-none">
    <td colspan="6" class="p-0">
        <div class="re-history-panel" id="history-content-{{ $res->id }}">
            <i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Loading previous results...
        </div>
    </td>
</tr>

@if(!empty($showInlineCommentBtn))
    <tr id="comment-row-{{ $ot->id }}" class="{{ ($isEditMode && $hasExistingComment) ? '' : 'd-none' }}">
        <td colspan="6" class="p-0">
            <div class="re-comment-drawer">
                <label class="small font-weight-semibold text-muted mb-1 d-block" for="test_comment_{{ $ot->id }}">
                    <i class="fas fa-comment-medical text-primary mr-1" aria-hidden="true"></i> Comment for {{ $displayName }}
                </label>
                <textarea name="test_comments[{{ $ot->id }}]"
                          id="test_comment_{{ $ot->id }}"
                          class="form-control form-control-sm bg-white re-comment-input"
                          rows="2"
                          data-ot-id="{{ $ot->id }}"
                          placeholder="Enter test-specific clinical remarks...">{{ old('test_comments.'.$ot->id, $existingComment) }}</textarea>
            </div>
        </td>
    </tr>
@endif
