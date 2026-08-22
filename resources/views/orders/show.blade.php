@extends('layouts.app')

@section('title', 'Test Request Details')
@section('page-title')
    Test Request: {{ $order->order_number }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Test Requests</a></li>
    <li class="breadcrumb-item active">{{ $order->order_number }}</li>
@endsection

@section('content')
<div class="row">
    <!-- Header Patient Demo Card -->
    <div class="col-md-12 mb-4">
        <div class="card card-primary card-outline bg-white">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <span class="info-box-icon bg-light img-circle p-3" style="font-size: 2.2rem;"><i class="fas fa-user-injured text-primary"></i></span>
                    </div>
                    <div class="col">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="font-weight-bold mb-0">{{ $order->patient->name }}</h4>
                            @if(!in_array($order->status, ['released', 'cancelled']))
                                @can('orders.edit')
                                    <a href="{{ route('orders.edit', $order->id) }}" class="btn btn-sm btn-primary font-weight-bold shadow-sm">
                                        <i class="fas fa-edit mr-1"></i> Edit Request & Tests
                                    </a>
                                @endcan
                            @endif
                        </div>
                        <p class="text-muted mb-2">
                            <span class="badge badge-info mr-2">Patient ID: {{ $order->patient->patient_id }}</span>
                            <span>{{ ucfirst($order->patient->gender) }} ({{ $order->patient->getAgeDisplayOn($order->created_at) }})</span> | 
                            <span>Mobile: {{ $order->patient->mobile }}</span>
                        </p>
                        <div class="row text-sm">
                            <div class="col-sm-3 mb-1">
                                <strong>Referred By:</strong> {{ $order->referralPartner->name ?? 'Self / Direct' }}
                            </div>
                            <div class="col-sm-3 mb-1">
                                <strong>Secondary Referral:</strong> {{ $order->secondaryReferralPartner->name ?? 'None' }}
                            </div>
                            <div class="col-sm-3 mb-1">
                                <strong>Sample Collected At:</strong> {{ $order->collectionCentre->name ?? 'N/A' }}
                            </div>
                            <div class="col-sm-3 mb-1">
                                <strong>Request Status:</strong> 
                                @php
                                    $badge = 'secondary';
                                    if ($order->status === 'processing') $badge = 'info';
                                    if ($order->status === 'released') $badge = 'success';
                                    if ($order->status === 'cancelled') $badge = 'danger';
                                    if ($order->status === 'resulted') $badge = 'warning';
                                    if ($order->status === 'verified') $badge = 'primary';
                                @endphp
                                <span class="badge badge-{{ $badge }}">{{ ucfirst($order->status) }}</span>
                            </div>
                            <div class="col-sm-3 mt-2">
                                <strong>Test Registered On:</strong> {{ $order->registered_at ? $order->registered_at->format('d-M-Y h:i A') : $order->created_at->format('d-M-Y h:i A') }}
                            </div>
                            <div class="col-sm-3 mt-2">
                                <strong>Sample Collected On:</strong> {{ $order->sample_collected_at ? $order->sample_collected_at->format('d-M-Y h:i A') : ($order->registered_at ? $order->registered_at->format('d-M-Y h:i A') : $order->created_at->format('d-M-Y h:i A')) }}
                            </div>
                            <div class="col-sm-6 mt-2">
                                <strong>Created By:</strong> {{ $order->creator->name ?? 'System' }} on {{ $order->created_at->format('d-M-Y H:i') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Test List Card -->
    <div class="col-md-7">
        <div class="card card-outline card-success mb-4">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-vials mr-2"></i>Ordered Tests & Results Status</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Test Code</th>
                            <th>Test Name</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->orderTests as $ot)
                            <tr>
                                <td class="font-weight-bold">{{ $ot->test->test_code }}</td>
                                <td>{{ $ot->test->test_name }}</td>
                                <td><span class="badge badge-light border">{{ $ot->test->testDepartment->name ?? '—' }}</span></td>
                                <td>
                                    @php
                                        $lbl = 'secondary';
                                        if($ot->result_status === 'entered') $lbl = 'info';
                                        if($ot->result_status === 'submitted') $lbl = 'warning';
                                        if($ot->result_status === 'verified') $lbl = 'success';
                                        if($ot->result_status === 'correction_required') $lbl = 'danger';
                                    @endphp
                                    <span class="badge badge-{{ $lbl }}">{{ ucfirst($ot->result_status) }}</span>
                                </td>
                                <td class="font-weight-bold">₹{{ number_format($ot->price, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Billing details -->
        @if($order->invoice)
            <div class="card card-outline card-danger">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-file-invoice-dollar mr-2"></i>Invoice billing details: {{ $order->invoice->invoice_number }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 border-right">
                            <div class="d-flex justify-content-between mb-2"><span>Subtotal:</span><strong>₹{{ number_format($order->invoice->subtotal, 2) }}</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Discount Amount:</span><strong>₹{{ number_format($order->invoice->discount_amount, 2) }}</strong></div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2"><h5>Invoice Grand Total:</h5><h5 class="font-weight-bold text-success">₹{{ number_format($order->invoice->total, 2) }}</h5></div>
                        </div>
                        <div class="col-sm-6 pl-sm-4">
                            <div class="d-flex justify-content-between mb-2"><span>Amount Paid:</span><strong class="text-success">₹{{ number_format($order->invoice->amount_paid, 2) }}</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Balance Remaining:</span><strong class="text-danger">₹{{ number_format($order->invoice->amount_due, 2) }}</strong></div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2"><span>Payment Status:</span>
                                @php
                                    $lbl = 'danger';
                                    if($order->invoice->payment_status === 'partial') $lbl = 'warning';
                                    if($order->invoice->payment_status === 'paid') $lbl = 'success';
                                @endphp
                                <span class="badge badge-{{ $lbl }} px-3 py-1 font-weight-bold">{{ ucfirst($order->invoice->payment_status) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Right Side Actions & PDF release -->
    <div class="col-md-5">
        <!-- LIS Actions Card -->
        <div class="card card-outline card-warning mb-4">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-flask mr-2"></i>LIS Laboratory Workflows</h5>
            </div>
            <div class="card-body">
                @can('results.enter')
                    <a href="{{ route('results.entry') }}?order_id={{ $order->id }}" class="btn btn-warning btn-block mb-3 font-weight-bold text-dark">
                        <i class="fas fa-edit mr-2"></i> Enter Diagnostics Results
                    </a>
                @endcan
                @can('reports.verify')
                    <a href="{{ route('reports.verification') }}?order_id={{ $order->id }}" class="btn btn-primary btn-block mb-3 font-weight-bold">
                        <i class="fas fa-check-double mr-2"></i> Verify Diagnostic Results
                    </a>
                @endcan
            </div>
        </div>

        <!-- Generated Reports -->
        <div class="card card-outline card-info">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-info"><i class="fas fa-print mr-2"></i>Released Pathology Reports</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Version</th>
                            <th>Status</th>
                            <th>Release Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($order->reports as $report)
                            <tr>
                                <td class="font-weight-bold">Version {{ $report->version }}</td>
                                <td>
                                    @php
                                        $badge = 'success';
                                        if($report->status === 'superseded') $badge = 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $badge }}">{{ ucfirst($report->status) }}</span>
                                </td>
                                <td>{{ $report->released_at ? $report->released_at->format('d-M-Y H:i') : '-' }}</td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('reports.pdf', $order->id) }}" target="_blank" class="btn btn-xs btn-outline-info font-weight-bold mr-1" title="Print PDF">
                                            <i class="fas fa-print mr-1"></i> Print
                                        </a>
                                        <a href="{{ route('reports.pdf', $order->id) }}?action=download" class="btn btn-xs btn-outline-success font-weight-bold" title="Download PDF">
                                            <i class="fas fa-download mr-1"></i> Download
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">No report released yet for this order.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
