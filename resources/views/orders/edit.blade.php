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
                        <select name="referral_partner_id" id="referral_partner_id" class="form-control select2">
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
                        <select name="secondary_referral_partner_id" id="secondary_referral_partner_id" class="form-control select2">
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
                        <select name="collection_centre_id" id="collection_centre_id" class="form-control select2" required>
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
                                <input type="date" name="registered_date" id="registered_date" class="form-control" value="{{ old('registered_date', $regDate) }}" required>
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="registered_time" id="registered_time" class="form-control" value="{{ old('registered_time', $regTime) }}" required>
                            </div>
                        </div>
                        <small class="text-muted">Original registration timestamp for this order</small>
                    </div>

                    <!-- Sample Collected On (Date & Time) -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Sample Collected On</label>
                        <div class="row no-gutters">
                            <div class="col-7 pr-1">
                                <input type="date" name="sample_collected_date" id="sample_collected_date" class="form-control" value="{{ old('sample_collected_date', $colDate) }}">
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="sample_collected_time" id="sample_collected_time" class="form-control" value="{{ old('sample_collected_time', $colTime) }}">
                            </div>
                        </div>
                        <small class="text-muted">Exact specimen draw/collection timestamp</small>
                    </div>

                    <!-- Notes -->
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Clinical Notes / History</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control" placeholder="Symptoms, clinical notes, fasting state...">{{ old('notes', $order->notes) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Diagnostic Test Selection & Financial Summary -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="font-weight-bold m-0 text-success">
                        <i class="fas fa-flask mr-2"></i>Ordered Diagnostic Tests
                    </h6>
                    <span class="badge badge-light border text-muted" id="selected-test-count">0 Tests Selected</span>
                </div>
                <div class="card-body">
                    <!-- Search Filter for Tests -->
                    <div class="form-group mb-3">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                            </div>
                            <input type="text" id="test-filter-input" class="form-control" placeholder="Filter tests by name, code or department...">
                        </div>
                    </div>

                    @php
                        $selectedTestIds = old('test_ids', $order->orderTests->pluck('test_id')->toArray());
                    @endphp

                    <div style="max-height: 380px; overflow-y: auto;" class="border rounded p-2 bg-light mb-3" id="tests-container">
                        <div class="row">
                            @foreach($tests as $test)
                                <div class="col-md-6 mb-2 test-item-wrapper" data-name="{{ strtolower($test->test_name) }}" data-code="{{ strtolower($test->test_code) }}" data-dept="{{ strtolower($test->testDepartment->name ?? '') }}">
                                    <div class="custom-control custom-checkbox p-2 bg-white rounded border h-100 d-flex align-items-center">
                                        <input type="checkbox" name="test_ids[]" id="test_{{ $test->id }}" value="{{ $test->id }}" class="custom-control-input test-checkbox" data-price="{{ $test->price }}" {{ in_array($test->id, $selectedTestIds) ? 'checked' : '' }}>
                                        <label class="custom-control-label d-flex justify-content-between align-items-center w-100 pr-2 cursor-pointer font-weight-normal text-sm" for="test_{{ $test->id }}">
                                            <span>
                                                <strong class="d-block text-dark">{{ $test->test_name }}</strong>
                                                <small class="text-muted">{{ $test->test_code }} | {{ $test->testDepartment->name ?? 'General' }}</small>
                                            </span>
                                            <span class="badge badge-secondary font-weight-bold">₹{{ number_format($test->price, 2) }}</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Discount and Financials -->
                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body p-3">
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-2 mb-md-0">
                                    <label class="font-weight-bold mb-1">Discount Amount</label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" name="discount_amount" id="discount_amount" class="form-control" value="{{ old('discount_amount', $order->discount_type === 'percentage' ? (($order->total_amount > 0 ? ($order->discount_amount / $order->total_amount) * 100 : 0)) : $order->discount_amount) }}">
                                        <div class="input-group-append">
                                            <select name="discount_type" id="discount_type" class="form-control bg-white font-weight-bold" style="max-width: 90px;">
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
                    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-light border px-4 font-weight-bold">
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

@push('scripts')
<script>
$(document).ready(function() {
    $('.select2').select2({ theme: 'bootstrap4' });

    const totalPaid = {{ (float)($order->invoice ? $order->invoice->amount_paid : 0) }};

    function recalculateFinancials() {
        let grossSubtotal = 0;
        let selectedCount = 0;

        $('.test-checkbox:checked').each(function() {
            grossSubtotal += parseFloat($(this).data('price')) || 0;
            selectedCount++;
        });

        $('#selected-test-count').text(selectedCount + ' Tests Selected');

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

        if (selectedCount === 0) {
            $('#btn-save-order').prop('disabled', true);
        } else {
            $('#btn-save-order').prop('disabled', false);
        }
    }

    // Filter test list
    $('#test-filter-input').on('keyup', function() {
        let q = $(this).val().toLowerCase().trim();
        $('.test-item-wrapper').each(function() {
            let name = $(this).data('name') || '';
            let code = $(this).data('code') || '';
            let dept = $(this).data('dept') || '';
            if (name.includes(q) || code.includes(q) || dept.includes(q)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    $(document).on('change', '.test-checkbox, #discount_type', recalculateFinancials);
    $(document).on('input', '#discount_amount', recalculateFinancials);

    recalculateFinancials();
});
</script>
@endpush
