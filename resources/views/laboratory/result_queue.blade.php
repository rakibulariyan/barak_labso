@extends('layouts.app')

@section('title', 'LIS Result Entry Queue')
@section('page-title', 'LIS Result Entry Queue')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Result Entry</li>
@endsection

@section('content')
<!-- Filter tabs -->
<div class="row mb-3">
    <div class="col-12">
        <a href="{{ route('results.entry') }}" class="btn btn-sm {{ !$filter ? 'btn-primary' : 'btn-light border' }} px-3 font-weight-bold">
            <i class="fas fa-list mr-1"></i> All Pending Requests
        </a>
        <a href="{{ route('results.entry') }}?filter=corrections" class="btn btn-sm {{ $filter === 'corrections' ? 'btn-danger' : 'btn-light border' }} px-3 font-weight-bold ml-2">
            <i class="fas fa-exclamation-triangle mr-1"></i> Corrections Required
        </a>
        <a href="{{ route('results.entry') }}?filter=manual_external" class="btn btn-sm {{ $filter === 'manual_external' ? 'btn-info' : 'btn-light border' }} px-3 font-weight-bold ml-2">
            <i class="fas fa-file-medical-alt mr-1"></i> Manual / External Reports
        </a>
    </div>
</div>

<div class="card card-outline card-warning">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-keyboard mr-2 text-warning"></i>Active LIS Queue</h5>
        <div class="card-tools">
            <form action="{{ route('results.entry') }}" method="GET" class="input-group input-group-sm" style="width: 250px;">
                @if($filter)
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif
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
                    <th>Ordered Tests</th>
                    <th>Main Status</th>
                    <th>Incentive Partner</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $ord)
                    <tr>
                        <td class="font-weight-bold align-middle">{{ $ord->order_number }}</td>
                        <td class="align-middle font-weight-bold">{{ $ord->patient->name ?? 'Unknown Patient' }}</td>
                        <td class="align-middle text-muted">{{ $ord->patient ? $ord->patient->getAgeDisplayOn($ord->created_at) : 'N/A' }} / {{ ucfirst($ord->patient->gender ?? '-') }}</td>
                        <td class="align-middle">
                            @foreach($ord->orderTests as $ot)
                                @php
                                    $lbl = 'secondary';
                                    if($ot->result_status === 'submitted') $lbl = 'warning';
                                    if($ot->result_status === 'verified') $lbl = 'success';
                                    if($ot->result_status === 'correction_required') $lbl = 'danger';
                                    $isManual = ($ot->test && $ot->test->test_type === 'manual_external');
                                @endphp
                                @if($isManual)
                                    <span class="badge badge-info border" title="Manual / External Test: Awaiting Report">
                                        <i class="fas fa-file-medical-alt mr-1"></i>{{ $ot->test->test_code ?? 'N/A' }}
                                    </span>
                                @else
                                    <span class="badge badge-{{ $lbl }} border">{{ $ot->test->test_code ?? 'N/A' }}</span>
                                @endif
                            @endforeach
                        </td>
                        <td class="align-middle">
                            @php
                                $mainLbl = 'secondary';
                                if($ord->status === 'processing') $mainLbl = 'info';
                                if($ord->status === 'released') $mainLbl = 'success';
                            @endphp
                            <span class="badge badge-{{ $mainLbl }}">{{ ucfirst($ord->status) }}</span>
                        </td>
                        <td class="align-middle text-muted">{{ $ord->referralPartner->name ?? 'None' }}</td>
                        <td class="align-middle">
                            @php
                                $hasStructuredTests = $ord->orderTests->where('result_status', '!=', 'cancelled')->contains(function($ot) {
                                    return $ot->test && $ot->test->test_type !== 'manual_external';
                                });
                            @endphp
                            @if($hasStructuredTests)
                                <a href="{{ route('results.edit', $ord->id) }}" class="btn btn-xs btn-warning font-weight-bold">
                                    <i class="fas fa-keyboard mr-1"></i> Enter Results
                                </a>
                            @else
                                <span class="badge badge-light border text-muted px-2 py-1">
                                    <i class="fas fa-clock mr-1 text-info"></i> Awaiting Manual Report
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No active orders awaiting result entries.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $orders, 'itemName' => 'orders'])
</div>
@endsection
