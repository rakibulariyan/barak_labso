@php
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
    <table class="table lis-table mb-0" id="purchases-directory-table">
        <thead>
            <tr>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="purchase_number">
                        Purchase No. {!! $sortIcon('purchase_number') !!}
                    </a>
                </th>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="purchase_date">
                        Received Date {!! $sortIcon('purchase_date') !!}
                    </a>
                </th>
                <th>Supplier</th>
                <th>Invoice No.</th>
                <th class="text-center">Items</th>
                <th class="text-right">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="total_cost">
                        Total Cost {!! $sortIcon('total_cost') !!}
                    </a>
                </th>
                <th>Recorded By</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($purchases as $pur)
                <tr>
                    <td class="text-nowrap">
                        <a href="javascript:void(0)"
                           class="lis-mono font-weight-semibold text-primary js-view-purchase"
                           data-id="{{ $pur->id }}">
                            {{ $pur->purchase_number }}
                        </a>
                    </td>
                    <td class="text-nowrap">
                        <div class="font-weight-semibold text-dark">{{ $pur->purchase_date?->format('d M Y') ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $pur->supplier?->name ?? '—' }}</div>
                    </td>
                    <td class="text-nowrap">
                        <span class="lis-mono text-muted">{{ $pur->invoice_number ?: '—' }}</span>
                    </td>
                    <td class="text-center text-nowrap">
                        <span class="lis-badge lis-badge-neutral">{{ (int) ($pur->items_count ?? 0) }} {{ \Illuminate\Support\Str::plural('item', (int) ($pur->items_count ?? 0)) }}</span>
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold text-success lis-mono">
                        ₹{{ number_format((float)$pur->total_cost, 2) }}
                    </td>
                    <td>
                        <span class="text-dark">{{ $pur->creator?->name ?? 'System' }}</span>
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                            <button type="button"
                                    class="btn-icon-action js-view-purchase"
                                    data-id="{{ $pur->id }}"
                                    data-toggle="tooltip"
                                    title="View Purchase Details"
                                    aria-label="View Details {{ $pur->purchase_number }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>
                            <a href="{{ route('inventory.purchases.pdf', $pur->id) }}"
                               target="_blank"
                               class="btn-icon-action"
                               data-toggle="tooltip"
                               title="Print Purchase Record"
                               aria-label="Print {{ $pur->purchase_number }}">
                                <i class="fas fa-print" aria-hidden="true"></i>
                            </a>
                            <a href="{{ route('inventory.purchases.pdf', [$pur->id, 'download' => 1]) }}"
                               class="btn-icon-action"
                               data-toggle="tooltip"
                               title="Download PDF"
                               aria-label="Download PDF {{ $pur->purchase_number }}">
                                <i class="fas fa-download" aria-hidden="true"></i>
                            </a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fas fa-truck-loading fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No purchase orders found</div>
                        <div class="small">Try adjusting the date range, search query, or supplier/category filters.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $purchases, 'itemName' => 'purchases'])
