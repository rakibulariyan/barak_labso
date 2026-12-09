<!-- Compact Request Selector Strip -->
<div class="re-filter-strip mb-2">
    <div class="form-row align-items-end">
        <div class="col-12 col-md-4 col-lg-4 mb-2 mb-md-0">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="small font-weight-semibold text-muted mb-0">
                    <i class="far fa-calendar-alt text-primary mr-1" aria-hidden="true"></i> Date Range
                </label>
                <div class="btn-group btn-group-xs">
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btn_date_today">Today</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btn_date_yesterday">Y'day</button>
                </div>
            </div>
            <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-light text-xs font-weight-semibold">From</span>
                </div>
                <input type="date" id="filter_date_from" name="date_from" class="form-control" value="{{ $dateFrom }}" aria-label="Filter from date">
                <div class="input-group-prepend input-group-append">
                    <span class="input-group-text bg-light text-xs font-weight-semibold">To</span>
                </div>
                <input type="date" id="filter_date_to" name="date_to" class="form-control" value="{{ $dateTo }}" aria-label="Filter to date">
            </div>
        </div>

        <div class="col-12 col-md-3 col-lg-3 mb-2 mb-md-0">
            <label for="filter_status" class="small font-weight-semibold text-muted mb-1 d-block">
                <i class="fas fa-filter text-info mr-1" aria-hidden="true"></i> Queue Filter
            </label>
            <select id="filter_status" name="status" class="custom-select" aria-label="Filter requests by queue status">
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending Result Entry</option>
                <option value="corrections" {{ $statusFilter === 'corrections' ? 'selected' : '' }}>Correction Required</option>
                <option value="all_active" {{ $statusFilter === 'all_active' ? 'selected' : '' }}>All Active Requests</option>
                <option value="manual_external" {{ $statusFilter === 'manual_external' ? 'selected' : '' }}>Manual / External Reports</option>
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Requests in Range</option>
            </select>
        </div>

        <div class="col-12 col-md-5 col-lg-5">
            <label for="order_selector" class="small font-weight-semibold text-muted mb-1 d-flex justify-content-between">
                <span><i class="fas fa-search text-success mr-1" aria-hidden="true"></i> Patient / Test Request</span>
                <span class="badge badge-light border text-muted" id="orders_count_badge">{{ count($orders) }} available</span>
            </label>
            <select id="order_selector" class="form-control form-control-sm select2" style="width: 100%;" aria-label="Select patient or test request">
                <option value="">-- Search &amp; Select Patient / Order ({{ count($orders) }} available) --</option>
                @foreach($orders as $ordItem)
                    @php
                        $ageDisplay = $ordItem->patient ? $ordItem->patient->getAgeDisplayOn($ordItem->created_at) : 'N/A';
                        $gender = ucfirst($ordItem->patient->gender ?? '-');
                        $ptName = $ordItem->patient->name ?? 'Unknown Patient';
                        $isManualOnly = $ordItem->orderTests->where('result_status', '!=', 'cancelled')->every(fn($ot) => $ot->test && $ot->test->test_type === 'manual_external');
                        $suffixBadge = $isManualOnly ? ' [Manual]' : '';
                        $label = "{$ordItem->order_number} – {$ptName} ({$ageDisplay}, {$gender}){$suffixBadge}";
                        $isSelected = $order && $order->id == $ordItem->id;
                    @endphp
                    <option value="{{ $ordItem->id }}"
                            data-url="{{ route('results.edit', $ordItem->id) }}?date_from={{ $dateFrom }}&date_to={{ $dateTo }}&status={{ $statusFilter }}"
                            {{ $isSelected ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

@if($order)
    @php
        $tz = \App\Services\PaymentService::getTimezone();
        $regAt = ($order->registered_at ?? $order->created_at)?->copy()->timezone($tz);
        $colAt = $order->sample_collected_at?->copy()->timezone($tz);
        $ageStr = $order->patient ? $order->patient->getAgeDisplayOn($order->created_at) : 'N/A';
        $genderStr = ucfirst($order->patient->gender ?? 'N/A');
        $totalOrderedTests = $order->orderTests->where('result_status', '!=', 'cancelled')->count();

        $statusBadgeClass = match ($order->status) {
            'pending' => 'lis-badge-muted',
            'sample_collected', 'processing' => 'lis-badge-info',
            'resulted' => 'lis-badge-primary',
            'verified' => 'lis-badge-warning',
            'released' => 'lis-badge-success',
            'cancelled' => 'lis-badge-danger',
            default => 'lis-badge-muted',
        };
    @endphp

    <!-- Sticky Compact LIS Patient Information Strip -->
    <div class="re-patient-strip mb-2" role="region" aria-label="Patient and Request Summary">
        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
            <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                <button type="button"
                        class="btn btn-sm btn-outline-secondary d-lg-none"
                        id="mobileNavToggleBtn"
                        aria-label="Toggle test navigator">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                        <span class="re-patient-name">{{ $order->patient->name ?? 'Unknown Patient' }}</span>
                        <span class="lis-badge lis-badge-primary lis-mono">{{ $order->patient->patient_id ?? 'N/A' }}</span>
                        <span class="lis-badge {{ $statusBadgeClass }}">
                            <span class="lis-badge-dot" aria-hidden="true"></span>{{ ucwords(str_replace('_', ' ', $order->status)) }}
                        </span>
                        @if($isAmendmentMode)
                            <span class="lis-badge lis-badge-warning" title="Finalized report amendment mode">
                                <i class="fas fa-shield-alt" aria-hidden="true"></i> Amendment Mode
                            </span>
                        @elseif($isEditMode)
                            <span class="lis-badge lis-badge-info">Edit Mode</span>
                        @endif
                    </div>
                    <div class="re-patient-meta mt-1">
                        <span>{{ $ageStr }} &middot; {{ $genderStr }}</span>
                        @if($order->patient?->mobile)
                            <span class="mx-1">&middot;</span><span class="lis-mono">{{ $order->patient->mobile }}</span>
                        @endif
                        <span class="mx-1">&middot;</span>
                        <span>Ref: <strong>{{ $order->referralPartner->name ?? 'Self' }}</strong></span>
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                <div class="re-meta-pill" title="Test Request ID">
                    <span class="text-muted">Req:</span> <strong class="lis-mono">{{ $order->order_number }}</strong>
                </div>
                <div class="re-meta-pill" title="Registration Date & Time">
                    <span class="text-muted">Reg:</span> <strong>{{ $regAt ? $regAt->format('d M, h:i A') : '—' }}</strong>
                </div>
                @if($colAt)
                    <div class="re-meta-pill" title="Sample Collection Date & Time">
                        <span class="text-muted">Coll:</span> <strong>{{ $colAt->format('d M, h:i A') }}</strong>
                    </div>
                @endif
                <div class="re-meta-pill" title="Result Entry Completion Progress">
                    <span class="text-muted">Progress:</span>
                    <strong id="headerProgressText">0/{{ $totalOrderedTests }}</strong>
                    <span class="text-primary font-weight-bold ml-1" id="headerProgressPct">0%</span>
                    <div class="progress mt-1" style="height: 3px; width: 90px;">
                        <div class="progress-bar bg-primary" id="headerProgressBar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
