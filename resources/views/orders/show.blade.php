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
                                <div>
                                    @can('orders.edit')
                                        <a href="{{ route('orders.edit', $order->id) }}" class="btn btn-sm btn-primary font-weight-bold shadow-sm mr-1">
                                            <i class="fas fa-edit mr-1"></i> Edit Request & Tests
                                        </a>
                                    @endcan
                                    @can('orders.cancel')
                                        <button type="button" class="btn btn-sm btn-danger font-weight-bold shadow-sm btn-cancel-order" data-id="{{ $order->id }}">
                                            <i class="fas fa-times mr-1"></i> Cancel Test(s)
                                        </button>
                                    @endcan
                                </div>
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
                                <td>
                                    <span class="{{ $ot->result_status === 'cancelled' ? 'text-muted text-decoration-line-through' : '' }}">
                                        {{ $ot->test->test_name }}
                                    </span>
                                </td>
                                <td><span class="badge badge-light border">{{ $ot->test->testDepartment->name ?? '—' }}</span></td>
                                <td>
                                    @php
                                        $isManual = ($ot->test && $ot->test->test_type === 'manual_external');
                                        $lbl = 'secondary';
                                        if($ot->result_status === 'entered') $lbl = 'info';
                                        if($ot->result_status === 'submitted') $lbl = 'warning';
                                        if($ot->result_status === 'verified') $lbl = 'success';
                                        if($ot->result_status === 'correction_required') $lbl = 'danger';
                                        if($ot->result_status === 'cancelled') $lbl = 'danger';
                                    @endphp
                                    @if($isManual && $ot->result_status === 'pending')
                                        <span class="badge badge-info" title="Manual / External Diagnostic Service">
                                            <i class="fas fa-file-medical-alt mr-1"></i> Awaiting Manual Report
                                        </span>
                                    @else
                                        <span class="badge badge-{{ $lbl }}">{{ ucfirst($ot->result_status) }}</span>
                                    @endif
                                    @if($ot->result_status === 'cancelled' && $ot->cancellation_reason)
                                        <small class="text-danger d-block mt-1 font-italic">{{ $ot->cancellation_reason }}</small>
                                    @endif
                                </td>
                                <td class="font-weight-bold {{ $ot->result_status === 'cancelled' ? 'text-muted text-decoration-line-through' : '' }}">
                                    ₹{{ number_format($ot->price, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Billing and Receipt details -->
        @if($order->invoice)
            @php
                $inv = $order->invoice;
                $isPaid = ($inv->amount_paid > 0);
                $receiptBtnTitle = $isPaid ? 'Money Receipt' : 'Statement';
                $receiptIcon = $isPaid ? 'fa-receipt' : 'fa-file-invoice';
            @endphp
            <div class="card card-outline card-success shadow-sm mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas {{ $receiptIcon }} mr-2 text-success"></i>Billing &amp; Receipt: {{ $inv->invoice_number }}
                    </h5>
                    <div class="card-tools mt-2 mt-sm-0">
                        <a href="{{ route('invoices.patientcopy', $inv->id) }}" target="_blank" class="btn btn-xs btn-outline-success font-weight-bold mr-1" title="Print {{ $receiptBtnTitle }}">
                            <i class="fas fa-print mr-1"></i> Print {{ $receiptBtnTitle }}
                        </a>
                        <a href="{{ route('invoices.patientcopy', $inv->id) }}?action=download" class="btn btn-xs btn-outline-info font-weight-bold mr-1" title="Download {{ $receiptBtnTitle }}">
                            <i class="fas fa-download mr-1"></i> Download {{ $receiptBtnTitle }}
                        </a>
                        <a href="{{ route('invoices.labcopy', $inv->id) }}" target="_blank" class="btn btn-xs btn-outline-secondary font-weight-bold" title="Print Lab Copy Slip">
                            <i class="fas fa-flask mr-1"></i> Lab Copy
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 border-right">
                            <div class="d-flex justify-content-between mb-2"><span>Subtotal:</span><strong>₹{{ number_format($inv->subtotal, 2) }}</strong></div>
                            @if($inv->discount_amount > 0)
                                <div class="d-flex justify-content-between mb-2"><span>Discount Amount:</span><strong class="text-danger">- ₹{{ number_format($inv->discount_amount, 2) }}</strong></div>
                            @endif
                            @if($inv->tax_amount > 0)
                                <div class="d-flex justify-content-between mb-2"><span>Tax:</span><strong>+ ₹{{ number_format($inv->tax_amount, 2) }}</strong></div>
                            @endif
                            <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                <h5>Grand Total:</h5>
                                <h5 class="font-weight-bold text-primary">₹{{ number_format($inv->total, 2) }}</h5>
                            </div>
                        </div>
                        <div class="col-sm-6 pl-sm-4">
                            <div class="d-flex justify-content-between mb-2"><span>Amount Received:</span><strong class="text-success">₹{{ number_format($inv->amount_paid, 2) }}</strong></div>
                            <div class="d-flex justify-content-between mb-2"><span>Outstanding Balance:</span><strong class="text-danger">₹{{ number_format($inv->amount_due, 2) }}</strong></div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2"><span>Payment Status:</span>
                                @php
                                    $lbl = 'danger';
                                    if($inv->payment_status === 'partial') $lbl = 'warning';
                                    if($inv->payment_status === 'paid') $lbl = 'success';
                                @endphp
                                <span class="badge badge-{{ $lbl }} px-3 py-1 font-weight-bold text-uppercase">{{ $inv->payment_status }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Payment & Discount Actions -->
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top flex-wrap">
                        <div class="mb-2 mb-sm-0">
                            @if($inv->amount_due > 0)
                                @can('billing.create')
                                    <button type="button" class="btn btn-sm btn-warning font-weight-bold text-dark mr-2 shadow-sm" data-toggle="modal" data-target="#orderPaymentModal">
                                        <i class="fas fa-hand-holding-usd mr-1"></i> Record Additional Payment
                                    </button>
                                @endcan
                            @endif

                            @can('billing.edit')
                                <button type="button" class="btn btn-sm btn-primary font-weight-bold mr-2 shadow-sm" data-toggle="modal" data-target="#orderDiscountModal">
                                    <i class="fas fa-percent mr-1"></i> {{ $inv->discount_amount > 0 ? 'Modify Discount' : 'Apply Discount' }}
                                </button>
                            @endcan
                        </div>
                        <div>
                            <button class="btn btn-sm btn-outline-secondary font-weight-bold mr-1" type="button" data-toggle="collapse" data-target="#orderPaymentHistory">
                                <i class="fas fa-history mr-1"></i> Payment History ({{ $inv->payments->count() }})
                            </button>
                            @if($inv->discountLogs && $inv->discountLogs->isNotEmpty())
                                <button class="btn btn-sm btn-outline-info font-weight-bold" type="button" data-toggle="collapse" data-target="#orderDiscountHistory">
                                    <i class="fas fa-tags mr-1"></i> Discount Log ({{ $inv->discountLogs->count() }})
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- Collapsible Payment History Table -->
                    <div class="collapse mt-3" id="orderPaymentHistory">
                        <div class="table-responsive bg-light p-2 border rounded">
                            <h6 class="font-weight-bold text-dark text-xs text-uppercase mb-2"><i class="fas fa-receipt mr-1 text-success"></i> Payment Transaction Records</h6>
                            <table class="table table-sm table-bordered mb-0 text-xs">
                                <thead class="bg-white">
                                    <tr>
                                        <th>Date</th>
                                        <th>Payment Method</th>
                                        <th>Ref / Txn No.</th>
                                        <th>Notes</th>
                                        <th class="text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($inv->payments as $pay)
                                        <tr>
                                            <td>{{ $pay->payment_date ? $pay->payment_date->format('d-M-Y h:i A') : $pay->created_at->format('d-M-Y h:i A') }}</td>
                                            <td class="font-weight-bold">{{ strtoupper($pay->payment_method) }}</td>
                                            <td>{{ $pay->reference_number ?: '-' }}</td>
                                            <td>{{ $pay->notes ?: '-' }}</td>
                                            <td class="text-right font-weight-bold text-success">₹{{ number_format($pay->amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-2">No payment transactions recorded.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Collapsible Discount Audit Log Table -->
                    @if($inv->discountLogs && $inv->discountLogs->isNotEmpty())
                        <div class="collapse mt-3" id="orderDiscountHistory">
                            <div class="table-responsive bg-light p-2 border rounded">
                                <h6 class="font-weight-bold text-dark text-xs text-uppercase mb-2"><i class="fas fa-history mr-1 text-info"></i> Discount Modification Audit Trail</h6>
                                <table class="table table-sm table-bordered mb-0 text-xs">
                                    <thead class="bg-white">
                                        <tr>
                                            <th>Date / Time</th>
                                            <th>Old Discount</th>
                                            <th>New Discount</th>
                                            <th>Payable Total</th>
                                            <th>Reason / Authorization</th>
                                            <th>Modified By</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($inv->discountLogs as $dlog)
                                            <tr>
                                                <td>{{ $dlog->created_at->format('d-M-Y h:i A') }}</td>
                                                <td>₹{{ number_format($dlog->old_discount_amount, 2) }} <small class="text-muted">({{ ucfirst($dlog->old_discount_type ?: 'flat') }})</small></td>
                                                <td class="font-weight-bold text-primary">₹{{ number_format($dlog->new_discount_amount, 2) }} <small class="text-muted">({{ ucfirst($dlog->new_discount_type ?: 'flat') }})</small></td>
                                                <td class="font-weight-bold">₹{{ number_format($dlog->new_total, 2) }}</td>
                                                <td>{{ $dlog->reason }}</td>
                                                <td>{{ $dlog->changer ? $dlog->changer->name : 'System' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Right Side Actions & PDF release -->
    <div class="col-md-5">
        <!-- LIS Actions Card -->
        @php
            $hasStructuredTests = $order->orderTests->where('result_status', '!=', 'cancelled')->contains(function($ot) {
                return $ot->test && $ot->test->test_type !== 'manual_external';
            });
            $hasManualTests = $order->orderTests->where('result_status', '!=', 'cancelled')->contains(function($ot) {
                return $ot->test && $ot->test->test_type === 'manual_external';
            });
        @endphp
        <div class="card card-outline card-warning mb-4">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-warning"><i class="fas fa-flask mr-2"></i>LIS Laboratory Workflows</h5>
            </div>
            <div class="card-body">
                @if($hasStructuredTests)
                    @can('results.enter')
                        <a href="{{ route('results.edit', $order->id) }}" class="btn btn-warning btn-block mb-3 font-weight-bold text-dark">
                            <i class="fas fa-edit mr-2"></i> Enter Diagnostics Results
                        </a>
                    @endcan
                    @can('reports.verify')
                        <a href="{{ route('reports.review', $order->id) }}" class="btn btn-primary btn-block mb-3 font-weight-bold">
                            <i class="fas fa-check-double mr-2"></i> Verify Diagnostic Results
                        </a>
                    @endcan
                @endif
                @if($hasManualTests)
                    <div class="alert alert-info py-2 px-3 mb-0 text-sm">
                        <i class="fas fa-file-medical-alt mr-1"></i>
                        <strong>Manual / External Service:</strong> Reports are handled externally and do not use structured parameter result entry.
                    </div>
                @endif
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

<!-- Cancel Test(s) Modal -->
<div class="modal fade" id="cancelTestsModal" tabindex="-1" role="dialog" aria-labelledby="cancelTestsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="cancelTestsModalLabel">
                    <i class="fas fa-times-circle mr-2"></i> Cancel Test(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="cancelTestsForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <!-- Order & Patient Summary -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Test Request:</span>
                            <span class="font-weight-bold text-dark" id="modal_order_number">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Patient:</span>
                            <span class="font-weight-bold text-dark" id="modal_patient_name">—</span>
                        </div>
                    </div>

                    <!-- Tests Selection List -->
                    <div class="form-group mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-0">Select Tests to Cancel</label>
                            <div>
                                <button type="button" class="btn btn-xs btn-outline-primary mr-1" id="modalSelectAllBtn">Select All</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="modalClearBtn">Clear Selection</button>
                            </div>
                        </div>

                        <div id="modal_tests_container" class="border rounded p-2" style="max-height: 220px; overflow-y: auto; background-color: #fafbfc;">
                            <div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading tests...</div>
                        </div>

                        <div class="d-flex flex-column mt-2">
                            <span class="text-xs font-weight-bold text-muted" id="modal_selected_counter">Selected: 0 of 0 tests</span>
                            <span class="text-xs text-danger font-weight-bold mt-1 d-none" id="modal_all_warning">You are about to cancel all tests in this request.</span>
                            <span class="text-xs text-warning text-dark font-weight-bold mt-1 d-none" id="modal_partial_warning"></span>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- Cancellation Reason (Mandatory) -->
                    <div class="form-group mb-3">
                        <label for="modal_cancellation_reason" class="font-weight-bold text-sm">
                            Cancellation Reason <span class="text-danger">*</span>
                        </label>
                        <select name="cancellation_reason" id="modal_cancellation_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Patient requested cancellation">Patient requested cancellation</option>
                            <option value="Duplicate registration">Duplicate registration</option>
                            <option value="Incorrect test/order">Incorrect test/order</option>
                            <option value="Sample not collected">Sample not collected</option>
                            <option value="Patient did not attend">Patient did not attend</option>
                            <option value="Payment issue">Payment issue</option>
                            <option value="Test unavailable">Test unavailable</option>
                            <option value="Registered by mistake">Registered by mistake</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="reason_error">Please select a cancellation reason.</div>
                    </div>

                    <!-- Reason Details (Required if Other) -->
                    <div class="form-group mb-0 d-none" id="reason_details_group">
                        <label for="modal_cancellation_details" class="font-weight-bold text-sm">
                            Reason Details <span class="text-danger" id="details_req_star">*</span>
                        </label>
                        <textarea name="cancellation_details" id="modal_cancellation_details" rows="2" class="form-control text-sm" placeholder="Please specify the cancellation reason..."></textarea>
                        <div class="invalid-feedback d-none" id="details_error">Reason details are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-arrow-left mr-1"></i> Back
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="modalConfirmBtn">
                        <i class="fas fa-times mr-1"></i> Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($order->invoice && $order->invoice->amount_due > 0)
<!-- Modal: Record Additional Payment -->
<div class="modal fade" id="orderPaymentModal" tabindex="-1" role="dialog" aria-labelledby="orderPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('invoices.pay', $order->invoice->id) }}" onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.innerHTML = '<i class=\'fas fa-spinner fa-spin mr-1\'></i> Processing...'; }">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-success text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="orderPaymentModalLabel">
                        <i class="fas fa-hand-holding-usd mr-2"></i>Record Additional Payment
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info border-left-info shadow-sm mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Receipt / Document No:</span>
                            <strong>{{ $order->invoice->invoice_number }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mt-1">
                            <span>Outstanding Balance:</span>
                            <strong class="text-danger font-weight-bold">₹{{ number_format($order->invoice->amount_due, 2) }}</strong>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="payment_amount" class="font-weight-bold text-sm">Payment Amount (₹) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" id="payment_amount" class="form-control" value="{{ $order->invoice->amount_due }}" max="{{ $order->invoice->amount_due }}" required min="0.01">
                    </div>
                    <div class="form-group">
                        <label for="order_payment_method" class="font-weight-bold text-sm">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" id="order_payment_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="online">Online</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="order_reference_number" class="font-weight-bold text-sm">Transaction / Reference No.</label>
                        <input type="text" name="reference_number" id="order_reference_number" class="form-control" placeholder="UPI ID, Card Txn ID, Chq No.">
                    </div>
                    <div class="form-group mb-0">
                        <label for="order_notes" class="font-weight-bold text-sm">Notes</label>
                        <input type="text" name="notes" id="order_notes" class="form-control" placeholder="Additional payment received at counter...">
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success px-4 font-weight-bold">
                        <i class="fas fa-check-circle mr-1"></i> Save Payment &amp; Update Receipt
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@if($order->invoice)
<!-- Modal: Apply / Modify Discount -->
<div class="modal fade" id="orderDiscountModal" tabindex="-1" role="dialog" aria-labelledby="orderDiscountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('orders.discount', $order->id) }}" id="applyDiscountForm">
            @csrf
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="orderDiscountModalLabel">
                        <i class="fas fa-percent mr-2"></i>Apply / Modify Discount
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <!-- Current Financial Summary -->
                    <div class="alert alert-light border shadow-sm mb-3 text-sm">
                        <div class="d-flex justify-content-between mb-1">
                            <span>Receipt / Order:</span>
                            <strong>{{ $order->order_number }} ({{ $order->invoice->invoice_number }})</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Test Subtotal:</span>
                            <strong id="modal_subtotal_text">₹{{ number_format($order->invoice->subtotal, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Current Discount:</span>
                            <span class="text-danger font-weight-bold" id="modal_curr_discount_text">- ₹{{ number_format($order->invoice->discount_amount, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Amount Already Received:</span>
                            <span class="text-success font-weight-bold" id="modal_paid_text">₹{{ number_format($order->invoice->amount_paid, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Current Outstanding:</span>
                            <span class="text-danger font-weight-bold" id="modal_due_text">₹{{ number_format($order->invoice->amount_due, 2) }}</span>
                        </div>
                    </div>

                    <!-- Discount Value & Type -->
                    <div class="form-group mb-3">
                        <label for="modal_discount_amount" class="font-weight-bold text-sm">Discount Value &amp; Type <span class="text-danger">*</span></label>
                        <div class="input-group">
                            @php
                                $defaultDiscountVal = $order->discount_type === 'percentage'
                                    ? ($order->total_amount > 0 ? round(($order->discount_amount / $order->total_amount) * 100, 2) : 0)
                                    : (float) $order->discount_amount;
                            @endphp
                            <input type="number" step="0.01" min="0" name="discount_amount" id="modal_discount_amount" class="form-control form-control-lg font-weight-bold text-center" value="{{ $defaultDiscountVal }}" required>
                            <div class="input-group-append">
                                <select name="discount_type" id="modal_discount_type" class="form-control form-control-lg font-weight-bold bg-light" style="max-width: 120px;">
                                    <option value="percentage" {{ $order->discount_type === 'percentage' ? 'selected' : '' }}>% Percent</option>
                                    <option value="flat" {{ $order->discount_type !== 'percentage' ? 'selected' : '' }}>₹ Flat</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Live Calculation Preview Card -->
                    <div class="card bg-light border p-3 mb-3">
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">Calculated Discount:</span>
                            <strong class="text-danger" id="preview_discount">- ₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-sm">
                            <span class="text-muted">New Grand Total:</span>
                            <strong class="text-primary font-weight-bold" id="preview_grand_total">₹0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between text-sm">
                            <span class="text-muted">New Outstanding Balance:</span>
                            <strong class="text-danger font-weight-bold" id="preview_balance_due">₹0.00</strong>
                        </div>

                        <!-- Overpayment / Refund Prompt -->
                        <div class="mt-2 pt-2 border-top d-none" id="overpayment_alert_box">
                            <div class="alert alert-warning mb-2 py-1 px-2 text-xs">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                <strong>Overpayment Notice:</strong> Patient has already paid more than the new grand total. Excess amount: <strong id="excess_amount_text">₹0.00</strong>.
                            </div>
                            <div class="custom-control custom-checkbox text-xs">
                                <input type="checkbox" class="custom-control-input" id="issue_refund_chk" name="issue_refund" value="1">
                                <label class="custom-control-label font-weight-bold text-dark" for="issue_refund_chk">
                                    Issue instant refund of <span id="refund_btn_amount">₹0.00</span> to patient
                                </label>
                            </div>
                            <div class="row mt-2 d-none" id="refund_fields_wrapper">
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

                    <!-- Reason / Justification -->
                    <div class="form-group mb-0">
                        <label for="modal_discount_reason" class="font-weight-bold text-sm">Reason / Authorization <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="modal_discount_reason" class="form-control" placeholder="e.g. Approved by Medical Director / Concession" required>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="btnSubmitDiscount">
                        <i class="fas fa-check-circle mr-1"></i> Apply &amp; Recalculate Receipt
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Live discount preview calculation in modal
    var subtotalAmount = {{ (float) ($order->invoice ? $order->invoice->subtotal : $order->total_amount) }};
    var amountPaidTotal = {{ (float) ($order->invoice ? $order->invoice->amount_paid : 0) }};

    function recalculateModalDiscount() {
        var rawVal = parseFloat($('#modal_discount_amount').val()) || 0;
        var dtype = $('#modal_discount_type').val();
        if (rawVal < 0) {
            rawVal = 0;
            $('#modal_discount_amount').val(0);
        }

        var calcDiscount = 0;
        if (dtype === 'percentage') {
            if (rawVal > 100) {
                rawVal = 100;
                $('#modal_discount_amount').val(100);
            }
            calcDiscount = (subtotalAmount * rawVal) / 100;
        } else {
            calcDiscount = rawVal;
        }

        calcDiscount = Math.min(calcDiscount, subtotalAmount);
        calcDiscount = Math.max(0, calcDiscount);

        var newTotal = Math.max(0, subtotalAmount - calcDiscount);
        var newDue = Math.max(0, newTotal - amountPaidTotal);

        $('#preview_discount').text('- ₹' + calcDiscount.toFixed(2));
        $('#preview_grand_total').text('₹' + newTotal.toFixed(2));
        $('#preview_balance_due').text('₹' + newDue.toFixed(2));

        if (amountPaidTotal > newTotal) {
            var excess = amountPaidTotal - newTotal;
            $('#excess_amount_text').text('₹' + excess.toFixed(2));
            $('#refund_btn_amount').text('₹' + excess.toFixed(2));
            $('#overpayment_alert_box').removeClass('d-none');
        } else {
            $('#overpayment_alert_box').addClass('d-none');
            $('#issue_refund_chk').prop('checked', false);
            $('#refund_fields_wrapper').addClass('d-none');
        }
    }

    $('#modal_discount_amount, #modal_discount_type').on('input keyup change', recalculateModalDiscount);
    $('#orderDiscountModal').on('shown.bs.modal', recalculateModalDiscount);

    $('#issue_refund_chk').change(function() {
        if ($(this).is(':checked')) {
            $('#refund_fields_wrapper').removeClass('d-none');
        } else {
            $('#refund_fields_wrapper').addClass('d-none');
        }
    });
    var currentTotalActive = 0;

    function updateSelectedCounters() {
        var checkedCount = $('#modal_tests_container input.modal-test-checkbox:checked').length;
        $('#modal_selected_counter').text('Selected: ' + checkedCount + ' of ' + currentTotalActive + ' tests');

        if (checkedCount === currentTotalActive && currentTotalActive > 0) {
            $('#modal_all_warning').removeClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        } else if (checkedCount > 0) {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').text('You are about to cancel ' + checkedCount + ' of ' + currentTotalActive + ' tests.').removeClass('d-none');
        } else {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        }
    }

    // Trigger Cancel Modal
    $(document).on('click', '.btn-cancel-order', function(e) {
        e.preventDefault();
        var orderId = $(this).data('id');
        var cancelUrl = "{{ url('orders') }}/" + orderId + "/cancel";
        var infoUrl = "{{ url('orders') }}/" + orderId + "/cancellation-info";

        $('#cancelTestsForm').attr('action', cancelUrl);
        $('#modal_order_number').text('Loading...');
        $('#modal_patient_name').text('Loading...');
        $('#modal_tests_container').html('<div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading tests...</div>');
        $('#modal_cancellation_reason').val('');
        $('#modal_cancellation_details').val('');
        $('#reason_details_group').addClass('d-none');
        $('#modal_all_warning').addClass('d-none');
        $('#modal_partial_warning').addClass('d-none');
        $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');

        $('#cancelTestsModal').modal('show');

        $.ajax({
            url: infoUrl,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                $('#modal_order_number').text(res.order_number);
                $('#modal_patient_name').text(res.patient_name + ' (ID: ' + res.patient_id + ')');

                var html = '';
                var activeCount = 0;

                if (res.tests && res.tests.length > 0) {
                    $.each(res.tests, function(i, t) {
                        var isEnabled = t.can_cancel;
                        if (isEnabled) activeCount++;

                        var statusBadge = '';
                        if (t.is_cancelled) {
                            statusBadge = '<span class="badge badge-danger float-right">Cancelled</span>';
                        } else if (t.is_verified) {
                            statusBadge = '<span class="badge badge-success float-right">Verified</span>';
                        } else {
                            statusBadge = '<span class="text-muted float-right">₹' + parseFloat(t.price).toFixed(2) + '</span>';
                        }

                        html += '<div class="custom-control custom-checkbox py-2 px-3 mb-1 bg-white border rounded test-item-row' + (!isEnabled ? ' opacity-75' : '') + '">' +
                                    '<input type="checkbox" name="order_test_ids[]" value="' + t.id + '" class="custom-control-input modal-test-checkbox" id="modal_test_' + t.id + '"' + (!isEnabled ? ' disabled' : '') + '>' +
                                    '<label class="custom-control-label font-weight-normal text-sm w-100' + (isEnabled ? ' cursor-pointer' : ' text-muted') + '" for="modal_test_' + t.id + '">' +
                                        '<strong>' + t.test_code + '</strong> — ' + t.test_name + ' ' +
                                        statusBadge +
                                    '</label>' +
                                '</div>';
                    });
                } else {
                    html = '<div class="text-center py-3 text-muted">No tests found for this order.</div>';
                }

                currentTotalActive = activeCount;
                $('#modal_tests_container').html(html);
                updateSelectedCounters();

                if (currentTotalActive === 0) {
                    $('#modalConfirmBtn').prop('disabled', true);
                    $('#modal_tests_container').append('<div class="alert alert-warning py-1 px-2 mt-2 mb-0 text-xs">All tests in this order are already cancelled or verified.</div>');
                }
            },
            error: function() {
                $('#modal_tests_container').html('<div class="text-center py-3 text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Failed to load tests.</div>');
            }
        });
    });

    $(document).on('change', '.modal-test-checkbox', function() {
        updateSelectedCounters();
    });

    $('#modalSelectAllBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox:not(:disabled)').prop('checked', true);
        updateSelectedCounters();
    });

    $('#modalClearBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox').prop('checked', false);
        updateSelectedCounters();
    });

    $('#modal_cancellation_reason').change(function() {
        var val = $(this).val();
        if (val === 'Other') {
            $('#reason_details_group').removeClass('d-none');
            $('#modal_cancellation_details').attr('required', true);
        } else {
            $('#reason_details_group').addClass('d-none');
            $('#modal_cancellation_details').removeAttr('required');
        }
        $('#reason_error').addClass('d-none');
    });

    // Form Submit Handler
    $('#cancelTestsForm').submit(function(e) {
        e.preventDefault();

        var checkedBoxes = $('#modal_tests_container input.modal-test-checkbox:checked');
        if (checkedBoxes.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Tests Selected',
                text: 'Please select at least one test to cancel.',
            });
            return false;
        }

        var reason = $('#modal_cancellation_reason').val();
        if (!reason) {
            $('#reason_error').removeClass('d-none');
            $('#modal_cancellation_reason').focus();
            return false;
        }

        if (reason === 'Other' && !$.trim($('#modal_cancellation_details').val())) {
            $('#details_error').removeClass('d-none');
            $('#modal_cancellation_details').focus();
            return false;
        }

        $('#modalConfirmBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Cancelling...');

        var formAction = $(this).attr('action');
        var formData = $(this).serialize();

        $.ajax({
            url: formAction,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#cancelTestsModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Cancelled Successfully',
                    text: response.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(function() {
                    window.location.reload();
                });
            },
            error: function(xhr) {
                $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');
                var msg = 'Failed to cancel test(s). Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Cancellation Failed',
                    text: msg,
                });
            }
        });
    });
});
</script>
<style>
.cursor-pointer { cursor: pointer; }
.opacity-75 { opacity: 0.65; }
</style>
@endpush
