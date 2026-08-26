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
    <!-- Patient Info Banner -->
    <div class="col-12 mb-3">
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

    <div class="row">
        <!-- Left Column: Referral & Collection Details -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="font-weight-bold m-0 text-primary">
                        <i class="fas fa-calendar-alt mr-2"></i>Referral & Collection Information
                    </h6>
                </div>
                <div class="card-body">
                    <!-- Referred By -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Referred By (Doctor / Direct)</label>
                        <select name="referral_partner_id" id="referral_partner_id" class="form-control select2 track-change">
                            <option value="">Direct Patient / Self</option>
                            @foreach($partners->filter(fn($p) => strtolower($p->type->name) === 'doctor') as $partner)
                                <option value="{{ $partner->id }}" {{ (old('referral_partner_id', $order->referral_partner_id) == $partner->id) ? 'selected' : '' }}>
                                    {{ $partner->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Secondary Referral Partner -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Secondary Referral Partner</label>
                        <select name="secondary_referral_partner_id" id="secondary_referral_partner_id" class="form-control select2 track-change">
                            <option value="">None</option>
                            @foreach($partners->filter(fn($p) => strtolower($p->type->name) !== 'doctor') as $partner)
                                <option value="{{ $partner->id }}" {{ (old('secondary_referral_partner_id', $order->secondary_referral_partner_id) == $partner->id) ? 'selected' : '' }}>
                                    {{ $partner->name }} ({{ $partner->type->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Collection Centre (Sample Collected At) -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Sample Collected At <span class="text-danger">*</span></label>
                        <select name="collection_centre_id" id="collection_centre_id" class="form-control select2 track-change" required>
                            <option value="">Select Collection Centre</option>
                            @foreach($centres as $centre)
                                <option value="{{ $centre->id }}" {{ (old('collection_centre_id', $order->collection_centre_id) == $centre->id) ? 'selected' : '' }}>
                                    {{ $centre->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <hr class="my-3">

                    <!-- Test Registered On (Date & Time) -->
                    @php
                        $regDate = $order->registered_at ? $order->registered_at->format('Y-m-d') : $order->created_at->format('Y-m-d');
                        $regTime = $order->registered_at ? $order->registered_at->format('H:i') : $order->created_at->format('H:i');
                        $colDate = $order->sample_collected_at ? $order->sample_collected_at->format('Y-m-d') : '';
                        $colTime = $order->sample_collected_at ? $order->sample_collected_at->format('H:i') : '';
                    @endphp

                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Test Registered On <span class="text-danger">*</span></label>
                        <div class="row no-gutters">
                            <div class="col-7 pr-1">
                                <input type="date" name="registered_date" id="registered_date" class="form-control track-change" value="{{ old('registered_date', $regDate) }}" required>
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="registered_time" id="registered_time" class="form-control track-change" value="{{ old('registered_time', $regTime) }}" required>
                            </div>
                        </div>
                        <small class="text-muted">Original registration timestamp for this order</small>
                    </div>

                    <!-- Sample Collected On (Date & Time) -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Sample Collected On</label>
                        <div class="row no-gutters">
                            <div class="col-7 pr-1">
                                <input type="date" name="sample_collected_date" id="sample_collected_date" class="form-control track-change" value="{{ old('sample_collected_date', $colDate) }}">
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="sample_collected_time" id="sample_collected_time" class="form-control track-change" value="{{ old('sample_collected_time', $colTime) }}">
                            </div>
                        </div>
                        <small class="text-muted">Exact specimen draw/collection timestamp (optional)</small>
                    </div>

                    <!-- Notes -->
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Clinical Notes / History</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control track-change" placeholder="Symptoms, clinical notes, fasting state...">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Diagnostic Test Selection & Financial Summary -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="font-weight-bold m-0 text-success">
                        <i class="fas fa-flask mr-2"></i>Ordered Diagnostic Tests
                    </h6>
                </div>
                <div class="card-body">
                    <!-- Search & Filter Controls -->
                    <div class="row mb-3">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                                </div>
                                <input type="text" id="test-search-input" class="form-control" placeholder="Search by test name, test code or department..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <select id="filter-department" class="form-control">
                                <option value="">All Departments</option>
                                @foreach($departments as $dept)
                                    <option value="{{ strtolower($dept->name) }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 col-6">
                            <select id="filter-sample-type" class="form-control">
                                <option value="">All Sample Types</option>
                                @foreach($sampleTypes as $st)
                                    <option value="{{ strtolower($st) }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @php
                        $selectedTestIds = old('test_ids', $order->orderTests->pluck('test_id')->toArray());
                    @endphp

                    <!-- 1. Dedicated SELECTED TESTS Panel -->
                    <div class="card border border-success bg-white mb-3 shadow-none">
                        <div class="card-header bg-success-soft py-2 px-3 d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold text-success" style="font-size: 0.9rem;">
                                <i class="fas fa-check-double mr-1"></i> SELECTED TESTS (<span id="selected-count-badge">0</span>)
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" id="btn-clear-selection">
                                <i class="fas fa-trash-alt mr-1"></i> Clear Selection
                            </button>
                        </div>
                        <div class="card-body p-2" style="max-height: 180px; overflow-y: auto;">
                            <div id="selected-tests-list" class="d-flex flex-column">
                                <!-- Dynamic selected test items rendered via JS -->
                            </div>
                            <div id="selected-empty-placeholder" class="text-center text-muted py-3 small" style="display: none;">
                                <i class="fas fa-info-circle mr-1"></i> No diagnostic tests currently selected. Select tests below.
                            </div>
                        </div>
                    </div>

                    <!-- 2. AVAILABLE TESTS Panel -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                            Available Tests (<span id="visible-count-badge">{{ count($tests) }}</span>)
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold" id="btn-select-all-visible">
                            <i class="fas fa-check-square mr-1"></i> Select All Visible
                        </button>
                    </div>

                    <div style="max-height: 280px; overflow-y: auto;" class="border rounded p-2 bg-light mb-3" id="available-tests-container">
                        <div class="row" id="available-tests-grid">
                            @foreach($tests as $test)
                                @php
                                    $isSelected = in_array($test->id, $selectedTestIds);
                                    $deptName = $test->testDepartment->name ?? 'General';
                                    $sampleType = $test->sample_type ?? '';
                                @endphp
                                <div class="col-md-6 mb-2 test-item-col" 
                                     data-id="{{ $test->id }}"
                                     data-name="{{ strtolower($test->test_name) }}" 
                                     data-code="{{ strtolower($test->test_code) }}" 
                                     data-dept="{{ strtolower($deptName) }}"
                                     data-sample="{{ strtolower($sampleType) }}"
                                     data-price="{{ (float)$test->price }}"
                                     data-display-name="{{ $test->test_name }}"
                                     data-display-code="{{ $test->test_code }}"
                                     data-display-dept="{{ $deptName }}">
                                    <div class="test-card p-2 bg-white rounded border cursor-pointer h-100 d-flex align-items-center justify-content-between {{ $isSelected ? 'border-success bg-success-soft' : '' }}" style="transition: all 0.15s ease;">
                                        <div class="custom-control custom-checkbox mr-2 pointer-events-none">
                                            <input type="checkbox" name="test_ids[]" id="test_checkbox_{{ $test->id }}" value="{{ $test->id }}" class="custom-control-input test-checkbox" data-price="{{ $test->price }}" {{ $isSelected ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="test_checkbox_{{ $test->id }}"></label>
                                        </div>
                                        <div class="flex-grow-1 mr-2" style="overflow: hidden;">
                                            <strong class="d-block text-dark text-truncate" style="font-size: 0.88rem;">{{ $test->test_name }}</strong>
                                            <small class="text-muted d-block text-truncate">
                                                <span class="badge badge-light border">{{ $test->test_code }}</span> {{ $deptName }}
                                                @if(!empty($sampleType))
                                                    • <span class="text-secondary">{{ $sampleType }}</span>
                                                @endif
                                            </small>
                                        </div>
                                        <div class="text-right flex-shrink-0">
                                            <span class="badge badge-secondary font-weight-bold py-1 px-2" style="font-size: 0.85rem;">₹{{ number_format($test->price, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div id="no-matching-tests" class="text-center text-muted py-4" style="display: none;">
                            <i class="fas fa-search mr-1"></i> No diagnostic tests match your search and filter criteria.
                        </div>
                    </div>

                    <!-- Discount and Financials -->
                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body p-3">
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label class="font-weight-bold mb-1">Discount Amount</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" name="discount_amount" id="discount_amount" class="form-control track-change" value="{{ old('discount_amount', $order->discount_type === 'percentage' ? (($order->total_amount > 0 ? ($order->discount_amount / $order->total_amount) * 100 : 0)) : $order->discount_amount) }}">
                                        <div class="input-group-append">
                                            <select name="discount_type" id="discount_type" class="form-control bg-white font-weight-bold track-change" style="max-width: 90px;">
                                                <option value="flat" {{ old('discount_type', $order->discount_type) !== 'percentage' ? 'selected' : '' }}>₹ Flat</option>
                                                <option value="percentage" {{ old('discount_type', $order->discount_type) === 'percentage' ? 'selected' : '' }}>% Pct</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 text-md-right">
                                    <div class="text-muted small">Gross Subtotal: <strong id="lbl-subtotal" class="text-dark">₹0.00</strong></div>
                                    <div class="text-muted small">Discount: <strong id="lbl-discount" class="text-danger">-₹0.00</strong></div>
                                    <div class="h5 font-weight-bold mb-0 text-success mt-1">
                                        Net Payable: <span id="lbl-net-total">₹0.00</span>
                                    </div>
                                    @if($order->invoice)
                                        <div class="text-muted small mt-1">
                                            Paid: ₹{{ number_format($order->invoice->amount_paid, 2) }} | 
                                            Due: <strong id="lbl-due-balance" class="text-danger">₹0.00</strong>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-light border px-4 font-weight-bold" id="btn-cancel-edit">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm" id="btn-save-order">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('styles')
<style>
.bg-success-soft {
    background-color: rgba(40, 167, 69, 0.08) !important;
}
.bg-primary-soft {
    background-color: rgba(0, 123, 255, 0.1) !important;
}
.pointer-events-none {
    pointer-events: none;
}
.cursor-pointer {
    cursor: pointer;
}
.selected-test-row {
    background-color: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 4px;
    padding: 6px 10px;
    margin-bottom: 4px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.selected-test-row:hover {
    background-color: #f1f3f5;
}
.selected-test-row .btn-remove-test {
    color: #dc3545;
    cursor: pointer;
    padding: 2px 6px;
    font-size: 0.9rem;
    line-height: 1;
    border: none;
    background: transparent;
}
.selected-test-row .btn-remove-test:hover {
    color: #a71d2a;
    background: rgba(220, 53, 69, 0.1);
    border-radius: 3px;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap4' });

    let isFormDirty = false;
    const totalPaid = {{ (float)($order->invoice ? $order->invoice->amount_paid : 0) }};

    function showToast(msg, isSuccess = true) {
        let toast = $('#selection-toast');
        toast.removeClass('alert-success alert-danger')
             .addClass(isSuccess ? 'alert-success' : 'alert-danger');
        $('#toast-message').text(msg);
        toast.stop(true, true).fadeIn(200).delay(1400).fadeOut(300);
    }

    // Mark form as dirty when changes occur
    $(document).on('change input', '.track-change', function() {
        isFormDirty = true;
    });

    // Render Selected Tests Panel & Synchronize Financials
    function syncSelectedPanelAndFinancials(lastActionMsg = null) {
        let grossSubtotal = 0;
        let selectedCount = 0;
        let selectedListHtml = '';

        $('.test-item-col').each(function() {
            let col = $(this);
            let checkbox = col.find('.test-checkbox');
            let testCard = col.find('.test-card');

            if (checkbox.is(':checked')) {
                selectedCount++;
                let price = parseFloat(col.data('price')) || 0;
                grossSubtotal += price;
                let testId = col.data('id');
                let name = col.data('display-name');
                let code = col.data('display-code');
                let dept = col.data('display-dept');

                testCard.addClass('border-success bg-success-soft');

                selectedListHtml += `
                    <div class="selected-test-row" data-id="${testId}">
                        <div class="d-flex align-items-center text-truncate mr-2">
                            <span class="text-success font-weight-bold mr-2"><i class="fas fa-check"></i></span>
                            <span class="text-dark font-weight-bold text-truncate" style="font-size: 0.88rem;">${name}</span>
                            <small class="text-muted ml-2 text-truncate">(${code} • ${dept})</small>
                        </div>
                        <div class="d-flex align-items-center flex-shrink-0">
                            <span class="badge badge-light border text-dark font-weight-bold mr-2">₹${price.toFixed(2)}</span>
                            <button type="button" class="btn-remove-test" data-id="${testId}" title="Remove test">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                `;
            } else {
                testCard.removeClass('border-success bg-success-soft');
            }
        });

        $('#selected-count-badge').text(selectedCount);

        if (selectedCount === 0) {
            $('#selected-tests-list').html('');
            $('#selected-empty-placeholder').show();
            $('#btn-save-order').prop('disabled', true);
        } else {
            $('#selected-empty-placeholder').hide();
            $('#selected-tests-list').html(selectedListHtml);
            $('#btn-save-order').prop('disabled', false);
        }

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

        $('#lbl-subtotal').text('₹' + grossSubtotal.toFixed(2));
        $('#lbl-discount').text('-₹' + discountCalculated.toFixed(2));
        $('#lbl-net-total').text('₹' + netTotal.toFixed(2));
        $('#lbl-due-balance').text('₹' + dueBalance.toFixed(2));

        if (lastActionMsg) {
            showToast(lastActionMsg, true);
        }
    }

    // Toggle test on entire card click
    $(document).on('click', '.test-card', function(e) {
        let col = $(this).closest('.test-item-col');
        let checkbox = col.find('.test-checkbox');
        let isNowChecked = !checkbox.is(':checked');
        checkbox.prop('checked', isNowChecked);
        isFormDirty = true;

        let name = col.data('display-name');
        let msg = isNowChecked ? `✓ ${name} added` : `${name} removed`;
        syncSelectedPanelAndFinancials(msg);
    });

    // Remove single test via Selected Panel [×] button
    $(document).on('click', '.btn-remove-test', function(e) {
        e.stopPropagation();
        let testId = $(this).data('id');
        let col = $(`.test-item-col[data-id="${testId}"]`);
        let checkbox = col.find('.test-checkbox');
        let name = col.data('display-name') || 'Test';

        checkbox.prop('checked', false);
        isFormDirty = true;
        syncSelectedPanelAndFinancials(`${name} removed`);
    });

    // Clear All Selection
    $('#btn-clear-selection').on('click', function() {
        if ($('.test-checkbox:checked').length === 0) return;
        if (confirm('Clear all selected diagnostic tests?')) {
            $('.test-checkbox').prop('checked', false);
            isFormDirty = true;
            syncSelectedPanelAndFinancials('All tests cleared');
        }
    });

    // Filter Logic (Search + Department + Category)
    function applyFilters() {
        let searchQ = $('#test-search-input').val().toLowerCase().trim();
        let deptVal = $('#filter-department').val().toLowerCase().trim();
        let sampleVal = $('#filter-sample-type').val().toLowerCase().trim();

        let visibleCount = 0;

        $('.test-item-col').each(function() {
            let col = $(this);
            let name = col.data('name') || '';
            let code = col.data('code') || '';
            let dept = col.data('dept') || '';
            let sample = col.data('sample') || '';

            let matchSearch = (searchQ === '') || name.includes(searchQ) || code.includes(searchQ) || dept.includes(searchQ);
            let matchDept = (deptVal === '') || (dept === deptVal);
            let matchSample = (sampleVal === '') || (sample === sampleVal);

            if (matchSearch && matchDept && matchSample) {
                col.show();
                visibleCount++;
            } else {
                col.hide();
            }
        });

        $('#visible-count-badge').text(visibleCount);
        if (visibleCount === 0) {
            $('#no-matching-tests').show();
        } else {
            $('#no-matching-tests').hide();
        }
    }

    // Debounced search & instant dropdown filter
    let searchTimer = null;
    $('#test-search-input').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(applyFilters, 150);
    });
    $('#filter-department, #filter-sample-type').on('change', applyFilters);

    // Select All Visible Tests
    $('#btn-select-all-visible').on('click', function() {
        let newlySelected = 0;
        $('.test-item-col:visible').each(function() {
            let checkbox = $(this).find('.test-checkbox');
            if (!checkbox.is(':checked')) {
                checkbox.prop('checked', true);
                newlySelected++;
            }
        });

        if (newlySelected > 0) {
            isFormDirty = true;
            syncSelectedPanelAndFinancials(`Selected ${newlySelected} visible tests`);
        } else {
            showToast('All visible tests are already selected');
        }
    });

    // Discount change triggers
    $(document).on('input', '#discount_amount', function() {
        isFormDirty = true;
        syncSelectedPanelAndFinancials();
    });
    $(document).on('change', '#discount_type', function() {
        isFormDirty = true;
        syncSelectedPanelAndFinancials();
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

    // Initial Synchronization
    syncSelectedPanelAndFinancials();
    applyFilters();
});
</script>
@endpush
