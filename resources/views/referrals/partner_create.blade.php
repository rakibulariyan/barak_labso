@extends('layouts.app')

@section('title', 'Register Partner')
@section('page-title', 'Register Referral Partner')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Partners</a></li>
    <li class="breadcrumb-item active">Register</li>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xl-10 mx-auto">
            <div class="card card-primary card-outline shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-white py-3">
                    <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-handshake mr-2 text-primary"></i>Referral Partner Details</h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('partners.store') }}" method="POST">
                        @csrf
                        
                        <!-- Row 1: Partner Name & Partner Type -->
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="name">Partner/Clinic Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control input-custom" placeholder="Dr. Sameer Sharma / City Clinic" required>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="partner_type_id">Referral Partner Type <span class="text-danger">*</span></label>
                                    <select name="partner_type_id" id="partner_type_id" class="form-control select-custom" required>
                                        <option value="">Select Partner Type</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Row 2: Contact Person, Mobile, Email -->
                        <div class="row mt-2">
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="contact_person">Contact Representative Person</label>
                                    <input type="text" name="contact_person" id="contact_person" class="form-control input-custom" placeholder="Accountant Name, Reception Manager">
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="mobile">Mobile Number <span class="text-danger">*</span></label>
                                    <input type="text" name="mobile" id="mobile" class="form-control input-custom" placeholder="Mobile Number" required>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="email">Email Address</label>
                                    <input type="email" name="email" id="email" class="form-control input-custom" placeholder="partner@example.com">
                                </div>
                            </div>
                        </div>

                        <!-- Row 3: Full-width Address -->
                        <div class="row mt-2">
                            <div class="col-12 mb-4">
                                <div class="form-group mb-0">
                                    <label class="font-weight-bold text-muted small text-uppercase" for="address">Clinic/Partner Address</label>
                                    <textarea name="address" id="address" rows="3" class="form-control" placeholder="Location details..." style="border-radius: 8px; border: 1px solid #ced4da; font-weight: 500; color: #495057;"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="row border-top pt-3">
                            <div class="col-12 text-right">
                                <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary font-weight-bold px-4 btn-custom-action mr-2">Cancel</a>
                                <button type="submit" class="btn btn-primary font-weight-bold px-5 btn-custom-action shadow-sm" style="color: #ffffff !important;">
                                    <span style="color: #ffffff !important;">Register Partner</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Styling elements consistent with layout */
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

