@extends('layouts.app')

@section('title', 'Technician Dashboard')
@section('page-title', 'Laboratory Technician Portal')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<div class="row">
    <!-- Pending Result Entry -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-warning p-3" onclick="window.location='{{ route('results.entry') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Pending Result Entry</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['pending_results']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-edit fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Requires Entry</span>
                <span class="card-update-time">Real-time</span>
            </div>
        </div>
    </div>

    <!-- Correction Requests -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-danger p-3" onclick="window.location='{{ route('results.entry') }}?filter=corrections'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Correction Requests</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['corrections_requested']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-exclamation-circle fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Requires Revision</span>
                <span class="card-update-time">High Priority</span>
            </div>
        </div>
    </div>

    <!-- Submitted For Verification -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-primary p-3" onclick="window.location='{{ route('results.entry') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Submitted to Pathologist</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['submitted_results']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-check-circle fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Awaiting Review</span>
                <span class="card-update-time">Updated now</span>
            </div>
        </div>
    </div>

    <!-- Completed & Verified -->
    <div class="col-xl-3 col-md-6 col-12 mb-4">
        <div class="kpi-card gradient-success p-3" onclick="window.location='{{ route('results.entry') }}'">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="small font-weight-bold">Completed & Verified</span>
                    <h2 class="mb-1 font-weight-bold mt-1">{{ number_format($metrics['completed_results']) }}</h2>
                </div>
                <div class="kpi-icon"><i class="fas fa-clipboard-check fa-2x"></i></div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2" style="border-color: rgba(255,255,255,0.1) !important;">
                <span class="card-stat-change">Released Reports</span>
                <span class="card-update-time">Aggregated</span>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-flask mr-2"></i>Lab Entry Center</h5>
            </div>
            <div class="card-body">
                <p>Search order number or scan lab copy to quickly enter patient diagnostic values.</p>
                <a href="{{ route('results.entry') }}" class="btn btn-warning btn-block font-weight-bold">
                    <i class="fas fa-edit mr-2"></i> Enter Parameters Result
                </a>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-danger card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-exclamation-triangle mr-2"></i>Corrections Center</h5>
            </div>
            <div class="card-body">
                <p>Review parameter fields rejected by the pathologist for errors or re-run testing.</p>
                <a href="{{ route('results.entry') }}?filter=corrections" class="btn btn-danger btn-block font-weight-bold">
                    <i class="fas fa-history mr-2"></i> View Correction Logs
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
