<h5>{{ $batch->inventoryItem->name }}</h5>
<p class="text-muted">{{ $batch->inventoryItem->item_code }} · {{ $batch->inventoryItem->category?->name }}</p>
<dl class="row small">
@foreach(['Batch'=>$batch->batch_number,'Supplier'=>$batch->supplier?->name ?? 'Unknown','Stock unit'=>$batch->inventoryItem->unit,'Received date'=>$batch->purchase_date?->format('d M Y') ?? 'Unknown','Expiry'=>$batch->expiry_date?->format('d M Y') ?? 'Not applicable','Received quantity'=>$receipts->isEmpty() ? 'No linked purchase records' : $receipts->sum('quantity'),'Recorded consumption'=>$batch->consumptions_sum_quantity ?? 0,'Current physical quantity'=>$batch->quantity,'Current usable quantity'=>$usable,'Historical unit cost'=>$batch->cost ?? 'Unknown','Remaining physical value'=>$batch->cost === null ? 'Unknown' : number_format($batch->quantity * $batch->cost, 2),'Remaining usable value'=>$batch->cost === null ? 'Unknown' : number_format($usable * $batch->cost, 2)] as $label=>$value)
<dt class="col-6 text-muted font-weight-normal">{{ $label }}</dt><dd class="col-6 text-right">{{ $value }}</dd>
@endforeach
</dl>
<h6>Purchase references</h6>
@forelse($receipts as $receipt)
<div class="border-bottom py-2 small">{{ $receipt->purchase?->purchase_number ?? 'Unknown purchase' }}<span class="float-right">{{ $receipt->quantity }} {{ $batch->inventoryItem->unit }}</span><small class="d-block text-muted">{{ $receipt->purchase?->purchase_date?->format('d M Y') }}</small></div>
@empty
<p class="small text-muted">No linked purchase records are available for this batch.</p>
@endforelse
@can('inventory.consume')
<a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('inventory.consumptions.index', ['item'=>$batch->inventory_item_id, 'batch'=>$batch->id]) }}">Consumption history</a>
@endcan
