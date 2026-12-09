@php
    $tz = \App\Services\PaymentService::getTimezone();
    $user = auth()->user();
    $isAdmin = $user?->hasRole('admin') ?? false;
    $canBillingView = $isAdmin || ($user?->hasPermission('billing.view') ?? false);
    $canOrdersView = $isAdmin || ($user?->hasPermission('orders.view') ?? false);
    $canPatientsView = $isAdmin || ($user?->hasPermission('patients.view') ?? false);

    $sortIcon = function (string $col) use ($sortBy, $sortDir): string {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary" aria-hidden="true"></i>';
    };

    $txStatusMap = [
        'completed' => ['class' => 'lis-badge-success', 'label' => 'Completed'],
        'pending' => ['class' => 'lis-badge-warning', 'label' => 'Pending'],
        'failed' => ['class' => 'lis-badge-danger', 'label' => 'Failed'],
        'cancelled' => ['class' => 'lis-badge-muted', 'label' => 'Cancelled'],
        'refunded' => ['class' => 'lis-badge-info', 'label' => 'Refunded'],
    ];
@endphp

<div class="table-responsive">
    <table class="table table-hover lis-table mb-0" id="collection-table" aria-label="Collections Transactions">
        <thead>
            <tr>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-collection-sort" data-sort="created_at">
                        Date &amp; Time {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th scope="col">Request &amp; Invoice</th>
                <th scope="col">Patient</th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-collection-sort justify-content-end" data-sort="amount">
                        Amount (₹) {!! $sortIcon('amount') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-collection-sort" data-sort="payment_method">
                        Method &amp; Reference {!! $sortIcon('payment_method') !!}
                    </a>
                </th>
                <th scope="col">Collected By</th>
                <th scope="col" class="text-center">
                    <a href="#" class="lis-sort-link js-collection-sort justify-content-center" data-sort="status">
                        Status {!! $sortIcon('status') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $pay)
                @php
                    $inv = $pay->invoice;
                    $order = $inv?->labOrder;
                    $patient = $inv?->patient;
                    $dtObj = $pay->created_at ? $pay->created_at->copy()->timezone($tz) : $pay->payment_date;
                    $formattedDate = $pay->created_at
                        ? $pay->created_at->copy()->timezone($tz)->format('d M Y, h:i A')
                        : ($pay->payment_date?->format('d M Y') ?? '—');

                    $txKey = strtolower((string) ($pay->status ?: 'completed'));
                    $txBadge = $txStatusMap[$txKey] ?? ['class' => 'lis-badge-muted', 'label' => ucfirst($txKey)];
                    $isCash = strtolower((string) $pay->payment_method) === 'cash';
                    $methodBadgeClass = $isCash ? 'lis-badge-info' : 'lis-badge-primary';

                    $historyJson = $inv
                        ? $inv->payments->map(fn($p) => [
                            'date' => $p->created_at ? $p->created_at->copy()->timezone($tz)->format('d-M-Y h:i A') : ($p->payment_date?->format('d-M-Y') ?? '—'),
                            'amount' => number_format($p->amount, 2),
                            'method' => strtoupper((string) $p->payment_method),
                            'reference' => $p->reference_number ?? '—',
                            'by' => $p->receiver?->name ?? 'System',
                        ])->values()
                        : collect();
                @endphp
                <tr>
                    <td class="align-middle text-nowrap">
                        @if($dtObj)
                            <div class="font-weight-semibold text-dark">{{ $dtObj->format('d M Y') }}</div>
                            @if($pay->created_at)
                                <div class="lis-subtext text-muted">{{ $dtObj->format('h:i A') }}</div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="font-weight-semibold text-dark lis-mono">{{ $order?->order_number ?? '—' }}</div>
                        <div class="lis-subtext text-muted lis-mono">{{ $inv?->invoice_number ?? '—' }}</div>
                    </td>
                    <td class="align-middle">
                        <div class="font-weight-semibold text-dark text-truncate" style="max-width: 200px;" title="{{ $patient?->name ?? '—' }}">
                            {{ $patient?->name ?? '—' }}
                        </div>
                        <div class="lis-subtext text-muted lis-mono">{{ $patient?->patient_id ?? '—' }}</div>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <span class="font-weight-bold lis-mono {{ $txKey === 'completed' ? 'text-success' : 'text-muted' }}">
                            ₹{{ number_format($pay->amount, 2) }}
                        </span>
                    </td>
                    <td class="align-middle text-nowrap">
                        <span class="lis-badge {{ $methodBadgeClass }}">
                            <span class="lis-badge-dot" aria-hidden="true"></span>{{ strtoupper((string) $pay->payment_method) }}
                        </span>
                        @if($pay->reference_number)
                            <div class="lis-subtext text-muted lis-mono">{{ $pay->reference_number }}</div>
                        @endif
                    </td>
                    <td class="align-middle">
                        <span class="text-dark">{{ $pay->receiver?->name ?? 'System' }}</span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge {{ $txBadge['class'] }}">
                            <span class="lis-badge-dot" aria-hidden="true"></span>{{ $txBadge['label'] }}
                        </span>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
                            <button type="button"
                                    class="btn btn-icon-action btn-view-details"
                                    data-toggle="tooltip"
                                    data-placement="top"
                                    title="View Transaction"
                                    aria-label="View transaction details for {{ $inv?->invoice_number ?? $pay->id }}"
                                    data-order-number="{{ $order?->order_number ?? '' }}"
                                    data-patient-name="{{ $patient?->name ?? '' }}"
                                    data-patient-id="{{ $patient?->patient_id ?? '' }}"
                                    data-invoice-number="{{ $inv?->invoice_number ?? '' }}"
                                    data-invoice-total="{{ number_format($inv->total ?? 0, 2) }}"
                                    data-amount-paid="{{ number_format($inv->amount_paid ?? 0, 2) }}"
                                    data-amount-due="{{ number_format($inv->amount_due ?? 0, 2) }}"
                                    data-current-collection="{{ number_format($pay->amount, 2) }}"
                                    data-payment-method="{{ strtoupper((string) $pay->payment_method) }}"
                                    data-reference="{{ $pay->reference_number ?? '—' }}"
                                    data-received-by="{{ $pay->receiver?->name ?? 'System' }}"
                                    data-created-at="{{ $formattedDate }}"
                                    data-history="{{ json_encode($historyJson) }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>

                            @if($inv && $canBillingView)
                                <a href="{{ route('invoices.patientcopy', $inv->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-icon-action btn-icon-success"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="View / Print Receipt"
                                   aria-label="View or print receipt for {{ $inv->invoice_number }}">
                                    <i class="fas fa-receipt" aria-hidden="true"></i>
                                </a>

                                <a href="{{ route('invoices.patientcopy', $inv->id) }}?action=download"
                                   class="btn btn-icon-action"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="Download Receipt PDF"
                                   aria-label="Download receipt for {{ $inv->invoice_number }}">
                                    <i class="fas fa-download" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if(($order && $canOrdersView) || ($patient && $canPatientsView) || ($inv && $order && $order->status !== 'cancelled' && $canBillingView))
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn btn-icon-action"
                                            id="txMenu{{ $pay->id }}"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More actions"
                                            aria-label="More actions for transaction {{ $pay->id }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="txMenu{{ $pay->id }}">
                                        @if($inv && $canBillingView)
                                            <a class="dropdown-item" href="{{ route('invoices.patientcopy', $inv->id) }}" target="_blank" rel="noopener">
                                                <i class="fas fa-print text-primary mr-2" aria-hidden="true"></i> Print Receipt
                                            </a>
                                        @endif
                                        @if($inv && $order && $order->status !== 'cancelled' && $canBillingView)
                                            <a class="dropdown-item" href="{{ route('invoices.labcopy', $inv->id) }}" target="_blank" rel="noopener">
                                                <i class="fas fa-flask text-secondary mr-2" aria-hidden="true"></i> Print Lab Copy
                                            </a>
                                        @endif
                                        @if($order && $canOrdersView)
                                            <a class="dropdown-item" href="{{ route('orders.show', $order->id) }}">
                                                <i class="fas fa-file-medical text-info mr-2" aria-hidden="true"></i> View Test Request
                                            </a>
                                        @endif
                                        @if($patient && $canPatientsView)
                                            <a class="dropdown-item" href="{{ route('patients.show', $patient->id) }}">
                                                <i class="fas fa-user-injured text-success mr-2" aria-hidden="true"></i> Patient History
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="fas fa-wallet fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No collection transactions found</div>
                        <div class="small">Try adjusting your filters or switching Date Range to <strong>All Time</strong>.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $payments, 'itemName' => 'transactions'])
