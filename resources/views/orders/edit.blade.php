@extends('layouts.app')

@section('title', 'Edit Test Request - ' . $order->order_number)
@section('page-title')
    Edit Test Request: {{ $order->order_number }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Test Requests</a></li>
    <li class="breadcrumb-item"><a href="{{ route('orders.show', $order->id) }}">{{ $order->order_number }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <!-- 1. Patient Info Banner (Full Width) -->
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0 bg-white">
            <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-primary-soft p-3 mr-3 text-primary" style="font-size: 1.5rem;">
                            <i class="fas fa-user-injured"></i>
                        </div>
                        <div>
                            <h5 class="font-weight-bold mb-0 text-dark">{{ $order->patient->name }}</h5>
                            <span class="text-muted small">
                                <strong>PID:</strong> {{ $order->patient->patient_id }} | 
                                <strong>Gender:</strong> {{ ucfirst($order->patient->gender) }} | 
                                <strong>Age:</strong> {{ $order->patient->getAgeDisplayOn($order->created_at) }} | 
                                <strong>Mobile:</strong> {{ $order->patient->mobile }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-info px-3 py-2 font-weight-bold">Order Status: {{ ucfirst($order->status) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Floating Feedback Toast -->
<div id="selection-toast" class="alert alert-success position-fixed shadow" style="top: 20px; right: 20px; z-index: 9999; display: none; min-width: 250px;">
    <i class="fas fa-check-circle mr-2"></i> <span id="toast-message"></span>
</div>

<form action="{{ route('orders.update', $order->id) }}" method="POST" id="editOrderForm">
    @csrf
    @method('PUT')

    <!-- 2. Referral & Collection Information (Full Width Card Above Test Selection) -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="font-weight-bold m-0 text-primary">
                        <i class="fas fa-calendar-alt mr-2"></i>Referral & Collection Information
                    </h6>
                </div>
                <div class="card-body">
                    <!-- Row 1: Partners -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted">Referred By (Doctor / Direct)</label>
                            <select name="referral_partner_id" id="referral_partner_id" class="form-control select2 track-change">
                                <option value="">Direct Patient / Self</option>
                                @foreach($partners->filter(fn($p) => strtolower($p->type->name) === 'doctor') as $partner)
                                    <option value="{{ $partner->id }}" {{ (old('referral_partner_id', $order->referral_partner_id) == $partner->id) ? 'selected' : '' }}>
                                        {{ $partner->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted">Secondary Referral Partner</label>
                            <select name="secondary_referral_partner_id" id="secondary_referral_partner_id" class="form-control select2 track-change">
                                <option value="">None</option>
                                @foreach($partners->filter(fn($p) => strtolower($p->type->name) !== 'doctor') as $partner)
                                    <option value="{{ $partner->id }}" {{ (old('secondary_referral_partner_id', $order->secondary_referral_partner_id) == $partner->id) ? 'selected' : '' }}>
                                        {{ $partner->name }} ({{ $partner->type->name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Row 2: Collection Centre & Timestamps -->
                    @php
                        $regDate = $order->registered_at ? $order->registered_at->format('Y-m-d') : $order->created_at->format('Y-m-d');
                        $regTime = $order->registered_at ? $order->registered_at->format('H:i') : $order->created_at->format('H:i');
                        $colDate = $order->sample_collected_at ? $order->sample_collected_at->format('Y-m-d') : '';
                        $colTime = $order->sample_collected_at ? $order->sample_collected_at->format('H:i') : '';
                    @endphp

                    <div class="row">
                        <!-- Sample Collected At -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted">Sample Collected At <span class="text-danger">*</span></label>
                            <select name="collection_centre_id" id="collection_centre_id" class="form-control select2 track-change" required @disabled(auth()->user()->isCollectionCentreUser())>
                                <option value="">Select Collection Centre</option>
                                @foreach($centres as $centre)
                                    <option value="{{ $centre->id }}" {{ (old('collection_centre_id', $order->collection_centre_id) == $centre->id) ? 'selected' : '' }}>
                                        {{ $centre->display_name }}
                                    </option>
                                @endforeach
                            </select>
                            @if(auth()->user()->isCollectionCentreUser())<input type="hidden" name="collection_centre_id" value="{{ auth()->user()->collection_centre_id }}"><small class="text-muted"><i class="fas fa-lock"></i> Assigned centre is locked.</small>@endif
                        </div>

                        <!-- Test Registered On -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted">Test Registered On <span class="text-danger">*</span></label>
                            <div class="row no-gutters">
                                <div class="col-7 pr-1">
                                    <input type="date" name="registered_date" id="registered_date" class="form-control track-change" value="{{ old('registered_date', $regDate) }}" required>
                                </div>
                                <div class="col-5 pl-1">
                                    <input type="time" name="registered_time" id="registered_time" class="form-control track-change" value="{{ old('registered_time', $regTime) }}" required>
                                </div>
                            </div>
                            <small class="text-muted">Original registration timestamp</small>
                        </div>

                        <!-- Sample Collected On -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small text-uppercase text-muted">Sample Collected On</label>
                            <div class="row no-gutters">
                                <div class="col-7 pr-1">
                                    <input type="date" name="sample_collected_date" id="sample_collected_date" class="form-control track-change" value="{{ old('sample_collected_date', $colDate) }}">
                                </div>
                                <div class="col-5 pl-1">
                                    <input type="time" name="sample_collected_time" id="sample_collected_time" class="form-control track-change" value="{{ old('sample_collected_time', $colTime) }}">
                                </div>
                            </div>
                            <small class="text-muted">Specimen draw timestamp (optional)</small>
                        </div>
                    </div>

                    <!-- Row 3: Clinical Notes -->
                    <div class="row">
                        <div class="col-12">
                            <label class="font-weight-bold small text-uppercase text-muted">Clinical Notes / History</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control track-change" placeholder="Symptoms, clinical notes, fasting state, provisional diagnosis...">{{ old('notes', $order->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Test Selection (Full Width Two-Panel Workspace Below Referral Card) -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow-sm border-0">
                <!-- Header -->
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="font-weight-bold m-0 text-dark">
                        <i class="fas fa-flask mr-2 text-primary"></i>Test Selection
                    </h5>
                </div>

                <!-- Dynamic Metric Summary Bar -->
                <div class="card-body p-3 bg-light border-bottom">
                    <div class="row text-center no-gutters">
                        <div class="col-6 col-md-3 p-1">
                            <div class="bg-white border rounded p-2 shadow-xs">
                                <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Selected Tests</span>
                                <span class="h5 font-weight-bold text-primary mb-0" id="summary-selected-count">0</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 p-1">
                            <div class="bg-white border rounded p-2 shadow-xs">
                                <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Gross Subtotal</span>
                                <span class="h5 font-weight-bold text-dark mb-0" id="summary-gross-subtotal">₹0.00</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 p-1">
                            <div class="bg-white border rounded p-2 shadow-xs">
                                <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Discount</span>
                                <span class="h5 font-weight-bold text-danger mb-0" id="summary-discount">-₹0.00</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 p-1">
                            <div class="bg-white border rounded p-2 shadow-xs">
                                <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Net Payable</span>
                                <span class="h5 font-weight-bold text-success mb-0" id="summary-net-payable">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Two-Panel Test Workspace (col-lg-5 Left / col-lg-7 Right) -->
                <div class="card-body p-3">
                    <div class="row">
                        <!-- PANEL 1: SELECTED TESTS (LEFT) -->
                        <div class="col-lg-5 mb-3 mb-lg-0">
                            <div class="card border border-success h-100 shadow-none bg-white">
                                <div class="card-header bg-success-soft py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-success" style="font-size: 0.88rem;">
                                        <span class="badge badge-success mr-1">1</span> SELECTED TESTS (<span id="panel-selected-count">0</span>)
                                    </span>
                                    <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" id="btn-clear-all">
                                        <i class="fas fa-trash-alt mr-1"></i> Clear All
                                    </button>
                                </div>
                                <div class="card-body p-2" id="selected-tests-container" style="height: 350px; overflow-y: auto;">
                                    <div id="selected-tests-list">
                                        <!-- Selected test cards dynamically rendered from canonical selectedTestIds -->
                                    </div>
                                    <div id="selected-empty-state" class="text-center text-muted py-5 px-3 small" style="display: none;">
                                        <i class="fas fa-vial fa-2x mb-2 text-muted opacity-5"></i>
                                        <p class="mb-0 font-weight-bold">No diagnostic tests currently selected.</p>
                                        <span class="text-xs">Browse and add tests from the right panel.</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PANEL 2: ADD TESTS (RIGHT) -->
                        <div class="col-lg-7">
                            <div class="card border border-primary h-100 shadow-none bg-white">
                                <div class="card-header bg-primary-soft py-2 px-3 d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-primary" style="font-size: 0.88rem;">
                                        <span class="badge badge-primary mr-1">2</span> ADD TESTS (<span id="panel-available-count">{{ count($tests) }}</span> Available)
                                    </span>
                                    <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold" id="btn-select-all-visible">
                                        <i class="fas fa-check-square mr-1"></i> Select All Visible
                                    </button>
                                </div>
                                <div class="card-body p-2">
                                    <!-- Search Box -->
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" id="test-search-input" class="form-control" placeholder="Search by test name, test code or department..." autocomplete="off">
                                        <div class="input-group-append">
                                            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                                        </div>
                                    </div>

                                    <!-- Dropdown Filters & Reset -->
                                    <div class="row no-gutters mb-2">
                                        <div class="col-6 pr-1">
                                            <select id="filter-department" class="form-control form-control-sm">
                                                <option value="">All Departments</option>
                                                @foreach($departments as $dept)
                                                    <option value="{{ strtolower($dept->name) }}">{{ $dept->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-4 px-1">
                                            <select id="filter-sample-type" class="form-control form-control-sm">
                                                <option value="">All Sample Types</option>
                                                @foreach($sampleTypes as $st)
                                                    <option value="{{ strtolower($st) }}">{{ $st }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-2 pl-1">
                                            <button type="button" class="btn btn-sm btn-light border btn-block text-xs" id="btn-reset-filters">
                                                Reset
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Quick Department Chips -->
                                    <div class="quick-filter-chips mb-2 d-flex flex-wrap" style="gap: 4px;">
                                        <span class="badge badge-light border cursor-pointer quick-chip active" data-dept="">All</span>
                                        @foreach($departments as $dept)
                                            <span class="badge badge-light border cursor-pointer quick-chip" data-dept="{{ strtolower($dept->name) }}">
                                                {{ $dept->name }}
                                            </span>
                                        @endforeach
                                    </div>

                                    <!-- Available Tests Scroll List -->
                                    <div id="available-tests-container" style="height: 250px; overflow-y: auto;" class="border rounded p-1 bg-light">
                                        <div id="available-tests-list">
                                            @foreach($tests as $test)
                                                @php
                                                    $deptName = $test->testDepartment->name ?? 'General';
                                                    $sampleType = $test->sample_type ?? '';
                                                @endphp
                                                <div class="available-test-row p-2 mb-1 border rounded bg-white d-flex justify-content-between align-items-center"
                                                     id="avail-row-{{ $test->id }}"
                                                     data-test-id="{{ $test->id }}">
                                                    <div class="d-flex align-items-center mr-2 text-truncate flex-grow-1">
                                                        <span class="select-indicator mr-2" id="avail-indicator-{{ $test->id }}">
                                                            <i class="far fa-circle text-muted"></i>
                                                        </span>
                                                        <div class="text-truncate">
                                                            <strong class="d-block text-dark text-truncate" style="font-size: 0.85rem;">{{ $test->test_name }}</strong>
                                                            <small class="text-muted d-block text-truncate">
                                                                <span class="badge badge-light border">{{ $test->test_code }}</span> {{ $deptName }}
                                                                @if(!empty($sampleType))
                                                                    • <span class="text-secondary">{{ $sampleType }}</span>
                                                                @endif
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center flex-shrink-0">
                                                        <span class="badge badge-light border text-dark font-weight-bold mr-2" style="font-size: 0.82rem;">₹{{ number_format($test->price, 2) }}</span>
                                                        <button type="button" 
                                                                class="btn btn-xs btn-primary font-weight-bold btn-add-test px-2"
                                                                id="avail-btn-{{ $test->id }}"
                                                                data-test-id="{{ $test->id }}">
                                                            <i class="fas fa-plus mr-1"></i> Add
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div id="no-matching-available" class="text-center text-muted py-4 small" style="display: none;">
                                            <i class="fas fa-search mr-1"></i> No available diagnostic tests match your filters.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden Inputs for Form Submission -->
                    <div id="hidden-inputs-container">
                        <!-- Synchronized with selectedTestIds -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Billing Summary & Actions (Full Width Card Below Test Selection) -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="font-weight-bold m-0 text-dark">
                        <i class="fas fa-receipt mr-2 text-success"></i>Billing & Discount Summary
                    </h6>
                </div>
                <div class="card-body p-4 bg-light-50">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="font-weight-bold small text-uppercase text-muted mb-2">Discount Adjustment</label>
                            <div class="input-group" style="max-width: 320px;">
                                <input type="number" step="0.01" min="0" name="discount_amount" id="discount_amount" class="form-control form-control-lg track-change" value="{{ old('discount_amount', $order->discount_type === 'percentage' ? (($order->total_amount > 0 ? ($order->discount_amount / $order->total_amount) * 100 : 0)) : $order->discount_amount) }}">
                                <div class="input-group-append">
                                    <select name="discount_type" id="discount_type" class="form-control form-control-lg bg-white font-weight-bold track-change" style="max-width: 100px;">
                                        <option value="flat" {{ old('discount_type', $order->discount_type) !== 'percentage' ? 'selected' : '' }}>₹ Flat</option>
                                        <option value="percentage" {{ old('discount_type', $order->discount_type) === 'percentage' ? 'selected' : '' }}>% Pct</option>
                                    </select>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1">Adjust flat discount in rupees or percentage</small>
                        </div>

                        <div class="col-md-6 text-md-right">
                            <div class="text-muted">Gross Subtotal: <strong id="lbl-subtotal" class="text-dark font-weight-bold">₹0.00</strong></div>
                            <div class="text-muted">Discount: <strong id="lbl-discount" class="text-danger font-weight-bold">-₹0.00</strong></div>
                            <div class="h4 font-weight-bold mb-0 text-success mt-2">
                                Net Payable: <span id="lbl-net-total">₹0.00</span>
                            </div>
                            @if($order->invoice)
                                <div class="text-muted small mt-2">
                                    Already Paid: <span class="badge badge-light border">₹{{ number_format($order->invoice->amount_paid, 2) }}</span> | 
                                    Balance Due: <strong id="lbl-due-balance" class="text-danger">₹0.00</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-light border px-4 font-weight-bold" id="btn-cancel-edit">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm" id="btn-save-order">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />
<style>
.bg-light-50 {
    background-color: #fbfcfd !important;
}
.bg-success-soft {
    background-color: rgba(40, 167, 69, 0.08) !important;
}
.bg-primary-soft {
    background-color: rgba(0, 123, 255, 0.08) !important;
}
.cursor-pointer {
    cursor: pointer;
}
.quick-chip {
    font-size: 0.75rem;
    padding: 4px 8px;
    transition: all 0.15s ease;
}
.quick-chip:hover {
    background-color: #007bff !important;
    color: #fff !important;
    border-color: #007bff !important;
}
.quick-chip.active {
    background-color: #007bff !important;
    color: #fff !important;
    border-color: #007bff !important;
}
.selected-test-card {
    transition: all 0.15s ease;
    border-left: 3px solid #28a745 !important;
}
.selected-test-card:hover {
    background-color: #f8f9fa !important;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}
.available-test-row {
    transition: all 0.15s ease;
    cursor: pointer;
}
.available-test-row:hover {
    background-color: #f1f3f5 !important;
    border-color: #b0bec5 !important;
}
.available-test-row.is-selected {
    background-color: rgba(40, 167, 69, 0.06) !important;
    border-color: #a5d6a7 !important;
}
.btn-remove-selected {
    line-height: 1;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    if (typeof $.fn.select2 === 'function') {
        $('.select2').select2({ theme: 'bootstrap4' });
    }

    let isFormDirty = false;
    const totalPaid = {{ (float)($order->invoice ? $order->invoice->amount_paid : 0) }};

    // 1. MASTER TEST CATALOG (Lookup table indexed by ID)
    const testsMaster = {
        @foreach($tests as $t)
            {{ $t->id }}: {
                id: {{ $t->id }},
                name: @json($t->test_name),
                code: @json($t->test_code),
                department: @json($t->testDepartment->name ?? 'General'),
                sample_type: @json($t->sample_type ?? ''),
                price: {{ (float)$t->price }}
            },
        @endforeach
    };

    // 2. CANONICAL SINGLE SOURCE OF TRUTH (Array of integer test IDs)
    let selectedTestIds = [
        @foreach(old('test_ids', $order->orderTests->pluck('test_id')->toArray()) as $tid)
            {{ (int)$tid }},
        @endforeach
    ];

    function showToast(msg, isSuccess = true) {
        let toast = $('#selection-toast');
        toast.removeClass('alert-success alert-danger')
             .addClass(isSuccess ? 'alert-success' : 'alert-danger');
        $('#toast-message').text(msg);
        toast.stop(true, true).fadeIn(200).delay(1300).fadeOut(300);
    }

    $(document).on('change input', '.track-change', function() {
        isFormDirty = true;
    });

    // 3. MASTER RENDER WORKSPACE: Derived strictly from selectedTestIds
    function renderWorkspace(actionMsg = null) {
        const count = selectedTestIds.length;
        let grossSubtotal = 0;
        let selectedCardsHtml = '';
        let hiddenInputsHtml = '';

        // Render Left Panel (Selected Tests) & Accumulate Totals
        selectedTestIds.forEach(function(testId) {
            const test = testsMaster[testId];
            if (test) {
                grossSubtotal += test.price;
                hiddenInputsHtml += `<input type="hidden" name="test_ids[]" value="${test.id}">`;

                selectedCardsHtml += `
                    <div class="selected-test-card mb-2 p-2 border border-success rounded bg-white shadow-xs d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-start mr-2 text-truncate">
                            <span class="text-success font-weight-bold mr-2 mt-1"><i class="fas fa-check-circle"></i></span>
                            <div class="text-truncate">
                                <strong class="d-block text-dark text-truncate" style="font-size: 0.86rem;">${test.name}</strong>
                                <small class="text-muted text-truncate d-block">${test.code} • ${test.department}</small>
                            </div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <span class="badge badge-secondary font-weight-bold d-block mb-1">₹${test.price.toFixed(2)}</span>
                            <button type="button" class="btn btn-xs btn-outline-danger btn-remove-selected px-2 py-0" data-test-id="${test.id}" title="Remove test">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                `;
            }
        });

        // Update Left Panel DOM
        $('#panel-selected-count').text(count);
        $('#summary-selected-count').text(count);
        $('#hidden-inputs-container').html(hiddenInputsHtml);

        if (count === 0) {
            $('#selected-tests-list').html('');
            $('#selected-empty-state').show();
            $('#btn-save-order').prop('disabled', true);
        } else {
            $('#selected-empty-state').hide();
            $('#selected-tests-list').html(selectedCardsHtml);
            $('#btn-save-order').prop('disabled', false);
        }

        // Update Right Panel (Available Tests) Rows state
        $('.available-test-row').each(function() {
            const row = $(this);
            const testId = parseInt(row.data('test-id'), 10);
            const isSelected = selectedTestIds.includes(testId);
            const indicator = $(`#avail-indicator-${testId}`);
            const btn = $(`#avail-btn-${testId}`);

            if (isSelected) {
                row.addClass('is-selected');
                indicator.html('<i class="fas fa-check-circle text-success"></i>');
                btn.removeClass('btn-primary')
                   .addClass('btn-success disabled')
                   .html('<i class="fas fa-check mr-1"></i> Selected');
            } else {
                row.removeClass('is-selected');
                indicator.html('<i class="far fa-circle text-muted"></i>');
                btn.removeClass('btn-success disabled')
                   .addClass('btn-primary')
                   .html('<i class="fas fa-plus mr-1"></i> Add');
            }
        });

        // Financials calculation
        let discountVal = parseFloat($('#discount_amount').val()) || 0;
        let discountType = $('#discount_type').val();
        let discountCalculated = discountVal;

        if (discountType === 'percentage') {
            discountCalculated = (grossSubtotal * discountVal) / 100;
        }
        if (discountCalculated > grossSubtotal) {
            discountCalculated = grossSubtotal;
        }

        let netTotal = Math.max(0, grossSubtotal - discountCalculated);
        let dueBalance = Math.max(0, netTotal - totalPaid);

        // Update Summary Metric Cards & Billing Block
        $('#summary-gross-subtotal').text('₹' + grossSubtotal.toFixed(2));
        $('#summary-discount').text('-₹' + discountCalculated.toFixed(2));
        $('#summary-net-payable').text('₹' + netTotal.toFixed(2));

        $('#lbl-subtotal').text('₹' + grossSubtotal.toFixed(2));
        $('#lbl-discount').text('-₹' + discountCalculated.toFixed(2));
        $('#lbl-net-total').text('₹' + netTotal.toFixed(2));
        $('#lbl-due-balance').text('₹' + dueBalance.toFixed(2));

        if (actionMsg) {
            showToast(actionMsg, true);
        }
    }

    // 4. ADD TEST: Direct Click on [+ Add] Button
    $(document).on('click', '.btn-add-test', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const testId = parseInt($(this).data('test-id'), 10);
        if (!selectedTestIds.includes(testId)) {
            selectedTestIds.push(testId);
            isFormDirty = true;
            renderWorkspace(`✓ ${testsMaster[testId]?.name || 'Test'} added`);
        }
    });

    // 5. ROW CLICK TOGGLE on Available Test Row
    $(document).on('click', '.available-test-row', function(e) {
        if ($(e.target).closest('.btn-add-test').length > 0) {
            return;
        }
        const testId = parseInt($(this).data('test-id'), 10);
        if (selectedTestIds.includes(testId)) {
            // Remove
            selectedTestIds = selectedTestIds.filter(id => id !== testId);
            isFormDirty = true;
            renderWorkspace(`${testsMaster[testId]?.name || 'Test'} removed`);
        } else {
            // Add
            selectedTestIds.push(testId);
            isFormDirty = true;
            renderWorkspace(`✓ ${testsMaster[testId]?.name || 'Test'} added`);
        }
    });

    // 6. REMOVE TEST: Click on [×] in Left Panel
    $(document).on('click', '.btn-remove-selected', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const testId = parseInt($(this).data('test-id'), 10);
        selectedTestIds = selectedTestIds.filter(id => id !== testId);
        isFormDirty = true;
        renderWorkspace(`${testsMaster[testId]?.name || 'Test'} removed`);
    });

    // 7. CLEAR ALL
    $('#btn-clear-all').on('click', function() {
        if (selectedTestIds.length === 0) return;
        if (confirm('Are you sure you want to clear all selected diagnostic tests?')) {
            selectedTestIds = [];
            isFormDirty = true;
            renderWorkspace('All selected tests cleared');
        }
    });

    // 8. SELECT ALL VISIBLE TESTS
    $('#btn-select-all-visible').on('click', function() {
        let newlyAdded = 0;
        $('.available-test-row:visible').each(function() {
            const testId = parseInt($(this).data('test-id'), 10);
            if (!selectedTestIds.includes(testId)) {
                selectedTestIds.push(testId);
                newlyAdded++;
            }
        });

        if (newlyAdded > 0) {
            isFormDirty = true;
            renderWorkspace(`Selected ${newlyAdded} visible tests`);
        } else {
            showToast('All visible tests are already selected');
        }
    });

    // 9. SEARCH & FILTERS (Visibility Only — Never mutates selectedTestIds)
    function applyAvailableFilters() {
        const q = $('#test-search-input').val().toLowerCase().trim();
        const dept = $('#filter-department').val().toLowerCase().trim();
        const sample = $('#filter-sample-type').val().toLowerCase().trim();

        let visibleCount = 0;

        $('.available-test-row').each(function() {
            const testId = parseInt($(this).data('test-id'), 10);
            const t = testsMaster[testId];
            if (!t) return;

            const matchQ = !q || t.name.toLowerCase().includes(q) || t.code.toLowerCase().includes(q) || t.department.toLowerCase().includes(q);
            const matchDept = !dept || t.department.toLowerCase() === dept;
            const matchSample = !sample || t.sample_type.toLowerCase() === sample;

            if (matchQ && matchDept && matchSample) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        $('#panel-available-count').text(visibleCount);
        if (visibleCount === 0) {
            $('#no-matching-available').show();
        } else {
            $('#no-matching-available').hide();
        }
    }

    let searchDebounceTimer = null;
    $('#test-search-input').on('input', function() {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(applyAvailableFilters, 150);
    });

    $('#filter-department').on('change', function() {
        const selectedDept = $(this).val();
        $('.quick-chip').removeClass('active');
        $(`.quick-chip[data-dept="${selectedDept}"]`).addClass('active');
        applyAvailableFilters();
    });

    $('#filter-sample-type').on('change', applyAvailableFilters);

    $(document).on('click', '.quick-chip', function() {
        const dept = $(this).data('dept');
        $('.quick-chip').removeClass('active');
        $(this).addClass('active');
        $('#filter-department').val(dept);
        applyAvailableFilters();
    });

    $('#btn-reset-filters').on('click', function() {
        $('#test-search-input').val('');
        $('#filter-department').val('');
        $('#filter-sample-type').val('');
        $('.quick-chip').removeClass('active');
        $('.quick-chip[data-dept=""]').addClass('active');
        applyAvailableFilters();
        showToast('Filters reset');
    });

    // Discount change triggers
    $(document).on('input', '#discount_amount', function() {
        isFormDirty = true;
        renderWorkspace();
    });
    $(document).on('change', '#discount_type', function() {
        isFormDirty = true;
        renderWorkspace();
    });

    // Unsaved changes warning
    window.addEventListener('beforeunload', function(e) {
        if (isFormDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    $('#editOrderForm').on('submit', function() {
        isFormDirty = false;
    });

    $('#btn-cancel-edit').on('click', function(e) {
        if (isFormDirty) {
            if (!confirm('You have unsaved changes. Are you sure you want to discard them?')) {
                e.preventDefault();
            }
        }
    });

    // INITIAL RENDER ON PAGE LOAD
    renderWorkspace();
    applyAvailableFilters();
});
</script>
@endpush
