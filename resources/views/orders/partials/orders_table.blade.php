@php
    $tz = \App\Services\PaymentService::getTimezone();
    $user = auth()->user();
    $isAdmin = $user?->hasRole('admin') ?? false;
    $canDelete = $isAdmin || ($user?->hasPermission('orders.delete') ?? false);
    $canEdit = $isAdmin || ($user?->hasPermission('orders.edit') ?? false);
    $canCancel = $isAdmin || ($user?->hasPermission('orders.cancel') ?? false);
    $canBillingView = $isAdmin || ($user?->hasPermission('billing.view') ?? false);
    $canReportsView = $isAdmin || ($user?->hasPermission('reports.view') ?? false);
    $canReportsVerify = $isAdmin || ($user?->hasPermission('reports.verify') ?? false);
    $canResultsEnter = $isAdmin || ($user?->hasPermission('results.enter') ?? false);

    $sortIcon = function (string $col) use ($sortBy, $sortDir): string {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary" aria-hidden="true"></i>';
    };

    $labStatusMap = [
        'pending' => ['class' => 'lis-badge-muted', 'label' => 'Registered'],
        'processing' => ['class' => 'lis-badge-info', 'label' => 'Processing'],
        'resulted' => ['class' => 'lis-badge-primary', 'label' => 'Pending Verification'],
        'verified' => ['class' => 'lis-badge-warning', 'label' => 'Verified'],
        'released' => ['class' => 'lis-badge-success', 'label' => 'Released'],
        'cancelled' => ['class' => 'lis-badge-danger', 'label' => 'Cancelled'],
    ];
@endphp

<div class="table-responsive">
    <table class="table table-hover lis-table mb-0" id="orders-table" aria-label="Test Requests Directory">
        <thead>
            <tr>
                @if($canDelete)
                    <th scope="col" class="text-center" style="width: 34px;">
                        <input type="checkbox" id="selectAllOrders" class="cursor-pointer" title="Select / deselect eligible requests on this page" aria-label="Select all eligible requests on this page">
                    </th>
                @endif
                <th scope="col">
                    <a href="#" class="lis-sort-link js-order-sort" data-sort="order_number">
                        Request ID {!! $sortIcon('order_number') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-order-sort" data-sort="patient_name">
                        Patient {!! $sortIcon('patient_name') !!}
                    </a>
                </th>
                <th scope="col">Referral Partner</th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-order-sort justify-content-end" data-sort="net_amount">
                        Billing &amp; Payment {!! $sortIcon('net_amount') !!}
                    </a>
                </th>
                <th scope="col" class="text-center">
                    <a href="#" class="lis-sort-link js-order-sort justify-content-center" data-sort="status">
                        Lab Status {!! $sortIcon('status') !!}
                    </a>
                </th>
                <th scope="col">Registered By</th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-order-sort" data-sort="created_at">
                        Request Date {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php
                    $patient = $order->patient;
                    $inv = $order->invoice;
                    $isReleased = $order->status === 'released';
                    $isCancelled = $order->status === 'cancelled';
                    $activeTests = $order->orderTests->where('result_status', '!=', 'cancelled');
                    $hasActiveTests = $activeTests->isNotEmpty();
                    $hasSubmitted = $activeTests->where('result_status', 'submitted')->isNotEmpty();
                    $hasCancellableTests = $order->orderTests->whereNotIn('result_status', ['cancelled', 'verified'])->isNotEmpty();

                    $dateObj = ($order->registered_at ?: $order->created_at)?->copy()->timezone($tz);
                    $labBadge = $labStatusMap[$order->status] ?? ['class' => 'lis-badge-muted', 'label' => ucfirst((string) $order->status)];

                    // Payment badge & subtext (accurate for cancelled/zero-value/overpaid orders)
                    $netAmt = round((float) ($inv ? $inv->total : $order->net_amount), 2);
                    $paidAmt = round((float) ($inv ? $inv->amount_paid : 0), 2);
                    $dueAmt = round((float) ($inv ? $inv->amount_due : 0), 2);

                    $payBadgeClass = 'lis-badge-danger';
                    $payBadgeLabel = 'Pending';
                    $paySubtext = '';
                    $paySubClass = 'text-muted';

                    if ($inv) {
                        if ($paidAmt > $netAmt) {
                            $payBadgeClass = 'lis-badge-warning';
                            $payBadgeLabel = 'Refund Due';
                            $paySubtext = 'Excess: ₹' . number_format($paidAmt - $netAmt, 2);
                            $paySubClass = 'text-warning font-weight-bold';
                        } elseif ($isCancelled && $netAmt <= 0 && $paidAmt <= 0) {
                            $payBadgeClass = 'lis-badge-muted';
                            $payBadgeLabel = 'Voided';
                            $paySubtext = 'No Charge';
                        } elseif ($netAmt <= 0 && $paidAmt <= 0) {
                            $payBadgeClass = 'lis-badge-muted';
                            $payBadgeLabel = 'No Charge';
                        } elseif ($inv->payment_status === 'paid') {
                            $payBadgeClass = 'lis-badge-success';
                            $payBadgeLabel = 'Paid';
                        } elseif ($inv->payment_status === 'partial') {
                            $payBadgeClass = 'lis-badge-warning';
                            $payBadgeLabel = 'Partial';
                            $paySubtext = 'Due: ₹' . number_format($dueAmt, 2);
                            $paySubClass = 'text-danger font-weight-semibold';
                        } else {
                            $payBadgeClass = 'lis-badge-danger';
                            $payBadgeLabel = 'Pending';
                            $paySubtext = 'Due: ₹' . number_format($dueAmt, 2);
                            $paySubClass = 'text-danger font-weight-semibold';
                        }
                    }

                    // Action permissions & visibility
                    $showReceipt = $inv && $canBillingView;
                    $isPaidDoc = $inv && ((float) $inv->amount_paid > 0);
                    $showLabCopy = !$isCancelled && $inv && $hasActiveTests && $canBillingView;

                    $reportAction = null;
                    if (in_array($order->status, ['released', 'verified'], true) && $canReportsView) {
                        $reportAction = ['url' => route('reports.pdf', $order->id), 'target' => '_blank', 'icon' => 'fa-file-medical', 'title' => 'View Diagnostic Report', 'btnClass' => 'btn-icon-success'];
                    } elseif (!$isCancelled && $hasActiveTests) {
                        if ($hasSubmitted && $canReportsVerify) {
                            $reportAction = ['url' => route('reports.review', $order->id), 'target' => '_self', 'icon' => 'fa-check-double', 'title' => 'Verification Review', 'btnClass' => 'btn-icon-warning'];
                        } elseif ($canResultsEnter) {
                            $reportAction = ['url' => route('results.edit', $order->id), 'target' => '_self', 'icon' => 'fa-keyboard', 'title' => 'Enter Results', 'btnClass' => 'btn-icon-primary'];
                        }
                    }

                    $showEdit = !in_array($order->status, ['released', 'cancelled'], true) && $canEdit;
                    $showCancel = !in_array($order->status, ['released', 'cancelled'], true) && $canCancel && $hasCancellableTests;
                    $showSingleDelete = !$isReleased && $canDelete;
                    $hasDropdown = $showEdit || $showCancel || $showSingleDelete;

                    $ageGenderParts = [];
                    if ($patient?->age) $ageGenderParts[] = $patient->age . ' yrs';
                    if ($patient?->gender) $ageGenderParts[] = ucfirst($patient->gender);
                @endphp
                <tr>
                    @if($canDelete)
                        <td class="align-middle text-center">
                            @if(!$isReleased)
                                <input type="checkbox"
                                       class="order-row-checkbox cursor-pointer"
                                       value="{{ $order->id }}"
                                       data-order-number="{{ $order->order_number }}"
                                       aria-label="Select {{ $order->order_number }}">
                            @else
                                <input type="checkbox"
                                       disabled
                                       title="Released requests cannot be deleted"
                                       aria-label="Released request cannot be selected">
                            @endif
                        </td>
                    @endif
                    <td class="align-middle text-nowrap">
                        <a href="{{ route('orders.show', $order->id) }}" class="lis-order-link lis-mono">
                            {{ $order->order_number }}
                        </a>
                        <div class="lis-subtext text-muted">
                            {{ $activeTests->count() }} {{ Str::plural('test', $activeTests->count()) }}
                        </div>
                    </td>
                    <td class="align-middle">
                        <div class="font-weight-semibold text-dark text-truncate" style="max-width: 210px;" title="{{ $patient?->name ?? 'Unknown Patient' }}">
                            {{ $patient?->name ?? 'Unknown Patient' }}
                        </div>
                        <div class="lis-subtext text-muted">
                            {{ implode(' · ', $ageGenderParts) ?: '—' }}
                            @if($patient?->mobile)
                                <span class="mx-1">&middot;</span><span>{{ $patient->mobile }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="align-middle">
                        <span class="text-dark">{{ $order->referralPartner?->name ?? 'Direct' }}</span>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="d-flex align-items-center justify-content-end" style="gap: 6px;">
                            <span class="font-weight-semibold text-dark lis-mono">₹{{ number_format($netAmt, 2) }}</span>
                            @if($inv)
                                <span class="lis-badge {{ $payBadgeClass }}">
                                    <span class="lis-badge-dot" aria-hidden="true"></span>{{ $payBadgeLabel }}
                                </span>
                            @endif
                        </div>
                        @if($paySubtext !== '')
                            <div class="lis-subtext {{ $paySubClass }} lis-mono">{{ $paySubtext }}</div>
                        @endif
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge {{ $labBadge['class'] }}">
                            <span class="lis-badge-dot" aria-hidden="true"></span>{{ $labBadge['label'] }}
                        </span>
                    </td>
                    <td class="align-middle">
                        <span class="text-dark">{{ $order->creator?->name ?? 'System' }}</span>
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($dateObj)
                            <div class="font-weight-semibold text-dark">{{ $dateObj->format('d M Y') }}</div>
                            <div class="lis-subtext text-muted">{{ $dateObj->format('h:i A') }}</div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
                            <a href="{{ route('orders.show', $order->id) }}"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="View Details"
                               aria-label="View details for {{ $order->order_number }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </a>

                            @if($showReceipt)
                                <a href="{{ route('invoices.patientcopy', $inv->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-icon-action"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="{{ $isPaidDoc ? 'Print Receipt' : 'Print Statement' }}"
                                   aria-label="Print {{ $isPaidDoc ? 'receipt' : 'statement' }} for {{ $order->order_number }}">
                                    <i class="fas {{ $isPaidDoc ? 'fa-receipt' : 'fa-file-invoice' }}" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($showLabCopy)
                                <a href="{{ route('invoices.labcopy', $inv->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-icon-action"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="Print Lab Copy"
                                   aria-label="Print lab copy for {{ $order->order_number }}">
                                    <i class="fas fa-flask" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($reportAction)
                                <a href="{{ $reportAction['url'] }}"
                                   @if($reportAction['target'] === '_blank') target="_blank" rel="noopener" @endif
                                   class="btn btn-icon-action {{ $reportAction['btnClass'] }}"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="{{ $reportAction['title'] }}"
                                   aria-label="{{ $reportAction['title'] }} for {{ $order->order_number }}">
                                    <i class="fas {{ $reportAction['icon'] }}" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($hasDropdown)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn btn-icon-action"
                                            id="orderMenu{{ $order->id }}"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More actions"
                                            aria-label="More actions for {{ $order->order_number }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="orderMenu{{ $order->id }}">
                                        @if($showEdit)
                                            <a class="dropdown-item" href="{{ route('orders.edit', $order->id) }}">
                                                <i class="fas fa-edit text-primary mr-2" aria-hidden="true"></i> Edit Request
                                            </a>
                                        @endif
                                        @if($showCancel)
                                            <button type="button"
                                                    class="dropdown-item text-warning btn-cancel-order"
                                                    data-id="{{ $order->id }}">
                                                <i class="fas fa-times-circle mr-2" aria-hidden="true"></i> Cancel Test(s)
                                            </button>
                                        @endif
                                        @if($showSingleDelete)
                                            <button type="button"
                                                    class="dropdown-item text-danger btn-delete-single-order"
                                                    data-id="{{ $order->id }}"
                                                    data-order-number="{{ $order->order_number }}">
                                                <i class="fas fa-trash-alt mr-2" aria-hidden="true"></i> Delete Request
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canDelete ? 9 : 8 }}" class="text-center text-muted py-5">
                        <i class="fas fa-vials fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No test requests found</div>
                        <div class="small">Try adjusting your search query or clearing active filters.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $orders, 'itemName' => 'test requests'])
