<div class="table-responsive">
    <table class="table table-hover billing-table mb-0" aria-label="Billing Invoices Directory">
        <thead>
            <tr>
                <th scope="col">Invoice No.</th>
                <th scope="col">Test Request ID</th>
                <th scope="col">Patient</th>
                <th scope="col" class="text-right">Total (₹)</th>
                <th scope="col" class="text-right">Received (₹)</th>
                <th scope="col" class="text-right">Balance Due (₹)</th>
                <th scope="col" class="text-center">Status</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tz = \App\Services\PaymentService::getTimezone();
                $canCreatePayment = auth()->user()?->can('billing.create') ?? false;
                $canEditBilling = auth()->user()?->can('billing.edit') ?? false;
                $canRefundBilling = auth()->user()?->can('billing.refund') ?? false;
            @endphp
            @forelse($invoices as $inv)
                @php
                    $isPaidDoc = ((float) $inv->amount_paid > 0);
                    $docBtnTitle = $isPaidDoc ? 'Print Receipt' : 'Print Statement';
                    $docBtnIcon = $isPaidDoc ? 'fa-receipt' : 'fa-file-invoice';
                    $isOrderCancelled = $inv->labOrder && $inv->labOrder->status === 'cancelled';
                    $isOverpaid = round((float) $inv->amount_paid, 2) > round((float) $inv->total, 2);
                    $excessAmount = $isOverpaid ? round((float) $inv->amount_paid - (float) $inv->total, 2) : 0;

                    $statusConfig = match ($inv->payment_status) {
                        'paid' => ['class' => 'billing-badge-paid', 'label' => 'Paid'],
                        'partial' => ['class' => 'billing-badge-partial', 'label' => 'Partial'],
                        default => ['class' => 'billing-badge-pending', 'label' => 'Pending'],
                    };

                    $methods = $inv->completedPayments
                        ->pluck('payment_method')
                        ->map(fn($m) => ucfirst(strtolower((string) $m)))
                        ->unique()
                        ->implode(', ');

                    $showCollect = ((float) $inv->amount_due > 0) && !$isOrderCancelled && $canCreatePayment;
                    $showDiscount = $canEditBilling && $inv->labOrder && !$isOrderCancelled;
                    $showRefund = $canRefundBilling && ((float) $inv->amount_paid > 0);
                    $hasDropdownActions = $showDiscount || $showRefund;
                @endphp
                <tr>
                    <td class="align-middle text-nowrap">
                        <div class="font-weight-semibold text-dark billing-mono">{{ $inv->invoice_number }}</div>
                        @if($inv->created_at)
                            <div class="text-muted billing-subtext">{{ $inv->created_at->copy()->timezone($tz)->format('d M Y, h:i A') }}</div>
                        @endif
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($inv->labOrder)
                            <a href="{{ route('orders.show', $inv->labOrder->id) }}" class="billing-order-link billing-mono" title="View Test Request">
                                {{ $inv->labOrder->order_number }}
                            </a>
                            @if($isOrderCancelled)
                                <div><span class="billing-mini-tag billing-mini-tag-muted">Cancelled</span></div>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="align-middle">
                        <div class="font-weight-semibold text-dark billing-patient-name">{{ $inv->patient->name }}</div>
                        <div class="text-muted billing-subtext">
                            @if(!empty($inv->patient->patient_id) && $inv->patient->patient_id !== 'N/A')
                                <span>{{ $inv->patient->patient_id }}</span>
                            @endif
                            @if($methods)
                                <span class="mx-1">&middot;</span><span>{{ $methods }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="align-middle text-right text-nowrap billing-amount text-dark font-weight-semibold">
                        ₹{{ number_format($inv->total, 2) }}
                        @if((float) $inv->discount_amount > 0)
                            <div class="billing-subtext text-muted" title="Discount applied">Disc: -₹{{ number_format($inv->discount_amount, 2) }}</div>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap billing-amount text-success font-weight-semibold">
                        ₹{{ number_format($inv->amount_paid, 2) }}
                    </td>
                    <td class="align-middle text-right text-nowrap billing-amount font-weight-semibold {{ (float) $inv->amount_due > 0 ? 'text-danger' : 'text-muted' }}">
                        ₹{{ number_format($inv->amount_due, 2) }}
                        @if($isOverpaid)
                            <div class="billing-subtext text-warning font-weight-bold" title="Overpayment / Refund due">
                                Excess: ₹{{ number_format($excessAmount, 2) }}
                            </div>
                        @endif
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="billing-badge {{ $statusConfig['class'] }}">
                            <span class="billing-badge-dot" aria-hidden="true"></span>
                            {{ $statusConfig['label'] }}
                        </span>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="billing-actions d-inline-flex align-items-center justify-content-end">
                            <a href="{{ route('invoices.patientcopy', $inv->id) }}"
                               target="_blank"
                               rel="noopener"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="{{ $docBtnTitle }}"
                               aria-label="{{ $docBtnTitle }} for {{ $inv->invoice_number }}">
                                <i class="fas {{ $docBtnIcon }}" aria-hidden="true"></i>
                            </a>

                            <a href="{{ route('invoices.patientcopy', $inv->id) }}?action=download"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="Download {{ $isPaidDoc ? 'Receipt' : 'Statement' }} PDF"
                               aria-label="Download PDF for {{ $inv->invoice_number }}">
                                <i class="fas fa-download" aria-hidden="true"></i>
                            </a>

                            @if(!$isOrderCancelled)
                                <a href="{{ route('invoices.labcopy', $inv->id) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-icon-action"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="Print Lab Copy"
                                   aria-label="Print Lab Copy for {{ $inv->invoice_number }}">
                                    <i class="fas fa-flask" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($showCollect)
                                <button type="button"
                                        class="btn btn-icon-action btn-icon-collect pay-btn"
                                        data-id="{{ $inv->id }}"
                                        data-invnum="{{ $inv->invoice_number }}"
                                        data-due="{{ $inv->amount_due }}"
                                        data-toggle="modal"
                                        data-target="#payModal"
                                        data-tooltip="tooltip"
                                        data-placement="top"
                                        title="Collect Payment (Due: ₹{{ number_format($inv->amount_due, 2) }})"
                                        aria-label="Collect Payment for {{ $inv->invoice_number }}">
                                    <i class="fas fa-hand-holding-usd" aria-hidden="true"></i>
                                </button>
                            @endif

                            @if($hasDropdownActions)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn btn-icon-action"
                                            id="invoiceMenu{{ $inv->id }}"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More actions"
                                            aria-label="More actions for {{ $inv->invoice_number }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right billing-dropdown-menu shadow-sm border" aria-labelledby="invoiceMenu{{ $inv->id }}">
                                        @if($showDiscount)
                                            <button type="button"
                                                    class="dropdown-item list-discount-btn"
                                                    data-id="{{ $inv->id }}"
                                                    data-subtotal="{{ $inv->subtotal }}"
                                                    data-discount="{{ $inv->discount_amount }}"
                                                    data-type="{{ $inv->discount_type ?: 'percentage' }}"
                                                    data-paid="{{ $inv->amount_paid }}"
                                                    data-due="{{ $inv->amount_due }}"
                                                    data-invnum="{{ $inv->invoice_number }}"
                                                    data-toggle="modal"
                                                    data-target="#listDiscountModal">
                                                <i class="fas fa-percent text-primary mr-2" aria-hidden="true"></i> Apply / Modify Discount
                                            </button>
                                        @endif
                                        @if($showRefund)
                                            <button type="button"
                                                    class="dropdown-item text-danger refund-btn"
                                                    data-id="{{ $inv->id }}"
                                                    data-invnum="{{ $inv->invoice_number }}"
                                                    data-paid="{{ $inv->amount_paid }}"
                                                    data-toggle="modal"
                                                    data-target="#refundModal">
                                                <i class="fas fa-undo mr-2" aria-hidden="true"></i> Issue Refund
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
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="fas fa-file-invoice-dollar fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No invoices found</div>
                        <div class="small">Try adjusting your search query or clearing active filters.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $invoices, 'itemName' => 'invoices'])
