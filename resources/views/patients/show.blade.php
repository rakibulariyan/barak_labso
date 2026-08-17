@extends('layouts.app')

@section('title', 'Patient History')
@section('page-title')
    Patient Profile: {{ $patient->name }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('patients.index') }}">Patients</a></li>
    <li class="breadcrumb-item active">{{ $patient->name }}</li>
@endsection

@section('content')
<div class="row">
    <!-- Demographic Card -->
    <div class="col-md-4">
        <div class="card card-primary card-outline py-3">
            <div class="card-body">
                <div class="text-center mb-3">
                    <span class="info-box-icon bg-light img-circle p-3" style="font-size: 3rem;"><i class="fas fa-user-injured text-primary"></i></span>
                </div>
                <h4 class="font-weight-bold text-center mb-1">{{ $patient->name }}</h4>
                <div class="text-center mb-3">
                    <span class="badge badge-info px-3 py-1 font-weight-bold">{{ $patient->patient_id }}</span>
                </div>
                
                <div class="dropdown-divider mb-3"></div>
                
                <p class="mb-2"><strong>Gender:</strong> <span class="float-right text-muted">{{ ucfirst($patient->gender) }}</span></p>
                <p class="mb-2"><strong>Age:</strong> <span class="float-right text-muted">{{ $patient->age_display }}</span></p>
                <p class="mb-2"><strong>DOB:</strong> <span class="float-right text-muted">{{ $patient->dob ? $patient->dob->format('d-M-Y') : 'N/A' }}</span></p>
                <p class="mb-2"><strong>Mobile:</strong> <span class="float-right text-muted">{{ $patient->mobile }}</span></p>
                <p class="mb-2"><strong>Email:</strong> <span class="float-right text-muted">{{ $patient->email ?? 'N/A' }}</span></p>
                <p class="mb-2"><strong>Blood Group:</strong> <span class="float-right text-muted">{{ $patient->blood_group ?? 'N/A' }}</span></p>
                <p class="mb-2"><strong>Emergency Contact:</strong> <span class="float-right text-muted">{{ $patient->emergency_contact ?? 'N/A' }}</span></p>
                <p class="mb-2"><strong>Address:</strong> <span class="d-block text-muted mt-1">{{ $patient->address ?? 'N/A' }}, {{ $patient->city ?? '-' }}, {{ $patient->state ?? '-' }}</span></p>
                
                <div class="dropdown-divider my-3"></div>
                <p class="mb-0 text-xs text-muted">Registered by {{ $patient->registrar->name }} on {{ $patient->created_at->format('d-M-Y H:i') }}</p>
            </div>
            @can('patients.edit')
                <div class="card-footer text-center">
                    <a href="{{ route('patients.edit', $patient->id) }}" class="btn btn-block btn-outline-primary"><i class="fas fa-edit mr-1"></i> Edit Profile</a>
                </div>
            @endcan
        </div>
    </div>

    <!-- History Tabs -->
    <div class="col-md-8">
        <div class="card card-primary card-outline card-tabs">
            <div class="card-header p-0 pt-1">
                <ul class="nav nav-tabs" id="history-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="orders-tab" data-toggle="pill" href="#orders" role="tab"><i class="fas fa-vials mr-1"></i> Lab Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="billing-tab" data-toggle="pill" href="#billing" role="tab"><i class="fas fa-file-invoice-dollar mr-1"></i> Invoices</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="history-tabs-content">
                    <!-- Orders Tab -->
                    <div class="tab-pane fade show active" id="orders" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Test Request History</h5>
                        <table class="table table-bordered table-striped text-sm">
                            <thead>
                                <tr>
                                    <th>Test Request ID</th>
                                    <th>Tests</th>
                                    <th>Status</th>
                                    <th>Net Amount</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($patient->labOrders as $ord)
                                    <tr>
                                        <td class="font-weight-bold">{{ $ord->order_number }}</td>
                                        <td>
                                            @foreach($ord->orderTests as $ot)
                                                <span class="badge badge-light border">{{ $ot->test->test_name }}</span>
                                            @endforeach
                                        </td>
                                        <td>
                                            @php
                                                $badge = 'secondary';
                                                if($ord->status === 'processing') $badge = 'info';
                                                if($ord->status === 'released') $badge = 'success';
                                                if($ord->status === 'cancelled') $badge = 'danger';
                                            @endphp
                                            <span class="badge badge-{{ $badge }}">{{ ucfirst($ord->status) }}</span>
                                        </td>
                                        <td class="font-weight-bold">₹{{ number_format($ord->net_amount, 2) }}</td>
                                        <td>{{ $ord->created_at->format('d-M-Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">No laboratory orders recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Invoices Tab -->
                    <div class="tab-pane fade" id="billing" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Invoices & Receipts</h5>
                        <table class="table table-bordered table-striped text-sm">
                            <thead>
                                <tr>
                                    <th>Invoice No.</th>
                                    <th>Subtotal</th>
                                    <th>Discount</th>
                                    <th>Total</th>
                                    <th>Amount Paid</th>
                                    <th>Balance Due</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($patient->invoices as $inv)
                                    <tr>
                                        <td class="font-weight-bold">{{ $inv->invoice_number }}</td>
                                        <td>₹{{ number_format($inv->subtotal, 2) }}</td>
                                        <td>₹{{ number_format($inv->discount_amount, 2) }}</td>
                                        <td class="font-weight-bold">₹{{ number_format($inv->total, 2) }}</td>
                                        <td class="text-success font-weight-bold">₹{{ number_format($inv->amount_paid, 2) }}</td>
                                        <td class="text-danger font-weight-bold">₹{{ number_format($inv->amount_due, 2) }}</td>
                                        <td>
                                            @php
                                                $statusBadge = 'danger';
                                                if($inv->payment_status === 'partial') $statusBadge = 'warning';
                                                if($inv->payment_status === 'paid') $statusBadge = 'success';
                                            @endphp
                                            <span class="badge badge-{{ $statusBadge }}">{{ ucfirst($inv->payment_status) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">No billing invoices recorded.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
