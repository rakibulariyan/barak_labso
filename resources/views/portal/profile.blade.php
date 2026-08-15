@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My Profile & Account Settings')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('portal.dashboard') }}">My Portal</a></li>
    <li class="breadcrumb-item active">My Profile</li>
@endsection

@section('content')
<div class="row">
    <!-- Left Column: Edit Details -->
    <div class="col-md-7">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-user-edit mr-2 text-primary"></i>Update Profile Details</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('portal.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row align-items-center mb-4">
                        <div class="col-auto">
                            <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="img-circle elevation-1" style="width: 80px; height: 80px; object-fit: cover;">
                        </div>
                        <div class="col">
                            <div class="form-group mb-0">
                                <label for="photo">Update Profile Photo</label>
                                <input type="file" name="photo" id="photo" class="form-control-file">
                                <small class="text-muted d-block mt-1">Supported: JPG, PNG (Max: 2MB)</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email">Email Address <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $employee->user->email) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mobile">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" id="mobile" class="form-control" value="{{ old('mobile', $employee->mobile) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Address <span class="text-danger">*</span></label>
                        <textarea name="address" id="address" rows="2" class="form-control" required>{{ old('address', $employee->address) }}</textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="city">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" id="city" class="form-control" value="{{ old('city', $employee->city) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="state">State <span class="text-danger">*</span></label>
                                <input type="text" name="state" id="state" class="form-control" value="{{ old('state', $employee->state) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="pincode">Pincode <span class="text-danger">*</span></label>
                                <input type="text" name="pincode" id="pincode" class="form-control" value="{{ old('pincode', $employee->pincode) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="emergency_contact_name">Emergency Contact Name <span class="text-danger">*</span></label>
                                <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="emergency_contact_mobile">Emergency Contact Mobile <span class="text-danger">*</span></label>
                                <input type="text" name="emergency_contact_mobile" id="emergency_contact_mobile" class="form-control" value="{{ old('emergency_contact_mobile', $employee->emergency_contact_mobile) }}" required>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save mr-1"></i> Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Change Password -->
    <div class="col-md-5">
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-key mr-2"></i>Change Account Password</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('portal.password.change') }}" method="POST">
                    @csrf
                    
                    <div class="form-group">
                        <label for="current_password">Current Password <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-warning btn-block font-weight-bold"><i class="fas fa-shield-alt mr-1"></i> Update Password</button>
                </form>
            </div>
        </div>

        <!-- Readonly HR Info Card -->
        <div class="card card-secondary card-outline">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold text-secondary"><i class="fas fa-lock mr-2"></i>Locked HR Attributes</h6>
            </div>
            <div class="card-body text-sm">
                <p class="text-muted mb-3">These fields require Admin approval to modify.</p>
                <div class="mb-2"><strong>Employee ID:</strong> <span class="float-right font-weight-bold text-info">{{ $employee->user->employee_id }}</span></div>
                <div class="mb-2"><strong>Role:</strong> <span class="float-right text-muted">{{ $employee->user->roles->first() ? $employee->user->roles->first()->name : 'N/A' }}</span></div>
                <div class="mb-2"><strong>Department:</strong> <span class="float-right text-muted">{{ $employee->department->name ?? 'N/A' }}</span></div>
                <div class="mb-2"><strong>Designation:</strong> <span class="float-right text-muted">{{ $employee->designation->name ?? 'N/A' }}</span></div>
                <div class="mb-2"><strong>Joining Date:</strong> <span class="float-right text-muted">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
