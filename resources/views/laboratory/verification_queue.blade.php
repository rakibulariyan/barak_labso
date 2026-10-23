@extends('layouts.app')

@section('title', 'LIS Pathologist Verification Queue')
@section('page-title', 'LIS Pathologist Verification Queue')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Verification Queue</li>
@endsection

@section('content')
<div class="card card-outline card-warning">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-stethoscope mr-2 text-warning"></i>Awaiting Verification</h5>
        <div class="card-tools">
            <form action="{{ route('reports.verification') }}" method="GET" class="input-group input-group-sm" style="width: 250px;">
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
                    <th>Ordered Tests Awaiting</th>
                    <th>Referral Partner</th>
                    <th>Entry Date</th>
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
                                @if($ot->result_status === 'submitted')
                                    <span class="badge badge-warning border">{{ $ot->test->test_name ?? 'N/A' }}</span>
                                @endif
                            @endforeach
                        </td>
                        <td class="align-middle text-muted">{{ $ord->referralPartner->name ?? 'Direct' }}</td>
                        <td class="align-middle">{{ $ord->updated_at->format('d-M-Y H:i') }}</td>
                        <td class="align-middle">
                            <a href="{{ route('reports.review', $ord->id) }}" class="btn btn-xs btn-primary font-weight-bold">
                                <i class="fas fa-search mr-1"></i> Review & Verify
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No lab orders currently awaiting pathologist verification.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $orders, 'itemName' => 'orders'])
</div>
@endsection
