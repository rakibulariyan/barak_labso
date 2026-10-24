@extends('layouts.app')

@section('title', 'Invoices Directory')
@section('page-title', 'Billing Invoices Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Invoices</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-receipt mr-2 text-primary"></i>All Billing &amp; Receipts</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Receipt / Doc No.</th>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Total (₹)</th>
                    <th>Received (₹)</th>
                    <th>Balance Due (₹)</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    <tr>
                        <td class="font-weight-bold align-middle">{{ $inv->invoice_number }}</td>
                        <td class="align-middle">{{ $inv->labOrder->order_number }}</td>
                        <td class="align-middle font-weight-bold">{{ $inv->patient->name }}</td>
                        <td class="align-middle">₹{{ number_format($inv->total, 2) }}</td>
                        <td class="align-middle text-success font-weight-bold">₹{{ number_format($inv->amount_paid, 2) }}</td>
                        <td class="align-middle text-danger font-weight-bold">₹{{ number_format($inv->amount_due, 2) }}</td>
                        <td class="align-middle">
                            @php
                                $statusBadge = 'danger';
                                if($inv->payment_status === 'partial') $statusBadge = 'warning';
                                if($inv->payment_status === 'paid') $statusBadge = 'success';
                            @endphp
                            <span class="badge badge-{{ $statusBadge }} px-2 py-1 font-weight-bold text-uppercase">{{ $inv->payment_status }}</span>
                        </td>
                        <td class="align-middle">
                            @php
                                $isPaid = ($inv->amount_paid > 0);
                                $docBtnTitle = $isPaid ? 'Receipt' : 'Statement';
                                $docBtnIcon = $isPaid ? 'fa-receipt' : 'fa-file-invoice';
                                $docBtnClass = $isPaid ? 'btn-outline-success' : 'btn-outline-secondary';
                            @endphp
                            <!-- Print & Download Actions -->
                            <a href="{{ route('invoices.patientcopy', $inv->id) }}" target="_blank" class="btn btn-xs {{ $docBtnClass }} font-weight-bold" title="Print {{ $docBtnTitle }}">
                                <i class="fas {{ $docBtnIcon }} mr-1"></i> {{ $docBtnTitle }}
                            </a>
                            <a href="{{ route('invoices.patientcopy', $inv->id) }}?action=download" class="btn btn-xs btn-outline-info font-weight-bold ml-1" title="Download {{ $docBtnTitle }}">
                                <i class="fas fa-download mr-1"></i>
                            </a>
                            <a href="{{ route('invoices.labcopy', $inv->id) }}" target="_blank" class="btn btn-xs btn-outline-secondary font-weight-bold ml-1" title="Print Lab Copy Slip">
                                <i class="fas fa-flask mr-1"></i> Lab Copy
                            </a>
                            
                            @if($inv->amount_due > 0)
                                <button type="button" class="btn btn-xs btn-warning font-weight-bold text-dark ml-1 pay-btn" data-id="{{ $inv->id }}" data-due="{{ $inv->amount_due }}" data-toggle="modal" data-target="#payModal">
                                    <i class="fas fa-hand-holding-usd mr-1"></i> Collect
                                </button>
                            @endif

                            @if($inv->amount_paid > 0)
                                @can('billing.refund')
                                    <button type="button" class="btn btn-xs btn-danger font-weight-bold ml-1 refund-btn" data-id="{{ $inv->id }}" data-paid="{{ $inv->amount_paid }}" data-toggle="modal" data-target="#refundModal">
                                        <i class="fas fa-undo mr-1"></i> Refund
                                    </button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No invoices recorded in the system.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $invoices, 'itemName' => 'invoices'])
</div>

<!-- Modal: Collect Payment -->
<div class="modal fade" id="payModal" tabindex="-1" role="dialog" aria-labelledby="payModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="payForm" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="payModalLabel">Collect Outstanding Payment</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Outstanding Due: <strong class="text-danger" id="due_text">₹0.00</strong></p>
                    <div class="form-group">
                        <label for="amount">Collect Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="amount" class="form-control" required min="0.01">
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reference_number">Transaction Reference No.</label>
                        <input type="text" name="reference_number" id="reference_number" class="form-control" placeholder="UPI ID, Card Txn ID, Chq No.">
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <input type="text" name="notes" id="notes" class="form-control" placeholder="Collected during report collection, etc.">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning font-weight-bold text-dark">Record Payment</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Issue Refund -->
<div class="modal fade" id="refundModal" tabindex="-1" role="dialog" aria-labelledby="refundModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="refundForm" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title font-weight-bold" id="refundModalLabel"><i class="fas fa-undo mr-2"></i>Issue Refund Transaction</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">Maximum Refundable Amount: <strong class="text-success" id="paid_text">₹0.00</strong></p>
                    <div class="form-group">
                        <label for="refund_amount">Refund Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="refund_amount" class="form-control" required min="0.01">
                    </div>
                    <div class="form-group">
                        <label for="reason">Reason for Refund <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="reason" class="form-control" placeholder="Order cancellation, overpayment correction..." required>
                    </div>
                    <div class="form-group">
                        <label for="refund_method">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="refund_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-danger font-weight-bold">Approve Refund</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.pay-btn').click(function() {
        var id = $(this).data('id');
        var due = $(this).data('due');
        $('#payForm').attr('action', "{{ url('invoices') }}/" + id + "/pay");
        $('#due_text').text('₹' + parseFloat(due).toFixed(2));
        $('#amount').val(parseFloat(due).toFixed(2)).attr('max', due);
    });

    $('.refund-btn').click(function() {
        var id = $(this).data('id');
        var paid = $(this).data('paid');
        $('#refundForm').attr('action', "{{ url('invoices') }}/" + id + "/refund");
        $('#paid_text').text('₹' + parseFloat(paid).toFixed(2));
        $('#refund_amount').val(parseFloat(paid).toFixed(2)).attr('max', paid);
    });
});
</script>
@endpush
