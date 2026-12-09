<aside class="re-navigator" id="reNavigator" aria-label="Test Navigator">
    <div class="re-nav-header">
        <span class="re-nav-title-text font-weight-bold text-dark" style="font-size: 0.78rem;">
            <i class="fas fa-compass text-primary mr-1" aria-hidden="true"></i> Tests ({{ $order->orderTests->where('result_status', '!=', 'cancelled')->count() }})
        </span>
        <div class="d-flex align-items-center" style="gap: 4px;">
            <button type="button"
                    class="btn btn-xs btn-light border re-nav-controls"
                    id="reNavExpandAll"
                    title="Expand all disciplines"
                    aria-label="Expand all disciplines">
                <i class="fas fa-plus-square" aria-hidden="true"></i>
            </button>
            <button type="button"
                    class="btn btn-xs btn-light border re-nav-controls"
                    id="reNavCollapseAll"
                    title="Collapse all disciplines"
                    aria-label="Collapse all disciplines">
                <i class="fas fa-minus-square" aria-hidden="true"></i>
            </button>
            <button type="button"
                    class="btn btn-xs btn-light border"
                    id="reNavToggleCollapse"
                    title="Collapse / expand navigator"
                    aria-label="Toggle test navigator panel">
                <i class="fas fa-chevron-left" id="reNavCollapseIcon" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <div class="re-nav-body">
        <div class="mb-2">
            <input type="text"
                   id="reNavSearchInput"
                   class="form-control form-control-sm"
                   style="height: 28px; font-size: 0.76rem;"
                   placeholder="Quick filter tests (Alt+F)..."
                   autocomplete="off"
                   aria-label="Quick filter ordered tests">
        </div>

        @foreach($disciplineGroups as $disciplineName => $discTests)
            <div class="re-nav-disc-group mb-1">
                <div class="re-nav-disc-title">
                    <span>{{ $disciplineName }}</span>
                    <span class="badge badge-light border" id="navDiscCount-{{ Str::slug($disciplineName) }}">
                        0/{{ $discTests->where('result_status', '!=', 'cancelled')->count() }}
                    </span>
                </div>
                @foreach($discTests as $ot)
                    @php
                        $isCancelled = $ot->result_status === 'cancelled';
                        $isReadOnly = !$isCancelled && ($ot->test?->test_type === 'manual_external');
                        $tName = $ot->test->test_name ?? 'Test';
                        $dotClass = $isCancelled ? 're-dot-cancelled' : ($isReadOnly ? 're-dot-readonly' : 're-dot-not-started');
                        $statusTitle = $isCancelled ? 'Cancelled' : ($isReadOnly ? 'Read Only (Manual/External)' : 'Not Started');
                    @endphp
                    <a href="#test-section-{{ $ot->id }}"
                       class="re-nav-item {{ $isCancelled ? 'is-cancelled' : '' }}"
                       data-ot-id="{{ $ot->id }}"
                       data-test-name="{{ strtolower($tName . ' ' . ($ot->test->test_code ?? '')) }}"
                       data-is-cancelled="{{ $isCancelled ? '1' : '0' }}"
                       data-is-readonly="{{ $isReadOnly ? '1' : '0' }}"
                       title="{{ $tName }} — {{ $statusTitle }}">
                        <span class="text-truncate">{{ $tName }}</span>
                        <span class="re-nav-dot {{ $dotClass }}" id="navDot-{{ $ot->id }}" title="{{ $statusTitle }}" aria-label="{{ $statusTitle }}"></span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>
</aside>
