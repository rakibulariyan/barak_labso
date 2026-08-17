@extends('layouts.app')

@section('title', 'Edit Patient')
@section('page-title')
    Edit Patient: {{ $patient->name }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.show', $patient->id) }}">{{ $patient->name }}</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-user-edit mr-2 text-primary"></i>Patient Demographic Details</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('patients.update', $patient->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    
                    <div class="form-group">
                        <label for="name">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $patient->name) }}" required>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="gender">Gender <span class="text-danger">*</span></label>
                                <select name="gender" id="gender" class="form-control @error('gender') is-invalid @enderror" required>
                                    <option value="male" {{ old('gender', $patient->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender', $patient->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender', $patient->gender) === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dob">Date of Birth</label>
                                <input type="date" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob', $patient->dob ? $patient->dob->format('Y-m-d') : '') }}">
                                @error('dob')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="age">Age</label>
                                @php
                                    $ageYears = old('age_years', $patient->age_years);
                                    $ageMonths = old('age_months', $patient->age_months);
                                    $ageDays = old('age_days', $patient->age_days);
                                    if ($patient->dob) {
                                        $diff = $patient->dob->diff(\Carbon\Carbon::today());
                                        $ageYears = old('age_years', $diff->y);
                                        $ageMonths = old('age_months', $diff->m);
                                        $ageDays = old('age_days', $diff->d);
                                    }
                                @endphp
                                <div class="row">
                                    <div class="col-4">
                                        <input type="number" name="age_years" id="age_years" class="form-control @error('age') is-invalid @enderror" placeholder="Years" min="0" max="120" value="{{ $ageYears }}">
                                        <small class="text-muted d-block text-center mt-1">Years</small>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" name="age_months" id="age_months" class="form-control" placeholder="Months" min="0" max="11" value="{{ $ageMonths }}">
                                        <small class="text-muted d-block text-center mt-1">Months</small>
                                    </div>
                                    <div class="col-4">
                                        <input type="number" name="age_days" id="age_days" class="form-control" placeholder="Days" min="0" max="30" value="{{ $ageDays }}">
                                        <small class="text-muted d-block text-center mt-1">Days</small>
                                    </div>
                                </div>
                                <input type="hidden" name="age" id="age" value="{{ old('age', $patient->age) }}">
                                @error('age')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="blood_group">Blood Group</label>
                                <select name="blood_group" id="blood_group" class="form-control @error('blood_group') is-invalid @enderror">
                                    <option value="">Select Blood Group</option>
                                    <option value="A+" {{ old('blood_group', $patient->blood_group) === 'A+' ? 'selected' : '' }}>A+</option>
                                    <option value="A-" {{ old('blood_group', $patient->blood_group) === 'A-' ? 'selected' : '' }}>A-</option>
                                    <option value="B+" {{ old('blood_group', $patient->blood_group) === 'B+' ? 'selected' : '' }}>B+</option>
                                    <option value="B-" {{ old('blood_group', $patient->blood_group) === 'B-' ? 'selected' : '' }}>B-</option>
                                    <option value="AB+" {{ old('blood_group', $patient->blood_group) === 'AB+' ? 'selected' : '' }}>AB+</option>
                                    <option value="AB-" {{ old('blood_group', $patient->blood_group) === 'AB-' ? 'selected' : '' }}>AB-</option>
                                    <option value="O+" {{ old('blood_group', $patient->blood_group) === 'O+' ? 'selected' : '' }}>O+</option>
                                    <option value="O-" {{ old('blood_group', $patient->blood_group) === 'O-' ? 'selected' : '' }}>O-</option>
                                </select>
                                @error('blood_group')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="emergency_contact">Emergency Contact No</label>
                                <input type="text" name="emergency_contact" id="emergency_contact" class="form-control @error('emergency_contact') is-invalid @enderror" value="{{ old('emergency_contact', $patient->emergency_contact) }}" placeholder="Emergency Contact Number">
                                @error('emergency_contact')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mobile">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $patient->mobile) }}" required>
                                @error('mobile')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $patient->email) }}">
                                @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea name="address" id="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $patient->address) }}</textarea>
                        @error('address')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="city">City</label>
                                <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $patient->city) }}">
                                @error('city')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="state">State</label>
                                <input type="text" name="state" id="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $patient->state) }}">
                                @error('state')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="pincode">Pincode</label>
                                <input type="text" name="pincode" id="pincode" class="form-control @error('pincode') is-invalid @enderror" value="{{ old('pincode', $patient->pincode) }}">
                                @error('pincode')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="text-right">
                        <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-secondary mr-2">Cancel</a>
                        <button type="submit" class="btn btn-primary px-5">Save Updates</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function calculateExactAge(dob) {
        let today = new Date();
        let years = today.getFullYear() - dob.getFullYear();
        let months = today.getMonth() - dob.getMonth();
        let days = today.getDate() - dob.getDate();
        if (days < 0) {
            months--;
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
            alert('Date of Birth cannot be in the future.');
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

    // If DOB is already loaded, trigger calculations
    if ($('#dob').val()) {
        $('#dob').trigger('change');
    }
});
</script>
@endpush
