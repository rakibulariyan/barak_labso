@extends('layouts.app')

@section('title', 'Pathologist Dashboard')
@section('page-title', 'Pathologist Verification Portal')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<div class="row">
    <!-- Pending Verification -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-warning p-3" onclick="window.location='{{ route('reports.verification') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Pending Verification</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['pending_verification']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-microscope fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Requires Verification</span>
                <span class="card-update-time">Real-time</span>
            </div>
        </div>
    </div>

    <!-- Sent Back (Correction) -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-danger p-3" onclick="window.location='{{ route('reports.verification') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Sent Back (Correction)</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['corrections_requested']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-undo-alt fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Under Correction</span>
                <span class="card-update-time">In Progress</span>
            </div>
        </div>
    </div>

    <!-- Verified Today -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-success p-3" onclick="window.location='{{ route('reports.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Verified Today</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['approved_today']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-check-double fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Approved Today</span>
                <span class="card-update-time">Completed</span>
            </div>
        </div>
    </div>

    <!-- Reports Released Today -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-primary p-3" onclick="window.location='{{ route('reports.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Reports Released Today</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['released_today']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-file-pdf fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Released Reports</span>
                <span class="card-update-time">Released Status</span>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card card-warning card-outline">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-stethoscope mr-2"></i>Pathologist Review Center</h5>
            </div>
            <div class="card-body">
                <p>Click below to load the list of submitted results. You can review ranges, verify values, approve parameter reports, or request corrections with notes.</p>
                <a href="{{ route('reports.verification') }}" class="btn btn-warning btn-lg px-4 font-weight-bold">
                    <i class="fas fa-clipboard-check mr-2"></i> Go to Verification Queue
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
