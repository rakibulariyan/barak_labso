@extends('layouts.app')

@section('title', 'Referral History - ' . $partner->name)
@section('page-title', 'Referral Activity & Commission History')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Partners</a></li>
    <li class="breadcrumb-item active">{{ $partner->partner_id }} History</li>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Partner Overview Header Card -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-3 border-bottom">
                <div>
                    <h4 class="font-weight-bold text-dark mb-1">
                        <i class="fas fa-user-md text-primary mr-2"></i>{{ $partner->name }}
                        <span class="badge badge-light border ml-2 text-sm font-weight-normal">{{ $partner->type->name }}</span>
                        @if($partner->is_active)
                            <span class="badge badge-success text-xs font-weight-bold ml-1">Active</span>
                        @else
                            <span class="badge badge-secondary text-xs font-weight-bold ml-1">Inactive</span>
                        @endif
                    </h4>
                    <div class="text-muted small">
                        <span class="mr-3"><i class="fas fa-id-badge mr-1"></i><strong>ID:</strong> {{ $partner->partner_id }}</span>
                        @if($partner->contact_person)
                            <span class="mr-3"><i class="fas fa-user mr-1"></i><strong>Contact:</strong> {{ $partner->contact_person }}</span>
                        @endif
                        <span class="mr-3"><i class="fas fa-phone mr-1"></i><strong>Mobile:</strong> {{ $partner->mobile }}</span>
                        @if($partner->email)
                            <span class="mr-3"><i class="fas fa-envelope mr-1"></i><strong>Email:</strong> {{ $partner->email }}</span>
                        @endif
                    </div>
                </div>
                <div class="mt-2 mt-md-0">
                    <a href="{{ route('partners.statement', [$partner->id, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" target="_blank" class="btn btn-danger font-weight-bold px-3 btn-custom-action mr-2 shadow-sm">
                        <i class="fas fa-file-pdf mr-1"></i> Print Statement
                    </a>
                    @can('referrals.manage')
                        <a href="{{ route('partners.edit', $partner->id) }}" class="btn btn-outline-primary font-weight-bold px-3 btn-custom-action mr-2">
                            <i class="fas fa-cog mr-1"></i> Edit Configuration
                        </a>
                    @endcan
                    <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary font-weight-bold px-3 btn-custom-action">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Directory
                    </a>
                </div>
            </div>

            <!-- Metric Summary Cards -->
            <div class="row">
                <div class="col-xl-2 col-md-4 col-sm-6 mb-3 mb-xl-0">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Patients Referred</div>
                        <div class="h4 font-weight-bold text-dark mb-0">{{ $partner->patients_referred_count }}</div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-3 mb-xl-0">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Total Test Amount</div>
                        <div class="h4 font-weight-bold text-dark mb-0">₹{{ number_format($partner->total_test_amount, 2) }}</div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-3 mb-xl-0">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Commission Rate</div>
                        <div class="h4 font-weight-bold {{ $partner->has_commission_configured ? 'text-info' : 'text-muted' }} mb-0">
                            {{ $partner->commission_rate_display ?? 'Not Configured' }}
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-3 mb-xl-0">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Commission Accrued</div>
                        <div class="h4 font-weight-bold {{ $partner->has_commission_configured ? 'text-info' : 'text-muted' }} mb-0">
                            {{ $partner->has_commission_configured ? '₹' . number_format($partner->total_accrued_commission, 2) : '—' }}
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6 mb-3 mb-xl-0">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Settled Payouts</div>
                        <div class="h4 font-weight-bold {{ $partner->has_commission_configured ? 'text-success' : 'text-muted' }} mb-0">
                            {{ $partner->has_commission_configured ? '₹' . number_format($partner->total_settled_commission, 2) : '—' }}
                        </div>
                    </div>
                </div>
                <div class="col-xl-2 col-md-4 col-sm-6">
                    <div class="p-3 bg-light rounded text-center border">
                        <div class="text-xs text-uppercase font-weight-bold text-muted mb-1">Outstanding Due</div>
                        <div class="h4 font-weight-bold {{ $partner->has_commission_configured ? ($partner->total_outstanding_due > 0 ? 'text-danger' : 'text-success') : 'text-muted' }} mb-0">
                            {{ $partner->has_commission_configured ? '₹' . number_format($partner->total_outstanding_due, 2) : '—' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body">
            <form action="{{ route('partners.history', $partner->id) }}" method="GET" id="history-filter-form">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6 col-sm-12 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Search Patient / Order</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control input-custom" placeholder="Patient name, ID, order #...">
                    </div>
                    <div class="col-lg-2 col-md-3 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">From Date</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control input-custom">
                    </div>
                    <div class="col-lg-2 col-md-3 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">To Date</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control input-custom">
                    </div>
                    <div class="col-lg-2 col-md-4 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Settlement Status</label>
                        <select name="status" class="form-control select-custom">
                            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="partially_settled" {{ $status == 'partially_settled' ? 'selected' : '' }}>Partially Settled</option>
                            <option value="settled" {{ $status == 'settled' ? 'selected' : '' }}>Settled</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-8 col-sm-12 mb-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary font-weight-bold btn-custom-action px-3 mr-2">Apply</button>
                        <a href="{{ route('partners.history', $partner->id) }}" class="btn btn-outline-secondary font-weight-bold btn-custom-action px-3 mr-2">Reset</a>
                        <a href="{{ route('partners.statement', [$partner->id, 'date_from' => $dateFrom, 'date_to' => $dateTo]) }}" target="_blank" class="btn btn-danger font-weight-bold btn-custom-action px-3" title="Print Statement PDF">
                            <i class="fas fa-print mr-1"></i> Print
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Referral Activity History Table -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-list mr-2 text-primary"></i>Referral Orders & Commission Log</h5>
            <span class="text-muted small">Showing {{ $orders->total() }} recorded orders</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-sm" id="history-table">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="border-top-0 pl-4 py-3">Date & Time</th>
                            <th class="border-top-0 py-3">Patient</th>
                            <th class="border-top-0 py-3">Order / Invoice</th>
                            <th class="border-top-0 py-3">Tests Performed</th>
                            <th class="border-top-0 py-3 text-right">Test Amount</th>
                            <th class="border-top-0 py-3 text-center">Commission Rate</th>
                            <th class="border-top-0 py-3 text-right">Commission Accrued</th>
                            <th class="border-top-0 pr-4 py-3 text-center">Settlement Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $order)
                            @php
                                $refRecord = $order->referrals->first();
                                $hasCommissionOnOrder = $refRecord && (float)$refRecord->commission_amount > 0;
                            @endphp
                            <tr>
                                <td class="pl-4 py-3 text-nowrap font-weight-500">
                                    {{ $order->created_at->format('d-M-Y') }}
                                    <div class="small text-muted font-weight-normal">{{ $order->created_at->format('h:i A') }}</div>
                                </td>
                                <td>
                                    <div class="font-weight-bold text-dark">{{ $order->patient->name }}</div>
                                    <div class="small text-muted font-weight-normal">
                                        {{ $order->patient->patient_id }} • {{ ucfirst($order->patient->gender) }}, {{ $order->patient->age ?? '—' }} yrs
                                    </div>
                                </td>
                                <td>
                                    <span class="font-weight-bold text-primary">{{ $order->order_number }}</span>
                                    @if($order->invoice)
                                        <div class="small text-muted font-weight-normal">Invoice: {{ $order->invoice->invoice_number }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="max-width: 250px;">
                                        @foreach($order->orderTests as $ot)
                                            <span class="badge badge-light border px-2 py-1 mb-1 font-weight-normal">{{ $ot->test->test_name }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-right font-weight-bold text-dark">
                                    ₹{{ number_format((float)$order->net_amount, 2) }}
                                </td>
                                <td class="text-center font-weight-bold">
                                    @if($hasCommissionOnOrder && (float)$order->net_amount > 0)
                                        @php
                                            $calcRate = round(((float)$refRecord->commission_amount / (float)$order->net_amount) * 100, 1);
                                        @endphp
                                        <span class="badge badge-info px-2 py-1 font-weight-bold">{{ $calcRate }}%</span>
                                    @elseif($partner->has_commission_configured && $partner->commission_rate_display)
                                        <span class="badge badge-info px-2 py-1 font-weight-bold">{{ $partner->commission_rate_display }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if($hasCommissionOnOrder)
                                        <span class="text-info">₹{{ number_format((float)$refRecord->commission_amount, 2) }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="pr-4 text-center">
                                    @if($hasCommissionOnOrder)
                                        @if($refRecord->settlement_status === 'settled')
                                            <span class="badge badge-pill badge-success px-2.5 py-1 font-weight-bold text-xs">Settled</span>
                                        @elseif($refRecord->settlement_status === 'partially_settled')
                                            <span class="badge badge-pill badge-warning px-2.5 py-1 font-weight-bold text-xs">Partially Settled</span>
                                        @else
                                            <span class="badge badge-pill badge-danger px-2.5 py-1 font-weight-bold text-xs">Pending</span>
                                        @endif
                                    @else
                                        <span class="badge badge-pill badge-light border px-2.5 py-1 font-weight-bold text-xs text-muted">No Commission</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-clipboard-list fa-3x mb-3 text-muted opacity-5"></i>
                                    <p class="mb-0 font-weight-bold">No referral orders found matching the filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('components.pagination', ['paginator' => $orders, 'itemName' => 'referral orders'])
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .select-custom, .input-custom {
        border-radius: 8px;
        height: 38px;
        border: 1px solid #ced4da;
        box-shadow: none !important;
        font-weight: 500;
        color: #495057;
    }
    .select-custom:focus, .input-custom:focus {
        border-color: var(--admin-primary);
    }
    .btn-custom-action {
        border-radius: 8px;
        font-weight: bold;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    #history-table thead th {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.72rem;
        letter-spacing: 0.8px;
        border-bottom-width: 1px;
    }
    #history-table tbody tr:hover {
        background-color: rgba(0,0,0,0.015);
    }
</style>
@endpush
