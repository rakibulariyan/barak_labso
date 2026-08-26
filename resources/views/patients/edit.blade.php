@extends('layouts.app')

@section('title', 'Edit Patient - ' . $patient->name)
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
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-user-edit mr-2 text-primary"></i>Patient Demographic Details
                </h5>
                <span class="badge badge-light border text-muted px-3 py-2 font-weight-bold">
                    PID: {{ $patient->patient_id }}
                </span>
            </div>
            
            <form action="{{ route('patients.update', $patient->id) }}" method="POST" id="editPatientForm">
                @csrf
                @method('PUT')
                
                <div class="card-body p-4">
                    <!-- Row 1: Full Name (Full Width) -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="name" class="font-weight-bold small text-uppercase text-muted">
                                    Full Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $patient->name) }}" placeholder="Patient Full Name" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Demographic Details (Gender, DOB, Age) -->
                    <div class="row">
                        <div class="col-lg-3 col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="gender" class="font-weight-bold small text-uppercase text-muted">
                                    Gender <span class="text-danger">*</span>
                                </label>
                                <select name="gender" id="gender" class="form-control @error('gender') is-invalid @enderror" required>
                                    <option value="male" {{ old('gender', $patient->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender', $patient->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender', $patient->gender) === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-4 col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="dob" class="font-weight-bold small text-uppercase text-muted">
                                    Date of Birth
                                </label>
                                <input type="date" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob', $patient->dob ? $patient->dob->format('Y-m-d') : '') }}" max="{{ date('Y-m-d') }}">
                                @error('dob')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-5 col-md-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="age" class="font-weight-bold small text-uppercase text-muted d-flex justify-content-between">
                                    <span>Age</span>
                                    <span id="age-badge" class="badge badge-light border font-weight-normal text-muted">
                                        {{ $patient->dob ? 'Calculated from DOB' : 'Manual Entry' }}
                                    </span>
                                </label>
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
                                <div class="row no-gutters">
                                    <div class="col-4 pr-1">
                                        <div class="input-group">
                                            <input type="number" name="age_years" id="age_years" class="form-control @error('age_years') is-invalid @enderror" placeholder="Years" min="0" max="120" value="{{ $ageYears }}">
                                            <div class="input-group-append">
                                                <span class="input-group-text px-1 text-xs">Y</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4 px-1">
                                        <div class="input-group">
                                            <input type="number" name="age_months" id="age_months" class="form-control @error('age_months') is-invalid @enderror" placeholder="Months" min="0" max="11" value="{{ $ageMonths }}">
                                            <div class="input-group-append">
                                                <span class="input-group-text px-1 text-xs">M</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-4 pl-1">
                                        <div class="input-group">
                                            <input type="number" name="age_days" id="age_days" class="form-control @error('age_days') is-invalid @enderror" placeholder="Days" min="0" max="30" value="{{ $ageDays }}">
                                            <div class="input-group-append">
                                                <span class="input-group-text px-1 text-xs">D</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="age" id="age" value="{{ old('age', $patient->age) }}">
                                @error('age')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Blood Group & Emergency Contact -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="blood_group" class="font-weight-bold small text-uppercase text-muted">Blood Group</label>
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
                                @error('blood_group')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="emergency_contact" class="font-weight-bold small text-uppercase text-muted">
                                    Emergency Contact No.
                                </label>
                                <input type="text" name="emergency_contact" id="emergency_contact" class="form-control @error('emergency_contact') is-invalid @enderror" value="{{ old('emergency_contact', $patient->emergency_contact) }}" placeholder="Emergency Contact Number">
                                @error('emergency_contact')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Mobile & Email -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="mobile" class="font-weight-bold small text-uppercase text-muted">
                                    Mobile Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="mobile" id="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile', $patient->mobile) }}" placeholder="e.g. 9876543210" required>
                                @error('mobile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="email" class="font-weight-bold small text-uppercase text-muted">
                                    Email Address
                                </label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $patient->email) }}" placeholder="email@example.com">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 5: Address (Full Width) -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="address" class="font-weight-bold small text-uppercase text-muted">Address</label>
                                <textarea name="address" id="address" rows="2" class="form-control @error('address') is-invalid @enderror" placeholder="Enter house/street/village address...">{{ old('address', $patient->address) }}</textarea>
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 6: City, State, Pincode -->
                    <div class="row">
                        <div class="col-lg-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="city" class="font-weight-bold small text-uppercase text-muted">City</label>
                                <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $patient->city) }}" placeholder="City / District">
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="state" class="font-weight-bold small text-uppercase text-muted">State</label>
                                <input type="text" name="state" id="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $patient->state) }}" placeholder="State / Province">
                                @error('state')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="form-group mb-0">
                                <label for="pincode" class="font-weight-bold small text-uppercase text-muted">Pincode</label>
                                <input type="text" name="pincode" id="pincode" class="form-control @error('pincode') is-invalid @enderror" value="{{ old('pincode', $patient->pincode) }}" placeholder="Postal PIN Code">
                                @error('pincode')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <a href="{{ route('patients.show', $patient->id) }}" class="btn btn-light border px-4 font-weight-bold">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-2"></i> Save Updates
                    </button>
                </div>
            </form>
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

    function updateAgeState() {
        let dobVal = $('#dob').val();
        if (!dobVal) {
            $('#age_years, #age_months, #age_days').prop('readonly', false).removeClass('bg-light');
            $('#age-badge').text('Manual Entry').removeClass('badge-info').addClass('badge-light text-muted');
            return;
        }

        let dob = new Date(dobVal);
        let today = new Date();
        if (dob > today) {
            alert('Date of Birth cannot be in the future.');
            $('#dob').val('');
            $('#age_years, #age_months, #age_days').prop('readonly', false).removeClass('bg-light');
            $('#age-badge').text('Manual Entry').removeClass('badge-info').addClass('badge-light text-muted');
            return;
        }

        let ageObj = calculateExactAge(dob);
        $('#age_years').val(ageObj.years).prop('readonly', true).addClass('bg-light');
        $('#age_months').val(ageObj.months).prop('readonly', true).addClass('bg-light');
        $('#age_days').val(ageObj.days).prop('readonly', true).addClass('bg-light');
        $('#age').val(ageObj.years);
        $('#age-badge').text('Calculated from DOB').removeClass('badge-light text-muted').addClass('badge-info text-white');
    }

    $('#dob').on('change input', updateAgeState);

    // Initial state setup on page load
    updateAgeState();
});
</script>
@endpush
