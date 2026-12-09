@if($unknownCosts > 0)
<div class="alert alert-warning small py-2 px-3">Valuation excludes {{ $unknownCosts }} usable batch(es) with unknown unit cost.</div>
@endif

@php
    $kpiMeta = [
        'all' => ['label' => 'Active Stock Batches', 'icon' => 'fa-boxes', 'tone' => 'lis-kpi-primary', 'tab' => 'all'],
        'value' => ['label' => 'Usable Stock Value', 'icon' => 'fa-rupee-sign', 'tone' => 'lis-kpi-success', 'tab' => 'all'],
        'low' => ['label' => 'Low Stock Items', 'icon' => 'fa-exclamation-triangle', 'tone' => 'lis-kpi-warning', 'tab' => 'low'],
        'out' => ['label' => 'Out of Stock Items', 'icon' => 'fa-times-circle', 'tone' => 'lis-kpi-danger', 'tab' => 'out'],
        'near' => ['label' => 'Near Expiry Batches', 'icon' => 'fa-hourglass-half', 'tone' => 'lis-kpi-warning', 'tab' => 'near'],
        'expired' => ['label' => 'Expired Batches', 'icon' => 'fa-calendar-times', 'tone' => 'lis-kpi-danger', 'tab' => 'expired'],
    ];
@endphp

<div class="row mb-3">
    @foreach($kpiMeta as $key => $meta)
        <div class="col-6 col-lg-4 col-xl-2 mb-2 mb-xl-0">
            <button class="lis-kpi-card w-100 text-left h-100 border-0" type="button" data-stock-tab="{{ $meta['tab'] }}">
                <div>
                    <div class="lis-kpi-label">{{ $meta['label'] }}</div>
                    <div class="lis-kpi-value">
                        {{ $key === 'value' ? '₹' . number_format($valuation, 2) : number_format($key === 'all' ? $active : $counts[$key]) }}
                    </div>
                </div>
                <div class="lis-kpi-icon {{ $meta['tone'] }}" aria-hidden="true">
                    <i class="fas {{ $meta['icon'] }}"></i>
                </div>
            </button>
        </div>
    @endforeach
</div>

<div class="card lis-table-card">
    <div class="card-header bg-white px-3 pt-2 pb-0 border-bottom">
        <div class="nav nav-tabs card-header-tabs flex-nowrap overflow-auto" role="tablist">
            @foreach(['all'=>'All Batches','low'=>'Low Stock','out'=>'Out of Stock','near'=>'Near Expiry','expired'=>'Expired'] as $key => $label)
                <button type="button"
                        role="tab"
                        aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                        class="nav-link text-nowrap font-weight-semibold {{ $tab === $key ? 'active text-primary' : 'text-muted' }}"
                        data-stock-tab="{{ $key }}">
                    {{ $label }}
                    <span class="badge badge-light border ml-1">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="table-responsive">
        <table class="table lis-table mb-0">
            <thead>
                @if(in_array($tab, ['low','out']))
                    <tr>
                        <th>Item / Category</th>
                        <th>Usable Stock</th>
                        <th>Min / Max Thresholds</th>
                        <th>Suggested Replenishment</th>
                        <th class="text-center">Actions</th>
                    </tr>
                @else
                    <tr>
                        <th>Item / Category</th>
                        <th>Batch</th>
                        <th>Expiry</th>
                        <th>Physical Qty / Unit</th>
                        <th class="text-right">Unit Cost</th>
                        <th class="text-right">Remaining Value</th>
                        <th>Supplier</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                    </tr>
                @endif
            </thead>
            <tbody>
                @forelse($records as $record)
                    @if(in_array($tab, ['low','out']))
                        <tr>
                            <td>
                                <strong class="text-dark">{{ $record->name }}</strong>
                                <small class="d-block lis-subtext">
                                    <span class="lis-mono">{{ $record->item_code }}</span> &middot; {{ $record->category?->name ?? '—' }}
                                </small>
                            </td>
                            <td class="text-nowrap font-weight-semibold {{ $record->stock === 0 ? 'text-danger' : 'text-warning' }}">
                                {{ $record->stock }} {{ $record->unit }}
                            </td>
                            <td class="text-nowrap">
                                {{ $record->minimum_stock }} / {{ $record->maximum_stock ?: 'Unlimited' }}
                            </td>
                            <td>
                                @if($record->suggested_replenishment === null)
                                    <span class="lis-badge lis-badge-neutral">Review thresholds</span>
                                @else
                                    <span class="font-weight-semibold text-primary">{{ $record->suggested_replenishment }} {{ $record->unit }}</span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                @can('inventory.purchase')
                                    <button type="button" data-replenish="{{ $record->id }}" class="btn btn-sm btn-outline-primary font-weight-semibold">
                                        <i class="fas fa-cart-plus mr-1" aria-hidden="true"></i> Replenish stock
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @else
                        @php
                            $days = $record->expiry_date ? (int) today()->diffInDays($record->expiry_date, false) : null;
                            $status = $record->expiryStatus($nearMonths, $criticalDays);
                            $badgeClass = match (true) {
                                $days !== null && $days < 0 => 'lis-badge-danger',
                                $status === 'Critical Expiry' => 'lis-badge-danger',
                                $status === 'Near Expiry' => 'lis-badge-warning',
                                $status === 'Normal' => 'lis-badge-success',
                                default => 'lis-badge-neutral',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong class="text-dark">{{ $record->inventoryItem->name }}</strong>
                                <small class="d-block lis-subtext">
                                    <span class="lis-mono">{{ $record->inventoryItem->item_code }}</span> &middot; {{ $record->inventoryItem->category?->name ?? '—' }}
                                </small>
                            </td>
                            <td class="text-nowrap"><span class="lis-mono font-weight-semibold">{{ $record->batch_number }}</span></td>
                            <td class="text-nowrap">
                                <div>{{ $record->expiry_date?->format('d M Y') ?? 'Not applicable' }}</div>
                                @if($days !== null)
                                    <small class="d-block lis-subtext {{ $days < 0 ? 'text-danger' : '' }}">
                                        {{ $days < 0 ? abs($days) . ' days expired' : $days . ' days remaining' }}
                                    </small>
                                @endif
                            </td>
                            <td class="text-nowrap font-weight-semibold">{{ $record->quantity }} {{ $record->inventoryItem->unit }}</td>
                            <td class="text-right text-nowrap lis-mono">
                                {{ $record->cost === null ? 'Unknown' : '₹' . number_format($record->cost, 2) }}
                            </td>
                            <td class="text-right text-nowrap lis-mono font-weight-semibold">
                                {{ $record->cost === null ? 'Unknown' : '₹' . number_format($record->quantity * $record->cost, 2) }}
                            </td>
                            <td>{{ $record->supplier?->name ?? 'Unknown' }}</td>
                            <td class="text-center text-nowrap">
                                <span class="lis-badge {{ $badgeClass }}">{{ $status }}</span>
                            </td>
                            <td class="stock-actions text-center text-nowrap">
                                <div class="d-inline-flex align-items-center justify-content-center" style="gap: 4px;">
                                    <button type="button"
                                            class="btn-icon-action"
                                            data-batch-details="{{ $record->id }}"
                                            data-toggle="tooltip"
                                            title="View batch"
                                            aria-label="View batch {{ $record->batch_number }}">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                    @can('inventory.consume')
                                        <a class="btn-icon-action"
                                           href="{{ route('inventory.consumptions.index', ['item'=>$record->inventory_item_id, 'batch'=>$record->id]) }}"
                                           data-toggle="tooltip"
                                           title="Movement history"
                                           aria-label="Movement history for {{ $record->batch_number }}">
                                            <i class="fas fa-history" aria-hidden="true"></i>
                                        </a>
                                        <button type="button"
                                                class="btn-icon-action"
                                                data-usage="{{ $record->id }}"
                                                @disabled($days !== null && $days < 0)
                                                data-toggle="tooltip"
                                                title="Record usage"
                                                aria-label="Record usage for {{ $record->batch_number }}">
                                            <i class="fas fa-dolly" aria-hidden="true"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ in_array($tab, ['low', 'out']) ? 5 : 9 }}" class="text-center py-5 text-muted">
                            {{ $catalogueEmpty ? 'The inventory catalogue is empty. Add items to get started.' : 'No records match this monitoring view and filters.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator'=>$records,'itemName'=>'records'])
</div>
