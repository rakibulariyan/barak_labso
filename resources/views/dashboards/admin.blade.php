@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Administrative & Operational Overview')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<!-- Info boxes -->
<!-- Info boxes -->
<div class="row">
    <!-- Today's Patients -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-primary p-3" onclick="window.location='{{ route('patients.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Patients</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['today_patients']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-user-injured fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Demographics Intake</span>
                <span class="card-update-time">Real-time</span>
            </div>
        </div>
    </div>

    <!-- Today's Orders -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-success p-3" onclick="window.location='{{ route('orders.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Lab Orders</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['today_orders']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-file-medical fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Diagnostics Queue</span>
                <span class="card-update-time">Just updated</span>
            </div>
        </div>
    </div>

    <!-- Today's Cash Collection -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-warning p-3" onclick="window.location='{{ route('invoices.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Today's Collection</span>
                    <h2 class="mb-1 font-weight-bold mt-1">₹{{ number_format($metrics['today_revenue'], 2) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-wallet fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Cash Revenue</span>
                <span class="card-update-time">Live Status</span>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-danger p-3" onclick="window.location='{{ route('inventory.items.index') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Low Stock Alerts</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ $metrics['low_stock_items'] }} Items</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-exclamation-triangle fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Requires Attention</span>
                <span class="card-update-time">Check Inventory</span>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- LIS Queue Card -->
    <div class="col-md-6">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-flask mr-2 text-primary"></i>LIS Laboratory Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6 mb-3 text-center border-right">
                        <h3 class="text-warning font-weight-bold">{{ $metrics['pending_results'] }}</h3>
                        <span class="text-muted">Pending Result Entry</span>
                    </div>
                    <div class="col-6 mb-3 text-center">
                        <h3 class="text-info font-weight-bold">{{ $metrics['pending_verification'] }}</h3>
                        <span class="text-muted">Pending Verification</span>
                    </div>
                </div>
                <div class="dropdown-divider"></div>
                <div class="text-center mt-3">
                    <h4 class="text-success font-weight-bold mb-1">{{ $metrics['reports_released'] }}</h4>
                    <span class="text-muted text-sm">Reports Released Today</span>
                </div>
            </div>
        </div>
    </div>

    <!-- HR Summary Card -->
    <div class="col-md-6">
        <div class="card card-success card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-users mr-2 text-success"></i>HR & Staff Status</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-4 text-center border-right">
                        <h3 class="text-success font-weight-bold">{{ $metrics['present_today'] }}</h3>
                        <span class="text-muted text-xs">Present Today</span>
                    </div>
                    <div class="col-4 text-center border-right">
                        <h3 class="text-danger font-weight-bold">{{ $metrics['absent_today'] }}</h3>
                        <span class="text-muted text-xs">Absent Today</span>
                    </div>
                    <div class="col-4 text-center">
                        <h3 class="text-primary font-weight-bold">{{ $metrics['on_leave'] }}</h3>
                        <span class="text-muted text-xs">On Leave</span>
                    </div>
                </div>
                <div class="dropdown-divider my-3"></div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Pending Staff Leave Requests:</span>
                    <span class="badge badge-warning px-3 py-2 font-weight-bold">{{ $metrics['pending_leaves'] }} Requests</span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Expenses Summary -->
    <div class="col-md-6">
        <div class="card card-danger card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-receipt mr-2 text-danger"></i>Expense Summary</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                    <span class="text-muted">Today's Total Expenses:</span>
                    <span class="font-weight-bold text-danger">₹{{ number_format($metrics['today_expenses'], 2) }}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted">This Month's Total Expenses:</span>
                    <span class="font-weight-bold text-danger">₹{{ number_format($metrics['monthly_expenses'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
