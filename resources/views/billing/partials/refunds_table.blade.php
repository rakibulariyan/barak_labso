@php
    $tz = \App\Services\PaymentService::getTimezone();
    $sortIcon = function (string $col) use ($sortBy, $sortDir): string {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary" aria-hidden="true"></i>';
    };
@endphp

<div class="table-responsive">
    <table class="table table-hover lis-table mb-0" id="refunds-table" aria-label="Refund Management Directory">
        <thead>
            <tr>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-refund-sort" data-sort="id">
                        Refund ID {!! $sortIcon('id') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-refund-sort" data-sort="created_at">
                        Refund Date &amp; Time {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th scope="col">Invoice No.</th>
                <th scope="col">Patient</th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-refund-sort justify-content-end" data-sort="amount">
                        Amount Refunded (₹) {!! $sortIcon('amount') !!}
                    </a>
                </th>
                <th scope="col">Type &amp; Reason</th>
                <th scope="col" class="text-center">
                    <a href="#" class="lis-sort-link js-refund-sort justify-content-center" data-sort="payment_method">
                        Mode {!! $sortIcon('payment_method') !!}
                    </a>
                </th>
                <th scope="col">Processed By</th>
                <th scope="col" class="text-center">Status</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($refunds as $ref)
                @php
                    $inv = $ref->invoice;
                    $patient = $inv?->patient;
                    $order = $inv?->labOrder;
                    $dtObj = $ref->created_at ? $ref->created_at->copy()->timezone($tz) : $ref->refund_date;
                    $formattedDate = $ref->created_at
                        ? $ref->created_at->copy()->timezone($tz)->format('d M Y, h:i A')
                        : ($ref->refund_date?->format('d M Y') ?? '—');

                    $isFull = $ref->refund_type === 'full';
                    $isCash = strtolower((string) $ref->payment_method) === 'cash';

                    $origPayments = $inv
                        ? $inv->completedPayments->map(fn($p) => [
                            'date' => $p->created_at ? $p->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : ($p->payment_date?->format('d M Y') ?? '—'),
                            'amount' => number_format($p->amount, 2),
                            'method' => strtoupper((string) $p->payment_method),
                            'reference' => $p->reference_number ?: '—',
                        ])->values()
                        : collect();

                    $drawerPayload = [
                        'id' => $ref->id,
                        'refund_code' => $ref->refund_code,
                        'reference_number' => $ref->reference_number ?: '—',
                        'refund_date' => $formattedDate,
                        'amount' => number_format($ref->amount, 2),
                        'refund_type' => ucfirst($ref->refund_type) . ' Refund',
                        'payment_method' => strtoupper((string) $ref->payment_method),
                        'reason' => $ref->reason,
                        'processed_by' => $ref->processor?->name ?? 'System',
                        'status' => 'Completed',
                        'invoice_number' => $inv?->invoice_number ?? '—',
                        'invoice_total' => number_format((float) ($inv?->total ?? 0), 2),
                        'invoice_paid' => number_format((float) ($inv?->amount_paid ?? 0), 2),
                        'invoice_due' => number_format((float) ($inv?->amount_due ?? 0), 2),
                        'order_number' => $order?->order_number ?? '—',
                        'patient_name' => $patient?->name ?? '—',
                        'patient_id' => $patient?->patient_id ?? '—',
                        'patient_mobile' => $patient?->mobile ?? '—',
                        'receipt_url' => route('refunds.receipt', $ref->id),
                        'download_url' => route('refunds.receipt', $ref->id) . '?action=download',
                        'payments' => $origPayments,
                    ];
                @endphp
                <tr>
                    <td class="align-middle text-nowrap">
                        <a href="#"
                           class="lis-order-link lis-mono btn-view-refund"
                           data-refund="{{ json_encode($drawerPayload) }}">
                            {{ $ref->refund_code }}
                        </a>
                        @if($ref->reference_number)
                            <div class="lis-subtext text-muted lis-mono">{{ $ref->reference_number }}</div>
                        @endif
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($dtObj)
                            <div class="font-weight-semibold text-dark">{{ $dtObj->format('d M Y') }}</div>
                            @if($ref->created_at)
                                <div class="lis-subtext text-muted">{{ $dtObj->format('h:i A') }}</div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($inv)
                            <a href="{{ route('invoices.index', ['search' => $inv->invoice_number, 'date_range' => 'all']) }}"
                               class="lis-order-link lis-mono"
                               title="Open in Billing Invoices">
                                {{ $inv->invoice_number }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                        @if($order)
                            <div class="lis-subtext text-muted lis-mono">{{ $order->order_number }}</div>
                        @endif
                    </td>
                    <td class="align-middle">
                        <div class="font-weight-semibold text-dark text-truncate" style="max-width: 190px;" title="{{ $patient?->name ?? '—' }}">
                            {{ $patient?->name ?? '—' }}
                        </div>
                        <div class="lis-subtext text-muted lis-mono">{{ $patient?->patient_id ?? '—' }}</div>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <span class="font-weight-bold text-dark lis-mono">₹{{ number_format($ref->amount, 2) }}</span>
                    </td>
                    <td class="align-middle">
                        <span class="lis-badge {{ $isFull ? 'lis-badge-warning' : 'lis-badge-info' }} mr-1">
                            {{ ucfirst($ref->refund_type) }}
                        </span>
                        <span class="text-muted small text-truncate d-inline-block align-middle" style="max-width: 210px;" title="{{ $ref->reason }}">
                            {{ $ref->reason }}
                        </span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge {{ $isCash ? 'lis-badge-info' : 'lis-badge-primary' }}">
                            <span class="lis-badge-dot" aria-hidden="true"></span>{{ strtoupper((string) $ref->payment_method) }}
                        </span>
                    </td>
                    <td class="align-middle">
                        <span class="text-dark">{{ $ref->processor?->name ?? 'System' }}</span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge lis-badge-success">
                            <span class="lis-badge-dot" aria-hidden="true"></span>Completed
                        </span>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
                            <button type="button"
                                    class="btn btn-icon-action btn-view-refund"
                                    data-refund="{{ json_encode($drawerPayload) }}"
                                    data-toggle="tooltip"
                                    data-placement="top"
                                    title="View Refund Details"
                                    aria-label="View refund details for {{ $ref->refund_code }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>

                            <a href="{{ route('refunds.receipt', $ref->id) }}"
                               target="_blank"
                               rel="noopener"
                               class="btn btn-icon-action btn-icon-primary"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="View / Print Refund Receipt"
                               aria-label="Print refund receipt for {{ $ref->refund_code }}">
                                <i class="fas fa-receipt" aria-hidden="true"></i>
                            </a>

                            <a href="{{ route('refunds.receipt', $ref->id) }}?action=download"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="Download Refund PDF"
                               aria-label="Download refund receipt PDF for {{ $ref->refund_code }}">
                                <i class="fas fa-download" aria-hidden="true"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-5">
                        <i class="fas fa-undo fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No refund transactions found</div>
                        <div class="small">Try adjusting your filters or switching Date Range to <strong>All Time</strong>.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $refunds, 'itemName' => 'refunds'])
