@extends('layouts.app')

@section('title', 'Collection')
@section('page-title', 'Collection')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
    <li class="breadcrumb-item active">Collection</li>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body">
            <form action="{{ route('payments.index') }}" method="GET" id="filter-form">
                <div class="row align-items-end">
                    <!-- Date Preset Select -->
                    <div class="col-md-3 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Date Range</label>
                        <select name="date_range" id="date_range" class="form-control select-custom">
                            <option value="today" {{ $dateRange == 'today' ? 'selected' : '' }}>Today</option>
                            <option value="yesterday" {{ $dateRange == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                            <option value="this_week" {{ $dateRange == 'this_week' ? 'selected' : '' }}>This Week</option>
                            <option value="this_month" {{ $dateRange == 'this_month' ? 'selected' : '' }}>This Month</option>
                            <option value="last_month" {{ $dateRange == 'last_month' ? 'selected' : '' }}>Last Month</option>
                            <option value="custom" {{ $dateRange == 'custom' ? 'selected' : '' }}>Custom Range</option>
                        </select>
                    </div>

                    <!-- Date From -->
                    <div class="col-md-2 col-sm-6 mb-3 custom-date-container" style="display: none;">
                        <label class="font-weight-bold text-muted small text-uppercase">Date From</label>
                        <input type="date" name="date_from" id="date_from" value="{{ $dateFromStr }}" class="form-control input-custom">
                    </div>

                    <!-- Date To -->
                    <div class="col-md-2 col-sm-6 mb-3 custom-date-container" style="display: none;">
                        <label class="font-weight-bold text-muted small text-uppercase">Date To</label>
                        <input type="date" name="date_to" id="date_to" value="{{ $dateToStr }}" class="form-control input-custom">
                    </div>

                    <!-- Payment Method -->
                    <div class="col-md-2 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Payment Method</label>
                        <select name="payment_method" class="form-control select-custom">
                            <option value="all" {{ $method == 'all' ? 'selected' : '' }}>All Methods</option>
                            <option value="cash" {{ $method == 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="online" {{ $method == 'online' ? 'selected' : '' }}>Online</option>
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="col-md-2 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Payment Status</label>
                        <select name="payment_status" class="form-control select-custom">
                            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="paid" {{ $status == 'paid' ? 'selected' : '' }}>Paid</option>
                            <option value="partial" {{ $status == 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending</option>
                        </select>
                    </div>

                    <!-- Search Input -->
                    <div class="col-md-3 col-sm-12 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Search</label>
                        <div class="input-group">
                            <input type="text" name="search" value="{{ $search }}" class="form-control input-custom" placeholder="Name, ID, Invoice, Ref...">
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary px-3 btn-custom-action"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 text-right">
                        <button type="submit" class="btn btn-primary font-weight-bold px-4 btn-custom-action mr-2">Apply Filters</button>
                        <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary font-weight-bold px-4 btn-custom-action">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Collection Statistics (KPI Cards) -->
    <div class="row mb-4">
        <!-- Total Collection -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm card-kpi py-2 border-left-total">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Collection</div>
                            <div class="h3 mb-0 font-weight-bold text-gray-800">₹{{ number_format($totalCollection, 2) }}</div>
                            <div class="text-muted text-xs mt-1">Cash + Online less Refunds</div>
                        </div>
                        <div class="col-auto">
                            <div class="icon-circle bg-primary-soft text-primary">
                                <i class="fas fa-wallet fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Online Collection -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm card-kpi py-2 border-left-online">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Online Collection</div>
                            <div class="h3 mb-0 font-weight-bold text-gray-800">₹{{ number_format($onlineCollection, 2) }}</div>
                            <div class="text-muted text-xs mt-1">Total received digitally</div>
                        </div>
                        <div class="col-auto">
                            <div class="icon-circle bg-success-soft text-success">
                                <i class="fas fa-globe fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cash Collection -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm card-kpi py-2 border-left-cash">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Cash Collection</div>
                            <div class="h3 mb-0 font-weight-bold text-gray-800">₹{{ number_format($cashCollection, 2) }}</div>
                            <div class="text-muted text-xs mt-1">Total received in hand</div>
                        </div>
                        <div class="col-auto">
                            <div class="icon-circle bg-info-soft text-info">
                                <i class="fas fa-money-bill-wave fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Balance -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-0 shadow-sm card-kpi py-2 border-left-pending">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Pending Balance</div>
                            <div class="h3 mb-0 font-weight-bold text-gray-800">₹{{ number_format($pendingBalance, 2) }}</div>
                            <div class="text-muted text-xs mt-1">Outstanding unpaid dues</div>
                        </div>
                        <div class="col-auto">
                            <div class="icon-circle bg-danger-soft text-danger">
                                <i class="fas fa-exclamation-circle fa-lg"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Collection Breakdown Summary Block -->
    <div class="row mb-4">
        <div class="col-md-4 col-sm-12">
            <div class="card shadow-sm border-0" style="border-radius: 12px; background-color: #fafbfc;">
                <div class="card-body py-3">
                    <h6 class="font-weight-bold text-dark mb-3 small text-uppercase" style="letter-spacing: 0.5px;">Collection Breakdown</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Cash:</span>
                        <span class="font-weight-bold text-dark">₹{{ number_format($cashCollection, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Online:</span>
                        <span class="font-weight-bold text-dark">₹{{ number_format($onlineCollection, 2) }}</span>
                    </div>
                    <hr class="my-2" style="border-top: 1px dashed #ddd;">
                    <div class="d-flex justify-content-between font-weight-bold">
                        <span class="text-dark">Total:</span>
                        <span class="text-primary text-md">₹{{ number_format($totalCollection, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Collection Transactions Table Card -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-list-alt mr-2 text-primary"></i>Collection Transactions Log</h5>
            <span class="badge badge-light-soft border px-3 py-2 font-weight-bold">{{ $payments->count() }} Transactions Found</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-sm" id="collection-table">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="border-top-0 pl-4 py-3">Date & Time</th>
                            <th class="border-top-0 py-3">Test Request ID</th>
                            <th class="border-top-0 py-3">Patient ID</th>
                            <th class="border-top-0 py-3">Patient Name</th>
                            <th class="border-top-0 py-3">Invoice</th>
                            <th class="border-top-0 py-3 text-right">Amount Collected</th>
                            <th class="border-top-0 py-3 text-center">Payment Method</th>
                            <th class="border-top-0 py-3">Reference</th>
                            <th class="border-top-0 py-3">Collected By</th>
                            <th class="border-top-0 py-3 text-center">Status</th>
                            <th class="border-top-0 pr-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $pay)
                            @php
                                $statusBadge = 'success';
                                $statusText = ucfirst($pay->status ?: 'completed');
                                if ($pay->status === 'pending') {
                                    $statusBadge = 'warning';
                                } elseif ($pay->status === 'failed') {
                                    $statusBadge = 'danger';
                                } elseif ($pay->status === 'cancelled') {
                                    $statusBadge = 'secondary';
                                } elseif ($pay->status === 'refunded') {
                                    $statusBadge = 'info';
                                }

                                $methodBadge = strtolower($pay->payment_method) === 'cash' ? 'info' : 'success';
                                $tz = \App\Services\PaymentService::getTimezone();
                                $formattedDate = $pay->created_at ? $pay->created_at->timezone($tz)->format('d-M-Y h:i A') : $pay->payment_date->format('d-M-Y');
                            @endphp
                            <tr>
                                <td class="pl-4 py-3 font-weight-bold text-muted">{{ $formattedDate }}</td>
                                <td class="font-weight-bold text-dark">{{ $pay->invoice->labOrder->order_number ?? '—' }}</td>
                                <td><span class="text-monospace text-xs bg-light border px-2 py-1 rounded">{{ $pay->invoice->patient->patient_id ?? '—' }}</span></td>
                                <td class="font-weight-bold text-dark">{{ $pay->invoice->patient->name ?? '—' }}</td>
                                <td><a href="#" class="font-weight-bold">{{ $pay->invoice->invoice_number ?? '—' }}</a></td>
                                <td class="text-right text-success font-weight-bold">₹{{ number_format($pay->amount, 2) }}</td>
                                <td class="text-center">
                                    <span class="badge badge-pill badge-{{ $methodBadge }} px-3 py-1 font-weight-bold text-xs" style="min-width: 70px;">
                                        {{ strtoupper($pay->payment_method) }}
                                    </span>
                                </td>
                                <td class="text-muted">{{ $pay->reference_number ?? '—' }}</td>
                                <td>{{ $pay->receiver->name ?? 'System' }}</td>
                                <td class="text-center">
                                    <span class="badge badge-{{ $statusBadge }} px-2 py-1 font-weight-bold text-xs" style="min-width: 60px;">
                                        {{ $statusText }}
                                    </span>
                                </td>
                                <td class="pr-4 text-center">
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary px-3 font-weight-bold btn-view-details"
                                            data-order-number="{{ $pay->invoice->labOrder->order_number ?? '' }}"
                                            data-patient-name="{{ $pay->invoice->patient->name ?? '' }}"
                                            data-patient-id="{{ $pay->invoice->patient->patient_id ?? '' }}"
                                            data-invoice-number="{{ $pay->invoice->invoice_number ?? '' }}"
                                            data-invoice-total="{{ number_format($pay->invoice->total ?? 0, 2) }}"
                                            data-amount-paid="{{ number_format($pay->invoice->amount_paid ?? 0, 2) }}"
                                            data-amount-due="{{ number_format($pay->invoice->amount_due ?? 0, 2) }}"
                                            data-current-collection="{{ number_format($pay->amount, 2) }}"
                                            data-payment-method="{{ strtoupper($pay->payment_method) }}"
                                            data-reference="{{ $pay->reference_number ?? '—' }}"
                                            data-received-by="{{ $pay->receiver->name ?? 'System' }}"
                                            data-created-at="{{ $formattedDate }}"
                                            data-history="{{ json_encode($pay->invoice->payments->map(fn($p) => ['date' => $p->created_at ? $p->created_at->timezone($tz)->format('d-M-Y h:i A') : $p->payment_date->format('d-M-Y'), 'amount' => number_format($p->amount, 2), 'method' => strtoupper($p->payment_method), 'reference' => $p->reference_number ?? '—', 'by' => $p->receiver->name ?? 'System'])) }}">
                                        View
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-5">
                                    <i class="fas fa-search-minus fa-3x mb-3 text-muted opacity-5"></i>
                                    <p class="mb-0 font-weight-bold">No collections found matching the selected filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Collection Details -->
<div class="modal fade" id="detailsModal" tabindex="-1" role="dialog" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-header bg-primary text-white py-3" style="border-radius: 14px 14px 0 0;">
                <h5 class="modal-title font-weight-bold" id="detailsModalLabel"><i class="fas fa-file-invoice-dollar mr-2"></i>Collection Transaction Details</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body p-4 bg-light-50">
                <div class="row">
                    <!-- Left Column: Primary Details -->
                    <div class="col-md-6 border-right">
                        <h6 class="font-weight-bold text-uppercase text-primary small mb-3" style="letter-spacing: 0.5px;">Transaction Details</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted font-weight-bold py-2 w-50">Test Request ID:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-order-number"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Patient ID:</td>
                                <td class="font-weight-bold text-dark py-2"><span class="text-monospace" id="modal-patient-id"></span></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Patient Name:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-patient-name"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Invoice No:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-invoice-number"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Collected By:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-received-by"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Collected Date & Time:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-created-at"></td>
                            </tr>
                        </table>
                    </div>

                    <!-- Right Column: Financial Dues breakdown -->
                    <div class="col-md-6 pl-md-4">
                        <h6 class="font-weight-bold text-uppercase text-primary small mb-3" style="letter-spacing: 0.5px;">Financial Dues Summary</h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted font-weight-bold py-2 w-50">Invoice Total:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-invoice-total"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Total Amount Paid:</td>
                                <td class="font-weight-bold text-success py-2" id="modal-amount-paid"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2 text-danger">Remaining Balance:</td>
                                <td class="font-weight-bold text-danger py-2" id="modal-amount-due"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2 border-top mt-2">Current Collection:</td>
                                <td class="font-weight-bold text-primary py-2 border-top mt-2" id="modal-current-collection"></td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold py-2">Payment Method:</td>
                                <td class="py-2"><span class="badge badge-pill badge-primary font-weight-bold px-3 py-1 text-xs" id="modal-payment-method"></span></td>
                            </tr>
                            <tr id="modal-reference-row">
                                <td class="text-muted font-weight-bold py-2">Reference ID:</td>
                                <td class="font-weight-bold text-dark py-2" id="modal-reference"></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Collection History Timeline -->
                <div class="row mt-4 pt-3 border-top">
                    <div class="col-12">
                        <h6 class="font-weight-bold text-uppercase text-primary small mb-3" style="letter-spacing: 0.5px;">Invoice Collection History (Partial Payments Log)</h6>
                        <div class="table-responsive border rounded bg-white">
                            <table class="table table-sm table-hover mb-0 text-sm">
                                <thead>
                                    <tr class="bg-light">
                                        <th class="py-2 font-weight-bold text-muted pl-3">Payment Date</th>
                                        <th class="py-2 font-weight-bold text-muted text-right">Amount</th>
                                        <th class="py-2 font-weight-bold text-muted text-center">Method</th>
                                        <th class="py-2 font-weight-bold text-muted">Reference</th>
                                        <th class="py-2 font-weight-bold text-muted pr-3">Collected By</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-history-tbody">
                                    <!-- Rendered dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-3 border-top">
                <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Professional dashboard styles */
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
    .card-kpi {
        border-radius: 12px;
        background: #fff;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .card-kpi:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;
    }
    .icon-circle {
        height: 48px;
        width: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .bg-primary-soft { background-color: rgba(0, 102, 204, 0.08); }
    .bg-success-soft { background-color: rgba(40, 167, 69, 0.08); }
    .bg-info-soft { background-color: rgba(23, 162, 184, 0.08); }
    .bg-danger-soft { background-color: rgba(220, 53, 69, 0.08); }
    
    .border-left-total { border-left: 4px solid var(--admin-primary, #0066cc) !important; }
    .border-left-online { border-left: 4px solid #28a745 !important; }
    .border-left-cash { border-left: 4px solid #17a2b8 !important; }
    .border-left-pending { border-left: 4px solid #dc3545 !important; }
    
    /* Table headers styling */
    #collection-table thead th {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.72rem;
        letter-spacing: 0.8px;
        border-bottom-width: 1px;
    }
    
    #collection-table tbody tr {
        transition: background-color 0.1s;
    }
    #collection-table tbody tr:hover {
        background-color: rgba(0,0,0,0.015);
    }
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Show/hide custom date range based on selector
    function handleDateRangeToggle() {
        let val = $('#date_range').val();
        if (val === 'custom') {
            $('.custom-date-container').slideDown(200);
        } else {
            $('.custom-date-container').slideUp(200);
        }
    }
    
    $('#date_range').change(handleDateRangeToggle);
    handleDateRangeToggle(); // run on load
    
    // View Details Modal dynamic rendering
    $('.btn-view-details').click(function() {
        let data = $(this).data();
        
        // Populate primary details
        $('#modal-order-number').text(data.orderNumber);
        $('#modal-patient-id').text(data.patientId);
        $('#modal-patient-name').text(data.patientName);
        $('#modal-invoice-number').text(data.invoiceNumber);
        $('#modal-received-by').text(data.receivedBy);
        $('#modal-created-at').text(data.createdAt);
        
        // Populate financial dues summary
        $('#modal-invoice-total').text('₹' + data.invoiceTotal);
        $('#modal-amount-paid').text('₹' + data.amountPaid);
        $('#modal-amount-due').text('₹' + data.amountDue);
        $('#modal-current-collection').text('₹' + data.currentCollection);
        $('#modal-payment-method').text(data.paymentMethod);
        $('#modal-reference').text(data.reference);
        
        if (data.reference === '—' || !data.reference) {
            $('#modal-reference-row').hide();
        } else {
            $('#modal-reference-row').show();
        }
        
        // Render history table
        let history = data.history;
        let tbodyHtml = '';
        if (history && history.length > 0) {
            history.forEach(item => {
                let badgeClass = item.method === 'CASH' ? 'badge-info' : 'badge-success';
                tbodyHtml += '<tr>' +
                    '<td class="py-2 pl-3 font-weight-bold text-muted">' + item.date + '</td>' +
                    '<td class="py-2 text-right font-weight-bold text-success">₹' + item.amount + '</td>' +
                    '<td class="py-2 text-center"><span class="badge badge-pill ' + badgeClass + ' px-2 py-0.5 font-weight-bold text-xs">' + item.method + '</span></td>' +
                    '<td class="py-2 text-muted">' + (item.reference || '—') + '</td>' +
                    '<td class="py-2 pr-3">' + item.by + '</td>' +
                '</tr>';
            });
        } else {
            tbodyHtml = '<tr><td colspan="5" class="text-center text-muted py-3">No payments logs found for this invoice.</td></tr>';
        }
        $('#modal-history-tbody').html(tbodyHtml);
        
        // Show modal
        $('#detailsModal').modal('show');
    });
});
</script>
@endpush
