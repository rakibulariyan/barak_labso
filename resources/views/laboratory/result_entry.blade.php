@extends('layouts.app')

@section('title', $order ? ($isEditMode ? 'Edit Results - ' : 'Enter Results - ') . $order->order_number : 'Rapid Result Entry')
@section('page-title')
    {{ $order ? (($isEditMode ? 'Edit Results: ' : 'Result Entry: ') . $order->order_number) : 'Rapid Result Entry' }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    @if($order)
        <li class="breadcrumb-item"><a href="{{ route('results.entry', ['date_from' => $dateFrom, 'date_to' => $dateTo, 'status' => $statusFilter]) }}">Result Entry</a></li>
        <li class="breadcrumb-item active">{{ $order->order_number }}</li>
    @else
        <li class="breadcrumb-item active">Result Entry</li>
    @endif
@endsection

@section('content')
<div class="re-workspace">
    @include('laboratory.partials.result_workspace_header')

    @if(!$order)
        <div class="card border-0 shadow-sm text-center py-5 bg-white mt-3" style="border-radius: 0.5rem;">
            <div class="mb-3 text-muted">
                <i class="far fa-calendar-check fa-3x text-muted" style="opacity: 0.45;" aria-hidden="true"></i>
            </div>
            <h5 class="font-weight-bold text-dark mb-1">No Pending Orders Found</h5>
            <p class="text-muted mx-auto mb-3 small" style="max-width: 480px;">
                No test requests requiring result entry were found between <strong>{{ \Carbon\Carbon::parse($dateFrom)->format('d M, Y') }}</strong> and <strong>{{ \Carbon\Carbon::parse($dateTo)->format('d M, Y') }}</strong> with the selected filter.
            </p>
            <div>
                <button type="button" class="btn btn-outline-primary btn-sm px-3 mr-2" id="empty_btn_today">
                    <i class="fas fa-calendar-day mr-1" aria-hidden="true"></i> Switch to Today
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" id="empty_btn_yesterday">
                    <i class="fas fa-history mr-1" aria-hidden="true"></i> Check Yesterday
                </button>
            </div>
        </div>
    @else
        <form action="{{ route('results.store', $order->id) }}" method="POST" id="resultForm">
            @csrf
            <input type="hidden" name="correction_reason" id="correction_reason_field" value="">
            <input type="hidden" name="date_from" value="{{ $dateFrom }}">
            <input type="hidden" name="date_to" value="{{ $dateTo }}">
            <input type="hidden" name="date" value="{{ $dateFrom }}">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="re-workspace-grid">
                @include('laboratory.partials.result_navigator')
                @include('laboratory.partials.result_entry_workspace')
            </div>

            @include('laboratory.partials.result_sticky_toolbar')
        </form>

        <!-- Modal: Correction / Amendment Reason -->
        <div class="modal fade" id="auditModal" tabindex="-1" role="dialog" aria-labelledby="auditModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title font-weight-bold" id="auditModalLabel">
                            <i class="fas fa-exclamation-triangle mr-2" aria-hidden="true"></i>
                            {{ $isAmendmentMode ? 'Report Amendment Reason Required' : 'Result Correction Reason Required' }}
                        </h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-2">
                            @if($isAmendmentMode)
                                You are amending a verified/released report. Amended results will require re-verification and approval before release.
                            @else
                                You are modifying clinical results that were previously entered. Please provide an audit reason:
                            @endif
                        </p>
                        <div class="form-group mb-0">
                            <label for="modal_correction_reason" class="font-weight-semibold small">Reason <span class="text-danger">*</span></label>
                            <textarea id="modal_correction_reason" rows="3" class="form-control" placeholder="Typo correction, re-run test values, clinical amendment..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-sm btn-danger font-weight-semibold" id="confirmAuditBtn">Confirm &amp; Submit</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Manual Flag Override -->
        <div class="modal fade" id="flagOverrideModal" tabindex="-1" role="dialog" aria-labelledby="flagOverrideModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header py-2">
                        <h6 class="modal-title font-weight-bold" id="flagOverrideModalLabel">Override Result Flag</h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="small text-muted mb-2" id="flagOverrideParamName">—</div>
                        <input type="hidden" id="flagOverrideResId" value="">
                        <div class="form-group mb-2">
                            <label for="flagOverrideSelect" class="small font-weight-semibold">Flag</label>
                            <select id="flagOverrideSelect" class="form-control form-control-sm">
                                <option value="normal">Normal</option>
                                <option value="low">Low</option>
                                <option value="high">High</option>
                                <option value="critical_low">Critical Low</option>
                                <option value="critical_high">Critical High</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label for="flagOverrideReasonInput" class="small font-weight-semibold">Reason <span class="text-danger">*</span></label>
                            <input type="text" id="flagOverrideReasonInput" class="form-control form-control-sm" placeholder="Clinical justification...">
                        </div>
                    </div>
                    <div class="modal-footer py-2 bg-light">
                        <button type="button" class="btn btn-xs btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-xs btn-primary font-weight-semibold" id="applyFlagOverrideBtn">Apply Override</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal: Keyboard Shortcuts Help -->
        <div class="modal fade" id="shortcutsHelpModal" tabindex="-1" role="dialog" aria-labelledby="shortcutsHelpModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header py-2 bg-light">
                        <h6 class="modal-title font-weight-bold" id="shortcutsHelpModalLabel">
                            <i class="fas fa-keyboard text-primary mr-2" aria-hidden="true"></i> Rapid Result Entry Shortcuts
                        </h6>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body p-3">
                        <table class="table table-sm table-bordered mb-0 small">
                            <tbody>
                                <tr><td><kbd>Enter</kbd></td><td>Move to next editable result field (never submits)</td></tr>
                                <tr><td><kbd>Tab</kbd> / <kbd>Shift</kbd>+<kbd>Tab</kbd></td><td>Move to next / previous focusable control</td></tr>
                                <tr><td><kbd>Alt</kbd>+<kbd>&darr;</kbd> / <kbd>Alt</kbd>+<kbd>&uarr;</kbd></td><td>Navigate to next / previous test</td></tr>
                                <tr><td><kbd>Alt</kbd>+<kbd>S</kbd></td><td>Save Draft</td></tr>
                                <tr><td><kbd>Alt</kbd>+<kbd>C</kbd></td><td>Open / toggle current test comments</td></tr>
                                <tr><td><kbd>Alt</kbd>+<kbd>F</kbd></td><td>Focus Test Navigator search</td></tr>
                                <tr><td><kbd>P</kbd> / <kbd>N</kbd> (Widal Matrix)</td><td>Mark Positive (+) / Negative (&minus;)</td></tr>
                                <tr><td><kbd>Esc</kbd></td><td>Close active overlay or drawer</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />
<style>
.select2-container--bootstrap4 .select2-selection--single {
    height: 32px !important;
    font-size: 0.8rem;
    padding: 0.2rem 0.5rem;
}
.select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
    line-height: 1.5;
    padding-left: 0;
}
.select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
    height: 32px !important;
}
.matrix-btn-pos, .matrix-btn-neg {
    font-size: 0.95rem; font-weight: bold; min-width: 30px; padding: 3px 7px; line-height: 1;
}
.matrix-btn-pos.active { background-color: #28a745 !important; border-color: #28a745 !important; color: #fff !important; }
.matrix-btn-neg.active { background-color: #dc3545 !important; border-color: #dc3545 !important; color: #fff !important; }
.table-calculated-row { background-color: rgba(23, 162, 184, 0.03); }
.badge-info-soft { background-color: #e0f2fe; color: #0369a1; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    var isEditMode = @json($isEditMode ?? false);
    var isAmendmentMode = @json($isAmendmentMode ?? false);
    var orderId = @json($order?->id);
    var expectedUpdatedAt = @json($order?->updated_at?->toIso8601String());
    var isDirty = false;
    var isSubmitting = false;
    var draftTimer = null;
    var activeDraftXhr = null;
    var activeOtId = null;

    if (typeof $.fn.select2 === 'function') {
        $('#order_selector').select2({
            theme: 'bootstrap4',
            placeholder: '-- Search & Select Patient / Order --',
            allowClear: false,
            width: '100%'
        });
    }

    $('[data-toggle="tooltip"]').tooltip({ trigger: 'hover focus', container: 'body' });

    function reloadWithFilters(targetOrderId) {
        var dateFrom = $('#filter_date_from').val();
        var dateTo = $('#filter_date_to').val();
        var status = $('#filter_status').val();
        var baseUrl = targetOrderId ? '{{ url("/results/entry") }}/' + targetOrderId : '{{ route("results.entry") }}';
        window.location.href = baseUrl + '?date_from=' + encodeURIComponent(dateFrom) + '&date_to=' + encodeURIComponent(dateTo) + '&status=' + encodeURIComponent(status);
    }

    $('#order_selector').on('change', function() {
        var oid = $(this).val();
        if (oid) reloadWithFilters(oid);
    });
    $('#filter_date_from, #filter_date_to, #filter_status').on('change', function() { reloadWithFilters(null); });
    $('#btn_date_today, #empty_btn_today').on('click', function() {
        var today = '{{ now()->toDateString() }}';
        $('#filter_date_from').val(today);
        $('#filter_date_to').val(today);
        reloadWithFilters(null);
    });
    $('#btn_date_yesterday, #empty_btn_yesterday').on('click', function() {
        var yday = '{{ now()->subDay()->toDateString() }}';
        $('#filter_date_from').val(yday);
        $('#filter_date_to').val(yday);
        reloadWithFilters(null);
    });

    @if($order)
    // ===== Navigator Collapse, Search, Expand/Collapse Disciplines =====
    $('#reNavToggleCollapse').on('click', function() {
        $('#reNavigator').toggleClass('is-collapsed');
        var collapsed = $('#reNavigator').hasClass('is-collapsed');
        $('#reNavCollapseIcon').toggleClass('fa-chevron-left', !collapsed).toggleClass('fa-chevron-right', collapsed);
    });

    $('#mobileNavToggleBtn').on('click', function() {
        $('#reNavigator').toggleClass('is-mobile-open');
    });

    $('#reNavExpandAll').on('click', function() {
        $('.re-discipline-collapse').collapse('show');
    });
    $('#reNavCollapseAll').on('click', function() {
        $('.re-discipline-collapse').collapse('hide');
    });

    $('#reNavSearchInput').on('input', function() {
        var q = $(this).val().trim().toLowerCase();
        $('.re-nav-item').each(function() {
            var name = $(this).data('test-name') || '';
            $(this).toggleClass('d-none', q !== '' && name.indexOf(q) === -1);
        });
    });

    function setActiveTest(otId) {
        activeOtId = otId;
        $('.re-nav-item').removeClass('is-active');
        $('.re-nav-item[data-ot-id="' + otId + '"]').addClass('is-active');
    }

    $(document).on('click', '.re-nav-item', function(e) {
        e.preventDefault();
        var otId = $(this).data('ot-id');
        setActiveTest(otId);
        $('#reNavigator').removeClass('is-mobile-open');

        var $anchor = $('#test-section-' + otId);
        var $collapse = $anchor.closest('.re-discipline-collapse');
        if ($collapse.length && !$collapse.hasClass('show')) {
            $collapse.collapse('show');
        }
        var $targetRow = $('.re-result-row[data-ot-id="' + otId + '"]').first();
        var scrollEl = $targetRow.length ? $targetRow[0] : $anchor[0];
        if (scrollEl) {
            scrollEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        var $firstEditable = $('.re-nav-field[data-ot-id="' + otId + '"]:not([readonly]):not(:disabled)').first();
        if ($firstEditable.length) {
            setTimeout(function() { $firstEditable.focus(); }, 180);
        }
    });

    // ===== Row Focus Highlight =====
    $(document).on('focus', '.re-nav-field, .re-comment-input', function() {
        $('.re-result-row').removeClass('is-active-row');
        $(this).closest('.re-result-row').addClass('is-active-row');
        var otId = $(this).data('ot-id');
        if (otId) setActiveTest(otId);
        if ($(this).is('input[type="text"]')) {
            $(this).select();
        }
    });

    // ===== Keyboard-First Navigation =====
    function getEditableFields() {
        return $('.re-nav-field:visible:not([readonly]):not(:disabled)');
    }

    $(document).on('keydown', '.re-nav-field', function(e) {
        if (e.key === 'Enter') {
            if ($(this).is('select')) {
                // Allow native Enter inside select or move forward if closed; prevent form submit
                e.preventDefault();
                var fields = getEditableFields();
                var idx = fields.index(this);
                if (idx >= 0 && idx < fields.length - 1) {
                    fields.eq(idx + 1).focus();
                }
                return false;
            }
            e.preventDefault();
            var fields = getEditableFields();
            var idx = fields.index(this);
            if (idx >= 0 && idx < fields.length - 1) {
                var nextEl = fields.eq(idx + 1);
                nextEl[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                nextEl.focus();
            }
            return false;
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
            $('#reNavigator').removeClass('is-mobile-open');
            $('.modal.show').modal('hide');
            return;
        }
        if (e.altKey && e.key === 'ArrowDown') {
            e.preventDefault();
            var items = $('.re-nav-item[data-is-cancelled="0"][data-is-readonly="0"]:visible');
            if (!items.length) return;
            var curIdx = items.index($('.re-nav-item.is-active'));
            var nextIdx = (curIdx >= 0 && curIdx < items.length - 1) ? curIdx + 1 : 0;
            items.eq(nextIdx).trigger('click');
        } else if (e.altKey && e.key === 'ArrowUp') {
            e.preventDefault();
            var items = $('.re-nav-item[data-is-cancelled="0"][data-is-readonly="0"]:visible');
            if (!items.length) return;
            var curIdx = items.index($('.re-nav-item.is-active'));
            var prevIdx = (curIdx > 0) ? curIdx - 1 : items.length - 1;
            items.eq(prevIdx).trigger('click');
        } else if (e.altKey && (e.key === 's' || e.key === 'S')) {
            e.preventDefault();
            if (!isAmendmentMode) saveDraft(false);
        } else if (e.altKey && (e.key === 'c' || e.key === 'C')) {
            e.preventDefault();
            var targetOt = activeOtId || $('.re-nav-item[data-is-cancelled="0"][data-is-readonly="0"]').first().data('ot-id');
            if (targetOt) toggleCommentDrawer(targetOt, true);
        } else if (e.altKey && (e.key === 'f' || e.key === 'F')) {
            e.preventDefault();
            $('#reNavigator').removeClass('is-collapsed').addClass('is-mobile-open');
            $('#reNavSearchInput').focus().select();
        }
    });

    // ===== Expandable Comments =====
    function toggleCommentDrawer(otId, focusInput) {
        var $drawer = $('#comment-row-' + otId);
        if (!$drawer.length) return;
        $drawer.toggleClass('d-none');
        if (!$drawer.hasClass('d-none') && focusInput) {
            $drawer.find('textarea').focus();
        }
    }

    $(document).on('click', '.js-toggle-comment', function() {
        toggleCommentDrawer($(this).data('ot-id'), true);
    });

    $(document).on('input', '.re-comment-input', function() {
        var otId = $(this).data('ot-id');
        var hasText = $.trim($(this).val()) !== '';
        $('.js-toggle-comment[data-ot-id="' + otId + '"]').toggleClass('btn-icon-primary', hasText);
        markDirty();
    });

    // ===== On-Demand Previous Results =====
    $(document).on('click', '.js-toggle-history', function() {
        var $btn = $(this);
        var resId = $btn.data('res-id');
        var $row = $('#history-row-' + resId);
        if (!$row.hasClass('d-none')) {
            $row.addClass('d-none');
            return;
        }
        $row.removeClass('d-none');
        if ($btn.data('loaded')) return;

        $.getJSON("{{ route('results.history-ajax', $order->id) }}", {
            test_id: $btn.data('test-id'),
            test_parameter_id: $btn.data('param-id'),
            unit: $btn.data('unit')
        }).done(function(res) {
            $btn.data('loaded', true);
            if (!res.success || !res.history || res.history.length === 0) {
                $('#history-content-' + resId).html('<span class="text-muted">No prior comparable results found for this patient.</span>');
                return;
            }
            var html = '<strong class="text-dark mr-2">Previous Results:</strong>';
            res.history.forEach(function(item, i) {
                html += '<span class="mr-3">' +
                    '<strong>' + $('<div>').text(item.value).html() + '</strong> ' +
                    (item.unit ? $('<div>').text(item.unit).html() + ' ' : '') +
                    '<span class="text-muted">(' + $('<div>').text(item.date).html() + (item.flag ? ' · ' + item.flag : '') + ')</span>' +
                '</span>';
            });
            $('#history-content-' + resId).html(html);
        }).fail(function() {
            $('#history-content-' + resId).html('<span class="text-danger">Failed to load previous results.</span>');
        });
    });

    // ===== Manual Flag Override =====
    $(document).on('click', '.js-flag-override-btn', function() {
        var resId = $(this).data('res-id');
        $('#flagOverrideResId').val(resId);
        $('#flagOverrideParamName').text($(this).data('param-name'));
        $('#flagOverrideReasonInput').val($('#flag_override_reason_' + resId).val() || '');
        $('#flagOverrideModal').modal('show');
    });

    $('#applyFlagOverrideBtn').on('click', function() {
        var resId = $('#flagOverrideResId').val();
        var flagVal = $('#flagOverrideSelect').val();
        var reason = $.trim($('#flagOverrideReasonInput').val());
        if (!reason) {
            alert('A reason is required to override a result flag.');
            return;
        }
        $('#flag_override_input_' + resId).val(flagVal);
        $('#flag_override_reason_' + resId).val(reason);
        setFlagPill(resId, flagVal);
        $('#flagOverrideModal').modal('hide');
        markDirty();
    });

    // ===== Flag & Bold Evaluation =====
    var flagLabels = {
        normal: 'Normal',
        low: 'Low',
        high: 'High',
        critical_low: 'Crit Low',
        critical_high: 'Crit High',
        abnormal: 'Abnormal',
        na: 'N/A'
    };

    function setFlagPill(resId, flagKey) {
        var $pill = $('#flag_pill_' + resId);
        if (!$pill.length) return;
        $pill.attr('class', 're-flag-pill re-flag-' + flagKey);
        $pill.text(flagLabels[flagKey] || 'N/A');
    }

    function matchInterpretationJS(valStr, input) {
        if (!input || input.dataset.autoInterp !== '1') {
            return { status: 'disabled', label: null, flag: null };
        }
        var raw = input.dataset.interpRanges;
        if (!raw) return { status: 'no_ranges', label: null, flag: null };
        var ranges = [];
        try { ranges = JSON.parse(raw); } catch (e) { return { status: 'no_ranges', label: null, flag: null }; }
        if (!ranges.length) return { status: 'no_ranges', label: null, flag: null };
        if (valStr === '' || valStr === null || isNaN(valStr)) {
            return { status: 'non_numeric', label: null, flag: null };
        }
        var val = parseFloat(valStr);
        if (isNaN(val)) return { status: 'non_numeric', label: null, flag: null };

        var matched = [];
        for (var i = 0; i < ranges.length; i++) {
            var r = ranges[i];
            var ok = true;
            if (r.min !== null && r.min !== undefined && r.min !== '') {
                var minV = parseFloat(r.min);
                ok = ok && (r.min_op === '>' ? (val > minV) : (val >= minV));
            }
            if (r.max !== null && r.max !== undefined && r.max !== '') {
                var maxV = parseFloat(r.max);
                ok = ok && (r.max_op === '<' ? (val < maxV) : (val <= maxV));
            }
            if ((r.min !== null && r.min !== '') || (r.max !== null && r.max !== '')) {
                if (ok) matched.push(r);
            }
        }
        if (matched.length === 0) return { status: 'unmatched', label: null, flag: null };
        if (matched.length > 1) return { status: 'conflict', label: null, flag: null };
        return { status: 'matched', label: matched[0].label, flag: matched[0].flag || null };
    }

    function evaluateFlagKey(valStr, hasRange, refType, min, max, critLow, critHigh, textRef, interpMatch) {
        if (!hasRange || valStr === '' || valStr === null) {
            return hasRange ? 'normal' : 'na';
        }
        refType = refType || 'between';
        if (refType === 'text') {
            if (textRef && textRef.trim() !== '') {
                return textRef.trim().toLowerCase() !== valStr.trim().toLowerCase() ? 'abnormal' : 'normal';
            }
            return 'normal';
        }
        if (isNaN(valStr)) return 'normal';
        var val = parseFloat(valStr);
        if (isNaN(val)) return 'normal';

        if (critLow !== '' && val <= parseFloat(critLow)) return 'critical_low';
        if (critHigh !== '' && val >= parseFloat(critHigh)) return 'critical_high';
        if (refType === 'interpretation') {
            return (interpMatch && interpMatch.status === 'matched' && interpMatch.flag) ? interpMatch.flag : 'normal';
        }
        if (refType === 'less_than' && max !== '' && val >= parseFloat(max)) return 'high';
        if (refType === 'less_than_equal' && max !== '' && val > parseFloat(max)) return 'high';
        if (refType === 'greater_than' && min !== '' && val <= parseFloat(min)) return 'low';
        if (refType === 'greater_than_equal' && min !== '' && val < parseFloat(min)) return 'low';
        if (refType === 'between') {
            if (min !== '' && val < parseFloat(min)) return 'low';
            if (max !== '' && val > parseFloat(max)) return 'high';
        }
        return 'normal';
    }

    function updateRowBoldDisplay(resId) {
        var input = document.getElementById('result_input_' + resId);
        var select = document.getElementById('format_mode_' + resId);
        if (!input || !select) return;

        var valStr = input.value.trim();
        if (valStr === '__CUSTOM__') {
            var customInput = document.getElementById('result_custom_input_' + resId);
            valStr = customInput ? customInput.value.trim() : '';
        }

        var hasRange = input.dataset.hasRange === '1';
        var interpMatch = matchInterpretationJS(valStr, input);
        var flagKey = evaluateFlagKey(
            valStr, hasRange, input.dataset.refType,
            input.dataset.min, input.dataset.max,
            input.dataset.critLow, input.dataset.critHigh,
            input.dataset.textRef || '',
            interpMatch
        );

        var $interpBox = $('#interp_display_' + resId);
        if ($interpBox.length) {
            if (interpMatch.status === 'conflict') {
                $interpBox.html('<span class="badge badge-warning text-dark"><i class="fas fa-exclamation-triangle mr-1"></i> Conflicting interpretations</span>').show();
            } else if (interpMatch.status === 'matched' && interpMatch.label) {
                $interpBox.html('<span class="badge badge-light border text-dark font-weight-normal"><i class="fas fa-tag text-primary mr-1"></i> ' + $('<div>').text(interpMatch.label).html() + '</span>').show();
            } else {
                $interpBox.hide().empty();
            }
        }

        var overrideVal = $('#flag_override_input_' + resId).val();
        if (!overrideVal) {
            setFlagPill(resId, (valStr === '' && !hasRange) ? 'na' : flagKey);
        }

        var isAbnormal = ['low', 'high', 'critical_low', 'critical_high', 'abnormal'].indexOf(flagKey) !== -1;
        var globalSetting = input.dataset.globalBoldSetting === '1';
        var mode = select.value;
        var isEffectiveBold = (mode === 'force_bold') || (mode === 'auto' && globalSetting && isAbnormal);
        input.style.fontWeight = isEffectiveBold ? 'bold' : 'normal';

        var badge = document.getElementById('bold_status_' + resId);
        if (badge) {
            if (mode === 'force_bold') badge.textContent = 'BOLD (Manual)';
            else if (mode === 'force_regular') badge.textContent = 'REGULAR (Manual)';
            else badge.textContent = isEffectiveBold ? 'BOLD (Auto)' : 'REGULAR (Auto)';
        }
    }

    $(document).on('change', '.result-value-select', function() {
        var resId = $(this).data('result-id');
        var val = $(this).val();
        var $customBox = $('#custom_input_container_' + resId);
        if (val === '__CUSTOM__') {
            $customBox.slideDown(120);
            $('#result_custom_input_' + resId).focus();
        } else {
            $customBox.slideUp(120);
        }
        updateRowBoldDisplay(resId);
    });

    $(document).on('input change', '.result-value-input, .custom-result-text-input, .result-format-mode-select', function() {
        var resId = $(this).data('result-id');
        if (resId) updateRowBoldDisplay(resId);
        updateCompletionTracking();
        markDirty();
    });

    // ===== Matrix Toggle Buttons =====
    $(document).on('click', '.matrix-btn-pos, .matrix-btn-neg', function() {
        var $btn = $(this);
        var $toggle = $btn.closest('.matrix-toggle');
        var resultId = $toggle.data('result-id');
        var val = $btn.data('value');

        $('input.matrix-cell-value[data-result-id="' + resultId + '"]').val(val);
        $btn.closest('td').removeClass('table-warning');
        $toggle.find('.matrix-btn-pos').removeClass('btn-success active').addClass('btn-outline-secondary');
        $toggle.find('.matrix-btn-neg').removeClass('btn-danger active').addClass('btn-outline-secondary');
        if (val === '+') {
            $btn.removeClass('btn-outline-secondary').addClass('btn-success active');
        } else {
            $btn.removeClass('btn-outline-secondary').addClass('btn-danger active');
        }

        updateCompletionTracking();
        markDirty();

        var $allBtns = $('.matrix-btn-pos, .matrix-btn-neg').filter(':visible');
        var idx = $allBtns.index($btn);
        if (idx >= 0 && idx < $allBtns.length - 2) {
            $allBtns.eq(idx + 2).focus();
        }
    });

    $(document).on('keydown', '.matrix-btn-pos, .matrix-btn-neg', function(e) {
        if (e.key === 'p' || e.key === 'P') {
            $(this).closest('.matrix-toggle').find('.matrix-btn-pos').trigger('click');
            e.preventDefault();
        } else if (e.key === 'n' || e.key === 'N') {
            $(this).closest('.matrix-toggle').find('.matrix-btn-neg').trigger('click');
            e.preventDefault();
        }
    });

    // ===== Real-Time Completion Tracking =====
    function updateCompletionTracking() {
        var totalTests = 0;
        var completedTests = 0;
        var remainingFields = 0;
        var errorCount = $('.re-result-row.is-invalid-row').length;

        var discTotals = {};
        var discCompleted = {};

        $('.re-test-anchor').each(function() {
            var otId = $(this).data('ot-id');
            var disc = $(this).data('discipline');
            if (!discTotals[disc]) { discTotals[disc] = 0; discCompleted[disc] = 0; }

            var $navItem = $('.re-nav-item[data-ot-id="' + otId + '"]');
            if ($navItem.data('is-cancelled') == 1) return;
            if ($navItem.data('is-readonly') == 1) {
                totalTests++;
                completedTests++;
                discTotals[disc]++;
                discCompleted[disc]++;
                return;
            }

            totalTests++;
            discTotals[disc]++;

            var $inputs = $('.result-value-input[data-ot-id="' + otId + '"]:not([readonly]), .matrix-cell-value[data-ot-id="' + otId + '"]');
            var totalInputs = $inputs.length;
            var filledInputs = 0;

            $inputs.each(function() {
                var val = $.trim($(this).val());
                if (val === '__CUSTOM__') {
                    val = $.trim($('#result_custom_input_' + $(this).data('result-id')).val());
                }
                if (val !== '') {
                    filledInputs++;
                } else {
                    remainingFields++;
                }
            });

            var $dot = $('#navDot-' + otId);
            var hasError = $('.re-result-row.is-invalid-row[data-ot-id="' + otId + '"]').length > 0;

            if (hasError) {
                $dot.attr('class', 're-nav-dot re-dot-error').attr('title', 'Validation Error');
            } else if (totalInputs > 0 && filledInputs === totalInputs) {
                completedTests++;
                discCompleted[disc]++;
                $dot.attr('class', 're-nav-dot re-dot-completed').attr('title', 'Completed');
            } else if (filledInputs > 0) {
                $dot.attr('class', 're-nav-dot re-dot-in-progress').attr('title', 'In Progress');
            } else {
                $dot.attr('class', 're-nav-dot re-dot-not-started').attr('title', 'Not Started');
            }
        });

        Object.keys(discTotals).forEach(function(disc) {
            var c = discCompleted[disc] || 0;
            var t = discTotals[disc] || 0;
            $('#navDiscCount-' + disc).text(c + '/' + t);
            $('#discProgressBadge-' + disc).text(c + '/' + t + ' done');
        });

        var pct = totalTests > 0 ? Math.round((completedTests / totalTests) * 100) : 0;
        $('#headerProgressText').text(completedTests + '/' + totalTests);
        $('#headerProgressPct').text(pct + '%');
        $('#headerProgressBar').css('width', pct + '%').attr('aria-valuenow', pct);
        $('#toolbarCompletedCount').text(completedTests + '/' + totalTests);
        $('#toolbarRemainingFields').text(remainingFields);
        $('#toolbarErrorCount').text(errorCount);
        $('#toolbarErrorWrap').toggleClass('d-none', errorCount === 0);
    }

    // ===== Debounced Auto-Draft Saving =====
    function setDraftBadge(state, text, timeStr) {
        var $badge = $('#draftStatusBadge');
        if (!$badge.length) return;
        var cls = 'lis-badge ';
        if (state === 'saving') cls += 'lis-badge-info';
        else if (state === 'saved') cls += 'lis-badge-success';
        else if (state === 'unsaved') cls += 'lis-badge-warning';
        else cls += 'lis-badge-danger';
        $badge.attr('class', cls);
        $('#draftStatusText').text(text);
        if (timeStr) {
            $('#draftLastSavedAt').text('at ' + timeStr).removeClass('d-none');
        }
    }

    function markDirty() {
        isDirty = true;
        if (!isAmendmentMode) {
            setDraftBadge('unsaved', navigator.onLine ? 'Unsaved Changes' : 'Offline — Changes Kept Locally');
            clearTimeout(draftTimer);
            draftTimer = setTimeout(function() {
                if (navigator.onLine) saveDraft(false);
            }, 1500);
        }
    }

    function saveDraft(forceOverwrite) {
        if (isAmendmentMode || isSubmitting) return;
        if (!navigator.onLine) {
            setDraftBadge('error', 'Offline');
            return;
        }
        if (activeDraftXhr && activeDraftXhr.readyState !== 4) {
            activeDraftXhr.abort();
        }

        setDraftBadge('saving', 'Saving...');
        var payloadResults = {};
        $('.result-value-input, .matrix-cell-value').each(function() {
            var resId = $(this).data('result-id');
            if (!resId) return;
            var obj = { value: $(this).val() };
            var $custom = $('#result_custom_input_' + resId);
            if ($custom.length) obj.custom_value = $custom.val();
            var $fmt = $('#format_mode_' + resId);
            if ($fmt.length) obj.result_format_mode = $fmt.val();
            payloadResults[resId] = obj;
        });
        var payloadComments = {};
        $('.re-comment-input').each(function() {
            payloadComments[$(this).data('ot-id')] = $(this).val();
        });

        activeDraftXhr = $.ajax({
            url: "{{ route('results.draft-ajax', $order->id) }}",
            type: 'POST',
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            data: {
                expected_updated_at: expectedUpdatedAt,
                force_overwrite: forceOverwrite ? 1 : 0,
                results: payloadResults,
                test_comments: payloadComments
            },
            success: function(res) {
                if (res && res.success) {
                    isDirty = false;
                    expectedUpdatedAt = res.updated_at || expectedUpdatedAt;
                    setDraftBadge('saved', 'All Changes Saved', res.saved_at);
                }
            },
            error: function(xhr) {
                if (xhr.statusText === 'abort') return;
                if (xhr.status === 409) {
                    setDraftBadge('error', 'Concurrent Edit Conflict');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Concurrent Modification Detected',
                        text: 'Another user updated results for this request. Reload to see their changes or overwrite with yours?',
                        showCancelButton: true,
                        confirmButtonText: 'Overwrite with Mine',
                        cancelButtonText: 'Reload Page'
                    }).then(function(choice) {
                        if (choice.isConfirmed) saveDraft(true);
                        else if (choice.dismiss === Swal.DismissReason.cancel) window.location.reload();
                    });
                } else {
                    setDraftBadge('error', 'Save Failed — Retry');
                }
            }
        });
    }

    $('#saveDraftBtn').on('click', function() { saveDraft(false); });
    $(document).on('click', '#draftStatusBadge', function() {
        if ($('#draftStatusText').text().indexOf('Failed') !== -1) saveDraft(false);
    });
    window.addEventListener('offline', function() { setDraftBadge('error', 'Offline'); });
    window.addEventListener('online', function() { if (isDirty && !isAmendmentMode) saveDraft(false); });

    window.addEventListener('beforeunload', function(e) {
        if (isDirty && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // ===== AJAX Auto-Calculation Engine =====
    var calcTimer = null;
    var calcSeq = 0;
    var latestCalcSeq = 0;

    $(document).on('input change', '.result-value-input:not([readonly])', function() {
        if ($('.calculated-field').length === 0) return;
        clearTimeout(calcTimer);
        $('.calculated-field').each(function() {
            $('#calc_indicator_' + $(this).data('result-id')).html('<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Calculating...</span>');
        });
        calcTimer = setTimeout(triggerAjaxRecalculation, 350);
    });

    function triggerAjaxRecalculation() {
        var currentSeq = ++calcSeq;
        var payloadResults = {};
        $('.result-value-input').each(function() {
            payloadResults[$(this).data('result-id')] = { value: $(this).val() };
        });

        $.ajax({
            url: "{{ route('results.calculate-ajax', $order->id) }}",
            type: 'POST',
            data: { results: payloadResults, sequence: currentSeq },
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function(response) {
                if (currentSeq < latestCalcSeq) return;
                latestCalcSeq = currentSeq;
                if (!response.success || !response.calculated_results) return;

                Object.entries(response.calculated_results).forEach(function([resId, data]) {
                    var $input = $('#result_input_' + resId);
                    var $ind = $('#calc_indicator_' + resId);
                    var $guide = $('#guide_display_' + resId);

                    if (data.status === 'calculated') {
                        $input.val(data.value).removeClass('border-danger border-warning').addClass('border-success');
                        $ind.html('<span class="text-success font-weight-semibold"><i class="fas fa-check-circle"></i> Calculated</span>');
                    } else if (data.status === 'pending') {
                        $input.val('').removeClass('border-success border-danger').addClass('border-warning');
                        $ind.html('<span class="text-muted"><i class="fas fa-clock"></i> Pending</span>');
                    } else {
                        $input.val('').removeClass('border-success border-warning').addClass('border-danger');
                        $ind.html('<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> ' + (data.error_message || 'Error') + '</span>');
                    }
                    if (data.range_guide) $guide.text(data.range_guide);
                    updateRowBoldDisplay(resId);
                });
                updateCompletionTracking();
            }
        });
    }

    // ===== Submit / Update Results =====
    $('#saveResultBtn').on('click', function() {
        if (isSubmitting) return;
        var missingMatrix = false;
        var firstMissingCell = null;
        $('.matrix-table').each(function() {
            $(this).find('input.matrix-cell-value').each(function() {
                if (!$(this).val()) {
                    missingMatrix = true;
                    $(this).closest('td').addClass('table-warning');
                    if (!firstMissingCell) firstMissingCell = $(this).closest('td').find('button').first();
                } else {
                    $(this).closest('td').removeClass('table-warning');
                }
            });
        });

        if (missingMatrix) {
            Swal.fire({
                icon: 'warning',
                title: 'Incomplete Matrix',
                text: 'Please complete all agglutination observations before submitting. Highlighted cells are missing.'
            }).then(function() {
                if (firstMissingCell && firstMissingCell.length) firstMissingCell.focus();
            });
            return;
        }

        var isModified = isAmendmentMode;
        $('.result-value-input, .matrix-cell-value').each(function() {
            var original = $(this).data('original-value');
            var current = $(this).val();
            if (original !== '' && original !== undefined && original !== null && original.toString() !== current.toString()) {
                isModified = true;
            }
        });

        if (isModified) {
            $('#auditModal').modal('show');
            setTimeout(function() { $('#modal_correction_reason').focus(); }, 250);
        } else {
            submitFinalForm();
        }
    });

    $('#confirmAuditBtn').on('click', function() {
        var reason = $.trim($('#modal_correction_reason').val());
        if (!reason) {
            alert('Please enter a correction/amendment reason.');
            $('#modal_correction_reason').focus();
            return;
        }
        $('#correction_reason_field').val(reason);
        $('#auditModal').modal('hide');
        submitFinalForm();
    });

    function submitFinalForm() {
        isSubmitting = true;
        isDirty = false;
        $('#saveResultBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Submitting...');
        $('#resultForm').submit();
    }

    // ===== Initialization =====
    $('.result-format-mode-select').each(function() {
        updateRowBoldDisplay($(this).data('result-id'));
    });
    updateCompletionTracking();
    if ($('.calculated-field').length > 0) {
        triggerAjaxRecalculation();
    }

    // Auto-focus first incomplete (Result Entry) or first editable (Edit Mode)
    var $autoFocusTarget = null;
    if (!isEditMode) {
        $autoFocusTarget = getEditableFields().filter(function() { return $.trim($(this).val()) === ''; }).first();
    }
    if (!$autoFocusTarget || !$autoFocusTarget.length) {
        $autoFocusTarget = getEditableFields().first();
    }
    if ($autoFocusTarget && $autoFocusTarget.length) {
        $autoFocusTarget.focus();
    }
    @endif
});
</script>
@endpush
