<div class="re-sticky-toolbar" role="region" aria-label="Result Entry Actions">
    <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
        <div class="d-flex align-items-center flex-wrap" style="gap: 12px;">
            <div class="d-flex align-items-center small" id="draftStatusContainer" aria-live="polite">
                @if($isAmendmentMode)
                    <span class="lis-badge lis-badge-warning">
                        <i class="fas fa-shield-alt" aria-hidden="true"></i> Amendment Mode (Reason Required)
                    </span>
                @else
                    <span class="lis-badge lis-badge-muted" id="draftStatusBadge">
                        <i class="fas fa-check-circle" aria-hidden="true"></i> <span id="draftStatusText">All Changes Saved</span>
                    </span>
                    <span class="text-muted ml-2 small d-none" id="draftLastSavedAt"></span>
                @endif
            </div>

            <div class="small text-muted d-none d-sm-inline-flex align-items-center" style="gap: 8px;">
                <span>Completed: <strong class="text-dark" id="toolbarCompletedCount">0/0</strong></span>
                <span>&middot;</span>
                <span>Remaining Fields: <strong class="text-dark" id="toolbarRemainingFields">0</strong></span>
                <span class="d-none text-danger font-weight-semibold" id="toolbarErrorWrap">
                    &middot; Errors: <strong id="toolbarErrorCount">0</strong>
                </span>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-toggle="modal"
                    data-target="#shortcutsHelpModal"
                    title="Keyboard Shortcuts (?)"
                    aria-label="Show keyboard shortcuts">
                <i class="fas fa-keyboard" aria-hidden="true"></i>
            </button>

            <a href="{{ route('results.entry', ['date' => $selectedDate, 'status' => $statusFilter]) }}"
               class="btn btn-sm btn-outline-secondary font-weight-semibold">
                <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back
            </a>

            @if(!$isAmendmentMode)
                <button type="button"
                        class="btn btn-sm btn-outline-primary font-weight-semibold"
                        id="saveDraftBtn"
                        title="Save Draft (Alt+S)">
                    <i class="fas fa-save mr-1" aria-hidden="true"></i> Save Draft
                </button>
            @endif

            <button type="button"
                    class="btn btn-sm btn-success font-weight-semibold px-3"
                    id="saveResultBtn">
                <i class="fas fa-check mr-1" aria-hidden="true"></i> {{ $isEditMode ? 'Update Results' : 'Submit Results' }}
            </button>
        </div>
    </div>
</div>
