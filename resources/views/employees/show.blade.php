@extends('layouts.app')

@section('title', 'Employee Profile - ' . $employee->full_name)
@section('page-title')
    Employee Profile
@endsection

{{-- Breadcrumb skipped as per requirements --}}

@section('content')
<!-- Top Full-Width Compact Profile Header -->
<div class="card card-outline card-primary shadow-sm mb-3">
    <div class="card-body p-3 p-md-4">
        <div class="row align-items-center">
            <!-- Avatar -->
            <div class="col-12 col-md-auto text-center text-md-left mb-3 mb-md-0 d-flex justify-content-center justify-content-md-start">
                <div class="position-relative">
                    <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" 
                         class="img-circle elevation-2" 
                         alt="{{ $employee->full_name }}" 
                         style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #fff; box-shadow: 0 3px 8px rgba(0,0,0,0.12);">
                </div>
            </div>

            <!-- Identity & Key Attributes -->
            <div class="col-12 col-md text-center text-md-left mb-3 mb-md-0">
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start gap-2 mb-1">
                    <h3 class="font-weight-bold text-dark mb-0 mr-2" style="font-size: 1.35rem; letter-spacing: -0.2px;">
                        {{ $employee->full_name }}
                    </h3>
                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1 mr-2" style="font-size: 0.78rem;">
                        <i class="fas fa-id-badge text-primary mr-1"></i> {{ $employee->user->employee_id }}
                    </span>
                    @php
                        $status = $employee->user->status;
                        $badgeClass = 'badge-success';
                        if ($status === 'inactive') $badgeClass = 'badge-secondary';
                        if ($status === 'suspended') $badgeClass = 'badge-warning text-dark';
                        if ($status === 'terminated') $badgeClass = 'badge-danger';
                    @endphp
                    <span class="badge {{ $badgeClass }} px-2 py-1 font-weight-bold" style="font-size: 0.78rem;">
                        <i class="fas fa-circle mr-1" style="font-size: 0.55rem; vertical-align: middle;"></i> {{ ucfirst($status) }}
                    </span>
                </div>
                
                <div class="text-muted text-sm font-weight-500 mb-2">
                    <i class="fas fa-briefcase text-secondary mr-1"></i> {{ $employee->designation->name ?? 'Staff' }}
                </div>

                <!-- Compact Metadata Strip -->
                <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-md-start text-xs text-muted">
                    <span class="mr-3 mb-1">
                        <i class="fas fa-building text-primary mr-1"></i> <strong class="text-dark">Department:</strong> {{ $employee->department->name ?? 'N/A' }}
                    </span>
                    <span class="mr-3 mb-1">
                        <i class="fas fa-user-clock text-info mr-1"></i> <strong class="text-dark">Type:</strong> {{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}
                    </span>
                    <span class="mr-3 mb-1">
                        <i class="fas fa-calendar-alt text-success mr-1"></i> <strong class="text-dark">Joined:</strong> {{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}
                    </span>
                    <span class="mb-1">
                        <i class="fas fa-user-tie text-secondary mr-1"></i> <strong class="text-dark">Reporting To:</strong> {{ $employee->manager->full_name ?? 'None' }}
                    </span>
                </div>
            </div>

            <!-- Header Action Menu (Clean More ▾ Dropdown) -->
            <div class="col-12 col-md-auto text-center text-md-right mt-2 mt-md-0">
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-secondary dropdown-toggle font-weight-bold shadow-sm px-3" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-ellipsis-v mr-1"></i> More
                    </button>
                    <div class="dropdown-menu dropdown-menu-right shadow-sm border-0" style="min-width: 220px;">
                        @can('employees.edit')
                            <a class="dropdown-item py-2" href="{{ route('employees.edit', $employee->id) }}">
                                <i class="fas fa-pen mr-2 text-primary"></i> Edit Employee
                            </a>
                            <a class="dropdown-item py-2" href="#" data-toggle="modal" data-target="#resetPasswordModal">
                                <i class="fas fa-key mr-2 text-warning"></i> Reset Password
                            </a>
                            <a class="dropdown-item py-2" href="#" data-toggle="modal" data-target="#statusModal">
                                <i class="fas fa-power-off mr-2 text-info"></i> Change Status
                            </a>
                            <a class="dropdown-item py-2" href="#" data-toggle="modal" data-target="#docModal">
                                <i class="fas fa-file-upload mr-2 text-secondary"></i> Upload Document
                            </a>
                        @endcan

                        @can('employees.view')
                            <a class="dropdown-item py-2" href="{{ route('employees.idcard.download', $employee->id) }}">
                                <i class="fas fa-id-card mr-2 text-dark"></i> Generate ID Card
                            </a>
                        @endcan

                        @can('employees.delete')
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item py-2 text-danger font-weight-bold" href="#" data-toggle="modal" data-target="#deleteEmployeeModal">
                                <i class="fas fa-trash-alt mr-2"></i> Delete Employee
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tab Navigation & Content Container -->
<div class="card card-outline card-primary card-tabs shadow-sm mb-4">
    <div class="card-header p-0 border-bottom-0 bg-light">
        <ul class="nav nav-tabs profile-nav-tabs" id="profile-tabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active font-weight-bold px-3 py-2 text-nowrap" id="overview-tab" data-toggle="pill" href="#overview" role="tab">
                    <i class="fas fa-id-card mr-1 text-primary"></i> Overview
                </a>
            </li>
            @can('employees.salary.view')
                <li class="nav-item">
                    <a class="nav-link font-weight-bold px-3 py-2 text-nowrap" id="salary-tab" data-toggle="pill" href="#salary" role="tab">
                        <i class="fas fa-coins mr-1 text-success"></i> Salary History
                    </a>
                </li>
            @endcan
            <li class="nav-item">
                <a class="nav-link font-weight-bold px-3 py-2 text-nowrap" id="attendance-tab" data-toggle="pill" href="#attendance" role="tab">
                    <i class="fas fa-calendar-check mr-1 text-info"></i> Attendance
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold px-3 py-2 text-nowrap" id="leaves-tab" data-toggle="pill" href="#leaves" role="tab">
                    <i class="fas fa-umbrella-beach mr-1 text-warning"></i> Leaves
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold px-3 py-2 text-nowrap" id="documents-tab" data-toggle="pill" href="#documents" role="tab">
                    <i class="fas fa-file-alt mr-1 text-secondary"></i> Documents
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold px-3 py-2 text-nowrap" id="idcard-tab" data-toggle="pill" href="#idcard" role="tab">
                    <i class="fas fa-address-card mr-1 text-danger"></i> ID Card
                </a>
            </li>
        </ul>
    </div>

    <div class="card-body p-3 p-md-4">
        <div class="tab-content" id="profile-tabs-content">
            <!-- 1. Overview Tab -->
            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                <!-- Section 1: Personal & Employment Details -->
                <div class="mb-4">
                    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-3 pb-2 border-bottom" style="letter-spacing: 0.5px;">
                        <i class="fas fa-user-tie mr-1"></i> Personal & Employment Details
                    </h6>
                    <div class="row">
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-venus-mars text-primary mr-1"></i> Gender
                                </span>
                                <span class="font-weight-600 text-dark">{{ ucfirst($employee->gender ?: 'N/A') }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-birthday-cake text-info mr-1"></i> Date of Birth
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->dob ? $employee->dob->format('d-M-Y') : 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-building text-primary mr-1"></i> Department
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->department->name ?? 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-briefcase text-secondary mr-1"></i> Designation
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->designation->name ?? 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-user-clock text-success mr-1"></i> Employment Type
                                </span>
                                <span class="font-weight-600 text-dark">{{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-calendar-alt text-warning mr-1"></i> Joining Date
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-user-shield text-info mr-1"></i> Reporting To
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->manager->full_name ?? 'None / Top Level' }}</span>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-3 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-hashtag text-dark mr-1"></i> Employee ID
                                </span>
                                <span class="font-weight-600 text-dark">{{ $employee->user->employee_id }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Contact Information -->
                <div class="mb-4">
                    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-3 pb-2 border-bottom" style="letter-spacing: 0.5px;">
                        <i class="fas fa-address-book mr-1"></i> Contact Information
                    </h6>
                    <div class="row">
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-phone-alt text-success mr-1"></i> Mobile Phone
                                </span>
                                <a href="tel:{{ $employee->mobile }}" class="font-weight-600 text-dark text-decoration-none">
                                    {{ $employee->mobile ?: 'N/A' }}
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-envelope text-danger mr-1"></i> Official Email
                                </span>
                                <a href="mailto:{{ $employee->user->email }}" class="font-weight-600 text-dark text-decoration-none text-truncate d-block">
                                    {{ $employee->user->email }}
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-ambulance text-warning mr-1"></i> Emergency Contact
                                </span>
                                <span class="font-weight-600 text-dark">
                                    {{ $employee->emergency_contact_name ?: 'N/A' }}
                                    @if($employee->emergency_contact_mobile)
                                        <small class="text-muted d-block font-weight-normal">Tel: {{ $employee->emergency_contact_mobile }}</small>
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="col-12 mb-2">
                            <div class="p-3 bg-light rounded border info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-map-marker-alt text-primary mr-1"></i> Residential Address
                                </span>
                                <span class="font-weight-600 text-dark">
                                    {{ $employee->address ?: 'N/A' }}{{ $employee->city ? ', ' . $employee->city : '' }}{{ $employee->state ? ', ' . $employee->state : '' }}{{ $employee->pincode ? ' - ' . $employee->pincode : '' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: System Access -->
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-0" style="letter-spacing: 0.5px;">
                            <i class="fas fa-shield-alt mr-1"></i> System Access & Account Security
                        </h6>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-toggle-on text-primary mr-1"></i> Account Status
                                </span>
                                <span class="badge {{ $badgeClass }} font-weight-bold px-2 py-1 mt-1">
                                    <i class="fas fa-circle mr-1" style="font-size: 0.55rem; vertical-align: middle;"></i> {{ ucfirst($employee->user->status) }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-user-shield text-info mr-1"></i> System RBAC Role
                                </span>
                                <span class="badge badge-light border text-primary font-weight-bold px-2 py-1 mt-1">
                                    <i class="fas fa-shield-alt mr-1"></i> {{ $employee->user->roles->first() ? $employee->user->roles->first()->name : 'No Role Assigned' }}
                                </span>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="p-3 bg-light rounded border h-100 info-tile">
                                <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">
                                    <i class="fas fa-history text-secondary mr-1"></i> Last Login IP / Time
                                </span>
                                <span class="font-weight-600 text-dark d-block mt-1">
                                    <i class="fas fa-clock text-muted mr-1"></i>
                                    {{ $employee->user->last_login_at ? $employee->user->last_login_at->format('d-M-Y h:i A') : 'Never Logged In' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Salary History Tab -->
            @can('employees.salary.view')
                <div class="tab-pane fade" id="salary" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-0" style="letter-spacing: 0.5px;">
                            <i class="fas fa-coins mr-1"></i> Salary Configuration History
                        </h6>
                        @can('employees.salary.edit')
                            <button type="button" class="btn btn-primary btn-xs font-weight-bold px-3 py-1 shadow-sm" data-toggle="modal" data-target="#salaryModal">
                                <i class="fas fa-plus mr-1"></i> Revise Salary
                            </button>
                        @endcan
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Basic</th>
                                    <th>HRA</th>
                                    <th>Allowances</th>
                                    <th>Deductions</th>
                                    <th>Net Salary</th>
                                    <th>Effective From</th>
                                    <th>Effective To</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employee->salaryRecords as $sal)
                                    <tr>
                                        <td>₹{{ number_format($sal->basic_salary, 2) }}</td>
                                        <td>₹{{ number_format($sal->hra, 2) }}</td>
                                        <td>₹{{ number_format($sal->transport_allowance + $sal->other_allowances, 2) }}</td>
                                        <td>₹{{ number_format($sal->deductions, 2) }}</td>
                                        <td class="font-weight-bold text-success">₹{{ number_format($sal->net_salary, 2) }}</td>
                                        <td>{{ $sal->effective_from->format('d-M-Y') }}</td>
                                        <td>{{ $sal->effective_to ? $sal->effective_to->format('d-M-Y') : 'Present' }}</td>
                                        <td>
                                            @if($sal->is_current)
                                                <span class="badge badge-success px-2 py-1 font-weight-bold">Current</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1">Past</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No salary records configured for this employee.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endcan

            <!-- 3. Attendance Tab -->
            <div class="tab-pane fade" id="attendance" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-0" style="letter-spacing: 0.5px;">
                        <i class="fas fa-calendar-check mr-1"></i> Recent Attendance Log
                    </h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employee->attendances as $att)
                                <tr>
                                    <td class="font-weight-600">{{ $att->date->format('d-M-Y') }}</td>
                                    <td><span class="badge badge-{{ $att->status->color }} px-2 py-1">{{ $att->status->name }}</span></td>
                                    <td>{{ $att->check_in ? date('h:i A', strtotime($att->check_in)) : '—' }}</td>
                                    <td>{{ $att->check_out ? date('h:i A', strtotime($att->check_out)) : '—' }}</td>
                                    <td>{{ $att->remarks ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No attendance logs recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. Leaves Tab -->
            <div class="tab-pane fade" id="leaves" role="tabpanel">
                @php
                    $currentPolicyAssign = $employee->currentLeavePolicy;
                    $currentPolicy = $currentPolicyAssign ? $currentPolicyAssign->policy : null;
                @endphp

                @if(!$currentPolicy)
                    <!-- No Policy Assigned State -->
                    <div class="text-center py-5 bg-light rounded border mb-4">
                        <div class="mb-3 text-muted">
                            <i class="fas fa-file-contract fa-4x text-secondary"></i>
                        </div>
                        <h5 class="font-weight-bold text-dark mb-1">No Leave Policy Assigned</h5>
                        <p class="text-muted text-sm mb-3">
                            This employee does not currently have an assigned leave policy.<br>
                            Leave entitlements and balances cannot be calculated until an active policy is assigned.
                        </p>
                        @can('employees.leave.approve')
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold px-4 shadow-sm" data-toggle="modal" data-target="#assignPolicyModal">
                                <i class="fas fa-plus-circle mr-1"></i> Assign Leave Policy
                            </button>
                        @endcan
                    </div>
                @else
                    <!-- Policy-Driven Leave Balances Header -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-1" style="letter-spacing: 0.5px;">
                                <i class="fas fa-umbrella-beach mr-1"></i> Annual Leave Balances — {{ $currentPolicy->leave_year }}
                            </h6>
                            <span class="badge badge-light border text-dark font-weight-bold px-2 py-1">
                                <i class="fas fa-book-reader mr-1 text-primary"></i> Policy: {{ $currentPolicy->name }} (Effective {{ $currentPolicyAssign->effective_from->format('d-M-Y') }})
                            </span>
                        </div>
                        @can('employees.leave.approve')
                            <div class="mt-2 mt-md-0">
                                <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold mr-1" data-toggle="modal" data-target="#assignPolicyModal">
                                    <i class="fas fa-exchange-alt mr-1"></i> Change Policy
                                </button>
                                <button type="button" class="btn btn-outline-warning btn-xs font-weight-bold" data-toggle="modal" data-target="#adjustBalanceModal">
                                    <i class="fas fa-sliders-h mr-1"></i> Adjust Balance
                                </button>
                            </div>
                        @endcan
                    </div>

                    <!-- Leave Balances Cards -->
                    <div class="row mb-4">
                        @forelse($employee->leaveBalances->where('year', $currentPolicy->leave_year) as $bal)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card shadow-none border bg-light h-100 mb-0">
                                    <div class="card-body p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                            <h6 class="font-weight-bold text-dark mb-0">
                                                <i class="fas fa-umbrella-beach text-primary mr-1"></i> {{ $bal->leaveType->name ?? 'N/A' }}
                                            </h6>
                                            <span class="badge badge-light border text-xs">{{ $bal->leaveType->code ?? '' }}</span>
                                        </div>
                                        <div class="text-xs text-muted">
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Allocated Quota:</span>
                                                <strong class="text-dark font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->allocated) }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Accrued to Date:</span>
                                                <strong class="text-dark font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->accrued) }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between mb-1">
                                                <span>Used / Taken:</span>
                                                <strong class="text-danger font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->used) }}</strong>
                                            </div>
                                            @if($bal->pending > 0)
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Pending Requests:</span>
                                                    <strong class="text-warning font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($bal->pending) }}</strong>
                                                </div>
                                            @endif
                                            @if($bal->adjusted != 0)
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Manual Adjustments:</span>
                                                    <strong class="{{ $bal->adjusted > 0 ? 'text-success' : 'text-danger' }} font-monospace">
                                                        {{ ($bal->adjusted > 0 ? '+' : '') . \App\Services\LeaveBalanceService::formatDays($bal->adjusted) }}
                                                    </strong>
                                                </div>
                                            @endif
                                            <div class="d-flex justify-content-between pt-2 border-top mt-2">
                                                <strong class="text-dark font-weight-bold">Available Remaining:</strong>
                                                <span class="text-success font-weight-bold font-monospace" style="font-size: 1rem;">
                                                    {{ \App\Services\LeaveBalanceService::formatDays($bal->remaining) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-muted text-sm py-2">No leave allocations initialized for current policy year.</div>
                        @endforelse
                    </div>
                @endif

                <!-- Leave Requests History -->
                <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-3 pb-2 border-bottom" style="letter-spacing: 0.5px;">
                    <i class="fas fa-history mr-1"></i> Leave Request History
                </h6>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Leave Type</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Total Days</th>
                                <th>Status</th>
                                <th>Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employee->leaveApplications as $appl)
                                <tr>
                                    <td class="font-weight-600 align-middle">{{ $appl->leaveType->name ?? 'N/A' }}</td>
                                    <td class="align-middle">{{ $appl->from_date->format('d-M-Y') }}</td>
                                    <td class="align-middle">{{ $appl->to_date->format('d-M-Y') }}</td>
                                    <td class="align-middle font-weight-bold font-monospace">{{ \App\Services\LeaveBalanceService::formatDays($appl->total_days) }}</td>
                                    <td class="align-middle">
                                        @php
                                            $lbl = 'warning text-dark';
                                            if($appl->status === 'approved') $lbl = 'success';
                                            if($appl->status === 'rejected') $lbl = 'danger';
                                            if($appl->status === 'cancelled') $lbl = 'secondary';
                                        @endphp
                                        <span class="badge badge-{{ $lbl }} px-2 py-1 font-weight-bold">{{ ucfirst($appl->status) }}</span>
                                    </td>
                                    <td class="align-middle text-muted">{{ $appl->reason ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No leave requests submitted by this employee.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5. Documents Tab -->
            <div class="tab-pane fade" id="documents" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-0" style="letter-spacing: 0.5px;">
                        <i class="fas fa-file-alt mr-1"></i> Verification & Qualification Documents
                    </h6>
                    <button type="button" class="btn btn-primary btn-xs font-weight-bold px-3 py-1 shadow-sm" data-toggle="modal" data-target="#docModal">
                        <i class="fas fa-upload mr-1"></i> Upload File
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>File Name</th>
                                <th>Document Type</th>
                                <th>Upload Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employee->documents as $doc)
                                <tr>
                                    <td class="font-weight-600">{{ $doc->original_name }}</td>
                                    <td><span class="badge badge-info px-2 py-1">{{ $doc->document_type }}</span></td>
                                    <td>{{ $doc->created_at->format('d-M-Y') }}</td>
                                    <td>
                                        <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary font-weight-bold">
                                            <i class="fas fa-download mr-1"></i> View / Download
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No document files uploaded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 6. ID Card Tab -->
            <div class="tab-pane fade" id="idcard" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h6 class="font-weight-bold text-uppercase text-xs text-primary mb-0" style="letter-spacing: 0.5px;">
                        <i class="fas fa-address-card mr-1"></i> Official Employee ID Card (CR80 Standard PVC)
                    </h6>
                    @if($activeCard)
                        <div class="btn-group btn-group-xs" role="group">
                            <button type="button" class="btn btn-primary active font-weight-bold px-3 py-1" id="adminBtnCardFront" onclick="toggleAdminCardSide('front')">
                                <i class="fas fa-id-badge mr-1"></i> Front Side
                            </button>
                            <button type="button" class="btn btn-outline-primary font-weight-bold px-3 py-1" id="adminBtnCardBack" onclick="toggleAdminCardSide('back')">
                                <i class="fas fa-qrcode mr-1"></i> Back Side (QR)
                            </button>
                        </div>
                    @endif
                </div>
                
                @if(!$activeCard)
                    <!-- No Active Card State -->
                    <div class="text-center py-5 bg-light rounded border mb-3">
                        <i class="fas fa-id-card fa-4x text-secondary mb-3 d-block"></i>
                        <h5 class="font-weight-bold text-dark mb-1">No ID Card Generated</h5>
                        <p class="text-sm text-muted mb-3">
                            A physical PVC employee ID card has not been issued for this staff member yet.
                        </p>
                        @can('employees.edit')
                            <button type="button" class="btn btn-primary btn-sm font-weight-bold px-4 shadow-sm" data-toggle="modal" data-target="#generateIdCardModal">
                                <i class="fas fa-plus-circle mr-1"></i> Issue Employee ID Card
                            </button>
                        @endcan
                    </div>
                @else
                    <div class="row align-items-center">
                        <!-- Left: Interactive Card Preview (CR80 Portrait 53.98 x 85.60 mm) -->
                        <div class="col-lg-5 text-center mb-4 mb-lg-0">
                            <div class="d-flex justify-content-center">
                                <!-- FRONT SIDE PREVIEW (Exact CR80 Portrait 53.98 x 85.60 mm) -->
                                <div id="adminCardFront" class="admin-id-card-preview shadow-lg text-left" style="display: block;">
                                    <div class="card-p-header d-flex align-items-center">
                                        <div class="card-p-header-logo mr-2">
                                            @if(!empty($labLogo))
                                                <img src="{{ asset('storage/' . $labLogo) }}" alt="Logo">
                                            @else
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="100%" height="100%"><circle cx="16" cy="16" r="15" fill="#ffffff" stroke="#1E3A5F" stroke-width="1.5"/><path d="M16 6 v20 M6 16 h20" stroke="#1F7A4D" stroke-width="4" stroke-linecap="round"/></svg>
                                            @endif
                                        </div>
                                        <div class="card-p-header-text text-left">
                                            <div class="card-p-title">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
                                            <div class="card-p-sub">Diagnostic Centre</div>
                                        </div>
                                    </div>
                                    <div class="card-p-identity-strip">Identity Card</div>

                                    <div class="card-p-body text-center">
                                        <div class="card-p-photo">
                                            <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" alt="Photo">
                                        </div>
                                        <div class="card-p-name">{{ $employee->full_name }}</div>
                                        <div class="card-p-desig">{{ $employee->designation->name ?? 'Staff Member' }}</div>

                                        <div class="card-p-grid text-left">
                                            <div class="d-flex justify-content-between py-1 border-bottom">
                                                <span class="text-navy font-weight-bold">Employee ID:</span>
                                                <strong class="text-dark font-monospace">{{ $employee->user->employee_id }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between py-1 border-bottom">
                                                <span class="text-navy font-weight-bold">Designation:</span>
                                                <strong class="text-dark">{{ $employee->designation->name ?? 'Laboratory Technician' }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between py-1 border-bottom">
                                                <span class="text-navy font-weight-bold">Joining Date:</span>
                                                <strong class="text-dark">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between py-1 border-bottom">
                                                <span class="text-navy font-weight-bold">Employment:</span>
                                                <strong class="text-dark">{{ $employee->employment_type ? ucfirst(str_replace('_', ' ', $employee->employment_type)) : 'Full Time' }}</strong>
                                            </div>
                                            <div class="d-flex justify-content-between py-1">
                                                <span class="text-navy font-weight-bold">Status:</span>
                                                <strong style="color: #1F7A4D;">● {{ strtoupper($employee->user->status ?? 'ACTIVE') }}</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card-p-footer-curve"></div>
                                    <div class="card-p-footer">
                                        <div class="footer-line1">{{ \App\Models\Setting::get('lab_address', 'Silchar, Assam') }}</div>
                                        <div class="footer-line2">{{ \App\Models\Setting::get('lab_phone', '+91 3842 222333') }} • www.barakpathlab.com</div>
                                    </div>
                                </div>

                                <!-- BACK SIDE PREVIEW (Exact CR80 Portrait 53.98 x 85.60 mm) -->
                                <div id="adminCardBack" class="admin-id-card-preview shadow-lg text-left" style="display: none;">
                                    <div class="card-p-header d-flex align-items-center">
                                        <div class="card-p-header-logo mr-2">
                                            @if(!empty($labLogo))
                                                <img src="{{ asset('storage/' . $labLogo) }}" alt="Logo">
                                            @else
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32" width="100%" height="100%"><circle cx="16" cy="16" r="15" fill="#ffffff" stroke="#1E3A5F" stroke-width="1.5"/><path d="M16 6 v20 M6 16 h20" stroke="#1F7A4D" stroke-width="4" stroke-linecap="round"/></svg>
                                            @endif
                                        </div>
                                        <div class="card-p-header-text text-left">
                                            <div class="card-p-title">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHLAB') }}</div>
                                            <div class="card-p-sub">Diagnostic Centre</div>
                                        </div>
                                    </div>
                                    <div class="card-p-identity-strip">Employee Verification</div>

                                    <div class="card-p-body text-left" style="padding: 0 16px;">
                                        <div class="text-xs font-weight-bold text-uppercase border-bottom pb-1 mb-1" style="font-size: 0.68rem; letter-spacing: 0.4px; color: #1E3A5F;">
                                            Employee Information
                                        </div>
                                        <div class="text-xs text-muted mb-1" style="font-size: 0.7rem;">
                                            <div class="d-flex justify-content-between py-1 border-bottom">
                                                <span class="text-navy font-weight-bold">Employee ID:</span>
                                                <strong class="text-dark font-monospace">{{ $employee->user->employee_id }}</strong>
                                            </div>
                                            @if($employee->mobile)
                                                <div class="d-flex justify-content-between py-1 border-bottom">
                                                    <span class="text-navy font-weight-bold">Phone:</span>
                                                    <strong class="text-dark">{{ $employee->mobile }}</strong>
                                                </div>
                                            @endif
                                            @if($employee->user->email)
                                                <div class="d-flex justify-content-between py-1 border-bottom">
                                                    <span class="text-navy font-weight-bold">Email:</span>
                                                    <strong class="text-dark">{{ $employee->user->email }}</strong>
                                                </div>
                                            @endif
                                        </div>

                                        @if($employee->emergency_contact_name || $employee->emergency_contact_mobile)
                                            <div class="text-xs font-weight-bold text-uppercase border-bottom pb-1 mb-1 mt-2" style="font-size: 0.68rem; letter-spacing: 0.4px; color: #1E3A5F;">
                                                Emergency Contact
                                            </div>
                                            <div class="text-xs text-muted mb-1" style="font-size: 0.7rem;">
                                                @if($employee->emergency_contact_name)
                                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                                        <span class="text-navy font-weight-bold">Name:</span>
                                                        <strong class="text-dark">{{ $employee->emergency_contact_name }}</strong>
                                                    </div>
                                                @endif
                                                @if($employee->emergency_contact_mobile)
                                                    <div class="d-flex justify-content-between py-1 border-bottom">
                                                        <span class="text-navy font-weight-bold">Phone:</span>
                                                        <strong class="text-dark">{{ $employee->emergency_contact_mobile }}</strong>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        <!-- QR Code on Back Side Only -->
                                        <div class="text-center my-2">
                                            @if($qrCodeDataUri)
                                                <img src="{{ $qrCodeDataUri }}" style="width: 72px; height: 72px; display: inline-block; background: #ffffff; padding: 2px; border: 1px solid #CBD5E1; border-radius: 4px;" alt="QR Verification">
                                            @endif
                                            <div class="font-weight-bold text-uppercase mt-1" style="font-size: 0.65rem; letter-spacing: 0.8px; line-height: 1.1; color: #1F7A4D;">
                                                SCAN TO VERIFY
                                            </div>
                                            <div class="text-muted" style="font-size: 0.52rem; line-height: 1; color: #1E3A5F; font-weight: 600; margin-top: 1px;">
                                                Verify employee identity
                                            </div>
                                        </div>

                                        <div class="p-1 bg-white rounded border text-center text-xs mb-1" style="font-size: 0.62rem; color: #1E3A5F; border-color: #CBD5E1 !important;">
                                            Issued: <strong>{{ $activeCard->issue_date ? $activeCard->issue_date->format('d-M-Y') : date('d-M-Y') }}</strong> | Exp: <strong>{{ $activeCard->expiry_date ? $activeCard->expiry_date->format('d-M-Y') : 'N/A' }}</strong>
                                        </div>

                                        @php
                                            $sigEnabled = \App\Models\Setting::get('signatory_signature_enabled', '1') == '1';
                                            $sigImage = \App\Models\Setting::get('signatory_signature');
                                            $sigName = \App\Models\Setting::get('signatory_name');
                                            $sigDesig = \App\Models\Setting::get('signatory_designation', 'Proprietor / Authorized Signatory');
                                        @endphp

                                        <div class="back-sig-container text-right my-1">
                                            @if($sigEnabled && $sigImage)
                                                <div class="sig-img-wrap text-right mb-0">
                                                    <img src="{{ asset('storage/' . $sigImage) }}" style="max-height: 24px; max-width: 80px; object-fit: contain;" alt="Signature">
                                                </div>
                                            @endif
                                            @if($sigName)
                                                <div class="sig-person-name font-weight-bold text-dark" style="font-size: 0.62rem; line-height: 1.1;">{{ $sigName }}</div>
                                            @endif
                                            <div class="sig-person-desig text-uppercase" style="font-size: 0.52rem; border-top: 0.8px solid #6B6B6B; padding-top: 2px; letter-spacing: 0.3px; color: #1E3A5F; font-weight: bold;">
                                                {{ $sigDesig ?: 'Authorized Signatory' }}
                                            </div>
                                        </div>

                                        <div class="text-center mt-1" style="font-size: 0.50rem; line-height: 1.15; color: #6B6B6B;">
                                            This card remains the property of Barak PathLab and must be returned upon termination of employment.
                                        </div>
                                    </div>

                                    <div class="card-p-footer-curve"></div>
                                    <div class="card-p-footer">
                                        <div class="footer-line1">{{ \App\Models\Setting::get('lab_address', 'Silchar, Assam') }}</div>
                                        <div class="footer-line2">{{ \App\Models\Setting::get('lab_phone', '+91 3842 222333') }} • www.barakpathlab.com</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Card Metadata & Admin Controls -->
                        <div class="col-lg-7">
                            <div class="card shadow-none border bg-light mb-3">
                                <div class="card-header bg-white py-2">
                                    <h6 class="font-weight-bold text-dark mb-0 text-sm">
                                        <i class="fas fa-info-circle text-primary mr-1"></i> ID Card Information
                                    </h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row text-sm">
                                        <div class="col-sm-6 mb-2">
                                            <span class="text-xs text-muted d-block font-weight-bold text-uppercase">Employee ID</span>
                                            <strong class="text-primary font-monospace" style="font-size: 1.05rem;">{{ $employee->user->employee_id }}</strong>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <span class="text-xs text-muted d-block font-weight-bold text-uppercase">Card Status</span>
                                            <span class="badge {{ $activeCard->status_badge }} px-2 py-1 font-weight-bold text-uppercase">
                                                {{ ucfirst($activeCard->status) }}
                                            </span>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <span class="text-xs text-muted d-block font-weight-bold text-uppercase">Issue Date</span>
                                            <strong class="text-dark">{{ $activeCard->issue_date->format('d-M-Y') }}</strong>
                                        </div>
                                        <div class="col-sm-6 mb-2">
                                            <span class="text-xs text-muted d-block font-weight-bold text-uppercase">Expiry Date</span>
                                            <strong class="text-dark">{{ $activeCard->expiry_date ? $activeCard->expiry_date->format('d-M-Y') : 'N/A' }}</strong>
                                        </div>
                                        <div class="col-12 mt-1">
                                            <span class="text-xs text-muted d-block font-weight-bold text-uppercase">Verification Link</span>
                                            <a href="{{ url('/verify/employee/' . $activeCard->verification_token) }}" target="_blank" class="text-xs font-weight-bold text-primary">
                                                <i class="fas fa-external-link-alt mr-1"></i> Public QR Target (/verify/employee/...)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions Bar -->
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('employees.idcard.download', $employee->id) }}" class="btn btn-success btn-sm font-weight-bold px-3 shadow-sm mr-1 mb-2">
                                    <i class="fas fa-file-pdf mr-1"></i> Download PDF
                                </a>
                                <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold px-3 mr-1 mb-2" onclick="printEmployeeIdCard()">
                                    <i class="fas fa-print mr-1"></i> Print Card
                                </button>
                                @can('employees.edit')
                                    <button type="button" class="btn btn-outline-warning btn-sm font-weight-bold px-3 mr-1 mb-2" data-toggle="modal" data-target="#regenQrModal">
                                        <i class="fas fa-sync-alt mr-1"></i> Regenerate QR
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold px-3 mr-1 mb-2" data-toggle="modal" data-target="#generateIdCardModal">
                                        <i class="fas fa-redo mr-1"></i> Reissue / Replace
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold px-3 mb-2" data-toggle="modal" data-target="#revokeIdCardModal">
                                        <i class="fas fa-ban mr-1"></i> Revoke
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal: Revise Salary -->
@can('employees.salary.edit')
<div class="modal fade" id="salaryModal" tabindex="-1" role="dialog" aria-labelledby="salaryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.salary.update', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="salaryModalLabel">
                        <i class="fas fa-coins mr-2"></i> Revise Salary Configuration
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    @php
                        $current = $employee->currentSalary;
                    @endphp
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="basic_salary" class="font-weight-bold text-sm">Basic Salary <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control" value="{{ $current ? $current->basic_salary : 0 }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="hra" class="font-weight-bold text-sm">HRA Allowance <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="hra" id="hra" class="form-control" value="{{ $current ? $current->hra : 0 }}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="transport_allowance" class="font-weight-bold text-sm">Transport Allowance <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="transport_allowance" id="transport_allowance" class="form-control" value="{{ $current ? $current->transport_allowance : 0 }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="other_allowances" class="font-weight-bold text-sm">Other Allowances <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="other_allowances" id="other_allowances" class="form-control" value="{{ $current ? $current->other_allowances : 0 }}" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="deductions" class="font-weight-bold text-sm">Deductions <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="deductions" id="deductions" class="form-control" value="{{ $current ? $current->deductions : 0 }}" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="effective_from" class="font-weight-bold text-sm">Effective From <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" id="effective_from" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label for="remarks" class="font-weight-bold text-sm">Revision Reason / Remarks</label>
                        <input type="text" name="remarks" id="remarks" class="form-control" placeholder="e.g. Annual Appraisal, Promotion...">
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">Save Revision</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: Reset Login Password -->
@can('employees.edit')
<div class="modal fade" id="resetPasswordModal" tabindex="-1" role="dialog" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.password.reset', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning py-3">
                    <h5 class="modal-title font-weight-bold text-dark" id="resetPasswordModalLabel">
                        <i class="fas fa-key mr-2"></i> Reset Login Password
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-muted mb-3">
                        Set a new login password for employee <strong class="text-dark">{{ $employee->full_name }}</strong> (ID: <strong class="text-primary">{{ $employee->user->employee_id }}</strong>). The previous password will become invalid immediately.
                    </p>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-sm d-block">Password Setup Mode</label>
                        <div class="d-flex align-items-center">
                            <div class="custom-control custom-radio mr-4">
                                <input type="radio" id="reset_mode_manual" name="password_mode" value="manual" class="custom-control-input" checked>
                                <label class="custom-control-label font-weight-bold" for="reset_mode_manual">
                                    <i class="fas fa-keyboard text-primary mr-1"></i> Manual Password
                                </label>
                            </div>
                            <div class="custom-control custom-radio">
                                <input type="radio" id="reset_mode_random" name="password_mode" value="random" class="custom-control-input">
                                <label class="custom-control-label font-weight-bold" for="reset_mode_random">
                                    <i class="fas fa-dice text-success mr-1"></i> Random Password
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Reset Fields -->
                    <div id="reset_manual_section">
                        <div class="form-group">
                            <label for="reset_password" class="text-sm font-weight-bold">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password" id="reset_password" class="form-control" placeholder="Enter new password (min 6 chars)">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#reset_password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="reset_password_confirmation" class="text-sm font-weight-bold">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" name="password_confirmation" id="reset_password_confirmation" class="form-control" placeholder="Confirm matching new password">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#reset_password_confirmation">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Random Reset Fields -->
                    <div id="reset_random_section" style="display: none;">
                        <div class="form-group mb-0">
                            <label for="reset_generated_password" class="text-sm font-weight-bold">Generated Temporary Password</label>
                            <div class="input-group">
                                <input type="text" name="generated_password" id="reset_generated_password" class="form-control font-weight-bold bg-light" readonly style="letter-spacing: 1px;">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="#reset_generated_password">
                                        <i class="fas fa-eye-slash"></i>
                                    </button>
                                    <button class="btn btn-primary" type="button" id="reset_regenerate_btn">
                                        <i class="fas fa-sync-alt mr-1"></i> Regenerate
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-1">
                                <i class="fas fa-info-circle text-info mr-1"></i> A one-time credentials card will be shown to copy/print upon saving.
                            </small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 font-weight-bold text-dark">Confirm Reset</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: Change Employee Status -->
@can('employees.edit')
<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-labelledby="statusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.status.update', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-info text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="statusModalLabel">
                        <i class="fas fa-power-off mr-2"></i> Change Employee Status
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <span class="text-xs text-uppercase font-weight-bold text-muted d-block mb-1">Employee</span>
                        <h5 class="font-weight-bold text-dark mb-0">{{ $employee->full_name }}</h5>
                        <span class="text-xs text-muted">ID: {{ $employee->user->employee_id }}</span>
                    </div>

                    <div class="mb-3 p-3 bg-light rounded border">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-sm text-muted font-weight-bold">Current Account Status:</span>
                            <span class="badge {{ $badgeClass }} px-2 py-1 font-weight-bold">
                                <i class="fas fa-circle mr-1" style="font-size: 0.55rem; vertical-align: middle;"></i> {{ ucfirst($employee->user->status) }}
                            </span>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="statusSelect" class="font-weight-bold text-sm">Change To New Status <span class="text-danger">*</span></label>
                        <select name="status" id="statusSelect" class="form-control font-weight-bold" required>
                            <option value="active" {{ $employee->user->status === 'active' ? 'selected' : '' }}>Active (Full System & Lab Access)</option>
                            <option value="inactive" {{ $employee->user->status === 'inactive' ? 'selected' : '' }}>Inactive (Login Blocked)</option>
                            <option value="suspended" {{ $employee->user->status === 'suspended' ? 'selected' : '' }}>Suspended (Temporary Freeze)</option>
                            <option value="terminated" {{ $employee->user->status === 'terminated' ? 'selected' : '' }}>Terminated (Access Revoked)</option>
                        </select>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle text-info mr-1"></i> Changing status does not delete employee records. Inactive accounts are barred from logging in.
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info px-4 font-weight-bold">Update Status</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: Assign Leave Policy -->
@can('employees.leave.approve')
<div class="modal fade" id="assignPolicyModal" tabindex="-1" role="dialog" aria-labelledby="assignPolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.policy.assign', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="assignPolicyModalLabel">
                        <i class="fas fa-book-reader mr-2"></i> Assign Leave Policy
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 p-3 bg-light rounded border">
                        <h6 class="font-weight-bold text-dark mb-1">{{ $employee->full_name }}</h6>
                        <span class="text-xs text-muted">ID: {{ $employee->user->employee_id }} • Joining Date: {{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</span>
                    </div>

                    <div class="form-group">
                        <label for="assign_policy_id" class="font-weight-bold text-sm">Select Leave Policy <span class="text-danger">*</span></label>
                        <select name="leave_policy_id" id="assign_policy_id" class="form-control" required>
                            <option value="">Choose Policy</option>
                            @foreach($availablePolicies as $pol)
                                <option value="{{ $pol->id }}" {{ ($employee->currentLeavePolicy && $employee->currentLeavePolicy->leave_policy_id == $pol->id) ? 'selected' : '' }}>
                                    {{ $pol->name }} (Year {{ $pol->leave_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="effective_from" class="font-weight-bold text-sm">Effective From <span class="text-danger">*</span></label>
                        <input type="date" name="effective_from" id="effective_from" class="form-control" value="{{ $employee->joining_date ? $employee->joining_date->format('Y-m-d') : date('Y-m-d') }}" required>
                        <small class="text-muted d-block mt-1">Leave balances will be calculated and synchronized from this effective date.</small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">Assign Policy & Calculate</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Adjust Leave Balance -->
<div class="modal fade" id="adjustBalanceModal" tabindex="-1" role="dialog" aria-labelledby="adjustBalanceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.leave.adjust', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-warning py-3">
                    <h5 class="modal-title font-weight-bold text-dark" id="adjustBalanceModalLabel">
                        <i class="fas fa-sliders-h mr-2"></i> Manual Leave Balance Adjustment
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded border mb-3">
                        <h6 class="font-weight-bold text-dark mb-1">{{ $employee->full_name }}</h6>
                        <span class="text-xs text-muted">ID: {{ $employee->user->employee_id }}</span>
                    </div>

                    <div class="form-row mb-3">
                        <div class="col-md-7">
                            <label for="adj_leave_type" class="font-weight-bold text-sm">Leave Type <span class="text-danger">*</span></label>
                            <select name="leave_type_id" id="adj_leave_type" class="form-control form-control-sm font-weight-bold" required>
                                @foreach($leaveTypes as $lt)
                                    <option value="{{ $lt->id }}">{{ $lt->name }} ({{ $lt->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="adj_year" class="font-weight-bold text-sm">Year <span class="text-danger">*</span></label>
                            <input type="number" name="year" id="adj_year" class="form-control form-control-sm font-monospace font-weight-bold" value="{{ date('Y') }}" required>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="adjustment_amount" class="font-weight-bold text-sm">Adjustment (Days) <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.5" name="adjustment_amount" id="adjustment_amount" class="form-control font-monospace font-weight-bold" placeholder="e.g. +2 or -1.5" required>
                            <div class="input-group-append">
                                <span class="input-group-text">days</span>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-1">Use positive numbers to add leave, negative numbers to deduct.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="adj_reason" class="font-weight-bold text-sm text-danger">Adjustment Reason (Mandatory Audit Log) <span class="text-danger">*</span></label>
                        <textarea name="reason" id="adj_reason" rows="2" class="form-control form-control-sm" placeholder="Reason for manual adjustment (e.g. Special management grant, compensatory off, correction...)" required minlength="5"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-4 font-weight-bold text-dark">Save Adjustment</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: Upload Document -->
<div class="modal fade" id="docModal" tabindex="-1" role="dialog" aria-labelledby="docModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.document.upload', $employee->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="docModalLabel">
                        <i class="fas fa-file-upload mr-2"></i> Upload Verification Document
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label for="document_type" class="font-weight-bold text-sm">Document Type <span class="text-danger">*</span></label>
                        <select name="document_type" id="document_type" class="form-control" required>
                            <option value="">Select Document Label</option>
                            <option value="ID Proof (Aadhar/PAN)">ID Proof (Aadhar/PAN)</option>
                            <option value="Academic Qualification Degree">Academic Qualification Degree</option>
                            <option value="Experience Certificate">Experience Certificate</option>
                            <option value="Joining Agreement / Contract">Joining Agreement / Contract</option>
                            <option value="Other Certification">Other Certification</option>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="file" class="font-weight-bold text-sm">Choose File <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="file" class="form-control-file border p-2 rounded" required>
                        <small class="text-muted d-block mt-1">Supported formats: PDF, PNG, JPG (Max: 5MB)</small>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">Upload Document</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Delete Employee Confirmation -->
@can('employees.delete')
<div class="modal fade" id="deleteEmployeeModal" tabindex="-1" role="dialog" aria-labelledby="deleteEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.destroy', $employee->id) }}" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deleteEmployeeModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Employee Record?
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-3">
                        Are you sure you want to delete the following staff profile?
                    </p>
                    <div class="p-3 bg-light rounded border mb-3">
                        <h6 class="font-weight-bold text-dark mb-1">{{ $employee->full_name }}</h6>
                        <div class="text-xs text-muted">
                            <span><strong>Employee ID:</strong> {{ $employee->user->employee_id }}</span> • 
                            <span><strong>Designation:</strong> {{ $employee->designation->name ?? 'Staff' }}</span>
                        </div>
                    </div>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-info-circle mr-1"></i>
                        This action will soft-delete the employee profile and automatically deactivate their system login account.
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Delete Employee
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: One-Time Credentials Confirmation Card -->
@php
    $credData = session('new_employee_credentials') ?: session('password_reset_credentials');
@endphp
@if($credData)
<div class="modal fade" id="credentialsModal" tabindex="-1" role="dialog" aria-labelledby="credentialsModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title font-weight-bold" id="credentialsModalLabel">
                    <i class="fas fa-check-circle mr-2"></i> Employee Account Credentials
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" id="printableCredentials">
                <div class="text-center mb-3">
                    <h5 class="font-weight-bold text-dark mb-1">{{ $credData['full_name'] }}</h5>
                    <p class="text-xs text-muted mb-0">Official Login Credentials for Diagnostic Portal</p>
                </div>

                <div class="p-3 bg-light rounded border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="text-xs text-uppercase font-weight-bold text-muted">Employee ID (Username)</span>
                        <span class="font-weight-bold text-primary font-monospace" style="font-size: 1.1rem;" id="cred_employee_id">{{ $credData['employee_id'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-xs text-uppercase font-weight-bold text-muted">Login Password</span>
                        <span class="font-weight-bold text-dark font-monospace" style="font-size: 1.1rem;" id="cred_password">{{ $credData['temporary_password'] ?: '[Configured Manually]' }}</span>
                    </div>
                </div>

                <div class="alert alert-warning text-xs mb-0">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Important Security Note:</strong> Please record or share these credentials securely. The generated plaintext password cannot be retrieved once this window is closed.
                </div>
            </div>
            <div class="modal-footer bg-light justify-content-between">
                <div>
                    @if($credData['temporary_password'])
                        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold mr-1" id="copyCredBtn">
                            <i class="fas fa-copy mr-1"></i> Copy Credentials
                        </button>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                </div>
                <button type="button" class="btn btn-success btn-sm px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Modal: Issue / Replace ID Card -->
@can('employees.edit')
<div class="modal fade" id="generateIdCardModal" tabindex="-1" role="dialog" aria-labelledby="generateIdCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.idcard.generate', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="generateIdCardModalLabel">
                        <i class="fas fa-id-card mr-2"></i> {{ $activeCard ? 'Reissue / Replace Employee ID Card' : 'Issue Employee ID Card' }}
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded border mb-3">
                        <h6 class="font-weight-bold text-dark mb-1">{{ $employee->full_name }}</h6>
                        <div class="text-xs text-muted">
                            <span><strong>Employee ID:</strong> {{ $employee->user->employee_id }}</span> • 
                            <span><strong>Department:</strong> {{ $employee->department->name ?? 'Laboratory' }}</span>
                        </div>
                    </div>

                    @if($activeCard)
                        <div class="alert alert-warning text-xs mb-3">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Card Reissuance:</strong> Reissuing an ID card will refresh validity dates and generate a new secure QR verification token.
                        </div>
                    @endif

                    <div class="form-row">
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label for="card_issue_date" class="font-weight-bold text-sm">Issue Date</label>
                                <input type="date" name="issue_date" id="card_issue_date" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group mb-3">
                                <label for="card_expiry_date" class="font-weight-bold text-sm">Expiry Date</label>
                                <input type="date" name="expiry_date" id="card_expiry_date" class="form-control" value="{{ date('Y-m-d', strtotime('+3 years -1 day')) }}">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold shadow-sm">
                        <i class="fas fa-check-circle mr-1"></i> {{ $activeCard ? 'Reissue ID Card' : 'Generate ID Card' }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Regenerate QR Token -->
@if($activeCard)
<div class="modal fade" id="regenQrModal" tabindex="-1" role="dialog" aria-labelledby="regenQrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.idcard.regenerate_qr', $activeCard->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-warning text-dark py-3">
                    <h5 class="modal-title font-weight-bold" id="regenQrModalLabel">
                        <i class="fas fa-sync-alt mr-2"></i> Regenerate QR Verification Token
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to regenerate the QR verification token for employee <strong>{{ $employee->full_name }}</strong> ({{ $employee->user->employee_id }})?
                    </p>
                    <div class="alert alert-info text-xs mb-0">
                        <i class="fas fa-info-circle mr-1"></i>
                        The previous public verification token will be invalidated immediately. Any scanned copies of the older QR code will no longer validate as active.
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 font-weight-bold">
                        <i class="fas fa-sync-alt mr-1"></i> Regenerate Token
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Revoke ID Card -->
<div class="modal fade" id="revokeIdCardModal" tabindex="-1" role="dialog" aria-labelledby="revokeIdCardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form action="{{ route('employees.idcard.revoke', $activeCard->id) }}" method="POST">
            @csrf
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="revokeIdCardModalLabel">
                        <i class="fas fa-ban mr-2"></i> Revoke Employee ID Card
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-3">
                        Are you sure you want to revoke the active ID Card for <strong>{{ $employee->full_name }}</strong> ({{ $employee->user->employee_id }})?
                    </p>
                    <div class="form-group mb-0">
                        <label for="revoke_reason" class="font-weight-bold text-sm">Reason for Revocation <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="revoke_reason" class="form-control" placeholder="e.g. Card Lost, Employment Terminated, Damaged" required minlength="5">
                    </div>
                </div>
                <div class="modal-footer bg-light justify-content-between">
                    <button type="button" class="btn btn-secondary px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold">
                        <i class="fas fa-ban mr-1"></i> Revoke Card
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endcan

@endsection

@push('styles')
<style>
.profile-nav-tabs .nav-link {
    border-top: 3px solid transparent;
    color: #495057;
    transition: all 0.15s ease-in-out;
}
.profile-nav-tabs .nav-link:hover {
    color: #0066cc;
}
.profile-nav-tabs .nav-link.active {
    border-top: 3px solid #0066cc !important;
    color: #0066cc !important;
    background-color: #ffffff !important;
}
.info-tile {
    transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
}
.info-tile:hover {
    background-color: #f8fafc !important;
    border-color: #cbd5e1 !important;
}
.font-weight-500 { font-weight: 500; }
.font-weight-600 { font-weight: 600; }
.font-monospace { font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; }

/* Admin ID Card Portrait Preview (CR80 53.98mm x 85.60mm => 1 : 1.586) */
.admin-id-card-preview {
    width: 270px;
    height: 428px;
    border-radius: 12px;
    border: 1px solid #CBD5E1;
    background: linear-gradient(135deg, #CFE8F3 0%, #B7DDE8 100%) !important;
    position: relative;
    overflow: hidden;
}
.card-p-header {
    background: #F2C94C !important;
    color: #000000 !important;
    padding: 6px 10px;
    border-bottom: 1px solid rgba(0,0,0,0.06);
    display: flex;
    align-items: center;
}
.card-p-header-logo {
    width: 38px;
    height: 38px;
    background-color: #ffffff;
    border-radius: 50%;
    border: 1.5px solid #1E3A5F;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
    padding: 2px;
}
.card-p-header-logo img,
.card-p-header-logo svg {
    width: 100%;
    height: 100%;
    object-fit: contain;
}
.card-p-header-text {
    display: flex;
    flex-direction: column;
}
.card-p-header .card-p-title {
    font-size: 0.88rem;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0;
    line-height: 1.1;
    color: #000000 !important;
}
.card-p-header .card-p-sub {
    font-size: 0.60rem;
    color: #1E3A5F !important;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    font-weight: 700;
    margin-top: 1px;
}
.card-p-identity-strip {
    background: #1F7A4D !important;
    color: #FFFFFF !important;
    text-align: center;
    font-weight: 800;
    font-size: 0.65rem;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 3px 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.card-p-photo {
    width: 82px;
    height: 96px;
    margin: 6px auto 4px auto;
    border: 1px solid #CBD5E1;
    border-radius: 4px;
    overflow: hidden;
    background: #FFFFFF;
    padding: 0;
}
.card-p-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.card-p-name {
    font-size: 0.98rem;
    font-weight: 900;
    color: #B11226 !important;
    text-transform: uppercase;
    line-height: 1.1;
    margin-bottom: 2px;
    letter-spacing: 0.3px;
    text-shadow: 1px 1px 0px rgba(255,255,255,0.5);
}
.card-p-desig {
    font-size: 0.72rem;
    font-weight: 700;
    color: #1E3A5F !important;
    text-transform: uppercase;
    margin-bottom: 8px;
}
.card-p-grid {
    font-size: 0.74rem;
    padding: 0 16px;
}
.card-p-grid .d-flex {
    padding-top: 3.2px;
    padding-bottom: 3.2px;
}
.text-navy {
    color: #1E3A5F !important;
}
.card-p-footer-curve {
    position: absolute;
    bottom: 28px;
    left: -10%;
    width: 120%;
    height: 12px;
    background-color: #1F7A4D !important;
    border-top-left-radius: 50% 10px;
    border-top-right-radius: 50% 10px;
}
.card-p-footer {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 28px;
    background: #1F7A4D !important;
    color: #ffffff !important;
    text-align: center;
    padding: 3px 8px;
    font-size: 0.58rem;
    line-height: 1.25;
}
.card-p-footer .footer-line1 {
    color: #ffffff !important;
    font-weight: 500;
}
.card-p-footer .footer-line2 {
    color: #F2C94C !important;
    font-weight: 700;
}

@media print {
    body {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    body * {
        visibility: hidden;
    }
    .admin-id-card-preview,
    .admin-id-card-preview * {
        visibility: visible !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    #adminCardFront {
        display: block !important;
        position: relative !important;
        margin: 0 auto 10mm auto !important;
        page-break-after: always;
    }
    #adminCardBack {
        display: block !important;
        position: relative !important;
        margin: 0 auto !important;
        page-break-after: avoid;
    }
}
</style>
@endpush

@push('scripts')
<script>
function toggleAdminCardSide(side) {
    if (side === 'front') {
        $('#adminCardFront').fadeIn(150);
        $('#adminCardBack').hide();
        $('#adminBtnCardFront').addClass('btn-primary active').removeClass('btn-outline-primary');
        $('#adminBtnCardBack').addClass('btn-outline-primary').removeClass('btn-primary active');
    } else {
        $('#adminCardBack').fadeIn(150);
        $('#adminCardFront').hide();
        $('#adminBtnCardBack').addClass('btn-primary active').removeClass('btn-outline-primary');
        $('#adminBtnCardFront').addClass('btn-outline-primary').removeClass('btn-primary active');
    }
}
function showAdminCardSide(side) {
    toggleAdminCardSide(side);
}

function printEmployeeIdCard() {
    var frontHtml = $('#adminCardFront').html();
    var backHtml = $('#adminCardBack').html();
    
    var printWindow = window.open('', '_blank', 'width=700,height=900');
    if (!printWindow) {
        window.print();
        return;
    }
    
    printWindow.document.open();
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <title>{{ $employee->user->employee_id }} - ID Card Print</title>
            <style>
                @page {
                    size: 53.98mm 85.60mm portrait;
                    margin: 0;
                }
                * {
                    box-sizing: border-box;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }
                body {
                    margin: 0;
                    padding: 0;
                    background: #ffffff;
                    font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
                }
                .print-card {
                    width: 53.98mm;
                    height: 85.60mm;
                    border: 1px solid #CBD5E1;
                    border-radius: 4px;
                    background: #eef6fa !important;
                    position: relative;
                    overflow: hidden;
                    margin: 0 auto;
                    page-break-after: always;
                }
                .print-card:last-child {
                    page-break-after: avoid;
                }
                .card-p-header {
                    background: #F2C94C !important;
                    color: #000000 !important;
                    text-align: center;
                    padding: 2.2mm 2mm 1.8mm 2mm;
                }
                .card-p-header .card-p-title {
                    font-size: 8pt;
                    font-weight: 900;
                    text-transform: uppercase;
                    letter-spacing: 0.6px;
                    margin: 0;
                    line-height: 1.1;
                    color: #000000 !important;
                }
                .card-p-header .card-p-sub {
                    font-size: 4.8pt;
                    color: #1E3A5F !important;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    font-weight: 700;
                    margin-top: 0.5px;
                }
                .card-p-identity-strip {
                    background: #1F7A4D !important;
                    color: #ffffff !important;
                    text-align: center;
                    padding: 0.8mm 0;
                    font-weight: 800;
                    font-size: 5.2pt;
                    letter-spacing: 1.2px;
                    text-transform: uppercase;
                }
                .card-p-photo {
                    width: 19.5mm;
                    height: 23mm;
                    margin: 1mm auto;
                    border: 1px solid #CBD5E1;
                    border-radius: 3px;
                    overflow: hidden;
                    background: #ffffff;
                    padding: 0;
                }
                .card-p-photo img {
                    width: 100%;
                    height: 100%;
                    object-fit: cover;
                    display: block;
                }
                .card-p-name {
                    font-size: 8.5pt;
                    font-weight: 900;
                    color: #B11226 !important;
                    text-transform: uppercase;
                    line-height: 1.1;
                    margin-bottom: 0.5px;
                    text-align: center;
                }
                .card-p-desig {
                    font-size: 5.5pt;
                    font-weight: 700;
                    color: #1E3A5F !important;
                    text-transform: uppercase;
                    margin-bottom: 1.8mm;
                    letter-spacing: 0.3px;
                }
                .card-p-grid {
                    font-size: 5.4pt;
                    padding: 0 3.2mm;
                    width: 100%;
                }
                .d-flex {
                    display: flex;
                    justify-content: space-between;
                }
                .border-bottom {
                    border-bottom: 0.6px dotted rgba(30, 58, 95, 0.25);
                }
                .py-1 {
                    padding-top: 1.1px;
                    padding-bottom: 1.1px;
                }
                .text-navy { color: #1E3A5F !important; font-weight: 700; }
                .text-dark { color: #000000 !important; font-weight: 600; }
                .text-uppercase { text-transform: uppercase; }
                .font-monospace { font-family: monospace; }
                
                .back-sig-container {
                    margin-top: 0.8mm;
                    text-align: right;
                }
                .sig-img-wrap img {
                    max-height: 5mm;
                    max-width: 18mm;
                    object-fit: contain;
                }
                .sig-person-name {
                    font-size: 4.6pt;
                    font-weight: 800;
                    color: #000000 !important;
                    line-height: 1.1;
                }
                .sig-person-desig {
                    font-size: 3.8pt;
                    font-weight: 700;
                    color: #1E3A5F !important;
                    text-transform: uppercase;
                    border-top: 0.6px solid #6B6B6B;
                    padding-top: 0.3px;
                    margin-top: 0.3px;
                    display: inline-block;
                    min-width: 20mm;
                }
                
                .card-p-footer-curve {
                    position: absolute;
                    bottom: 5.5mm;
                    left: -10%;
                    width: 120%;
                    height: 2.2mm;
                    background-color: #1F7A4D !important;
                    border-top-left-radius: 50% 2mm;
                    border-top-right-radius: 50% 2mm;
                }
                .card-p-footer {
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    height: 5.5mm;
                    background: #1F7A4D !important;
                    color: #ffffff !important;
                    text-align: center;
                    padding: 0.6mm 2mm;
                    font-size: 4pt;
                    line-height: 1.2;
                }
                .card-p-footer .footer-line1 {
                    color: #ffffff !important;
                    font-weight: 500;
                }
                .card-p-footer .footer-line2 {
                    color: #F2C94C !important;
                    font-weight: 700;
                }
            </style>
        </head>
        <body>
            <div class="print-card">${frontHtml}</div>
            <div class="print-card">${backHtml}</div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(function() {
        printWindow.print();
        printWindow.close();
    }, 400);
}

$(document).ready(function() {
    // Show credentials modal automatically if session data is present
    @if($credData)
        $('#credentialsModal').modal('show');
    @endif

    // Generate secure password function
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

    // Toggle reset password modes
    $('input[name="password_mode"]').change(function() {
        if ($(this).val() === 'random') {
            $('#reset_manual_section').hide();
            $('#reset_random_section').show();
            if (!$('#reset_generated_password').val()) {
                $('#reset_generated_password').val(generateSecurePassword(12));
            }
        } else {
            $('#reset_random_section').hide();
            $('#reset_manual_section').show();
        }
    });

    $('#reset_regenerate_btn').click(function() {
        $('#reset_generated_password').val(generateSecurePassword(12));
    });

    // Toggle password eye icon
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

    // Copy credentials button
    $('#copyCredBtn').click(function() {
        const empId = $('#cred_employee_id').text().trim();
        const pwd = $('#cred_password').text().trim();
        const textToCopy = "Portal Login Credentials\nEmployee ID: " + empId + "\nPassword: " + pwd;
        navigator.clipboard.writeText(textToCopy).then(function() {
            alert('Credentials copied to clipboard!');
        });
    });
});
</script>
@endpush
