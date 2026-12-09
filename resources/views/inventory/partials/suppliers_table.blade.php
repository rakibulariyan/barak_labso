@php
    $sortIcon = function (string $col) use ($sortBy, $sortDir) {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted ml-1 opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary ml-1" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary ml-1" aria-hidden="true"></i>';
    };
    $canManage = auth()->user()->can('inventory.purchase');
@endphp

<div class="table-responsive">
    <table class="table lis-table mb-0" id="suppliers-directory-table">
        <thead>
            <tr>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="supplier_code">
                        Supplier ID {!! $sortIcon('supplier_code') !!}
                    </a>
                </th>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="name">
                        Supplier / Company {!! $sortIcon('name') !!}
                    </a>
                </th>
                <th>Categories</th>
                <th>Contact &amp; Mobile</th>
                <th>City / Location</th>
                <th class="text-center">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="purchases_count">
                        Purchases {!! $sortIcon('purchases_count') !!}
                    </a>
                </th>
                <th class="text-right">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="lifetime_purchase_value">
                        Lifetime Value {!! $sortIcon('lifetime_purchase_value') !!}
                    </a>
                </th>
                <th>
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="last_purchase_date">
                        Last Purchase {!! $sortIcon('last_purchase_date') !!}
                    </a>
                </th>
                <th class="text-center">
                    <a href="javascript:void(0)" class="js-sort-col text-decoration-none text-reset" data-sort="is_active">
                        Status {!! $sortIcon('is_active') !!}
                    </a>
                </th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($suppliers as $sup)
                @php
                    $code = $sup->supplier_code ?? ('SUP-' . str_pad((string)$sup->id, 4, '0', STR_PAD_LEFT));
                    $cats = $sup->category_list;
                    $hasPurchases = (int)($sup->purchases_count ?? 0) > 0;
                @endphp
                <tr class="{{ !$sup->is_active ? 'bg-light text-muted' : '' }}">
                    <td class="text-nowrap">
                        <a href="javascript:void(0)" class="lis-mono font-weight-semibold text-primary js-view-supplier" data-id="{{ $sup->id }}">
                            {{ $code }}
                        </a>
                    </td>
                    <td>
                        <div class="font-weight-semibold text-dark">{{ $sup->name }}</div>
                        @if($sup->gstin)
                            <div class="lis-subtext lis-mono">GSTIN: {{ $sup->gstin }}</div>
                        @endif
                    </td>
                    <td>
                        @if(!empty($cats))
                            <span class="lis-badge lis-badge-info">{{ $cats[0] }}</span>
                            @if(count($cats) > 1)
                                <span class="lis-badge lis-badge-neutral">+{{ count($cats) - 1 }}</span>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <div class="text-dark">{{ $sup->contact_person ?: '—' }}</div>
                        <div class="lis-subtext lis-mono">{{ $sup->mobile ?: '—' }}</div>
                    </td>
                    <td>{{ $sup->location_display }}</td>
                    <td class="text-center text-nowrap">
                        <span class="lis-badge lis-badge-neutral">{{ (int) ($sup->purchases_count ?? 0) }}</span>
                    </td>
                    <td class="text-right text-nowrap font-weight-semibold lis-mono text-dark">
                        ₹{{ number_format((float)($sup->lifetime_purchase_value ?? 0), 2) }}
                    </td>
                    <td class="text-nowrap">
                        {{ $sup->last_purchase_date ? \Carbon\Carbon::parse($sup->last_purchase_date)->format('d M Y') : '—' }}
                    </td>
                    <td class="text-center text-nowrap">
                        @if($sup->is_active)
                            <span class="lis-badge lis-badge-success"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Active</span>
                        @else
                            <span class="lis-badge lis-badge-neutral">Inactive</span>
                        @endif
                    </td>
                    <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                            <button type="button"
                                    class="btn-icon-action js-view-supplier"
                                    data-id="{{ $sup->id }}"
                                    data-toggle="tooltip"
                                    title="View Supplier Details"
                                    aria-label="View {{ $sup->name }}">
                                <i class="fas fa-eye" aria-hidden="true"></i>
                            </button>

                            <a href="{{ route('inventory.suppliers.history', $sup->id) }}"
                               class="btn-icon-action"
                               data-toggle="tooltip"
                               title="Purchase History"
                               aria-label="Purchase history for {{ $sup->name }}">
                                <i class="fas fa-history" aria-hidden="true"></i>
                            </a>

                            @if($canManage)
                                <button type="button"
                                        class="btn-icon-action js-edit-supplier"
                                        data-id="{{ $sup->id }}"
                                        data-toggle="tooltip"
                                        title="Edit Supplier"
                                        aria-label="Edit {{ $sup->name }}">
                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                </button>

                                <div class="dropdown d-inline-block">
                                    <button type="button"
                                            class="btn-icon-action"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="More Actions"
                                            aria-label="More actions for {{ $sup->name }}">
                                        <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border">
                                        <button type="button"
                                                class="dropdown-item js-toggle-supplier"
                                                data-id="{{ $sup->id }}"
                                                data-name="{{ $sup->name }}"
                                                data-active="{{ $sup->is_active ? '1' : '0' }}">
                                            <i class="fas {{ $sup->is_active ? 'fa-ban text-warning' : 'fa-check-circle text-success' }} mr-2" aria-hidden="true"></i>
                                            {{ $sup->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                        @if(!$hasPurchases)
                                            <button type="button"
                                                    class="dropdown-item text-danger js-delete-supplier"
                                                    data-id="{{ $sup->id }}"
                                                    data-name="{{ $sup->name }}">
                                                <i class="fas fa-trash-alt mr-2" aria-hidden="true"></i> Archive / Delete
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
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="fas fa-truck fa-2x mb-2 d-block opacity-50" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No suppliers found</div>
                        <div class="small">Try adjusting your search or filter criteria, or add a new supplier.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $suppliers, 'itemName' => 'suppliers'])
