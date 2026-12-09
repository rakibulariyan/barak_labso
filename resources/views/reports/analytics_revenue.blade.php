@extends('layouts.app')

@section('title', 'Financial Analytics')
@section('page-title', 'Billing & Financial Reports')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Revenue Analytics</li>
@endsection

@section('content')
<!-- Financial Highlights Widgets -->
<div class="row">
    <div class="col-md-3 col-sm-6">
        <div class="card card-outline card-primary text-center py-3 mb-3">
            <div class="card-body p-2">
                <span class="d-block text-xs text-muted mb-1 font-weight-bold text-uppercase">Accrued Billing</span>
                <h4 class="font-weight-bold text-dark">₹{{ number_format($accruedBilling, 2) }}</h4>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 col-sm-6">
        <div class="card card-outline card-success text-center py-3 mb-3">
            <div class="card-body p-2">
                <span class="d-block text-xs text-muted mb-1 font-weight-bold text-uppercase">Net Collections</span>
                <h4 class="font-weight-bold text-success">₹{{ number_format($netCollections ?? $cashCollected, 2) }}</h4>
                @if(isset($onlineCollected))
                    <small class="text-muted">Cash: ₹{{ number_format($cashCollected, 2) }} | Online: ₹{{ number_format($onlineCollected, 2) }}</small>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="card card-outline card-danger text-center py-3 mb-3">
            <div class="card-body p-2">
                <span class="d-block text-xs text-muted mb-1 font-weight-bold text-uppercase">Total Outstanding Dues</span>
                <h4 class="font-weight-bold text-danger">₹{{ number_format($totalDues, 2) }}</h4>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="card card-outline card-warning text-center py-3 mb-3">
            <div class="card-body p-2">
                <span class="d-block text-xs text-muted mb-1 font-weight-bold text-uppercase">Total Clinic Expenses</span>
                <h4 class="font-weight-bold text-warning">₹{{ number_format($totalExpenses, 2) }}</h4>
            </div>
        </div>
    </div>
</div>

<!-- Net Operating Cash Flow banner -->
<div class="row mt-2">
    <div class="col-12">
        <div class="alert alert-{{ ($netCashFlow ?? $netProfit) >= 0 ? 'success' : 'danger' }} border-0 shadow-sm d-flex justify-content-between align-items-center">
            <h5 class="mb-0 font-weight-bold">
                <i class="fas fa-chart-line mr-2"></i> Net Operating Cash Flow (Net Collections minus Expenses)
            </h5>
            <h4 class="mb-0 font-weight-bold">₹{{ number_format($netCashFlow ?? $netProfit, 2) }}</h4>
        </div>
    </div>
</div>

<!-- Monthly summary list -->
<div class="card card-outline card-info mt-4">
    <div class="card-header bg-light">
        <h6 class="m-0 font-weight-bold text-info"><i class="fas fa-calendar-alt mr-2"></i>Monthly Net Collections Summary (By Payment Date)</h6>
    </div>
    <div class="card-body p-0 text-sm">
        <table class="table table-bordered mb-0">
            <thead>
                <tr>
                    <th>Collection Month</th>
                    <th>Net Collections Received</th>
                </tr>
            </thead>
            <tbody>
                @forelse($monthlyCollections as $monthData)
                    <tr>
                        <td class="font-weight-bold">{{ date('F Y', strtotime($monthData->month . '-01')) }}</td>
                        <td class="font-weight-bold text-success">₹{{ number_format($monthData->total, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="text-center text-muted py-3">No monthly transactions recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
