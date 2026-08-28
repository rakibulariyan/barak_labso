@extends('layouts.app')

@section('title', 'Register Employee')
@section('page-title', 'Register New Employee')

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data" id="employeeCreateForm">
    @csrf

    <div class="row">
        <!-- Personal Information Card -->
        <div class="col-md-6">
            <div class="card card-outline card-primary shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="m-0 font-weight-bold text-primary"><i class="fas fa-user mr-2"></i>Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" id="full_name" class="form-control @error('full_name') is-invalid @enderror" value="{{ old('full_name') }}" placeholder="e.g. John Doe" required>
                        @error('full_name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gender">Gender <span class="text-danger">*</span></label>
                                <select name="gender" id="gender" class="form-control @error('gender') is-invalid @enderror" required>
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dob">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" value="{{ old('dob') }}" required>
                                @error('dob')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mobile">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="mobile" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile') }}" placeholder="e.g. 9876543210" required>
                                @error('mobile')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Official Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="e.g. staff@baraklab.com" required>
                                @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Residential Address <span class="text-danger">*</span></label>
                        <textarea name="address" id="address" rows="2" class="form-control @error('address') is-invalid @enderror" placeholder="Full residential street/area address" required>{{ old('address') }}</textarea>
                        @error('address')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="city">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" id="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city') }}" required>
                                @error('city')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="state">State <span class="text-danger">*</span></label>
                                <input type="text" name="state" id="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', 'Assam') }}" required>
                                @error('state')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="pincode">Pincode <span class="text-danger">*</span></label>
                                <input type="text" name="pincode" id="pincode" class="form-control @error('pincode') is-invalid @enderror" value="{{ old('pincode') }}" required>
                                @error('pincode')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="photo">Profile Photo</label>
                        <input type="file" name="photo" id="photo" class="form-control-file @error('photo') is-invalid @enderror">
                        <small class="text-muted d-block mt-1">Supported: JPG, PNG (Max: 2MB)</small>
                        @error('photo')<span class="text-danger text-sm">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Employment & Salary Information Card -->
        <div class="col-md-6">
            <!-- Employment Section -->
            <div class="card card-outline card-success shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-briefcase mr-2"></i>Employment Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="department_id">Department <span class="text-danger">*</span></label>
                                <select name="department_id" id="department_id" class="form-control @error('department_id') is-invalid @enderror" required>
                                    <option value="">Select Department</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="designation_id">Designation <span class="text-danger">*</span></label>
                                <select name="designation_id" id="designation_id" class="form-control @error('designation_id') is-invalid @enderror" required>
                                    <option value="">Select Designation</option>
                                    @foreach($designations as $desg)
                                        <option value="{{ $desg->id }}" {{ old('designation_id') == $desg->id ? 'selected' : '' }}>{{ $desg->name }}</option>
                                    @endforeach
                                </select>
                                @error('designation_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="role_id">System RBAC Role <span class="text-danger">*</span></label>
                                <select name="role_id" id="role_id" class="form-control @error('role_id') is-invalid @enderror" required>
                                    <option value="">Select System Role</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @error('role_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="employment_type">Employment Type <span class="text-danger">*</span></label>
                                <select name="employment_type" id="employment_type" class="form-control @error('employment_type') is-invalid @enderror" required>
                                    <option value="full_time" {{ old('employment_type', 'full_time') === 'full_time' ? 'selected' : '' }}>Full Time</option>
                                    <option value="part_time" {{ old('employment_type') === 'part_time' ? 'selected' : '' }}>Part Time</option>
                                    <option value="contract" {{ old('employment_type') === 'contract' ? 'selected' : '' }}>Contract</option>
                                    <option value="intern" {{ old('employment_type') === 'intern' ? 'selected' : '' }}>Intern</option>
                                </select>
                                @error('employment_type')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="joining_date">Joining Date <span class="text-danger">*</span></label>
                                <input type="date" name="joining_date" id="joining_date" class="form-control @error('joining_date') is-invalid @enderror" value="{{ old('joining_date', date('Y-m-d')) }}" required>
                                @error('joining_date')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="reporting_manager_id">Reporting Manager</label>
                                <select name="reporting_manager_id" id="reporting_manager_id" class="form-control @error('reporting_manager_id') is-invalid @enderror">
                                    <option value="">Select Manager (Optional)</option>
                                    @foreach($managers as $manager)
                                        <option value="{{ $manager->id }}" {{ old('reporting_manager_id') == $manager->id ? 'selected' : '' }}>{{ $manager->full_name }}</option>
                                    @endforeach
                                </select>
                                @error('reporting_manager_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="leave_policy_id">Assigned Leave Policy</label>
                        <select name="leave_policy_id" id="leave_policy_id" class="form-control @error('leave_policy_id') is-invalid @enderror">
                            <option value="">No Policy Assigned (Leave Balances Unassigned)</option>
                            @foreach($leavePolicies as $policy)
                                <option value="{{ $policy->id }}" {{ old('leave_policy_id') == $policy->id ? 'selected' : '' }}>
                                    {{ $policy->name }} (Year {{ $policy->leave_year }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">Leave balances will be calculated according to the assigned policy.</small>
                        @error('leave_policy_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <!-- Salary Details Section -->
            <div class="card card-outline card-danger shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-coins mr-2"></i>Initial Salary Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="basic_salary">Basic Salary <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control @error('basic_salary') is-invalid @enderror" value="{{ old('basic_salary', 0) }}" required>
                                @error('basic_salary')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="hra">HRA Allowance <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="hra" id="hra" class="form-control @error('hra') is-invalid @enderror" value="{{ old('hra', 0) }}" required>
                                @error('hra')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="transport_allowance">Transport <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="transport_allowance" id="transport_allowance" class="form-control @error('transport_allowance') is-invalid @enderror" value="{{ old('transport_allowance', 0) }}" required>
                                @error('transport_allowance')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="other_allowances">Other Allowances <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="other_allowances" id="other_allowances" class="form-control @error('other_allowances') is-invalid @enderror" value="{{ old('other_allowances', 0) }}" required>
                                @error('other_allowances')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="deductions">Deductions <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="deductions" id="deductions" class="form-control @error('deductions') is-invalid @enderror" value="{{ old('deductions', 0) }}" required>
                                @error('deductions')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Login Account & Credentials Card -->
        <div class="col-md-12 mb-4">
            <div class="card card-outline card-info shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-key mr-2 text-info"></i>Login Account & Credentials</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Employee ID Info Box -->
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold text-sm">Employee ID (System Username)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light"><i class="fas fa-id-badge text-primary"></i></span>
                                </div>
                                <input type="text" class="form-control bg-light font-weight-bold text-muted" value="Auto-generated after registration (e.g. E0001)" readonly style="cursor: not-allowed;">
                            </div>
                            <small class="text-muted d-block mt-1">
                                <i class="fas fa-shield-alt text-success mr-1"></i> Unique server-side sequential ID generated automatically upon registration.
                            </small>
                        </div>

                        <!-- Password Configuration -->
                        <div class="col-md-8">
                            <label class="font-weight-bold text-sm d-block">Password Setup Option <span class="text-danger">*</span></label>
                            <div class="d-flex align-items-center mb-3">
                                <div class="custom-control custom-radio mr-4">
                                    <input type="radio" id="mode_manual" name="password_mode" value="manual" class="custom-control-input" {{ old('password_mode', 'manual') === 'manual' ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="mode_manual">
                                        <i class="fas fa-keyboard mr-1 text-primary"></i> Set Password Manually
                                    </label>
                                </div>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="mode_random" name="password_mode" value="random" class="custom-control-input" {{ old('password_mode') === 'random' ? 'checked' : '' }}>
                                    <label class="custom-control-label font-weight-bold" for="mode_random">
                                        <i class="fas fa-dice mr-1 text-success"></i> Generate Random Password
                                    </label>
                                </div>
                            </div>

                            <!-- Manual Password Fields -->
                            <div id="manual_password_section" style="{{ old('password_mode', 'manual') === 'manual' ? 'display: block;' : 'display: none;' }}">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="text-sm font-weight-bold">Account Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="Enter password (min 6 chars)">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#password">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                            @error('password')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="password_confirmation" class="text-sm font-weight-bold">Confirm Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" placeholder="Confirm matching password">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#password_confirmation">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Random Password Fields -->
                            <div id="random_password_section" style="{{ old('password_mode') === 'random' ? 'display: block;' : 'display: none;' }}">
                                <div class="row align-items-center">
                                    <div class="col-md-8 mb-2">
                                        <label for="generated_password" class="text-sm font-weight-bold">Generated Temporary Password</label>
                                        <div class="input-group">
                                            <input type="text" name="generated_password" id="generated_password" class="form-control font-weight-bold bg-light" value="{{ old('generated_password') }}" readonly style="letter-spacing: 1px;">
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#generated_password" title="Show/Hide">
                                                    <i class="fas fa-eye-slash"></i>
                                                </button>
                                                <button class="btn btn-primary" type="button" id="regenerate_password_btn" title="Generate New Secure Password">
                                                    <i class="fas fa-sync-alt mr-1"></i> Regenerate
                                                </button>
                                            </div>
                                        </div>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-info-circle text-info mr-1"></i> A one-time credentials confirmation card will be shown upon registration to copy/print.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Submit -->
    <div class="row mb-5">
        <div class="col-12 text-right">
            <a href="{{ route('employees.index') }}" class="btn btn-secondary mr-2 px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm">
                <i class="fas fa-user-plus mr-1"></i> Register Employee & Create Login
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Generate secure random password
    function generateSecurePassword(length = 12) {
        const charset = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%&*';
        let password = '';
        const values = new Uint32Array(length);
        window.crypto.getRandomValues(values);
        for (let i = 0; i < length; i++) {
            password += charset[values[i] % charset.length];
        }
        return password;
    }

    // Toggle manual vs random
    $('input[name="password_mode"]').change(function() {
        if ($(this).val() === 'random') {
            $('#manual_password_section').hide();
            $('#random_password_section').show();
            if (!$('#generated_password').val()) {
                $('#generated_password').val(generateSecurePassword(12));
            }
        } else {
            $('#random_password_section').hide();
            $('#manual_password_section').show();
        }
    });

    // Auto-generate if random selected initially
    if ($('#mode_random').is(':checked') && !$('#generated_password').val()) {
        $('#generated_password').val(generateSecurePassword(12));
    }

    // Regenerate button
    $('#regenerate_password_btn').click(function() {
        $('#generated_password').val(generateSecurePassword(12));
    });

    // Toggle Show/Hide password
    $('.toggle-password-btn').click(function() {
        const targetInput = $($(this).data('target'));
        const icon = $(this).find('i');
        if (targetInput.attr('type') === 'password') {
            targetInput.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            targetInput.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });
});
</script>
@endpush
