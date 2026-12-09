@php
    $canManage = auth()->user()->can('referrals.manage');
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="settlements-outstanding-table">
        <thead>
            <tr>
                <th>Partner Name</th>
                <th>Partner ID</th>
                <th>Partner Type</th>
                <th class="text-right">Commission Accrued</th>
                <th class="text-right">Settled Amount</th>
                <th class="text-right">Outstanding Due</th>
                @if($canManage)
                    <th class="text-center">Action</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($duePartners as $dp)
                @php
                    $m = $dp->due_metrics ?? ['commission_accrued' => 0, 'settled_amount' => 0, 'outstanding_due' => 0];
                @endphp
                <tr>
                    <td class="font-weight-semibold text-dark">{{ $dp->name }}</td>
                    <td class="text-nowrap"><span class="lis-mono text-muted">{{ $dp->partner_id }}</span></td>
                    <td><span class="lis-badge lis-badge-neutral">{{ $dp->type?->name ?? 'Partner' }}</span></td>
                    <td class="text-right text-nowrap lis-mono">₹{{ number_format((float)$m['commission_accrued'], 2) }}</td>
                    <td class="text-right text-nowrap lis-mono text-success">₹{{ number_format((float)$m['settled_amount'], 2) }}</td>
                    <td class="text-right text-nowrap lis-mono font-weight-bold text-danger">₹{{ number_format((float)$m['outstanding_due'], 2) }}</td>
                    @if($canManage)
                        <td class="text-center text-nowrap">
                            <button type="button"
                                    class="btn btn-primary btn-xs font-weight-semibold px-2 py-1 js-pay-now-btn"
                                    data-partner-id="{{ $dp->id }}"
                                    data-partner-name="{{ $dp->name }}"
                                    data-partner-code="{{ $dp->partner_id }}">
                                <i class="fas fa-wallet mr-1" aria-hidden="true"></i> Pay Now
                            </button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canManage ? 7 : 6 }}" class="text-center py-5 text-muted">
                        <i class="fas fa-check-circle fa-2x mb-2 d-block text-success opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No outstanding commission dues</div>
                        <div class="small">All eligible referral commissions as of the selected period end date are settled.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
