@php
    $tz = \App\Services\PaymentService::getTimezone();
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="partner-settlements-table">
        <thead>
            <tr>
                <th>Voucher #</th>
                <th>Date &amp; Time</th>
                <th>Payment Mode</th>
                <th>Reference</th>
                <th class="text-center">Allocated Orders</th>
                <th class="text-right">Amount Settled</th>
                <th>Processed By</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($settlements as $settlement)
                @php
                    $localTime = $settlement->created_at->copy()->timezone($tz);
                    $isPosted = $settlement->status === 'posted';
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <span class="lis-mono font-weight-semibold text-dark">
                            {{ $settlement->settlement_number ?? ('STL-' . $settlement->id) }}
                        </span>
                    </td>
                    <td class="text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $localTime->format('d M Y') }}</div>
                        <div class="lis-subtext">{{ $localTime->format('h:i A') }}</div>
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-badge lis-badge-info">{{ ucfirst(str_replace('_', ' ', $settlement->payment_method ?? 'cash')) }}</span>
                    </td>
                    <td>
                        <span class="lis-mono text-muted">{{ $settlement->reference_number ?: '—' }}</span>
                    </td>
                    <td class="text-center">
                        <span class="lis-badge lis-badge-neutral">{{ $settlement->items->count() }} {{ \Illuminate\Support\Str::plural('order', $settlement->items->count()) }}</span>
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold lis-mono {{ $isPosted ? 'text-success' : 'text-muted' }}">
                        ₹{{ number_format((float) $settlement->amount, 2) }}
                    </td>
                    <td>
                        <div class="text-dark">{{ $settlement->creator?->name ?? 'System' }}</div>
                        @if(!$isPosted && $settlement->voider)
                            <div class="lis-subtext text-danger">Voided by {{ $settlement->voider->name }}</div>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        @if($isPosted)
                            <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Posted</span>
                        @else
                            <span class="lis-badge lis-badge-danger"><i class="fas fa-ban mr-1" aria-hidden="true"></i>Voided</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fas fa-hand-holding-usd fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No settlement payouts recorded</div>
                        <div class="small">Completed commission payouts for this partner will appear here.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
