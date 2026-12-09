<div class="re-main-panel">
    @foreach($disciplineGroups as $disciplineName => $discTests)
        @php
            $discSlug = Str::slug($disciplineName);
            $activeDiscTests = $discTests->where('result_status', '!=', 'cancelled');
            $singleTests = $activeDiscTests->filter(function ($ot) {
                if (!$ot->test || $ot->test->test_type === 'manual_external') return false;
                if (($ot->test->report_type ?? 'standard') === 'matrix') return false;
                return $ot->results->count() <= 1 && !$ot->results->contains(fn($r) => !empty($r->display_section));
            });
            $complexTests = $activeDiscTests->filter(fn($ot) => !$singleTests->contains('id', $ot->id));
            $cancelledTests = $discTests->where('result_status', 'cancelled');
        @endphp

        <div class="re-discipline-card" id="discipline-card-{{ $discSlug }}" data-discipline="{{ $discSlug }}">
            <div class="re-discipline-header"
                 data-toggle="collapse"
                 data-target="#discipline-body-{{ $discSlug }}"
                 aria-expanded="true"
                 aria-controls="discipline-body-{{ $discSlug }}"
                 role="button"
                 tabindex="0">
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <i class="fas fa-layer-group text-primary" aria-hidden="true"></i>
                    <span class="font-weight-bold text-dark" style="font-size: 0.88rem;">{{ $disciplineName }}</span>
                    <span class="badge badge-light border text-muted">{{ $activeDiscTests->count() }} {{ Str::plural('test', $activeDiscTests->count()) }}</span>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <span class="lis-badge lis-badge-muted" id="discProgressBadge-{{ $discSlug }}">
                        0/{{ $activeDiscTests->count() }} done
                    </span>
                    <i class="fas fa-chevron-down text-muted small re-collapse-chevron" aria-hidden="true"></i>
                </div>
            </div>

            <div class="collapse show re-discipline-collapse" id="discipline-body-{{ $discSlug }}">
                {{-- 1. Shared Compact Table for Single-Parameter Tests under this Discipline --}}
                @if($singleTests->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table re-table">
                            <thead>
                                <tr>
                                    <th>Test Name</th>
                                    <th style="width: 210px;">Result</th>
                                    <th style="width: 175px;">Flag &amp; Style</th>
                                    <th style="width: 85px;">Unit</th>
                                    <th style="width: 145px;">Reference Range</th>
                                    <th class="text-right" style="width: 96px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($singleTests as $ot)
                                    @php $res = $ot->results->first(); @endphp
                                    @if($res)
                                        <tr id="test-section-{{ $ot->id }}" class="re-test-anchor d-none" data-ot-id="{{ $ot->id }}" data-discipline="{{ $discSlug }}"></tr>
                                        @include('laboratory.partials.result_row_fields', [
                                            'order' => $order,
                                            'ot' => $ot,
                                            'res' => $res,
                                            'displayName' => $ot->test->test_name ?? $res->display_name,
                                            'secName' => '',
                                            'showInlineCommentBtn' => true,
                                            'isEditMode' => $isEditMode,
                                        ])
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                {{-- 2. Dedicated Compact Grouped Tables for Profiles, Urine R/E, Widal Matrix & Manual Tests --}}
                @foreach($complexTests as $ot)
                    @php
                        $reportType = $ot->test->report_type ?? 'standard';
                        $testName = $ot->test->test_name ?? 'Test';
                        $testCode = $ot->test->test_code ?? '';
                        $hasCodeInName = !empty($testCode) && stripos($testName, $testCode) !== false;
                        $displayHeading = ($hasCodeInName || empty($testCode)) ? $testName : "{$testName} ({$testCode})";
                        $existingComment = $ot->comments ?? '';
                        $hasExistingComment = trim((string) $existingComment) !== '';
                    @endphp

                    <div class="re-test-subcard re-test-anchor" id="test-section-{{ $ot->id }}" data-ot-id="{{ $ot->id }}" data-discipline="{{ $discSlug }}">
                        @if($ot->test && $ot->test->test_type === 'manual_external')
                            <div class="re-test-subheader">
                                <div>
                                    <span class="font-weight-bold text-info" style="font-size: 0.84rem;">
                                        <i class="fas fa-file-medical-alt mr-1" aria-hidden="true"></i> {{ $displayHeading }}
                                    </span>
                                    <span class="lis-badge lis-badge-info ml-2">Manual / External (Read Only)</span>
                                </div>
                                <span class="small text-muted">Managed via external report workflow</span>
                            </div>
                        @else
                            <div class="re-test-subheader">
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <i class="fas fa-flask text-success" aria-hidden="true"></i>
                                    <span class="font-weight-bold text-dark" style="font-size: 0.85rem;">{{ $displayHeading }}</span>
                                    @if($reportType === 'matrix')
                                        <span class="lis-badge lis-badge-primary">Widal / Matrix</span>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <button type="button"
                                            class="btn btn-icon-action js-toggle-comment {{ $hasExistingComment ? 'btn-icon-primary' : '' }}"
                                            data-ot-id="{{ $ot->id }}"
                                            data-toggle="tooltip"
                                            title="{{ $hasExistingComment ? 'Edit Test Comment' : 'Add Test Comment (Alt+C)' }}"
                                            aria-label="Toggle comment for {{ $displayHeading }}">
                                        <i class="fas fa-comment-medical" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            @if($reportType === 'matrix')
                                @php
                                    $matrixCols = $ot->test->matrixColumns->sortBy('display_order');
                                    $antigenResults = [];
                                    foreach ($ot->results as $res) {
                                        $pid = $res->test_parameter_id;
                                        if (!isset($antigenResults[$pid])) {
                                            $antigenResults[$pid] = ['param' => $res->parameter, 'cols' => []];
                                        }
                                        $antigenResults[$pid]['cols'][$res->matrix_column_id] = $res;
                                    }
                                    uasort($antigenResults, fn($a, $b) => ($a['param']->sort_order ?? 0) <=> ($b['param']->sort_order ?? 0));
                                @endphp
                                <div class="table-responsive">
                                    <table class="table table-bordered re-table matrix-table" id="matrix-table-{{ $ot->id }}">
                                        <thead>
                                            <tr>
                                                <th style="width: 46px;" class="text-center">#</th>
                                                <th>Antigen</th>
                                                @foreach($matrixCols as $col)
                                                    <th class="text-center" style="width: 88px;">{{ $col->header_name }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($antigenResults as $antigenRow)
                                                @php
                                                    $antigenParam = $antigenRow['param'];
                                                    $colResults = $antigenRow['cols'];
                                                @endphp
                                                <tr>
                                                    <td class="text-center font-weight-semibold text-muted">{{ $antigenParam->sort_order ?? '—' }}</td>
                                                    <td class="font-weight-semibold text-dark">{{ $antigenParam->parameter_name }}</td>
                                                    @foreach($matrixCols as $col)
                                                        @php
                                                            $cellResult = $colResults[$col->id] ?? null;
                                                            $cellValue = $cellResult ? ($cellResult->value ?? '') : '';
                                                            $cellId = $cellResult ? $cellResult->id : null;
                                                        @endphp
                                                        <td class="text-center p-1">
                                                            @if($cellId)
                                                                <input type="hidden"
                                                                       name="results[{{ $cellId }}][value]"
                                                                       class="matrix-cell-value"
                                                                       value="{{ $cellValue }}"
                                                                       data-ot-id="{{ $ot->id }}"
                                                                       data-original-value="{{ $cellValue }}"
                                                                       data-result-id="{{ $cellId }}">
                                                                <div class="btn-group matrix-toggle" data-result-id="{{ $cellId }}" role="group">
                                                                    <button type="button"
                                                                            class="btn btn-xs matrix-btn-pos {{ $cellValue === '+' ? 'btn-success active' : 'btn-outline-secondary' }}"
                                                                            data-value="+" tabindex="0">+</button>
                                                                    <button type="button"
                                                                            class="btn btn-xs matrix-btn-neg {{ in_array($cellValue, ['-', '−'], true) ? 'btn-danger active' : 'btn-outline-secondary' }}"
                                                                            data-value="-" tabindex="0">-</button>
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
                                <div class="px-3 py-1 bg-light border-top small text-muted">
                                    <i class="fas fa-keyboard mr-1" aria-hidden="true"></i>
                                    Shortcuts: <kbd>P</kbd> = Positive (+), <kbd>N</kbd> = Negative (−), <kbd>Tab</kbd> = Next cell.
                                </div>
                            @else
                                @php
                                    $resultsSorted = $ot->results->sortBy(function ($res) {
                                        $secOrder = 999999;
                                        $paramOrder = 999999;
                                        if ($res->parameter) {
                                            $secOrder = $res->parameter->reportSection ? (int) $res->parameter->reportSection->display_order : 999998;
                                            $paramOrder = (int) $res->parameter->sort_order;
                                        }
                                        return $secOrder * 100000 + $paramOrder;
                                    });
                                    $groupedResults = [];
                                    foreach ($resultsSorted as $res) {
                                        $sec = $res->display_section ?: '';
                                        $groupedResults[$sec][] = $res;
                                    }
                                @endphp
                                <div class="table-responsive">
                                    <table class="table re-table">
                                        <thead>
                                            <tr>
                                                <th>Parameter</th>
                                                <th style="width: 210px;">Result</th>
                                                <th style="width: 175px;">Flag &amp; Style</th>
                                                <th style="width: 85px;">Unit</th>
                                                <th style="width: 145px;">Reference Range</th>
                                                <th class="text-right" style="width: 72px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($groupedResults as $secName => $results)
                                                @if($secName)
                                                    <tr class="bg-light">
                                                        <td colspan="6" class="font-weight-bold text-primary py-1 px-3" style="font-size: 0.78rem; border-top: 1px solid #cbd5e1;">
                                                            <i class="fas fa-folder-open mr-1" aria-hidden="true"></i> {{ $secName }}
                                                        </td>
                                                    </tr>
                                                @endif
                                                @foreach($results as $res)
                                                    @include('laboratory.partials.result_row_fields', [
                                                        'order' => $order,
                                                        'ot' => $ot,
                                                        'res' => $res,
                                                        'displayName' => $res->display_name,
                                                        'secName' => $secName,
                                                        'showInlineCommentBtn' => false,
                                                        'isEditMode' => $isEditMode,
                                                    ])
                                                @endforeach
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            <!-- Expandable Profile/Test Comment Drawer -->
                            <div id="comment-row-{{ $ot->id }}" class="re-comment-drawer {{ ($isEditMode && $hasExistingComment) ? '' : 'd-none' }}">
                                <label class="small font-weight-semibold text-muted mb-1 d-block" for="test_comment_{{ $ot->id }}">
                                    <i class="fas fa-comment-medical text-primary mr-1" aria-hidden="true"></i> Comments / Remarks for {{ $displayHeading }}
                                </label>
                                <textarea name="test_comments[{{ $ot->id }}]"
                                          id="test_comment_{{ $ot->id }}"
                                          class="form-control form-control-sm bg-white re-comment-input"
                                          rows="2"
                                          data-ot-id="{{ $ot->id }}"
                                          placeholder="Enter test-specific findings or clinical remarks...">{{ old('test_comments.'.$ot->id, $existingComment) }}</textarea>
                            </div>
                        @endif
                    </div>
                @endforeach

                {{-- 3. Cancelled Tests Notice (Read-only, excluded from progress) --}}
                @foreach($cancelledTests as $ot)
                    <div class="re-test-subcard px-3 py-2 bg-light text-muted small d-flex justify-content-between align-items-center" id="test-section-{{ $ot->id }}">
                        <span><del>{{ $ot->test->test_name ?? 'Test' }}</del></span>
                        <span class="lis-badge lis-badge-danger">Cancelled (Excluded)</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
