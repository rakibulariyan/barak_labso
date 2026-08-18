@extends('layouts.app')

@section('title', 'Edit Partner & Commission - ' . $partner->name)
@section('page-title', 'Edit Referral Partner Configuration')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Partners</a></li>
    <li class="breadcrumb-item active">Edit {{ $partner->partner_id }}</li>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-10 mx-auto">
            <form action="{{ route('partners.update', $partner->id) }}" method="POST" id="edit-partner-form">
                @csrf
                @method('PUT')

                <!-- Card 1: Partner Demographics & Details -->
                <div class="card card-primary card-outline shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-id-card mr-2 text-primary"></i>Referral Partner Details</h5>
                        <span class="badge badge-primary px-3 py-1 font-weight-bold">{{ $partner->partner_id }}</span>
                    </div>
                    <div class="card-body p-4">
                        <!-- Row 1: Partner Name, Type, Status -->
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="name">Partner / Clinic Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" value="{{ old('name', $partner->name) }}" class="form-control input-custom @error('name') is-invalid @enderror" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="partner_type_id">Referral Partner Type <span class="text-danger">*</span></label>
                                    <select name="partner_type_id" id="partner_type_id" class="form-control select-custom @error('partner_type_id') is-invalid @enderror" required>
                                        @foreach($types as $type)
                                            <option value="{{ $type->id }}" {{ old('partner_type_id', $partner->partner_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('partner_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="is_active">Partner Status <span class="text-danger">*</span></label>
                                    <select name="is_active" id="is_active" class="form-control select-custom" required>
                                        <option value="1" {{ old('is_active', $partner->is_active) ? 'selected' : '' }}>Active</option>
                                        <option value="0" {{ !old('is_active', $partner->is_active) ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Contact Person, Mobile, Email -->
                        <div class="row mt-2">
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="contact_person">Contact Representative Person</label>
                                    <input type="text" name="contact_person" id="contact_person" value="{{ old('contact_person', $partner->contact_person) }}" class="form-control input-custom">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="mobile">Mobile Number <span class="text-danger">*</span></label>
                                    <input type="text" name="mobile" id="mobile" value="{{ old('mobile', $partner->mobile) }}" class="form-control input-custom @error('mobile') is-invalid @enderror" required>
                                    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="email">Email Address</label>
                                    <input type="email" name="email" id="email" value="{{ old('email', $partner->email) }}" class="form-control input-custom">
                                </div>
                            </div>
                        </div>

                        <!-- Row 3: Address -->
                        <div class="row mt-2">
                            <div class="col-12">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="address">Clinic / Office Address</label>
                                    <textarea name="address" id="address" rows="2" class="form-control" style="border-radius: 8px; border: 1px solid #ced4da; font-weight: 500; color: #495057;">{{ old('address', $partner->address) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Commission / Incentive Configuration -->
                @php
                    $activeRule = $partner->activeIncentiveRule;
                    $isCommissionEnabled = old('commission_enabled', $activeRule ? '1' : '0') == '1';
                @endphp
                <div class="card card-info card-outline shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-header bg-white py-3">
                        <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-percentage mr-2 text-info"></i>Commission & Incentive Configuration</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="alert alert-light border mb-4 text-sm" style="border-radius: 8px;">
                            <i class="fas fa-info-circle text-info mr-1"></i>
                            <strong>Financial Integrity Guarantee:</strong> Commission configuration is optional. Updating commission rates applies only to future orders created on or after the <em>Effective From</em> date. Historical calculations and past settled orders are permanently preserved.
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="commission_enabled">Commission Tracking</label>
                                    <select name="commission_enabled" id="commission_enabled" class="form-control select-custom" onchange="toggleCommissionFields()">
                                        <option value="0" {{ !$isCommissionEnabled ? 'selected' : '' }}>Disabled / No Commission</option>
                                        <option value="1" {{ $isCommissionEnabled ? 'selected' : '' }}>Enabled</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 commission-field" style="{{ !$isCommissionEnabled ? 'display: none;' : '' }}">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="incentive_type">Commission Type <span class="text-danger">*</span></label>
                                    <select name="incentive_type" id="incentive_type" class="form-control select-custom">
                                        <option value="percentage" {{ old('incentive_type', $activeRule->incentive_type ?? 'percentage') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                                        <option value="flat" {{ old('incentive_type', $activeRule->incentive_type ?? '') === 'flat' ? 'selected' : '' }}>Flat Amount (₹)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2 mb-3 commission-field" style="{{ !$isCommissionEnabled ? 'display: none;' : '' }}">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="incentive_value">Rate / Value <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="incentive_value" id="incentive_value" value="{{ old('incentive_value', $activeRule ? (float)$activeRule->incentive_value : '10.00') }}" class="form-control input-custom font-weight-bold text-info" placeholder="e.g. 10.00">
                                </div>
                            </div>
                            <div class="col-md-3 mb-3 commission-field" style="{{ !$isCommissionEnabled ? 'display: none;' : '' }}">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="valid_from">Effective From <span class="text-danger">*</span></label>
                                    <input type="date" name="valid_from" id="valid_from" value="{{ old('valid_from', date('Y-m-d')) }}" class="form-control input-custom font-weight-bold">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Action Buttons -->
                <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
                    <div class="card-body py-3 d-flex justify-content-between align-items-center">
                        <a href="{{ route('partners.history', $partner->id) }}" class="btn btn-outline-info font-weight-bold px-4 btn-custom-action">
                            <i class="fas fa-history mr-1"></i> View Activity History
                        </a>
                        <div>
                            <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary font-weight-bold px-4 btn-custom-action mr-2">Cancel</a>
                            <button type="submit" class="btn btn-primary font-weight-bold px-5 btn-custom-action shadow-sm">Save Configuration</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .select-custom, .input-custom {
        border-radius: 8px;
        height: 38px;
        border: 1px solid #ced4da;
        box-shadow: none !important;
        font-weight: 500;
        color: #495057;
    }
    .select-custom:focus, .input-custom:focus {
        border-color: var(--admin-primary);
    }
    .btn-custom-action {
        border-radius: 8px;
        font-weight: bold;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush

@push('scripts')
<script>
    function toggleCommissionFields() {
        var isEnabled = document.getElementById('commission_enabled').value === '1';
        var fields = document.querySelectorAll('.commission-field');
        fields.forEach(function(el) {
            el.style.display = isEnabled ? 'block' : 'none';
        });
    }
</script>
@endpush
