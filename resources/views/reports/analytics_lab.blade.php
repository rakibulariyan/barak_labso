@extends('layouts.app')

@section('title', 'LIS Clinical Reports')
@section('page-title', 'LIS Laboratory Clinical Analytics')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Lab Analytics</li>
@endsection

@section('content')
<div class="row">
    <!-- Total count card -->
    <div class="col-md-4">
        <div class="card card-outline card-primary text-center py-4">
            <div class="card-body">
                <span class="info-box-icon bg-light img-circle p-3 mb-2" style="font-size: 2.5rem;"><i class="fas fa-flask text-primary"></i></span>
                <h3 class="font-weight-bold text-dark">{{ $totalTestsCount }}</h3>
                <h6 class="text-uppercase text-muted font-weight-bold text-xs" style="letter-spacing: 0.5px;">Total Diagnostic Tests Run</h6>
            </div>
        </div>
    </div>

    <!-- Status Breakdown card -->
    <div class="col-md-8">
        <div class="card card-outline card-success">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-success"><i class="fas fa-tasks mr-2"></i>LIS Test Status Breakdown</h6>
            </div>
            <div class="card-body p-0 text-sm">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Status Code</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Pending Entry</td>
                            <td class="font-weight-bold">{{ $statusBreakdown['pending'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td>Submitted for Review</td>
                            <td class="font-weight-bold text-warning">{{ $statusBreakdown['submitted'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td>Correction Requested</td>
                            <td class="font-weight-bold text-danger">{{ $statusBreakdown['correction_required'] ?? 0 }}</td>
                        </tr>
                        <tr>
                            <td>Verified & Released</td>
                            <td class="font-weight-bold text-success">{{ $statusBreakdown['verified'] ?? 0 }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- Department breakdown card -->
    <div class="col-md-12">
        <div class="card card-outline card-info">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-info"><i class="fas fa-chart-pie mr-2"></i>Department Breakdown Distribution</h6>
            </div>
            <div class="card-body p-0 text-sm">
                <table class="table table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Total Tests Performed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departmentBreakdown ?? $categoryBreakdown as $cat)
                            <tr>
                                <td class="font-weight-bold">{{ $cat->name }}</td>
                                <td class="font-weight-bold text-info">{{ $cat->total }} tests</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-3">No test data recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
