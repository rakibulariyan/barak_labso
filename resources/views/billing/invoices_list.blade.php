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

                            @can('billing.edit')
                                <button type="button" class="btn btn-xs btn-primary font-weight-bold ml-1 list-discount-btn" data-id="{{ $inv->id }}" data-subtotal="{{ $inv->subtotal }}" data-discount="{{ $inv->discount_amount }}" data-type="{{ $inv->discount_type ?: 'percentage' }}" data-paid="{{ $inv->amount_paid }}" data-due="{{ $inv->amount_due }}" data-invnum="{{ $inv->invoice_number }}" data-toggle="modal" data-target="#listDiscountModal" title="Apply or Modify Discount">
                                    <i class="fas fa-percent mr-1"></i> Discount
                                </button>
                            @endcan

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

<!-- Modal: Apply / Modify Discount -->
<div class="modal fade" id="listDiscountModal" tabindex="-1" role="dialog" aria-labelledby="listDiscountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="listDiscountForm" method="POST">
            @csrf
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="listDiscountModalLabel"><i class="fas fa-percent mr-2"></i>Apply / Modify Discount</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border shadow-sm mb-3 text-sm">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Invoice Number:</span>
                            <strong id="ld_inv_text">-</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Subtotal:</span>
                            <strong id="ld_subtotal_text">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Already Paid:</span>
                            <strong class="text-success" id="ld_paid_text">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Current Outstanding:</span>
                            <strong class="text-danger" id="ld_due_text">₹0.00</strong>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="ld_discount_amount" class="font-weight-bold text-sm">Discount Value &amp; Type <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" name="discount_amount" id="ld_discount_amount" class="form-control form-control-lg font-weight-bold text-center" value="0" required>
                            <div class="input-group-append">
                                <select name="discount_type" id="ld_discount_type" class="form-control form-control-lg font-weight-bold bg-light" style="max-width: 120px;">
                                    <option value="percentage">% Percent</option>
                                    <option value="flat">₹ Flat</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="card bg-light border p-3 mb-3">
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">Calculated Discount:</span>
                            <strong class="text-danger" id="ld_preview_discount">- ₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">New Grand Total:</span>
                            <strong class="text-primary font-weight-bold" id="ld_preview_total">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between text-sm">
                            <span class="text-muted">New Outstanding Balance:</span>
                            <strong class="text-danger font-weight-bold" id="ld_preview_balance">₹0.00</strong>
                        </div>

                        <div class="mt-2 pt-2 border-top d-none" id="ld_overpayment_box">
                            <div class="alert alert-warning mb-2 py-1 px-2 text-xs">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <strong>Overpayment Notice:</strong> Patient has paid more than the new grand total (<strong id="ld_excess_text">₹0.00</strong>).
                            </div>
                            <div class="custom-control custom-checkbox text-xs">
                                <input type="checkbox" class="custom-control-input" id="ld_issue_refund_chk" name="issue_refund" value="1">
                                <label class="custom-control-label font-weight-bold text-dark" for="ld_issue_refund_chk">
                                    Issue refund of <span id="ld_refund_val_text">₹0.00</span> to patient
                                </label>
                            </div>
                            <div class="row mt-2 d-none" id="ld_refund_fields">
                                <div class="col-6">
                                    <label class="text-xs font-weight-bold">Refund Method</label>
                                    <select name="refund_method" class="form-control form-control-sm">
                                        <option value="cash">Cash</option>
                                        <option value="online">Online</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="text-xs font-weight-bold">Ref / Txn No.</label>
                                    <input type="text" name="refund_reference" class="form-control form-control-sm" placeholder="Optional ref">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="ld_reason" class="font-weight-bold text-sm">Reason / Authorization <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="ld_reason" class="form-control" placeholder="e.g. Authorized by Billing Desk / Special concession" required>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-check-circle mr-1"></i> Apply &amp; Recalculate
                    </button>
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

    var currentSubtotal = 0;
    var currentPaid = 0;

    function recalcListDiscount() {
        var rawVal = parseFloat($('#ld_discount_amount').val()) || 0;
        var dtype = $('#ld_discount_type').val();
        if (rawVal < 0) {
            rawVal = 0;
            $('#ld_discount_amount').val(0);
        }

        var calcDiscount = 0;
        if (dtype === 'percentage') {
            if (rawVal > 100) {
                rawVal = 100;
                $('#ld_discount_amount').val(100);
            }
            calcDiscount = (currentSubtotal * rawVal) / 100;
        } else {
            calcDiscount = rawVal;
        }

        calcDiscount = Math.min(calcDiscount, currentSubtotal);
        calcDiscount = Math.max(0, calcDiscount);

        var newTotal = Math.max(0, currentSubtotal - calcDiscount);
        var newDue = Math.max(0, newTotal - currentPaid);

        $('#ld_preview_discount').text('- ₹' + calcDiscount.toFixed(2));
        $('#ld_preview_total').text('₹' + newTotal.toFixed(2));
        $('#ld_preview_balance').text('₹' + newDue.toFixed(2));

        if (currentPaid > newTotal) {
            var excess = currentPaid - newTotal;
            $('#ld_excess_text').text('₹' + excess.toFixed(2));
            $('#ld_refund_val_text').text('₹' + excess.toFixed(2));
            $('#ld_overpayment_box').removeClass('d-none');
        } else {
            $('#ld_overpayment_box').addClass('d-none');
            $('#ld_issue_refund_chk').prop('checked', false);
            $('#ld_refund_fields').addClass('d-none');
        }
    }

    $('.list-discount-btn').click(function() {
        var id = $(this).data('id');
        var invnum = $(this).data('invnum');
        currentSubtotal = parseFloat($(this).data('subtotal')) || 0;
        var currDiscount = parseFloat($(this).data('discount')) || 0;
        var dtype = $(this).data('type') || 'percentage';
        currentPaid = parseFloat($(this).data('paid')) || 0;
        var currDue = parseFloat($(this).data('due')) || 0;

        $('#listDiscountForm').attr('action', "{{ url('invoices') }}/" + id + "/discount");
        $('#ld_inv_text').text(invnum);
        $('#ld_subtotal_text').text('₹' + currentSubtotal.toFixed(2));
        $('#ld_paid_text').text('₹' + currentPaid.toFixed(2));
        $('#ld_due_text').text('₹' + currDue.toFixed(2));

        var initialInput = dtype === 'percentage'
            ? (currentSubtotal > 0 ? ((currDiscount / currentSubtotal) * 100).toFixed(2) : 0)
            : currDiscount.toFixed(2);

        $('#ld_discount_type').val(dtype);
        $('#ld_discount_amount').val(parseFloat(initialInput));
        $('#ld_reason').val('');

        recalcListDiscount();
    });

    $('#ld_discount_amount, #ld_discount_type').on('input keyup change', recalcListDiscount);

    $('#ld_issue_refund_chk').change(function() {
        if ($(this).is(':checked')) {
            $('#ld_refund_fields').removeClass('d-none');
        } else {
            $('#ld_refund_fields').addClass('d-none');
        }
    });
});
</script>
@endpush
