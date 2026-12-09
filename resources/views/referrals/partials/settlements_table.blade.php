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
    $canManage = auth()->user()->can('referrals.manage');
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="settlements-history-table">
        <thead>
            <tr>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="settlement_number">
                        Settlement ID {!! $sortIcon('settlement_number') !!}
                    </a>
                </th>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="created_at">
                        Date &amp; Time {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th>Partner</th>
                <th class="text-right">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="amount">
                        Payout Amount {!! $sortIcon('amount') !!}
                    </a>
                </th>
                <th>Payment Mode</th>
                <th>Reference</th>
                <th>Processed By</th>
                <th class="text-center">Status</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($settlements as $settle)
                @php
                    $localTime = $settle->created_at->copy()->timezone($tz);
                    $number = $settle->settlement_number ?? ('SET-' . str_pad((string)$settle->id, 6, '0', STR_PAD_LEFT));
                    $isPosted = $settle->isPosted();
                @endphp
                <tr class="{{ !$isPosted ? 'bg-light text-muted' : '' }}">
                    <td class="text-nowrap">
                        <a href="javascript:void(0)"
                           class="lis-mono font-weight-semibold text-primary js-view-settlement"
                           data-id="{{ $settle->id }}">
                            {{ $number }}
                        </a>
                    </td>
                    <td class="text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $localTime->format('d M Y') }}</div>
                        <div class="lis-subtext">{{ $localTime->format('h:i A') }}</div>
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $settle->partner?->name ?? '—' }}</div>
                        <div class="lis-subtext lis-mono">{{ $settle->partner?->partner_id ?? '—' }}</div>
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold lis-mono {{ $isPosted ? 'text-success' : 'text-muted' }}">
                        ₹{{ number_format((float)$settle->amount, 2) }}
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-badge lis-badge-info">{{ ucwords(str_replace('_', ' ', (string)$settle->payment_method)) }}</span>
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-mono text-muted">{{ $settle->reference_number ?: '—' }}</span>
                    </td>
                    <td>
                        <div class="text-dark">{{ $settle->creator?->name ?? 'System' }}</div>
                        @if(!$isPosted && $settle->voider)
                            <div class="lis-subtext text-danger">Voided by {{ $settle->voider->name }}</div>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        @if($isPosted)
                            <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Posted</span>
                        @else
                            <span class="lis-badge lis-badge-danger" title="{{ $settle->void_reason }}"><i class="fas fa-ban mr-1" aria-hidden="true"></i>Voided</span>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                            <button type="button"
                                    class="btn-icon-action js-view-settlement"
                                    data-id="{{ $settle->id }}"
                                    data-toggle="tooltip"
                                    title="View Settlement Details"
                                    aria-label="View Settlement {{ $number }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>

                            <a href="{{ route('settlements.voucher', $settle->id) }}"
                               target="_blank"
                               class="btn-icon-action"
                               data-toggle="tooltip"
                               title="View Payment Voucher"
                               aria-label="View Voucher {{ $number }}">
                                <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
                            </a>

                            <a href="{{ route('settlements.voucher', [$settle->id, 'download' => 1]) }}"
                               class="btn-icon-action"
                               data-toggle="tooltip"
                               title="Download Voucher PDF"
                               aria-label="Download Voucher PDF {{ $number }}">
                                <i class="fas fa-download" aria-hidden="true"></i>
                            </a>

                            @if($canManage && $isPosted)
                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn-icon-action"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More Actions"
                                            aria-label="More actions for {{ $number }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border">
                                        <a class="dropdown-item" href="{{ route('settlements.voucher', $settle->id) }}" target="_blank">
                                            <i class="fas fa-print text-primary mr-2" aria-hidden="true"></i> Print Voucher
                                        </a>
                                        <button type="button"
                                                class="dropdown-item text-danger js-void-settlement"
                                                data-id="{{ $settle->id }}"
                                                data-number="{{ $number }}"
                                                data-partner="{{ $settle->partner?->name ?? '—' }}"
                                                data-amount="₹{{ number_format((float)$settle->amount, 2) }}">
                                            <i class="fas fa-ban mr-2" aria-hidden="true"></i> Void Settlement
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="fas fa-wallet fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No settlement transactions found</div>
                        <div class="small">Try adjusting the date range, search query, or filter criteria.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $settlements, 'itemName' => 'settlements'])
