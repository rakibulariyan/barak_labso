@php
    $tz = \App\Services\PaymentService::getTimezone();
    $sortIcon = function (string $col) use ($sortBy, $sortDir) {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted ml-1 opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary ml-1" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary ml-1" aria-hidden="true"></i>';
    };
    $canViewOrder = auth()->user()->can('orders.view');
    $canViewBilling = auth()->user()->can('billing.view');
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="partner-history-table">
        <thead>
            <tr>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="created_at">
                        Date &amp; Time {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th>Patient</th>
                <th>Request / Invoice</th>
                <th>Tests Performed</th>
                <th class="text-right">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="net_amount">
                        Test Amount {!! $sortIcon('net_amount') !!}
                    </a>
                </th>
                <th class="text-center">Comm. Rate</th>
                <th class="text-right">Comm. Accrued</th>
                <th class="text-center">Settlement Status</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php
                    $refRecord = $order->referrals->first();
                    $netAmount = (float) $order->net_amount;
                    $commAmount = $refRecord ? (float) $refRecord->commission_amount : 0.0;
                    $hasRef = $refRecord !== null;
                    $showComm = $hasRef && ($commAmount > 0 || $partner->has_commission_configured);

                    $rateDisplay = '—';
                    if ($hasRef && $commAmount > 0 && $netAmount > 0) {
                        $rateDisplay = round(($commAmount / $netAmount) * 100, 1) . '%';
                    } elseif ($partner->has_commission_configured && $partner->commission_rate_display) {
                        $rateDisplay = $partner->commission_rate_display;
                    }

                    $settledOnOrder = $refRecord ? (float) $refRecord->activeSettlementItems->sum('allocated_amount') : 0.0;
                    $remainingOnOrder = max(0.0, round($commAmount - $settledOnOrder, 2));

                    $tests = $order->orderTests->map(fn($ot) => $ot->test?->test_name)->filter()->values();
                    $firstTest = $tests->first();
                    $extraTests = $tests->slice(1)->values();

                    $localTime = $order->created_at->copy()->timezone($tz);
                    $roleLabel = ((int) $order->referral_partner_id === (int) $partner->id) ? 'Primary' : 'Secondary';

                    $settlementItemsPayload = $refRecord
                        ? $refRecord->activeSettlementItems->map(fn($item) => [
                            'voucher' => $item->settlement?->settlement_number ?? ('#' . $item->settlement_id),
                            'date' => $item->settlement?->created_at?->copy()->timezone($tz)->format('d M Y') ?? '—',
                            'mode' => ucfirst(str_replace('_', ' ', $item->settlement?->payment_method ?? 'cash')),
                            'amount' => number_format((float) $item->allocated_amount, 2),
                        ])->values()
                        : collect();

                    $detailsPayload = [
                        'order_number' => $order->order_number,
                        'invoice_number' => $order->invoice?->invoice_number ?? '—',
                        'date' => $localTime->format('d M Y, h:i A'),
                        'patient_name' => $order->patient?->name ?? '—',
                        'patient_id' => $order->patient?->patient_id ?? '—',
                        'role' => $roleLabel,
                        'test_amount' => number_format($netAmount, 2),
                        'rate' => $rateDisplay,
                        'comm_accrued' => $showComm ? number_format($commAmount, 2) : 'Not Configured',
                        'settled_amount' => $showComm ? number_format($settledOnOrder, 2) : '—',
                        'remaining_amount' => $showComm ? number_format($remainingOnOrder, 2) : '—',
                        'status' => $showComm ? ucwords(str_replace('_', ' ', $refRecord->settlement_status ?? 'pending')) : 'No Commission',
                        'settlements' => $settlementItemsPayload,
                    ];
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $localTime->format('d M Y') }}</div>
                        <div class="lis-subtext">{{ $localTime->format('h:i A') }}</div>
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $order->patient?->name ?? '—' }}</div>
                        <div class="lis-subtext">
                            <span class="lis-mono">{{ $order->patient?->patient_id ?? '—' }}</span>
                            @if($order->patient)
                                &bull; {{ ucfirst($order->patient->gender ?? '—') }}{{ $order->patient->age ? ', ' . $order->patient->age . 'y' : '' }}
                            @endif
                        </div>
                    </td>
                    <td class="text-nowrap">
                        <div>
                            @if($canViewOrder)
                                <a href="{{ route('orders.show', $order->id) }}" class="lis-mono font-weight-semibold text-primary">
                                    {{ $order->order_number }}
                                </a>
                            @else
                                <span class="lis-mono font-weight-semibold text-dark">{{ $order->order_number }}</span>
                            @endif
                        </div>
                        @if($order->invoice)
                            <div class="lis-subtext">
                                @if($canViewBilling)
                                    <a href="{{ route('invoices.patientcopy', $order->invoice->id) }}" target="_blank" class="lis-mono text-muted" title="Open Invoice Receipt">
                                        {{ $order->invoice->invoice_number }}
                                    </a>
                                @else
                                    <span class="lis-mono">{{ $order->invoice->invoice_number }}</span>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($firstTest)
                            <div class="d-flex align-items-center flex-wrap" style="gap: 4px;">
                                <span class="text-dark font-weight-medium">{{ $firstTest }}</span>
                                @if($extraTests->isNotEmpty())
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary py-0 px-1 js-toggle-tests"
                                            aria-expanded="false"
                                            title="Show all {{ $tests->count() }} tests">
                                        +{{ $extraTests->count() }} more
                                    </button>
                                @endif
                            </div>
                            @if($extraTests->isNotEmpty())
                                <div class="js-extra-tests d-none mt-1">
                                    @foreach($extraTests as $extraName)
                                        <span class="lis-badge lis-badge-neutral mr-1 mb-1">{{ $extraName }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold text-dark lis-mono">
                        ₹{{ number_format($netAmount, 2) }}
                    </td>
                    <td class="text-center text-nowrap">
                        @if($rateDisplay !== '—')
                            <span class="lis-badge lis-badge-info">{{ $rateDisplay }}</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold lis-mono">
                        @if($showComm)
                            <span class="text-primary">₹{{ number_format($commAmount, 2) }}</span>
                        @else
                            <span class="text-muted font-weight-normal">—</span>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        @if($showComm)
                            @if($refRecord->settlement_status === 'settled')
                                <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Settled</span>
                            @elseif($refRecord->settlement_status === 'partially_settled')
                                <span class="lis-badge lis-badge-warning"><i class="fas fa-adjust mr-1" aria-hidden="true"></i>Partial</span>
                            @elseif($refRecord->settlement_status === 'cancelled')
                                <span class="lis-badge lis-badge-neutral">Cancelled</span>
                            @else
                                <span class="lis-badge lis-badge-danger"><i class="fas fa-clock mr-1" aria-hidden="true"></i>Pending</span>
                            @endif
                        @else
                            <span class="lis-badge lis-badge-neutral">No Commission</span>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                            @if($canViewOrder)
                                <a href="{{ route('orders.show', $order->id) }}"
                                   class="btn-icon-action"
                                   data-toggle="tooltip"
                                   title="View Test Request"
                                   aria-label="View Test Request {{ $order->order_number }}">
                                    <i class="fas fa-flask" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($canViewBilling && $order->invoice)
                                <a href="{{ route('invoices.patientcopy', $order->invoice->id) }}"
                                   target="_blank"
                                   class="btn-icon-action"
                                   data-toggle="tooltip"
                                   title="View Invoice Receipt"
                                   aria-label="View Invoice {{ $order->invoice->invoice_number }}">
                                    <i class="fas fa-file-invoice" aria-hidden="true"></i>
                                </a>
                            @endif

                            <button type="button"
                                    class="btn-icon-action js-view-commission-details"
                                    data-details='@json($detailsPayload)'
                                    data-toggle="tooltip"
                                    title="View Commission Details"
                                    aria-label="View Commission Details for {{ $order->order_number }}">
                                <i class="fas fa-info-circle" aria-hidden="true"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="fas fa-clipboard-list fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No referral records found</div>
                        <div class="small">Try adjusting the date range, search query, or settlement status filter.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $orders, 'itemName' => 'referral orders'])
