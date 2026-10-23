@extends('layouts.app')

@section('title', 'Pathology Reports Release Directory')
@section('page-title', 'Released Pathology Reports')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Reports Directory</li>
@endsection

@section('content')
<div class="card card-outline card-info">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-info"><i class="fas fa-print mr-2"></i>Released Reports Queue</h5>
        <div class="card-tools">
            <form action="{{ route('reports.index') }}" method="GET" class="input-group input-group-sm" style="width: 250px;">
                <input type="text" name="search" class="form-control float-right" placeholder="Search Patient/Request ID..." value="{{ $search }}">
                <div class="input-group-append">
                    <button type="submit" class="btn btn-default"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Age/Gender</th>
                    <th>Report Version</th>
                    <th>Verification Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $ord)
                    @php
                        $report = $ord->currentReport;
                    @endphp
                    <tr>
                        <td class="font-weight-bold align-middle">{{ $ord->order_number }}</td>
                        <td class="align-middle font-weight-bold">{{ $ord->patient->name ?? 'Unknown Patient' }}</td>
                        <td class="align-middle text-muted">{{ $ord->patient ? $ord->patient->getAgeDisplayOn($ord->created_at) : 'N/A' }} / {{ ucfirst($ord->patient->gender ?? '-') }}</td>
                        <td class="align-middle">
                            @if($report)
                                <span class="badge badge-success px-2 py-1 font-weight-bold">Version {{ $report->version }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="align-middle text-muted">{{ $report ? $report->released_at->format('d-M-Y H:i') : '-' }}</td>
                        <td class="align-middle">
                            @if($report)
                                <a href="{{ route('reports.pdf', $ord->id) }}" target="_blank" class="btn btn-xs btn-primary font-weight-bold text-white">
                                    <i class="fas fa-print mr-1"></i> Print Report
                                </a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No released reports found matching search queries.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $orders, 'itemName' => 'reports'])
</div>
@endsection
