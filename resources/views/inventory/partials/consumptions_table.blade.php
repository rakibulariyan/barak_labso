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
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="consumptions-directory-table">
        <thead>
            <tr>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="consumption_date">
                        Date &amp; Time {!! $sortIcon('consumption_date') !!}
                    </a>
                </th>
                <th>Item</th>
                <th>Batch No.</th>
                <th class="text-right">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="quantity">
                        Qty Consumed {!! $sortIcon('quantity') !!}
                    </a>
                </th>
                <th>Department</th>
                <th class="text-right">Cost (₹)</th>
                <th>Reason / Purpose</th>
                <th>Recorded By</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($consumptions as $con)
                @php
                    $batchCost = $con->batch?->cost;
                    $totalCost = $batchCost !== null ? round((int)$con->quantity * (float)$batchCost, 2) : null;
                    $loggedTime = $con->created_at?->copy()->timezone($tz)->format('h:i A');
                @endphp
                <tr>
                    <td class="text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $con->consumption_date?->format('d M Y') ?? '—' }}</div>
                        @if($loggedTime)
                            <div class="lis-subtext">{{ $loggedTime }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $con->inventoryItem?->name ?? '—' }}</div>
                        <div class="lis-subtext lis-mono">{{ $con->inventoryItem?->item_code ?? '—' }}</div>
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-mono font-weight-semibold text-dark">{{ $con->batch?->batch_number ?? '—' }}</span>
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold text-danger lis-mono">
                        {{ (int) $con->quantity }} <span class="text-muted font-weight-normal">{{ $con->inventoryItem?->unit ?? '' }}</span>
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-badge lis-badge-neutral">{{ $con->department?->name ?? '—' }}</span>
                    </td>
                    <td class="text-right text-nowrap lis-mono font-weight-semibold">
                        @if($totalCost !== null)
                            ₹{{ number_format($totalCost, 2) }}
                        @else
                            <span class="text-muted font-weight-normal">Unknown</span>
                        @endif
                    </td>
                    <td>
                        <span class="text-muted">{{ $con->reason ?: '—' }}</span>
                    </td>
                    <td>
                        <span class="text-dark">{{ $con->consumer?->name ?? 'System' }}</span>
                    </td>
                    <td class="text-center text-nowrap">
                        <button type="button"
                                class="btn-icon-action js-view-consumption"
                                data-id="{{ $con->id }}"
                                data-toggle="tooltip"
                                title="View Consumption Details"
                                aria-label="View Details">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="fas fa-dolly-flatbed fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No consumption records found</div>
                        <div class="small">Try adjusting the date range, search query, or department/category filters.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $consumptions, 'itemName' => 'consumption records'])
