<div class="table-responsive">
    <table class="table lis-table mb-0" id="partner-commissions-table">
        <thead>
            <tr>
                <th>Scope</th>
                <th>Commission Type</th>
                <th class="text-right">Configured Value</th>
                <th>Valid From</th>
                <th>Valid To</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rules as $rule)
                <tr>
                    <td>
                        <span class="font-weight-semibold text-dark">
                            {{ $rule->test?->test_name ?? 'All Laboratory Tests (Default)' }}
                        </span>
                    </td>
                    <td>
                        @if($rule->incentive_type === 'percentage')
                            <span class="lis-badge lis-badge-info">Percentage</span>
                        @else
                            <span class="lis-badge lis-badge-neutral">Fixed Amount</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold lis-mono text-dark">
                        @if($rule->incentive_type === 'percentage')
                            {{ rtrim(rtrim(number_format((float) $rule->incentive_value, 2), '0'), '.') }}%
                        @else
                            ₹{{ number_format((float) $rule->incentive_value, 2) }}
                        @endif
                    </td>
                    <td class="text-nowrap">
                        {{ $rule->valid_from ? \Carbon\Carbon::parse($rule->valid_from)->format('d M Y') : '—' }}
                    </td>
                    <td class="text-nowrap">
                        {{ $rule->valid_to ? \Carbon\Carbon::parse($rule->valid_to)->format('d M Y') : 'Ongoing' }}
                    </td>
                    <td class="text-center text-nowrap">
                        @if($rule->is_active)
                            <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Active</span>
                        @else
                            <span class="lis-badge lis-badge-neutral">Historical</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="fas fa-sliders-h fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No commission configurations recorded</div>
                        <div class="small">Commission rate rules configured for this partner will be listed here.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
