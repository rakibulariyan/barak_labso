@extends('layouts.app')

@section('title', 'Receptionist Dashboard')
@section('page-title', 'Reception Desk Operations')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<div class="row">
    <!-- Today's Patients -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-primary p-3" onclick="window.location='{{ route('registration.create') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Patients</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['today_patients']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-user-plus fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Register New</span>
                <span class="card-update-time">Real-time</span>
            </div>
        </div>
    </div>

    <!-- Today's Registrations -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-success p-3" onclick="window.location='{{ route('registration.create') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Registrations</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['today_orders']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-file-medical fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Intake / Billing</span>
                <span class="card-update-time">Updated now</span>
            </div>
        </div>
    </div>

    <!-- Today's Billing -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-warning p-3" onclick="window.location='{{ route('invoices.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Total Billing</span>
                    <h2 class="mb-1 font-weight-bold mt-1">₹{{ number_format($metrics['today_billing'], 2) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-file-invoice-dollar fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">View Invoices</span>
                <span class="card-update-time">Live Status</span>
            </div>
        </div>
    </div>

    <!-- Pending Invoices -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-danger p-3" onclick="window.location='{{ route('invoices.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Pending Payments</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ $metrics['pending_payments'] }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-hourglass-half fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Collect Balance</span>
                <span class="card-update-time">Requires Attention</span>
            </div>
        </div>
    </div>
</div>

<div class="row mt-2">
    <!-- Quick Actions -->
    <div class="col-md-6 mb-4">
        <div class="card card-outline card-primary h-100">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-tasks mr-2 text-primary"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3">
                        <a href="{{ route('registration.create') }}" class="quick-action-btn">
                            <i class="fas fa-user-plus text-primary"></i>
                            New Registration
                        </a>
                    </div>
                    <div class="col-6 mb-3">
                        <a href="{{ route('orders.index') }}" class="quick-action-btn">
                            <i class="fas fa-file-medical text-success"></i>
                            View Orders / List
                        </a>
                    </div>
                    <div class="col-12">
                        <a href="{{ route('patients.index') }}" class="quick-action-btn">
                            <i class="fas fa-search text-info"></i>
                            Search Patient Directory
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Release Center -->
    <div class="col-md-6 mb-4">
        <div class="card card-outline card-success h-100">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-clipboard-check mr-2 text-success"></i>Report Release Center</h5>
            </div>
            <div class="card-body d-flex flex-column justify-content-center align-items-center py-4">
                <h1 class="display-4 text-success font-weight-bold mb-2">{{ $metrics['reports_ready'] }}</h1>
                <p class="text-muted text-center mb-3">Signed and Released Pathology Reports Available in System</p>
                <a href="{{ route('reports.index') }}" class="btn btn-success font-weight-bold px-4 py-2 mt-2">
                    <i class="fas fa-print mr-2"></i> Print Final Reports
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
