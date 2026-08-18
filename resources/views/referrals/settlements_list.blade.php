@extends('layouts.app')

@section('title', 'Referral Settlements')
@section('page-title', 'Referral Payout Settlements')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Partners</a></li>
    <li class="breadcrumb-item active">Settlements</li>
@endsection

@section('content')
<div class="row">
    <!-- Log Payout Form -->
    @can('referrals.manage')
        <div class="col-md-4">
            <div class="card card-primary card-outline shadow-sm" style="border-radius: 10px;">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-wallet mr-2 text-primary"></i>Record Payout Settlement</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('settlements.store') }}" method="POST" id="settlement-form">
                        @csrf
                        
                        <div class="form-group">
                            <label for="partner_id">Select Partner <span class="text-danger">*</span></label>
                            <select name="partner_id" id="partner_id" class="form-control select2" required>
                                <option value="">-- Choose Partner --</option>
                                @foreach($partners as $partner)
                                    @php
                                        $due = $partner->total_outstanding_due;
                                    @endphp
                                    <option value="{{ $partner->id }}" data-due="{{ $due }}">
                                        {{ $partner->name }} (Due: ₹{{ number_format($due, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="amount">Payout Amount (₹) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold">₹</span>
                                </div>
                                <input type="number" step="0.01" name="amount" id="amount" class="form-control font-weight-bold" required min="0.01" placeholder="0.00">
                            </div>
                            <small class="text-muted" id="amount-hint">Enter payment amount to auto-allocate (FIFO).</small>
                        </div>

                        <div class="form-group">
                            <label for="payment_method">Payment Mode <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-control" required>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer / NEFT</option>
                                <option value="UPI">UPI / GPay / PhonePe</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reference_number">Txn Reference ID / Cheque No.</label>
                            <input type="text" name="reference_number" id="reference_number" class="form-control" placeholder="Optional transaction ID">
                        </div>

                        <div class="form-group">
                            <label for="notes">Remarks / Notes</label>
                            <input type="text" name="notes" id="notes" class="form-control" placeholder="Payment notes...">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm" id="btn-submit">
                            <i class="fas fa-check-circle mr-1"></i> Post Settlement Payout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Settlement Payouts Log -->
    <div class="col-md-{{ auth()->user()->hasPermission('referrals.manage') ? '8' : '12' }}">
        <div class="card card-outline card-success shadow-sm" style="border-radius: 10px;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>Payout Transactions Log</h5>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm align-middle">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th>Settlement #</th>
                            <th>Date</th>
                            <th>Partner</th>
                            <th>Amount (₹)</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th>Ref No.</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($settlements as $settle)
                            <tr class="{{ $settle->isVoided() ? 'text-muted bg-light opacity-75' : '' }}">
                                <td class="font-weight-bold text-primary">{{ $settle->settlement_number ?? 'SET-' . str_pad($settle->id, 6, '0', STR_PAD_LEFT) }}</td>
                                <td class="text-nowrap">{{ $settle->settlement_date->format('d-M-Y') }}</td>
                                <td>
                                    <span class="font-weight-bold text-dark">{{ $settle->partner->name }}</span>
                                    <small class="text-muted d-block">{{ $settle->partner->partner_id }}</small>
                                </td>
                                <td class="font-weight-bold {{ $settle->isVoided() ? 'text-strikethrough text-muted' : 'text-success' }}">
                                    ₹{{ number_format($settle->amount, 2) }}
                                </td>
                                <td><span class="badge badge-light border">{{ strtoupper(str_replace('_', ' ', $settle->payment_method)) }}</span></td>
                                <td>
                                    @if($settle->isPosted())
                                        <span class="badge badge-success px-2 py-1">Posted</span>
                                    @else
                                        <span class="badge badge-danger px-2 py-1" title="{{ $settle->void_reason }}">Voided</span>
                                    @endif
                                </td>
                                <td>{{ $settle->reference_number ?? '—' }}</td>
                                <td class="text-center text-nowrap">
                                    <!-- Breakdown Modal Trigger -->
                                    <button type="button" class="btn btn-xs btn-outline-info font-weight-bold mr-1" data-toggle="modal" data-target="#breakdownModal{{ $settle->id }}" title="View Allocation Breakdown">
                                        <i class="fas fa-list-ul"></i> Items ({{ $settle->items->count() }})
                                    </button>

                                    <!-- Void Trigger (Only for posted) -->
                                    @can('referrals.manage')
                                        @if($settle->isPosted())
                                            <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold" data-toggle="modal" data-target="#voidModal{{ $settle->id }}" title="Void Settlement">
                                                <i class="fas fa-ban"></i> Void
                                            </button>
                                        @endif
                                    @endcan
                                </td>
                            </tr>

                            <!-- Breakdown Modal -->
                            <div class="modal fade" id="breakdownModal{{ $settle->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                <div class="modal-dialog modal-lg" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-light">
                                            <h6 class="modal-title font-weight-bold text-dark">
                                                <i class="fas fa-file-invoice-dollar mr-2 text-primary"></i>Allocation Breakdown — {{ $settle->settlement_number ?? 'Settlement #' . $settle->id }}
                                            </h6>
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body p-0">
                                            <div class="p-3 bg-white border-bottom d-flex justify-content-between">
                                                <div>
                                                    <strong>Partner:</strong> {{ $settle->partner->name }} ({{ $settle->partner->partner_id }})<br>
                                                    <strong>Settlement Date:</strong> {{ $settle->settlement_date->format('d-M-Y') }} | <strong>Mode:</strong> {{ strtoupper($settle->payment_method) }}
                                                </div>
                                                <div class="text-right">
                                                    <span class="text-muted">Total Disbursed:</span><br>
                                                    <h5 class="font-weight-bold text-success mb-0">₹{{ number_format($settle->amount, 2) }}</h5>
                                                </div>
                                            </div>

                                            <table class="table table-bordered table-sm mb-0 text-sm">
                                                <thead class="bg-light">
                                                    <tr>
                                                        <th>Order Number</th>
                                                        <th>Patient Name</th>
                                                        <th>Order Date</th>
                                                        <th class="text-right">Total Commission</th>
                                                        <th class="text-right">Allocated Payout</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($settle->items as $item)
                                                        <tr>
                                                            <td class="font-weight-bold text-primary">{{ $item->referral->labOrder->order_number ?? '—' }}</td>
                                                            <td>{{ $item->referral->labOrder->patient->name ?? '—' }}</td>
                                                            <td>{{ $item->referral->labOrder->created_at->format('d-M-Y') ?? '—' }}</td>
                                                            <td class="text-right font-weight-bold text-muted">₹{{ number_format($item->referral->commission_amount, 2) }}</td>
                                                            <td class="text-right font-weight-bold text-success">₹{{ number_format($item->allocated_amount, 2) }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="5" class="text-center text-muted py-3">No individual allocation items found for this record.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                                <tfoot class="bg-light font-weight-bold">
                                                    <tr>
                                                        <td colspan="4" class="text-right">Total Allocated:</td>
                                                        <td class="text-right text-success">₹{{ number_format($settle->items->sum('allocated_amount'), 2) }}</td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                        <div class="modal-footer py-2">
                                            <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Void Confirmation Modal -->
                            @can('referrals.manage')
                                @if($settle->isPosted())
                                    <div class="modal fade" id="voidModal{{ $settle->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                                        <div class="modal-dialog" role="document">
                                            <div class="modal-content">
                                                <form action="{{ route('settlements.void', $settle->id) }}" method="POST">
                                                    @csrf
                                                    <div class="modal-header bg-danger text-white">
                                                        <h6 class="modal-title font-weight-bold"><i class="fas fa-exclamation-triangle mr-2"></i>Void Settlement #{{ $settle->settlement_number }}</h6>
                                                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="text-danger font-weight-bold mb-2">Are you sure you want to void this settlement payout of ₹{{ number_format($settle->amount, 2) }}?</p>
                                                        <p class="text-muted text-sm mb-3">Voiding will reverse all allocations and re-open the outstanding payable balance on affected doctor referral orders.</p>
                                                        
                                                        <div class="form-group mb-0">
                                                            <label for="void_reason_{{ $settle->id }}" class="font-weight-bold text-dark">Reason for Voiding <span class="text-danger">*</span></label>
                                                            <textarea name="void_reason" id="void_reason_{{ $settle->id }}" class="form-control" rows="2" required placeholder="e.g. Wrong partner selected, incorrect amount, or duplicate entry..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer py-2">
                                                        <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-danger btn-sm font-weight-bold"><i class="fas fa-ban mr-1"></i> Confirm Void</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endcan
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No settlements recorded in the ledger.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#partner_id').change(function() {
        var selectedOpt = $(this).find('option:selected');
        var due = parseFloat(selectedOpt.data('due')) || 0;
        if (due > 0) {
            $('#amount').val(due.toFixed(2)).attr('max', due.toFixed(2));
            $('#amount-hint').html('Max payable outstanding due: <strong class="text-danger">₹' + due.toFixed(2) + '</strong>');
            $('#btn-submit').prop('disabled', false);
        } else {
            $('#amount').val('').removeAttr('max');
            if ($(this).val()) {
                $('#amount-hint').html('<strong class="text-success">No outstanding commission due for this partner.</strong>');
                $('#btn-submit').prop('disabled', true);
            } else {
                $('#amount-hint').text('Enter payment amount to auto-allocate (FIFO).');
                $('#btn-submit').prop('disabled', false);
            }
        }
    });

    $('#settlement-form').submit(function() {
        var btn = $('#btn-submit');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Processing Settlement...');
    });
});
</script>
@endpush
