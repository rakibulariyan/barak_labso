@extends('layouts.app')

@section('title', 'Create Lab Order')
@section('page-title', 'New Lab Order & Billing Registration')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Lab Orders</a></li>
    <li class="breadcrumb-item active">New Order</li>
@endsection

@section('content')
<form action="{{ route('orders.store') }}" method="POST">
    @csrf

    <div class="row">
        <!-- Patient & Referral Details Card -->
        <div class="col-md-5">
            <div class="card card-outline card-primary mb-4">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-user-injured mr-2 text-primary"></i>Patient & Referral Details</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="patient_id">Select Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="form-control select2 @error('patient_id') is-invalid @enderror" required>
                            <option value="">Choose Patient</option>
                            @foreach($patients as $pat)
                                <option value="{{ $pat->id }}" {{ (old('patient_id') == $pat->id || ($patient && $patient->id == $pat->id)) ? 'selected' : '' }}>
                                    {{ $pat->name }} ({{ $pat->patient_id }}) - {{ $pat->mobile }}
                                </option>
                            @endforeach
                        </select>
                        @error('patient_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        <a href="{{ route('registration.create') }}" class="btn btn-xs btn-outline-primary mt-2">
                            <i class="fas fa-user-plus mr-1"></i> Register New Patient First
                        </a>
                    </div>

                    <div class="form-group">
                        <label for="referral_partner_id">Referred By (Doctor / Self)</label>
                        <select name="referral_partner_id" id="referral_partner_id" class="form-control select2 @error('referral_partner_id') is-invalid @enderror">
                            <option value="">Direct Patient / Self</option>
                            @foreach($partners->filter(fn($p) => strtolower($p->type->name) === 'doctor') as $partner)
                                <option value="{{ $partner->id }}" {{ old('referral_partner_id') == $partner->id ? 'selected' : '' }}>
                                    {{ $partner->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('referral_partner_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="secondary_referral_partner_id">Secondary Referral Partner</label>
                        <select name="secondary_referral_partner_id" id="secondary_referral_partner_id" class="form-control select2 @error('secondary_referral_partner_id') is-invalid @enderror">
                            <option value="">None</option>
                            @foreach($partners->filter(fn($p) => strtolower($p->type->name) !== 'doctor') as $partner)
                                <option value="{{ $partner->id }}" {{ old('secondary_referral_partner_id') == $partner->id ? 'selected' : '' }}>
                                    {{ $partner->name }} ({{ $partner->type->name }})
                                </option>
                            @endforeach
                        </select>
                        @error('secondary_referral_partner_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="collection_centre_id">Sample Collected At <span class="text-danger">*</span></label>
                        <select name="collection_centre_id" id="collection_centre_id" class="form-control select2 @error('collection_centre_id') is-invalid @enderror" required @disabled(auth()->user()->isCollectionCentreUser())>
                            <option value="">Choose Collection Centre</option>
                            @foreach($centres as $centre)
                                <option value="{{ $centre->id }}" {{ (auth()->user()->isCollectionCentreUser() ? auth()->user()->collection_centre_id == $centre->id : (old('collection_centre_id') == $centre->id || $centre->name === 'Barak Pathology Lab — Main Centre')) ? 'selected' : '' }}>
                                    {{ $centre->display_name }}
                                </option>
                            @endforeach
                        </select>
                        @if(auth()->user()->isCollectionCentreUser())<input type="hidden" name="collection_centre_id" value="{{ auth()->user()->collection_centre_id }}"><small class="text-muted"><i class="fas fa-lock"></i> Assigned centre is locked.</small>@endif
                        @error('collection_centre_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold mb-1">Test Registered On <span class="text-danger">*</span></label>
                        <div class="row no-gutters">
                            <div class="col-7 pr-1">
                                <input type="date" name="registered_date" id="registered_date" class="form-control" value="{{ old('registered_date', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d')) }}" required>
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="registered_time" id="registered_time" class="form-control" value="{{ old('registered_time', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('H:i')) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold mb-1">Sample Collected On</label>
                        <div class="row no-gutters">
                            <div class="col-7 pr-1">
                                <input type="date" name="sample_collected_date" id="sample_collected_date" class="form-control" value="{{ old('sample_collected_date', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d')) }}">
                            </div>
                            <div class="col-5 pl-1">
                                <input type="time" name="sample_collected_time" id="sample_collected_time" class="form-control" value="{{ old('sample_collected_time', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('H:i')) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="notes">Internal Notes/Patient History</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control" placeholder="Symptoms, fasting state, remarks...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Test Selection Card -->
        <div class="col-md-7">
            <div class="card card-outline card-success mb-4">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-flask mr-2"></i>Select LIS Diagnostic Tests</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="d-block mb-3 font-weight-bold">Available Tests</label>
                        <div class="row">
                            @foreach($tests as $test)
                                <div class="col-md-6 mb-2">
                                    <div class="custom-control custom-checkbox border rounded p-2 bg-light">
                                        <input type="checkbox" name="test_ids[]" id="test_{{ $test->id }}" value="{{ $test->id }}" class="custom-control-input test-checkbox" data-price="{{ $test->price }}" {{ is_array(old('test_ids')) && in_array($test->id, old('test_ids')) ? 'checked' : '' }}>
                                        <label class="custom-control-label d-flex justify-content-between w-100 pr-2" for="test_{{ $test->id }}">
                                            <span>{{ $test->test_name }} ({{ $test->test_code }})</span>
                                            <span class="font-weight-bold text-success">₹{{ number_format($test->price, 2) }}</span>
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Billing & Invoicing Section Card -->
            <div class="card card-outline card-danger">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-calculator mr-2"></i>Invoice Calculation & Payment</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 border-right">
                            <h6 class="font-weight-bold text-muted mb-3 border-bottom pb-2">Calculation</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal (Tests Total):</span>
                                <span class="font-weight-bold text-dark" id="subtotal_val">₹0.00</span>
                            </div>
                            
                            <div class="row mb-2">
                                <div class="col-6">
                                    <label for="discount_amount">Discount</label>
                                    <input type="number" step="0.01" name="discount_amount" id="discount_amount" class="form-control form-control-sm" value="0" min="0">
                                </div>
                                <div class="col-6">
                                    <label for="discount_type">Type</label>
                                    <select name="discount_type" id="discount_type" class="form-control form-control-sm">
                                        <option value="flat">Flat (₹)</option>
                                        <option value="percentage">Percent (%)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between border-top pt-2 mt-3">
                                <h5 class="font-weight-bold">Grand Total:</h5>
                                <h5 class="font-weight-bold text-success" id="total_val">₹0.00</h5>
                            </div>
                        </div>

                        <div class="col-md-6 pl-md-4">
                            <h6 class="font-weight-bold text-muted mb-3 border-bottom pb-2">Collect Payment</h6>
                            <div class="form-group">
                                <label for="amount_paid">Amount Received Now (₹)</label>
                                <input type="number" step="0.01" name="amount_paid" id="amount_paid" class="form-control" value="0" min="0">
                            </div>

                            <!-- Payment Method selector wrapper -->
                            <div class="form-group" id="payment_method_wrapper" style="display: none;">
                                <label for="payment_method">Payment Method</label>
                                <select name="payment_method" id="payment_method" class="form-control">
                                    <option value="cash">Cash</option>
                                    <option value="online">Online</option>
                                </select>
                            </div>

                            <!-- Transaction Reference -->
                            <div class="form-group" id="reference_number_wrapper" style="display: none;">
                                <label for="reference_number">Transaction Reference No.</label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control font-weight-bold" placeholder="UPI ID, Ref No, etc.">
                            </div>

                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span>Balance Remaining:</span>
                                <span class="font-weight-bold text-danger" id="balance_val">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-right">
                    <a href="{{ route('orders.index') }}" class="btn btn-secondary mr-2">Cancel</a>
                    <button type="submit" class="btn btn-primary px-5 font-weight-bold"><i class="fas fa-check-circle mr-1"></i> Register Order & Bill</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function updatePaymentMethodUI() {
        var amt = parseFloat($('#amount_paid').val()) || 0;
        if (amt > 0) {
            $('#payment_method_wrapper').slideDown(200);
            var selectedMethod = $('#payment_method').val();
            if (selectedMethod === 'online') {
                $('#reference_number_wrapper').slideDown(200);
            } else {
                $('#reference_number_wrapper').slideUp(200);
            }
        } else {
            $('#payment_method_wrapper').slideUp(200);
            $('#reference_number_wrapper').slideUp(200);
        }
    }

    function calculateInvoice() {
        var subtotal = 0;
        $('.test-checkbox:checked').each(function() {
            subtotal += parseFloat($(this).data('price'));
        });
        
        var discountAmt = parseFloat($('#discount_amount').val()) || 0;
        var discountType = $('#discount_type').val();
        
        var discount = discountAmt;
        if (discountType === 'percentage') {
            discount = (subtotal * discountAmt) / 100;
        }
        discount = Math.min(discount, subtotal);
        discount = Math.max(0, discount);
        
        var total = Math.max(0, subtotal - discount);
        var amtPaid = parseFloat($('#amount_paid').val()) || 0;
        var balance = Math.max(0, total - amtPaid);
        
        $('#subtotal_val').text('₹' + subtotal.toFixed(2));
        $('#total_val').text('₹' + total.toFixed(2));
        $('#balance_val').text('₹' + balance.toFixed(2));
        
        // Auto set initial payment default to grand total
        if($('#amount_paid').val() == 0 || $('#amount_paid').val() == subtotal) {
            // Only update if not manually adjusted
        }
        
        updatePaymentMethodUI();
    }

    $('.test-checkbox, #discount_amount, #discount_type, #amount_paid').change(calculateInvoice);
    $('.test-checkbox, #discount_amount, #amount_paid').on('keyup input', calculateInvoice);
    $('#payment_method').change(updatePaymentMethodUI);

    updatePaymentMethodUI();
});
</script>
@endpush
