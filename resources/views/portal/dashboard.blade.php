@extends('layouts.app')

@section('title', 'My Portal')
@section('page-title')
    Welcome, {{ $employee->full_name ?? Auth::user()->name }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item active">My Portal</li>
@endsection

@section('content')
<!-- Staff Banner card -->
<div class="card card-primary card-outline bg-white">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="img-circle elevation-2" alt="Staff Photo" style="width: 100px; height: 100px; object-fit: cover;">
            </div>
            <div class="col">
                <h4 class="font-weight-bold mb-1">{{ $employee->full_name ?? Auth::user()->name }}</h4>
                <p class="text-muted mb-2">
                    <span class="badge badge-info mr-2">{{ Auth::user()->employee_id }}</span>
                    <span>{{ $employee->designation->name ?? 'Staff Member' }}</span>
                </p>
                <div class="row">
                    <div class="col-sm-4">
                        <strong>Department:</strong> {{ $employee->department->name ?? 'N/A' }}
                    </div>
                    <div class="col-sm-4">
                        <strong>Employment:</strong> {{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}
                    </div>
                    <div class="col-sm-4">
                        <strong>Joining Date:</strong> {{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Info boxes / stats -->
<div class="row mt-4">
    <!-- Today Attendance -->
    <div class="col-md-4 col-sm-6 col-12">
        <div class="info-box bg-light">
            <span class="info-box-icon bg-success"><i class="fas fa-user-clock"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Today's Attendance</span>
                @php
                    $todayAttendance = \App\Models\Attendance::where('employee_id', $employee->id)
                        ->whereDate('date', date('Y-m-d'))
                        ->first();
                @endphp
                <span class="info-box-number">
                    @if($todayAttendance)
                        <span class="badge badge-{{ $todayAttendance->status->color }}">
                            {{ $todayAttendance->status->name }}
                        </span>
                        @if($todayAttendance->check_in)
                            <small class="d-block text-xs mt-1">In: {{ date('h:i A', strtotime($todayAttendance->check_in)) }}</small>
                        @endif
                    @else
                        <span class="text-muted">Not Marked</span>
                    @endif
                </span>
            </div>
        </div>
    </div>
    
    <!-- Leave balance -->
    <div class="col-md-4 col-sm-6 col-12">
        <div class="info-box bg-light">
            <span class="info-box-icon bg-info"><i class="fas fa-umbrella-beach"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Leave Balance</span>
                @php
                    $leaves = \App\Models\LeaveBalance::where('employee_id', $employee->id)
                        ->where('year', date('Y'))
                        ->get();
                    $remaining = 0;
                    foreach($leaves as $bal) {
                        $remaining += ($bal->allocated - $bal->used);
                    }
                @endphp
                <span class="info-box-number">{{ $remaining }} Days Remaining</span>
            </div>
        </div>
    </div>

    <!-- Active leaves requests -->
    <div class="col-md-4 col-sm-6 col-12">
        <div class="info-box bg-light">
            <span class="info-box-icon bg-warning"><i class="fas fa-plane-departure"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Pending Leaves</span>
                @php
                    $pendingLeaves = \App\Models\LeaveApplication::where('employee_id', $employee->id)
                        ->where('status', 'pending')
                        ->count();
                @endphp
                <span class="info-box-number">{{ $pendingLeaves }} Requests</span>
            </div>
        </div>
    </div>
</div>

<!-- Quick actions -->
<div class="row mt-4">
    <div class="col-md-6">
        <div class="card card-outline card-info">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-info"><i class="fas fa-external-link-alt mr-2"></i>My Portal Services</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-2">
                        <a href="{{ route('portal.profile') }}" class="btn btn-block btn-outline-info text-left py-3">
                            <i class="fas fa-id-card fa-2x mr-2 align-middle"></i> Profile
                        </a>
                    </div>
                    <div class="col-6 mb-2">
                        <a href="{{ route('portal.attendance') }}" class="btn btn-block btn-outline-success text-left py-3">
                            <i class="fas fa-calendar-alt fa-2x mr-2 align-middle"></i> Attendance
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('portal.leave') }}" class="btn btn-block btn-outline-primary text-left py-3">
                            <i class="fas fa-umbrella-beach fa-2x mr-2 align-middle"></i> Apply Leave
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('portal.idcard') }}" class="btn btn-block btn-outline-secondary text-left py-3">
                            <i class="fas fa-address-card fa-2x mr-2 align-middle"></i> ID Card
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
