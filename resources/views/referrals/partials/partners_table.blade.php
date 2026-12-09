@php
    $user = auth()->user();
    $isAdmin = $user?->hasRole('admin') ?? false;
    $canManage = $isAdmin || ($user?->hasPermission('referrals.manage') ?? false);

    $sortIcon = function (string $col) use ($sortBy, $sortDir): string {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary" aria-hidden="true"></i>';
    };

    $statementParams = [];
    if (!empty($filters['date_from']) && !empty($filters['date_to']) && ($filters['date_range'] ?? 'all') !== 'all') {
        $statementParams['date_from'] = $filters['date_from'];
        $statementParams['date_to'] = $filters['date_to'];
    }
@endphp

<div class="table-responsive">
    <table class="table table-hover lis-table mb-0" id="partners-table" aria-label="Referral Partners Directory">
        <thead>
            <tr>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-partner-sort" data-sort="partner_id">
                        Partner ID {!! $sortIcon('partner_id') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-partner-sort" data-sort="name">
                        Partner Name {!! $sortIcon('name') !!}
                    </a>
                </th>
                <th scope="col" class="text-center">Type</th>
                <th scope="col" class="text-center">
                    <a href="#" class="lis-sort-link js-partner-sort justify-content-center" data-sort="patients_referred">
                        Patients {!! $sortIcon('patients_referred') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-partner-sort justify-content-end" data-sort="total_test_amount">
                        Test Amount (₹) {!! $sortIcon('total_test_amount') !!}
                    </a>
                </th>
                <th scope="col" class="text-center">Commission Rate</th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-partner-sort justify-content-end" data-sort="commission_accrued">
                        Accrued (₹) {!! $sortIcon('commission_accrued') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-partner-sort justify-content-end" data-sort="settled_payouts">
                        Settled (₹) {!! $sortIcon('settled_payouts') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">
                    <a href="#" class="lis-sort-link js-partner-sort justify-content-end" data-sort="outstanding_due">
                        Outstanding (₹) {!! $sortIcon('outstanding_due') !!}
                    </a>
                </th>
                <th scope="col" class="text-center">Status</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($partners as $partner)
                @php
                    $m = $partner->period_metrics ?? [];
                    $patientsCount = (int) ($m['patients_referred'] ?? 0);
                    $totalTestAmount = (float) ($m['total_test_amount'] ?? 0);
                    $accrued = (float) ($m['commission_accrued'] ?? 0);
                    $settled = (float) ($m['settled_payouts'] ?? 0);
                    $due = (float) ($m['outstanding_due'] ?? 0);

                    $hasCommission = $partner->has_commission_configured;
                    $rateDisplay = $partner->commission_rate_display;
                    $isSelf = ($partner->id === 1 || strtolower(trim((string) $partner->name)) === 'self');
                @endphp
                <tr>
                    <td class="align-middle text-nowrap">
                        <span class="font-weight-semibold text-primary lis-mono">{{ $partner->partner_id }}</span>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $partner->name }}</div>
                        @if($partner->contact_person || $partner->mobile)
                            <div class="lis-subtext text-muted">
                                {{ $partner->contact_person }}
                                @if($partner->contact_person && $partner->mobile) &middot; @endif
                                <span class="lis-mono">{{ $partner->mobile }}</span>
                            </div>
                        @endif
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge lis-badge-muted">{{ $partner->type?->name ?? '—' }}</span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        <span class="lis-badge {{ $patientsCount > 0 ? 'lis-badge-primary' : 'lis-badge-muted' }} lis-mono">
                            {{ number_format($patientsCount) }}
                        </span>
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <span class="font-weight-semibold text-dark lis-mono">₹{{ number_format($totalTestAmount, 2) }}</span>
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        @if($hasCommission && $rateDisplay)
                            <span class="lis-badge lis-badge-info lis-mono">{{ $rateDisplay }}</span>
                        @else
                            <span class="text-muted small">Not Configured</span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        @if($hasCommission)
                            <span class="font-weight-semibold text-info lis-mono">₹{{ number_format($accrued, 2) }}</span>
                        @else
                            <span class="text-muted small">Not Configured</span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        @if($hasCommission)
                            <span class="font-weight-semibold text-success lis-mono">₹{{ number_format($settled, 2) }}</span>
                        @else
                            <span class="text-muted small">Not Configured</span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        @if($hasCommission)
                            <span class="font-weight-bold lis-mono {{ $due > 0 ? 'text-danger' : 'text-success' }}">
                                ₹{{ number_format($due, 2) }}
                            </span>
                        @else
                            <span class="text-muted small">Not Configured</span>
                        @endif
                    </td>
                    <td class="align-middle text-center text-nowrap">
                        @if($partner->is_active)
                            <span class="lis-badge lis-badge-success">
                                <span class="lis-badge-dot" aria-hidden="true"></span>Active
                            </span>
                        @else
                            <span class="lis-badge lis-badge-muted">
                                <span class="lis-badge-dot" aria-hidden="true"></span>Inactive
                            </span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
                            <a href="{{ route('partners.history', $partner->id) }}"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="Referral History"
                               aria-label="View referral history for {{ $partner->name }}">
                                <i class="fas fa-history" aria-hidden="true"></i>
                            </a>

                            <a href="{{ route('partners.statement', array_merge(['id' => $partner->id], $statementParams)) }}"
                               target="_blank"
                               rel="noopener"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="Incentive Statement PDF"
                               aria-label="Print incentive statement for {{ $partner->name }}">
                                <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                            </a>

                            @if($canManage)
                                <a href="{{ route('partners.edit', $partner->id) }}"
                                   class="btn btn-icon-action btn-icon-primary"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="Partner Configuration"
                                   aria-label="Configure {{ $partner->name }}">
                                    <i class="fas fa-cog" aria-hidden="true"></i>
                                </a>

                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn btn-icon-action"
                                            id="partnerMenu{{ $partner->id }}"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More actions"
                                            aria-label="More actions for {{ $partner->name }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="partnerMenu{{ $partner->id }}">
                                        <a class="dropdown-item" href="{{ route('partners.edit', $partner->id) }}">
                                            <i class="fas fa-edit text-primary mr-2" aria-hidden="true"></i> Edit Partner
                                        </a>
                                        @if(!$isSelf)
                                            <button type="button"
                                                    class="dropdown-item btn-toggle-partner-status"
                                                    data-id="{{ $partner->id }}"
                                                    data-name="{{ $partner->name }}"
                                                    data-active="{{ $partner->is_active ? '1' : '0' }}">
                                                <i class="fas {{ $partner->is_active ? 'fa-pause-circle text-warning' : 'fa-check-circle text-success' }} mr-2" aria-hidden="true"></i>
                                                {{ $partner->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                            <button type="button"
                                                    class="dropdown-item text-danger btn-delete-partner"
                                                    data-id="{{ $partner->id }}"
                                                    data-name="{{ $partner->name }}"
                                                    data-code="{{ $partner->partner_id }}">
                                                <i class="fas fa-trash-alt mr-2" aria-hidden="true"></i> Delete Partner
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
                    <td colspan="11" class="text-center text-muted py-5">
                        <i class="fas fa-handshake fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No referral partners found</div>
                        <div class="small">Try adjusting your search query or clearing active filters.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $partners, 'itemName' => 'partners'])
