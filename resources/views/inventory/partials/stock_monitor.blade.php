@if($unknownCosts > 0)
<div class="alert alert-warning small">Valuation excludes {{ $unknownCosts }} usable batch(es) with unknown unit cost.</div>
@endif
<div class="row">
@foreach(['all'=>'Active Stock Batches','value'=>'Current Usable Stock Valuation','low'=>'Low Stock Items','out'=>'Out of Stock Items','near'=>'Near Expiry Batches','expired'=>'Expired Batches'] as $key => $label)
<div class="col-6 col-lg-4 col-xl-2 mb-3"><button class="card card-body text-left h-100 w-100 border-0" type="button" data-stock-tab="{{ $key === 'value' ? 'all' : $key }}"><small class="text-muted">{{ $label }}</small><strong class="h4 mb-0">{{ $key === 'value' ? '₹'.number_format($valuation, 2) : number_format($key === 'all' ? $active : $counts[$key]) }}</strong></button></div>
@endforeach
</div>
<div class="card shadow-none"><div class="card-header p-2"><div class="d-flex overflow-auto" role="tablist">
@foreach(['all'=>'All Batches','low'=>'Low Stock','out'=>'Out of Stock','near'=>'Near Expiry','expired'=>'Expired'] as $key => $label)
<button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" class="btn btn-sm text-nowrap mr-2 {{ $tab === $key ? 'btn-primary' : 'btn-light' }}" data-stock-tab="{{ $key }}">{{ $label }} <span class="badge badge-light">{{ $counts[$key] }}</span></button>
@endforeach
</div></div><div class="table-responsive"><table class="table table-hover table-sm mb-0"><thead>
@if(in_array($tab, ['low','out']))
<tr><th>Item / category</th><th>Usable stock</th><th>Minimum / maximum</th><th>Suggested replenishment</th><th>Actions</th></tr>
@else
<tr><th>Item / category</th><th>Batch</th><th>Expiry</th><th>Physical quantity / unit</th><th class="text-right">Unit cost</th><th class="text-right">Remaining value</th><th>Supplier</th><th>Status</th><th>Actions</th></tr>
@endif
</thead><tbody>
@forelse($records as $record)
@if(in_array($tab, ['low','out']))
<tr><td><strong>{{ $record->name }}</strong><small class="d-block text-muted">{{ $record->item_code }} · {{ $record->category?->name }}</small></td><td>{{ $record->stock }} {{ $record->unit }}</td><td>{{ $record->minimum_stock }} / {{ $record->maximum_stock ?: 'Unlimited' }}</td><td>{{ $record->suggested_replenishment === null ? 'Review thresholds' : $record->suggested_replenishment.' '.$record->unit }}</td><td>@can('inventory.purchase')<button type="button" data-replenish="{{ $record->id }}" class="btn btn-sm btn-outline-primary">Replenish stock</button>@endcan</td></tr>
@else
@php
 $days = $record->expiry_date ? (int) today()->diffInDays($record->expiry_date, false) : null;
 $status = $record->expiryStatus($nearMonths, $criticalDays);
@endphp
<tr><td><strong>{{ $record->inventoryItem->name }}</strong><small class="d-block text-muted">{{ $record->inventoryItem->item_code }} · {{ $record->inventoryItem->category?->name }}</small></td><td class="text-nowrap">{{ $record->batch_number }}</td><td>{{ $record->expiry_date?->format('d M Y') ?? 'Not applicable' }}<small class="d-block text-muted">{{ $days === null ? '' : ($days < 0 ? abs($days).' days expired' : $days.' days remaining') }}</small></td><td>{{ $record->quantity }} {{ $record->inventoryItem->unit }}</td><td class="text-right">{{ $record->cost === null ? 'Unknown' : number_format($record->cost, 2) }}</td><td class="text-right">{{ $record->cost === null ? 'Unknown' : number_format($record->quantity * $record->cost, 2) }}</td><td>{{ $record->supplier?->name ?? 'Unknown' }}</td><td><span class="badge badge-{{ $days !== null && $days < 0 ? 'danger' : ($status === 'Normal' ? 'success' : 'warning') }}">{{ $status }}</span></td><td class="stock-actions text-nowrap"><button type="button" class="btn btn-sm btn-light" data-batch-details="{{ $record->id }}" title="View batch" aria-label="View batch {{ $record->batch_number }}"><i class="fas fa-eye"></i></button> @can('inventory.consume') <a class="btn btn-sm btn-light" href="{{ route('inventory.consumptions.index', ['item'=>$record->inventory_item_id, 'batch'=>$record->id]) }}" title="Movement history" aria-label="Movement history for {{ $record->batch_number }}"><i class="fas fa-history"></i></a> <button type="button" class="btn btn-sm btn-light" data-usage="{{ $record->id }}" @disabled($days !== null && $days < 0) title="Record usage" aria-label="Record usage for {{ $record->batch_number }}"><i class="fas fa-dolly"></i></button> @endcan </td></tr>
@endif
@empty
<tr><td colspan="8" class="text-center py-5 text-muted">{{ $catalogueEmpty ? 'The inventory catalogue is empty. Add items to get started.' : 'No records match this monitoring view and filters.' }}</td></tr>
@endforelse
</tbody></table></div>@include('components.pagination', ['paginator'=>$records,'itemName'=>'records'])</div>
