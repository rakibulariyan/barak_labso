@extends('layouts.app')

@section('title', 'New Registration')
@section('page-title', 'Patient Registration')

@section('content')
<div class="container-fluid">
    <!-- Steps Tracker Indicator Header -->
    <div class="wizard-steps mb-4">
        <div class="wizard-step active" id="step-indicator-1">
            <div class="wizard-step-circle">1</div>
            <div class="wizard-step-label">Patient Details</div>
        </div>
        <div class="wizard-step" id="step-indicator-2">
            <div class="wizard-step-circle">2</div>
            <div class="wizard-step-label">Select Tests</div>
        </div>
        <div class="wizard-step" id="step-indicator-3">
            <div class="wizard-step-circle">3</div>
            <div class="wizard-step-label">Billing</div>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 0.5rem;">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('registration.store') }}" method="POST" id="registration-form">
        @csrf
        <input type="hidden" name="existing_patient_id" id="existing_patient_id">

        <!-- STEP 1: PATIENT DETAILS SECTION -->
        <div id="step-patient-details-section">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="m-0 font-weight-bold text-dark">Patient Information</h5>
                    <p class="text-muted small mb-0 mt-1">Please enter the primary details for the new patient.</p>
                </div>
                <div class="card-body">
                    <!-- Radio Toggles: New vs Search Patient -->
                    <div class="radio-selector-group">
                        <label class="radio-selector-item">
                            <input type="radio" name="patient_type" id="new_patient_radio" value="new" checked> New Patient
                        </label>
                        <label class="radio-selector-item">
                            <input type="radio" name="patient_type" id="search_patient_radio" value="search"> Search Existing Patient
                        </label>
                    </div>

                    <!-- Live search bar for existing patient, shown only when Search Patient Radio is checked -->
                    <div id="existing-patient-search-box" style="display:none;" class="form-group bg-light p-3 rounded mb-4 border">
                        <label class="font-weight-bold">Search Existing Patient</label>
                        <div class="input-group">
                            <input type="text" id="search_patient_query" class="form-control" placeholder="Enter Mobile Number or Patient ID (e.g. PAT-2026-000001)">
                            <div class="input-group-append">
                                <button type="button" id="btn-search-patient" class="btn btn-primary px-3">
                                    <i class="fas fa-search mr-1"></i> Check
                                </button>
                            </div>
                        </div>
                        <div id="patient-search-feedback" class="mt-3" style="display:none;"></div>
                    </div>

                    <!-- Form Fields Grid -->
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Patient ID</label>
                                <input type="text" id="patient_id_display" class="form-control bg-light" readonly placeholder="PT-2026-XXXX">
                                <small class="text-muted">Auto-generated</small>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="form-group">
                                <label class="font-weight-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" required placeholder="e.g., Jane Doe">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Gender <span class="text-danger">*</span></label>
                                <select name="gender" id="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Date of Birth</label>
                                <input type="date" name="dob" id="dob" class="form-control">
                                <small class="text-muted d-block mt-1">Optional — enter DOB if known.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Age</label>
                                <div class="row">
                                    <div class="col-4">
                                        <input type="number" name="age_years" id="age_years" class="form-control" placeholder="Years" min="0" max="120">
                                        <small class="text-muted d-block text-center mt-1">Years</small>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" name="age_months" id="age_months" class="form-control" placeholder="Months" min="0" max="11">
                                        <small class="text-muted d-block text-center mt-1">Months</small>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" name="age_days" id="age_days" class="form-control" placeholder="Days" min="0" max="30">
                                        <small class="text-muted d-block text-center mt-1">Days</small>
                                    </div>
                                </div>
                                <input type="hidden" name="age" id="age">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Blood Group</label>
                                <select name="blood_group" id="blood_group" class="form-control">
                                    <option value="">Select</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-dark text-uppercase mt-4 mb-3" style="font-size: 0.8rem; letter-spacing: 0.5px; opacity: 0.7;">Contact Information</h6>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Mobile Number <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">+91</span>
                                    </div>
                                    <input type="text" name="mobile" id="mobile" class="form-control" required placeholder="10-digit mobile number">
                                </div>
                                <div id="mobile-patient-suggestions" style="display:none;" class="mt-2"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control" placeholder="patient@example.com">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Emergency Contact No</label>
                                <input type="text" name="emergency_contact" id="emergency_contact" class="form-control" placeholder="(555) 000-0000">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Address</label>
                                <input type="text" name="address" id="address" class="form-control" placeholder="Street address">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">City</label>
                                <input type="text" name="city" id="city" class="form-control" placeholder="City">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">State</label>
                                <input type="text" name="state" id="state" class="form-control" placeholder="State">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold">Pincode</label>
                                <input type="text" name="pincode" id="pincode" class="form-control" placeholder="Pincode">
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-dark text-uppercase mt-4 mb-3" style="font-size: 0.8rem; letter-spacing: 0.5px; opacity: 0.7;">REFERRAL & COLLECTION INFORMATION</h6>

                    <div class="row">
                        <!-- Primary Referral: Referred By -->
                        <div class="col-md-6 mb-3">
                            <div class="form-group mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="font-weight-bold mb-0">Referred By</label>
                                    <button type="button" class="btn btn-xs btn-link text-primary p-0 font-weight-bold" data-toggle="modal" data-target="#quickAddPartnerModal" data-flow="doctor">
                                        <i class="fas fa-plus-circle mr-1"></i> Add Referred By
                                    </button>
                                </div>
                                <select name="referral_partner_id" id="referral_partner_id" class="form-control select2">
                                    <option value="">Self / Direct</option>
                                    @foreach($partners->filter(fn($p) => strtolower($p->type->name) === 'doctor') as $partner)
                                        <option value="{{ $partner->id }}" {{ old('referral_partner_id') == $partner->id ? 'selected' : '' }}>
                                            {{ $partner->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Secondary Referral Partner -->
                        <div class="col-md-6 mb-3">
                            <div class="form-group mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="font-weight-bold mb-0">Secondary Referral Partner</label>
                                    <button type="button" class="btn btn-xs btn-link text-primary p-0 font-weight-bold" data-toggle="modal" data-target="#quickAddPartnerModal" data-flow="secondary">
                                        <i class="fas fa-plus-circle mr-1"></i> Add Partner
                                    </button>
                                </div>
                                <select name="secondary_referral_partner_id" id="secondary_referral_partner_id" class="form-control select2">
                                    <option value="">None</option>
                                    @foreach($partners->filter(fn($p) => strtolower($p->type->name) !== 'doctor') as $partner)
                                        <option value="{{ $partner->id }}" {{ old('secondary_referral_partner_id') == $partner->id ? 'selected' : '' }}>
                                            {{ $partner->name }} ({{ $partner->type->name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Collection Centre & Timestamps -->
                    <div class="row">
                        <!-- Sample Collected At (Collection Centre / Location) -->
                        <div class="col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="font-weight-bold mb-0">Sample Collected At <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-xs btn-link text-primary p-0 font-weight-bold" data-toggle="modal" data-target="#quickAddCentreModal">
                                        <i class="fas fa-plus-circle mr-1"></i> Add Centre
                                    </button>
                                </div>
                                <select name="collection_centre_id" id="collection_centre_id" class="form-control select2" required>
                                    <option value="">Select Collection Centre</option>
                                    @foreach($centres as $centre)
                                        <option value="{{ $centre->id }}" {{ $centre->name === 'Barak Pathology Lab — Main Centre' ? 'selected' : '' }}>{{ $centre->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Test Registered On (Date & Time) -->
                        <div class="col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold mb-1">Test Registered On <span class="text-danger">*</span></label>
                                <div class="row no-gutters">
                                    <div class="col-7 pr-1">
                                        <input type="date" name="registered_date" id="registered_date" class="form-control" value="{{ old('registered_date', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d')) }}" required>
                                    </div>
                                    <div class="col-5 pl-1">
                                        <input type="time" name="registered_time" id="registered_time" class="form-control" value="{{ old('registered_time', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('H:i')) }}" required>
                                    </div>
                                </div>
                                <small class="text-muted">Registration date & time</small>
                            </div>
                        </div>

                        <!-- Sample Collected On (Date & Time) -->
                        <div class="col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold mb-1">Sample Collected On</label>
                                <div class="row no-gutters">
                                    <div class="col-7 pr-1">
                                        <input type="date" name="sample_collected_date" id="sample_collected_date" class="form-control" value="{{ old('sample_collected_date', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-5 pl-1">
                                        <input type="time" name="sample_collected_time" id="sample_collected_time" class="form-control" value="{{ old('sample_collected_time', now()->timezone(config('app.timezone', 'Asia/Kolkata'))->format('H:i')) }}">
                                    </div>
                                </div>
                                <small class="text-muted">Sample collection date & time</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer bg-white text-right py-3 border-top d-flex justify-content-end align-items-center" style="border-radius: 0 0 8px 8px;">
                    <a href="{{ route('orders.index') }}" class="btn btn-light btn-custom mr-2">Cancel</a>
                    <button type="button" class="btn btn-primary btn-custom px-4 font-weight-bold" onclick="goToStep2()">
                        Save & Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 2 & 3: TEST SELECTION & BILLING SECTION (Hidden initially) -->
        <div id="step-test-selection-section" style="display:none;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h4 mb-0 text-dark font-weight-bold">Test Selection & Billing</h1>
                <span class="badge badge-light-soft border px-3 py-2 font-weight-bold" id="step2-patient-badge">John Doe (PID: --)</span>
            </div>

            <div class="row">
                <!-- Left Column: Search & Catalog -->
                <div class="col-lg-7">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-body">
                            <!-- Search Box -->
                            <div class="form-group mb-4">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-white border-right-0" style="border-radius: 0.5rem 0 0 0.5rem;">
                                            <i class="fas fa-search text-muted"></i>
                                        </span>
                                    </div>
                                    <input type="text" id="test-search-catalog" class="form-control" style="border-radius: 0 0.5rem 0.5rem 0; border-left: 0;" placeholder="Search by test code, full name, or short name...">
                                </div>
                            </div>

                            <!-- Department Filter Tags -->
                            <div class="dept-filter-pills" id="dept-filter-container">
                                <span class="dept-pill active" data-dept="all">All</span>
                                @foreach(\App\Models\TestDepartment::where('is_active', true)->get() as $dept)
                                    <span class="dept-pill" data-dept="{{ $dept->id }}">{{ $dept->name }}</span>
                                @endforeach
                            </div>

                            <!-- Catalog Listing Table -->
                            <div class="table-responsive border rounded" style="max-height: 400px; overflow-y: auto;">
                                <table class="table table-sm table-hover mb-0" id="test-catalog-table">
                                    <thead>
                                        <tr class="bg-light">
                                            <th class="border-top-0">Code</th>
                                            <th class="border-top-0">Test Name</th>
                                            <th class="border-top-0 text-right">Price ({{ \App\Models\Setting::get('currency_symbol', '₹') }})</th>
                                            <th class="border-top-0 text-center" style="width: 100px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="test-catalog-body">
                                        <!-- Loaded dynamically via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Billing Summary & Payment -->
                <div class="col-lg-5">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-calculator mr-2"></i> Billing Summary</h6>
                        </div>
                        
                        <div class="card-body">
                            <!-- Hidden inputs container for submitting test IDs -->
                            <div id="hidden-test-ids-container"></div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-weight-bold">Total Tests</span>
                                <span class="font-weight-bold text-dark" id="selected-count-badge">0</span>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted font-weight-bold">Subtotal</span>
                                <span class="font-weight-bold text-dark" id="subtotal_val">{{ \App\Models\Setting::get('currency_symbol', '₹') }}0.00</span>
                            </div>
                            
                            <!-- Flexible Discount Selector Row -->
                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted font-weight-bold">Discount</span>
                                    <span class="font-weight-bold text-danger" id="discount_val">- {{ \App\Models\Setting::get('currency_symbol', '₹') }}0.00</span>
                                </div>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="0.01" name="discount_amount" id="discount_amount" class="form-control text-center font-weight-bold" value="0" min="0" placeholder="0">
                                    <div class="input-group-append">
                                        <select name="discount_type" id="discount_type" class="form-control form-control-sm bg-light font-weight-bold" style="max-width: 95px;">
                                            <option value="percentage">% Pct</option>
                                            <option value="flat">₹ Flat</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Backend Bindings -->
                            <input type="hidden" name="payment_status" id="payment_status" value="pending">

                            <div class="d-flex justify-content-between mb-3 border-top pt-2">
                                <span class="text-muted font-weight-bold">Tax (0%)</span>
                                <span class="font-weight-bold text-dark">{{ \App\Models\Setting::get('currency_symbol', '₹') }}0.00</span>
                            </div>

                            <!-- Grand Total -->
                            <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                                <span class="h6 font-weight-bold text-dark mb-0">GRAND TOTAL</span>
                                <span class="h3 font-weight-bold text-primary mb-0" id="grand_total_val">{{ \App\Models\Setting::get('currency_symbol', '₹') }}0.00</span>
                            </div>

                            <!-- Amount Paid / Received row (starts at 0.00, writable number input) -->
                            <div class="form-group mb-3">
                                <label class="font-weight-bold" for="amount_paid">Amount Received ({{ \App\Models\Setting::get('currency_symbol', '₹') }}) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="amount_paid" id="amount_paid" class="form-control text-success font-weight-bold" value="0.00" min="0" required>
                            </div>

                            <!-- Outstanding Balance & Status -->
                            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2">
                                <span class="text-muted font-weight-bold">Outstanding Balance</span>
                                <span class="font-weight-bold text-danger" id="balance_due_val">{{ \App\Models\Setting::get('currency_symbol', '₹') }}0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pb-2">
                                <span class="text-muted font-weight-bold">Payment Status</span>
                                <span class="badge badge-secondary font-weight-bold text-sm px-3 py-1 text-uppercase" id="payment_status_badge">Pending</span>
                            </div>

                            <!-- Payment Method selector -->
                            <div class="form-group mt-3 shadow-sm p-3 bg-light rounded" id="payment_method_wrapper" style="display: none; border-left: 4px solid var(--admin-primary, #0066cc);">
                                <label class="font-weight-bold text-dark small text-uppercase">Payment Method <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center mt-1">
                                    <div class="custom-control custom-radio custom-control-inline mr-4">
                                        <input type="radio" id="method_cash" name="payment_method" value="cash" class="custom-control-input" checked>
                                        <label class="custom-control-label font-weight-bold" for="method_cash">Cash</label>
                                    </div>
                                    <div class="custom-control custom-radio custom-control-inline">
                                        <input type="radio" id="method_online" name="payment_method" value="online" class="custom-control-input">
                                        <label class="custom-control-label font-weight-bold" for="method_online">Online</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Online Reference Number -->
                            <div class="form-group mt-3" id="reference_number_wrapper" style="display: none;">
                                <label class="font-weight-bold text-muted small text-uppercase" for="reference_number">Transaction / Reference Number</label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control font-weight-bold" placeholder="TXN123456, UPI ID, etc.">
                            </div>
                        </div>

                        <div class="card-footer bg-white py-3 border-top d-flex justify-content-between" style="border-radius: 0 0 8px 8px;">
                            <button type="button" class="btn btn-light btn-custom" onclick="goToStep1()">
                                <i class="fas fa-arrow-left mr-2"></i> Patient Details
                            </button>
                            <button type="submit" class="btn btn-primary btn-custom px-4 font-weight-bold" id="btn-complete" disabled>
                                Register Tests & Record Payment <i class="fas fa-arrow-right ml-2"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal: Quick Add Referral Partner -->
<div class="modal fade" id="quickAddPartnerModal" tabindex="-1" role="dialog" aria-labelledby="quickAddPartnerModalLabel" aria-hidden="true">
    <div class="modal-dialog font-weight-normal text-left" role="document">
        <div class="modal-content text-dark" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="quickAddPartnerModalLabel"><i class="fas fa-handshake mr-2"></i>Quick Add Referral Partner</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="quickAddPartnerForm">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="quick_partner_type_id" class="font-weight-bold text-muted small text-uppercase mb-1">Partner Type <span class="text-danger">*</span></label>
                        <select id="quick_partner_type_id" class="form-control font-weight-bold" required>
                            <option value="">Select Partner Type</option>
                            @foreach($partnerTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="quick_partner_name" class="font-weight-bold text-muted small text-uppercase mb-1">Partner Name <span class="text-danger">*</span></label>
                        <input type="text" id="quick_partner_name" class="form-control font-weight-bold" placeholder="Partner Name" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Quick Add Collection Centre -->
<div class="modal fade" id="quickAddCentreModal" tabindex="-1" role="dialog" aria-labelledby="quickAddCentreModalLabel" aria-hidden="true">
    <div class="modal-dialog font-weight-normal text-left" role="document">
        <div class="modal-content text-dark" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold" id="quickAddCentreModalLabel"><i class="fas fa-map-marker-alt mr-2"></i>Quick Add Collection Centre</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="quickAddCentreForm">
                @csrf
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="quick_centre_name" class="font-weight-bold text-muted small text-uppercase mb-1">Centre Name <span class="text-danger">*</span></label>
                        <input type="text" id="quick_centre_name" class="form-control font-weight-bold" placeholder="Silchar Collection Centre, Karimganj, etc." required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Save Centre</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />
<style>
    .select2-container--bootstrap4 .select2-selection--single {
        height: calc(2.25rem + 2px) !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 Referred By dropdown
    $('#referral_partner_id').select2({
        theme: 'bootstrap4',
        placeholder: 'Select Referred By',
        allowClear: true
    });

    // Initialize Select2 Secondary Referral Partner dropdown
    $('#secondary_referral_partner_id').select2({
        theme: 'bootstrap4',
        placeholder: 'Select Secondary Referral Partner',
        allowClear: true
    });

    // Initialize Select2 Collection Centre dropdown
    $('#collection_centre_id').select2({
        theme: 'bootstrap4',
        placeholder: 'Select Collection Centre',
        allowClear: true
    });

    // Modal show trigger logic
    var quickAddPartnerFlow = 'doctor';
    $('#quickAddPartnerModal').on('show.bs.modal', function(event) {
        var button = $(event.relatedTarget);
        quickAddPartnerFlow = button.data('flow');
        var modal = $(this);
        
        if (quickAddPartnerFlow === 'doctor') {
            modal.find('.modal-title').html('<i class="fas fa-user-md mr-2"></i>Quick Add Referred By (Doctor)');
            var doctorTypeId = "{{ \App\Models\ReferralPartnerType::where('name', 'Doctor')->first()->id ?? '' }}";
            modal.find('#quick_partner_type_id').val(doctorTypeId).closest('.form-group').hide();
        } else {
            modal.find('.modal-title').html('<i class="fas fa-handshake mr-2"></i>Quick Add Referral Partner');
            modal.find('#quick_partner_type_id').closest('.form-group').show();
            modal.find('#quick_partner_type_id').val('');
        }
        modal.find('#quick_partner_name').val('');
    });

    // AJAX for quick adding Referral Partner
    $('#quickAddPartnerForm').submit(function(e) {
        e.preventDefault();
        let nameVal = $('#quick_partner_name').val().trim();
        let typeVal = $('#quick_partner_type_id').val();
        if (!nameVal || !typeVal) return;

        $.ajax({
            url: "{{ route('partners.quick-add') }}",
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                name: nameVal,
                partner_type_id: typeVal
            },
            success: function(response) {
                if (response.success) {
                    let optionText = response.partner.name + ' (' + response.partner.type.name + ')';
                    let optionValue = response.partner.id;
                    
                    if (quickAddPartnerFlow === 'doctor') {
                        let docOption = new Option(response.partner.name, optionValue, true, true);
                        $('#referral_partner_id').append(docOption).trigger('change');
                    } else {
                        let newOption = new Option(optionText, optionValue, true, true);
                        $('#secondary_referral_partner_id').append(newOption).trigger('change');
                    }
                    
                    $('#quickAddPartnerModal').modal('hide');
                    
                    Swal.fire({
                        title: 'Success!',
                        text: 'Referral Partner added successfully.',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                let errorMsg = 'Could not save referral partner. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                Swal.fire('Error', errorMsg, 'error');
            }
        });
    });

    // AJAX for quick adding Collection Centre
    $('#quickAddCentreForm').submit(function(e) {
        e.preventDefault();
        let nameVal = $('#quick_centre_name').val().trim();
        if (!nameVal) return;

        $.ajax({
            url: "{{ route('collection-centres.quick-add') }}",
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                name: nameVal
            },
            success: function(response) {
                if (response.success) {
                    let optionText = response.centre.name;
                    let optionValue = response.centre.id;
                    let newOption = new Option(optionText, optionValue, true, true);
                    
                    $('#collection_centre_id').append(newOption).trigger('change');
                    $('#quickAddCentreModal').modal('hide');
                    $('#quick_centre_name').val('');
                    
                    Swal.fire({
                        title: 'Success!',
                        text: 'Collection Centre added successfully.',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                let errorMsg = 'Could not save collection centre. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
                Swal.fire('Error', errorMsg, 'error');
            }
        });
    });

    // --- Step Navigation State Machine ---
    window.goToStep2 = function() {
        // Validate Step 1 Inputs
        let name = $('#name').val().trim();
        let gender = $('#gender').val();
        let dob = $('#dob').val();
        let mobile = $('#mobile').val().trim();
        let collectionCentreId = $('#collection_centre_id').val();
 
        if (!name || !gender || !mobile || !collectionCentreId) {
            Swal.fire({
                title: 'Required Fields Missing',
                text: 'Please enter Name, Gender, Mobile Number, and select a Sample Collection Centre.',
                icon: 'warning',
                confirmButtonColor: '#0066cc'
            });
            return;
        }

        // DOB is optional, but if empty, at least one of the age fields must be entered
        if (!dob) {
            let years = $('#age_years').val();
            let months = $('#age_months').val();
            let days = $('#age_days').val();
            if (!years && !months && !days) {
                Swal.fire({
                    title: 'Required Fields Missing',
                    text: 'Please enter Date of Birth OR at least one Age component (Years, Months, or Days).',
                    icon: 'warning',
                    confirmButtonColor: '#0066cc'
                });
                return;
            }
        }

        // Set Step Header indicators
        $('#step-indicator-1').removeClass('active').addClass('completed');
        $('#step-indicator-2').addClass('active');

        // Update Patient Badge at Step 2 header
        $('#step2-patient-badge').text(name + ' (Patient Details Registered)');

        // Hide Step 1, Show Step 2
        $('#step-patient-details-section').slideUp(250, function() {
            $('#step-test-selection-section').slideDown(250);
        });
    };

    window.goToStep1 = function() {
        $('#step-indicator-2').removeClass('active');
        $('#step-indicator-1').removeClass('completed').addClass('active');

        $('#step-test-selection-section').slideUp(250, function() {
            $('#step-patient-details-section').slideDown(250);
        });
    };

    // --- Radio Button Toggles ---
    $('input[name="patient_type"]').change(function() {
        if (this.value === 'search') {
            $('#existing-patient-search-box').slideDown();
        } else {
            $('#existing-patient-search-box').slideUp();
            resetPatientForm();
        }
    });

    // --- Dynamic Age Calculator ---
    function calculateExactAge(dob) {
        let today = new Date();
        let years = today.getFullYear() - dob.getFullYear();
        let months = today.getMonth() - dob.getMonth();
        let days = today.getDate() - dob.getDate();
        if (days < 0) {
            months--;
            // get days in previous month
            let prevMonth = new Date(today.getFullYear(), today.getMonth(), 0);
            days += prevMonth.getDate();
        }
        if (months < 0) {
            years--;
            months += 12;
        }
        if (years < 0) {
            years = 0; months = 0; days = 0;
        }
        return { years, months, days };
    }

    $('#dob').on('change input', function() {
        let dobVal = $(this).val();
        if (!dobVal) {
            $('#age_years, #age_months, #age_days').val('').prop('readonly', false).removeClass('bg-light');
            $('#age').val('');
            return;
        }
        let dob = new Date(dobVal);
        let today = new Date();
        if (dob > today) {
            Swal.fire({
                title: 'Invalid Date of Birth',
                text: 'Date of Birth cannot be in the future.',
                icon: 'error',
                confirmButtonColor: '#0066cc'
            });
            $('#dob').val('');
            $('#age_years, #age_months, #age_days').val('').prop('readonly', false).removeClass('bg-light');
            $('#age').val('');
            return;
        }
        let ageObj = calculateExactAge(dob);
        $('#age_years').val(ageObj.years).prop('readonly', true).addClass('bg-light');
        $('#age_months').val(ageObj.months).prop('readonly', true).addClass('bg-light');
        $('#age_days').val(ageObj.days).prop('readonly', true).addClass('bg-light');
        $('#age').val(ageObj.years);
    });

    // --- Reusable Patient Autofill Helper ---
    function fillPatientData(p) {
        $('#existing_patient_id').val(p.id);
        $('#patient_id_display').val(p.patient_id);
        $('#name').val(p.name).prop('readonly', true);
        $('#gender').val(p.gender).prop('readonly', true);
        $('#dob').val(p.dob).prop('readonly', true);
        if (p.dob) {
            $('#dob').trigger('change');
        } else {
            $('#age_years').val(p.age_years).prop('readonly', true).addClass('bg-light');
            $('#age_months').val(p.age_months).prop('readonly', true).addClass('bg-light');
            $('#age_days').val(p.age_days).prop('readonly', true).addClass('bg-light');
            $('#age').val(p.age_years);
        }
        $('#mobile').val(p.mobile);
        $('#email').val(p.email || '');
        $('#blood_group').val(p.blood_group || '');
        $('#emergency_contact').val(p.emergency_contact || '');
        $('#address').val(p.address || '');
        $('#city').val(p.city || '');
        $('#state').val(p.state || '');
        $('#pincode').val(p.pincode || '');
    }

    // --- Debounced Real-time Mobile Number Lookup ---
    var mobileLookupTimer = null;
    $('#mobile').on('input', function() {
        let raw = $(this).val().trim();
        let clean = raw.replace(/\D/g, '');
        clearTimeout(mobileLookupTimer);

        if ($('#existing_patient_id').val() || clean.length < 10) {
            $('#mobile-patient-suggestions').slideUp();
            return;
        }

        mobileLookupTimer = setTimeout(function() {
            $.ajax({
                url: "{{ route('patients.search-ajax') }}",
                type: "GET",
                data: { q: clean },
                success: function(response) {
                    if (response.found && response.patients && response.patients.length > 0) {
                        let html = '<div class="card border-primary shadow-sm mb-2" style="background:#f0f7ff;">' +
                            '<div class="card-body p-2">' +
                            '<div class="d-flex justify-content-between align-items-center mb-1">' +
                            '<span class="font-weight-bold text-primary small"><i class="fas fa-user-check mr-1"></i> Existing Patient(s) Found with this Mobile:</span>' +
                            '<button type="button" class="close text-muted" style="font-size:1.1rem; line-height:1;" onclick="$(\'#mobile-patient-suggestions\').slideUp();">&times;</button>' +
                            '</div>';

                        response.patients.forEach(function(pat, idx) {
                            let ageInfo = pat.age_display || (pat.age + ' Yrs');
                            let genderInfo = pat.gender ? pat.gender.toUpperCase() : '';
                            html += '<div class="d-flex justify-content-between align-items-center bg-white p-2 mb-1 rounded border">' +
                                '<div class="small">' +
                                '<strong>' + pat.name + '</strong> (' + pat.patient_id + ') &bull; ' + genderInfo + ' &bull; ' + ageInfo +
                                '</div>' +
                                '<div>' +
                                '<button type="button" class="btn btn-xs btn-primary font-weight-bold btn-select-mobile-patient" data-idx="' + idx + '">Select</button>' +
                                '</div>' +
                                '</div>';
                        });

                        html += '<div class="text-right small mt-1">' +
                            '<a href="javascript:void(0);" class="text-muted" onclick="$(\'#mobile-patient-suggestions\').slideUp();">Register as New Family Member with this number</a>' +
                            '</div></div></div>';

                        $('#mobile-patient-suggestions').html(html).slideDown();

                        $('.btn-select-mobile-patient').click(function() {
                            let idx = $(this).data('idx');
                            let pat = response.patients[idx];
                            fillPatientData(pat);
                            $('#mobile-patient-suggestions').slideUp();
                        });
                    } else {
                        $('#mobile-patient-suggestions').slideUp();
                    }
                }
            });
        }, 350);
    });

    // --- Dynamic Patient Lookup Button (Search Tab) ---
    $('#btn-search-patient').click(function() {
        let query = $('#search_patient_query').val().trim();
        if (!query) {
            Swal.fire('Error', 'Please enter a mobile number or Patient ID to check.', 'error');
            return;
        }

        let btn = $(this);
        btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
        
        $.ajax({
            url: "{{ route('patients.search-ajax') }}",
            type: "GET",
            data: { q: query },
            success: function(response) {
                btn.html('<i class="fas fa-search mr-1"></i> Check').prop('disabled', false);
                
                if (response.found && response.patients && response.patients.length > 0) {
                    let alertHtml = '<div class="alert alert-success border mb-0">' +
                        '<div class="d-flex justify-content-between align-items-center mb-2">' +
                        '<h6 class="font-weight-bold mb-0 text-success"><i class="fas fa-user-check mr-2"></i>Found ' + response.patients.length + ' Patient Record(s):</h6>' +
                        '<button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" id="btn-ignore-patient">Reset</button>' +
                        '</div>';

                    response.patients.forEach(function(p, idx) {
                        let ageInfo = p.age_display || (p.age + ' Yrs');
                        let genderInfo = p.gender ? p.gender.toUpperCase() : '';
                        alertHtml += '<div class="d-flex justify-content-between align-items-center bg-white p-2 mb-1 rounded border">' +
                            '<div>' +
                            '<strong>' + p.name + '</strong> (ID: ' + p.patient_id + ') &bull; ' + genderInfo + ' &bull; ' + ageInfo + ' | Mobile: ' + p.mobile +
                            '</div>' +
                            '<button type="button" class="btn btn-xs btn-primary font-weight-bold btn-choose-searched-patient" data-idx="' + idx + '">Select</button>' +
                            '</div>';
                    });

                    alertHtml += '</div>';
                    
                    $('#patient-search-feedback').html(alertHtml).slideDown();

                    $('.btn-choose-searched-patient').click(function() {
                        let idx = $(this).data('idx');
                        let p = response.patients[idx];
                        fillPatientData(p);
                        $('#patient-search-feedback').slideUp();
                    });

                    $('#btn-ignore-patient').click(function() {
                        resetPatientForm();
                        $('#patient-search-feedback').slideUp();
                    });
                } else {
                    $('#patient-search-feedback').html('<div class="alert alert-warning border"><i class="fas fa-info-circle mr-2"></i>No patient found. Proceed to register as a new patient.</div>').slideDown();
                    setTimeout(function() {
                        $('#patient-search-feedback').slideUp();
                    }, 4000);
                }
            },
            error: function() {
                btn.html('<i class="fas fa-search mr-1"></i> Check').prop('disabled', false);
                Swal.fire('Error', 'An error occurred during search.', 'error');
            }
        });
    });

    function resetPatientForm() {
        $('#existing_patient_id').val('');
        $('#patient_id_display').val('');
        $('#name').val('').prop('readonly', false);
        $('#gender').val('').prop('readonly', false);
        $('#dob').val('').prop('readonly', false);
        $('#age_years').val('').prop('readonly', false).removeClass('bg-light');
        $('#age_months').val('').prop('readonly', false).removeClass('bg-light');
        $('#age_days').val('').prop('readonly', false).removeClass('bg-light');
        $('#age').val('');
        $('#mobile').val('').prop('readonly', false);
        $('#email').val('');
        $('#blood_group').val('');
        $('#address').val('');
        $('#city').val('');
        $('#state').val('');
        $('#pincode').val('');
        $('#referral_partner_id').val('').trigger('change');
    }

    // --- Test Selection & Catalog Management ---
    var allCatalogTests = @json(\App\Models\Test::where('is_active', true)->with('testDepartment')->get());
    var selectedTests = [];
    var activeCategory = 'all';

    // Renders the left test catalog list with Selected Tests on top and Available Tests below
    function renderTestCatalog() {
        let tbody = $('#test-catalog-body');
        let query = $('#test-search-catalog').val().toLowerCase().trim();
        let html = '';

        // 1. Filter Selected Tests matching search and category
        let matchingSelected = selectedTests.filter(test => {
            if (activeCategory !== 'all' && test.test_department_id != activeCategory) {
                return false;
            }
            if (query) {
                let code = test.test_code.toLowerCase();
                let name = test.test_name.toLowerCase();
                return code.includes(query) || name.includes(query);
            }
            return true;
        });

        // 2. Filter Available Tests (not in selectedTests) matching search and category
        let matchingAvailable = allCatalogTests.filter(test => {
            if (selectedTests.some(t => t.id === test.id)) {
                return false;
            }
            if (activeCategory !== 'all' && test.test_department_id != activeCategory) {
                return false;
            }
            if (query) {
                let code = test.test_code.toLowerCase();
                let name = test.test_name.toLowerCase();
                return code.includes(query) || name.includes(query);
            }
            return true;
        });

        // Render SELECTED TESTS Section Header
        html += '<tr class="bg-light font-weight-bold selected-header-row">' +
            '<td colspan="4" class="text-primary py-2 text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;"><i class="fas fa-check-circle mr-1"></i> Selected Tests</td>' +
        '</tr>';

        if (matchingSelected.length === 0) {
            html += '<tr class="selected-empty-row"><td colspan="4" class="text-center py-3 text-muted text-sm">No tests selected yet.</td></tr>';
        } else {
            matchingSelected.forEach((test, idx) => {
                let deptName = test.test_department ? test.test_department.name : '';
                html += '<tr class="table-primary selected-test-row" data-id="' + test.id + '">' +
                    '<td class="font-weight-bold text-primary small align-middle">' + (idx + 1) + '. ' + test.test_code + '</td>' +
                    '<td class="align-middle">' +
                        '<div class="font-weight-bold text-dark text-sm">' + test.test_name + '</div>' +
                        (deptName ? '<small class="text-muted">' + deptName + '</small>' : '') +
                    '</td>' +
                    '<td class="text-right font-weight-bold text-dark align-middle">₹' + parseFloat(test.price).toFixed(2) + '</td>' +
                    '<td class="text-center align-middle">' +
                        '<div class="custom-control custom-checkbox d-inline-block">' +
                            '<input type="checkbox" class="custom-control-input test-catalog-checkbox" id="chk_' + test.id + '" data-id="' + test.id + '" checked>' +
                            '<label class="custom-control-label" for="chk_' + test.id + '"></label>' +
                        '</div>' +
                    '</td>' +
                '</tr>';
            });
        }

        // Render AVAILABLE TESTS Section Header
        html += '<tr class="bg-light font-weight-bold available-header-row border-top">' +
            '<td colspan="4" class="text-muted py-2 text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.5px;"><i class="fas fa-list mr-1"></i> Available Tests</td>' +
        '</tr>';

        if (matchingAvailable.length === 0) {
            html += '<tr class="available-empty-row"><td colspan="4" class="text-center py-3 text-muted text-sm">No available tests found.</td></tr>';
        } else {
            matchingAvailable.forEach(test => {
                let deptName = test.test_department ? test.test_department.name : '';
                html += '<tr class="available-test-row" data-id="' + test.id + '">' +
                    '<td class="font-weight-bold text-muted small align-middle">' + test.test_code + '</td>' +
                    '<td class="align-middle">' +
                        '<div class="font-weight-bold text-dark text-sm">' + test.test_name + '</div>' +
                        (deptName ? '<small class="text-muted">' + deptName + '</small>' : '') +
                    '</td>' +
                    '<td class="text-right font-weight-bold text-dark align-middle">₹' + parseFloat(test.price).toFixed(2) + '</td>' +
                    '<td class="text-center align-middle">' +
                        '<div class="custom-control custom-checkbox d-inline-block">' +
                            '<input type="checkbox" class="custom-control-input test-catalog-checkbox" id="chk_' + test.id + '" data-id="' + test.id + '">' +
                            '<label class="custom-control-label" for="chk_' + test.id + '"></label>' +
                        '</div>' +
                    '</td>' +
                '</tr>';
            });
        }

        tbody.html(html);
    }

    // Toggle Category Filter Pills
    $(document).on('click', '.dept-pill', function() {
        $('.dept-pill').removeClass('active');
        $(this).addClass('active');
        activeCategory = $(this).data('dept');
        renderTestCatalog();
    });

    // Handle catalog search box input
    $('#test-search-catalog').on('input', function() {
        renderTestCatalog();
    });

    // Handle checkbox change toggles
    $(document).on('change', '.test-catalog-checkbox', function() {
        let id = parseInt($(this).data('id'));
        let isChecked = $(this).is(':checked');
        let test = allCatalogTests.find(t => t.id === id);

        if (isChecked) {
            if (test && !selectedTests.some(t => t.id === id)) {
                selectedTests.push(test);
            }
        } else {
            selectedTests = selectedTests.filter(t => t.id !== id);
        }

        renderTestCatalog();
        recalculateInvoice();
    });

    function recalculateInvoice(forceAutoPay = false) {
        let subtotal = 0;
        selectedTests.forEach(t => subtotal += parseFloat(t.price));

        let discountType = $('#discount_type').val() || 'percentage';
        let rawDiscountInput = parseFloat($('#discount_amount').val()) || 0;
        if (rawDiscountInput < 0) {
            rawDiscountInput = 0;
            $('#discount_amount').val(0);
        }

        let calculatedDiscount = 0;
        if (discountType === 'percentage') {
            if (rawDiscountInput > 100) {
                rawDiscountInput = 100;
                $('#discount_amount').val(100);
            }
            calculatedDiscount = (subtotal * rawDiscountInput) / 100;
        } else {
            calculatedDiscount = rawDiscountInput;
        }

        // Financial Integrity: discount never exceeds subtotal and never negative
        calculatedDiscount = Math.min(calculatedDiscount, subtotal);
        calculatedDiscount = Math.max(0, calculatedDiscount);

        let grandTotal = Math.max(0, subtotal - calculatedDiscount);

        // Update displays
        $('#selected-count-badge').text(selectedTests.length);
        $('#subtotal_val').text('₹' + subtotal.toFixed(2));
        $('#discount_val').text('- ₹' + calculatedDiscount.toFixed(2));
        $('#grand_total_val').text('₹' + grandTotal.toFixed(2));

        // Sync hidden test IDs inputs inside #hidden-test-ids-container
        let hiddenContainer = $('#hidden-test-ids-container');
        hiddenContainer.empty();
        selectedTests.forEach(test => {
            hiddenContainer.append('<input type="hidden" name="test_ids[]" value="' + test.id + '">');
        });

        // Set disabled state of the Complete button
        if (selectedTests.length > 0) {
            $('#btn-complete').removeAttr('disabled');
        } else {
            $('#btn-complete').attr('disabled', 'disabled');
        }

        // Auto pay full amount when a test is selected/removed if amount paid was previously equal to full grand total
        let oldGrandTotal = parseFloat($('#grand_total_val').data('prev-total')) || 0;
        let prevAmtPaid = parseFloat($('#amount_paid').val()) || 0;
        
        if (prevAmtPaid === oldGrandTotal || (prevAmtPaid === 0 && selectedTests.length > 0 && prevAmtPaid !== grandTotal)) {
            $('#amount_paid').val(grandTotal.toFixed(2));
        }

        // Cache current grand total for next run comparison
        $('#grand_total_val').data('prev-total', grandTotal);

        let amountPaid = parseFloat($('#amount_paid').val()) || 0;
        if (amountPaid > grandTotal) {
            amountPaid = grandTotal;
            $('#amount_paid').val(grandTotal.toFixed(2));
        }

        let balance = Math.max(0, grandTotal - amountPaid);
        $('#balance_due_val').text('₹' + balance.toFixed(2));

        // Auto compute payment status
        let status = 'pending';
        let badgeClass = 'badge-secondary';
        if (amountPaid >= grandTotal && grandTotal > 0) {
            status = 'paid';
            badgeClass = 'badge-success';
        } else if (amountPaid > 0) {
            status = 'partial';
            badgeClass = 'badge-warning';
        }

        $('#payment_status').val(status);
        $('#payment_status_badge')
            .removeClass('badge-secondary badge-success badge-warning')
            .addClass(badgeClass)
            .text(status);

        updatePaymentMethodUI();
    }

    function updatePaymentMethodUI() {
        let amt = parseFloat($('#amount_paid').val()) || 0;
        if (amt > 0) {
            $('#payment_method_wrapper').slideDown(200);
            let selectedMethod = $('input[name="payment_method"]:checked').val();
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

    $('#amount_paid').on('input keyup change', function() {
        let amt = parseFloat($(this).val()) || 0;
        let total = parseFloat($('#grand_total_val').text().replace('₹', '')) || 0;
        if (amt > total) {
            $(this).val(total.toFixed(2));
            amt = total;
        }
        let balance = Math.max(0, total - amt);
        $('#balance_due_val').text('₹' + balance.toFixed(2));

        // Auto compute payment status
        let status = 'pending';
        let badgeClass = 'badge-secondary';
        if (amt >= total && total > 0) {
            status = 'paid';
            badgeClass = 'badge-success';
        } else if (amt > 0) {
            status = 'partial';
            badgeClass = 'badge-warning';
        }

        $('#payment_status').val(status);
        $('#payment_status_badge')
            .removeClass('badge-secondary badge-success badge-warning')
            .addClass(badgeClass)
            .text(status);

        updatePaymentMethodUI();
    });

    $(document).on('change', 'input[name="payment_method"]', function() {
        updatePaymentMethodUI();
    });

    $('#discount_amount, #discount_type').on('input keyup change', function() {
        recalculateInvoice();
    });

    // Initialize catalog list
    renderTestCatalog();
    recalculateInvoice();

    // Form Submission check
    $('#registration-form').submit(function(e) {
        if (selectedTests.length === 0) {
            e.preventDefault();
            Swal.fire('No Tests Selected', 'Please add at least one test from the catalog.', 'warning');
            return false;
        }
        return true;
    });
});
</script>
@endpush
