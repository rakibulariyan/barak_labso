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
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-wallet mr-2 text-primary"></i>Record Payout Settlement</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('settlements.store') }}" method="POST">
                        @csrf
                        
                        <div class="form-group">
                            <label for="partner_id">Select Partner <span class="text-danger">*</span></label>
                            <select name="partner_id" id="partner_id" class="form-control" required>
                                <option value="">Select Partner</option>
                                @foreach($partners as $partner)
                                    @php
                                        $accrued = \App\Models\Referral::where('partner_id', $partner->id)->sum('commission_amount');
                                        $settled = \App\Models\ReferralSettlement::where('partner_id', $partner->id)->sum('amount');
                                        $due = max(0, $accrued - $settled);
                                    @endphp
                                    <option value="{{ $partner->id }}" data-due="{{ $due }}">
                                        {{ $partner->name }} (Due: ₹{{ number_format($due, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="amount">Payout Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" id="amount" class="form-control" required min="0.01">
                        </div>

                        <div class="form-group">
                            <label for="payment_method">Payment Mode <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-control" required>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer / NEFT</option>
                                <option value="UPI">UPI / GPay</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reference_number">Txn Reference ID / Cheque No.</label>
                            <input type="text" name="reference_number" id="reference_number" class="form-control">
                        </div>

                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <input type="text" name="notes" id="notes" class="form-control" placeholder="Remarks...">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold"><i class="fas fa-save mr-1"></i> Record Settlement Payout</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Settlement Payouts Log -->
    <div class="col-md-{{ auth()->user()->hasPermission('referrals.manage') ? '8' : '12' }}">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>Payout Transactions Log</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Settlement Date</th>
                            <th>Partner ID</th>
                            <th>Partner Name</th>
                            <th>Amount Paid (₹)</th>
                            <th>Payment Mode</th>
                            <th>Ref Number</th>
                            <th>Logged By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($settlements as $settle)
                            <tr>
                                <td class="font-weight-bold">{{ $settle->settlement_date->format('d-M-Y') }}</td>
                                <td>{{ $settle->partner->partner_id }}</td>
                                <td class="font-weight-bold">{{ $settle->partner->name }}</td>
                                <td class="text-success font-weight-bold">₹{{ number_format($settle->amount, 2) }}</td>
                                <td><span class="badge badge-light border">{{ strtoupper(str_replace('_', ' ', $settle->payment_method)) }}</span></td>
                                <td>{{ $settle->reference_number ?? '-' }}</td>
                                <td>{{ $settle->creator->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No settlements recorded in the ledger.</td>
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
        var due = selectedOpt.data('due');
        if (due) {
            $('#amount').val(parseFloat(due).toFixed(2)).attr('max', due);
        } else {
            $('#amount').val('').removeAttr('max');
        }
    });
});
</script>
@endpush
