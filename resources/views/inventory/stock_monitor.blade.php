@extends('layouts.app')
@section('title', 'Stock Status')
@section('page-title', 'Stock Status')
@section('content')
<div class="lis-directory">
<div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
    <p class="text-muted small mb-0">Monitor current usable stock, replenishment needs, valuation, and batch expiry.</p>
    <div class="dropdown">
        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold" id="stockExportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
        </button>
        <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="stockExportDropdown">
            <a href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}" class="dropdown-item stock-export" data-format="pdf">
                <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
            </a>
            <a href="{{ request()->fullUrlWithQuery(['export'=>'excel']) }}" class="dropdown-item stock-export" data-format="excel">
                <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
            </a>
        </div>
    </div>
</div>
<form id="stockFilters" class="card lis-filter-card mb-3">
<div class="card-body py-2 px-3">
<div class="form-row"><div class="col-md-8"><label for="stockSearch" class="lis-filter-label">Search inventory</label><input id="stockSearch" name="search" class="form-control form-control-sm" value="{{ $search }}" placeholder="Item name, code, batch or supplier"></div>
<div class="col-md-3"><label for="stockCategory" class="lis-filter-label">Inventory category</label><select id="stockCategory" name="category" class="custom-select custom-select-sm"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
<div class="col-md-1 align-self-end"><button type="button" id="stockReset" class="btn btn-outline-secondary btn-sm w-100">Reset</button></div></div>
<input type="hidden" name="tab" value="{{ $tab }}"><input type="hidden" name="per_page" value="{{ $records->perPage() }}">
<button type="button" class="btn btn-light btn-sm d-md-none mt-2" data-toggle="collapse" data-target="#stockAdvanced" aria-expanded="false" aria-controls="stockAdvanced">More filters</button>
<div id="stockAdvanced" class="collapse d-md-block">
<div class="form-row mt-2">
<div class="col-md-3"><label for="stockItem" class="lis-filter-label">Item</label><select id="stockItem" name="item" class="custom-select custom-select-sm"><option value="">All items</option>@foreach($itemOptions as $option)<option value="{{ $option->id }}" @selected(request('item') == $option->id)>{{ $option->item_code }} · {{ $option->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="stockSupplier" class="lis-filter-label">Batch supplier</label><select id="stockSupplier" name="supplier" class="custom-select custom-select-sm"><option value="">All suppliers</option>@foreach($suppliers as $option)<option value="{{ $option->id }}" @selected(request('supplier') == $option->id)>{{ $option->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="stockExpiry" class="lis-filter-label">Batch expiry</label><select id="stockExpiry" name="expiry" class="custom-select custom-select-sm"><option value="">Any expiry</option>@foreach(['30'=>'Within 30 days','60'=>'Within 60 days','90'=>'Within 90 days','6months'=>'Within 6 months','expired'=>'Expired'] as $value=>$label)<option value="{{ $value }}" @selected(request('expiry') == $value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><label for="stockStatus" class="lis-filter-label">Batch status</label><select id="stockStatus" name="stock_status" class="custom-select custom-select-sm"><option value="">All remaining physical stock</option><option value="usable" @selected(request('stock_status') === 'usable')>Usable</option><option value="critical" @selected(request('stock_status') === 'critical')>Critical expiry</option></select></div>
</div>
<small class="text-muted d-block mt-2">Supplier, expiry and batch status apply to batch views and valuation. Low Stock and Out of Stock use complete item balances, filtered by item, category and item name/code search.</small>
<div class="form-row mt-2"><div class="col-md-3"><label for="stockSort" class="lis-filter-label">Sort records</label><select id="stockSort" name="sort" class="custom-select custom-select-sm">@foreach(['id'=>'Record order','name'=>'Item name','item_code'=>'Item code','available_stock'=>'Usable stock (items)','batch_number'=>'Batch number','expiry_date'=>'Expiry date','quantity'=>'Batch quantity','cost'=>'Unit cost'] as $value=>$label)<option value="{{ $value }}" @selected(request('sort','id') === $value)>{{ $label }}</option>@endforeach</select></div><div class="col-md-2"><label for="stockDirection" class="lis-filter-label">Direction</label><select id="stockDirection" name="direction" class="custom-select custom-select-sm"><option value="asc">Ascending</option><option value="desc" @selected(request('direction') === 'desc')>Descending</option></select></div></div>
</div>
</div>
</form>
<div id="stockResults" class="ajax-table-wrapper" aria-live="polite">@include('inventory.partials.stock_monitor')</div>
</div>
<div class="modal fade" id="batchDetails" tabindex="-1" aria-labelledby="batchDetailsTitle" aria-hidden="true"><div class="modal-dialog stock-drawer"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="batchDetailsTitle">Stock batch details</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close batch details"><span aria-hidden="true">&times;</span></button></div><div class="modal-body" id="batchDetailsBody"></div></div></div></div>
@include('inventory.partials.purchases_modal')
@include('inventory.partials.consumptions_modal')
@endsection
@include('inventory.partials.purchase_scripts')
@include('inventory.partials.transaction_scripts')
@push('styles')
<style>
.stock-drawer{margin:0 0 0 auto;max-width:480px;height:100%;}.stock-drawer .modal-content{height:100%;border:0;border-radius:0}.stock-drawer .modal-body{overflow-y:auto}#stockResults td{vertical-align:middle;padding:.65rem;border-color:#edf0f4}#stockResults th{font-size:.72rem;color:#667085;white-space:nowrap}#stockResults button:focus-visible,#stockResults a:focus-visible{outline:3px solid #80bdff}#stockResults .h4{font-size:1.25rem;overflow-wrap:anywhere}
@media(max-width:767px){#stockResults table,#stockResults tbody,#stockResults tr,#stockResults td{display:block;width:100%}#stockResults thead{display:none}#stockResults tr{padding:.75rem;border-bottom:6px solid #f4f6f9}#stockResults td{border:0;display:flex;justify-content:space-between;gap:1rem;padding:.3rem 0;text-align:right}#stockResults td:before{content:attr(data-label);font-size:.75rem;font-weight:600;color:#667085;text-align:left}#stockResults td:first-child{display:block;text-align:left}#stockResults td:first-child:before{display:none}#stockResults .stock-actions{justify-content:flex-end}#stockFilters label{margin-top:.5rem}.stock-drawer{max-width:100%}}
</style>
@endpush
@push('scripts')
<script>
$(function () {
 let request, timer;
 $('#stockResults').on('click', '[data-replenish]', function(){ $('#purchasesModal .select2-item').first().val(this.dataset.replenish).trigger('change'); $('#purchasesModal').modal('show'); });
 $('#stockResults').on('click', '[data-usage]', function(){ $('#inventory_batch_id').val(this.dataset.usage).trigger('change'); $('#consumptionsModal').modal('show'); });
 $('#inventory_batch_id').on('change', function(){ $('#quantity').attr('max', $(this).find(':selected').data('qty') || 0); });
 let detailRequest;
 $('#stockResults').on('click', '[data-batch-details]', function() {
  if (detailRequest) detailRequest.abort();
  $('#batchDetailsBody').text('Loading batch details…'); $('#batchDetails').modal('show');
  detailRequest = $.getJSON(@json(route('inventory.stock.index')), {batch_details:this.dataset.batchDetails}).done(data => $('#batchDetailsBody').html(data.html)).fail((xhr,status) => {if(status !== 'abort') $('#batchDetailsBody').text('Unable to load batch details. Please try again.');});
 });
 function labelCards() { $('#stockResults table').each(function() { const labels = $(this).find('thead th').map(function(){return $(this).text();}).get(); $(this).find('tbody tr').each(function() { $(this).children('td').each(function(i){ if(!this.colSpan || this.colSpan === 1) this.dataset.label=labels[i] || ''; }); }); }); }
 labelCards();
 $('.stock-export').on('click', function() { this.href = @json(route('inventory.stock.index')) + '?' + $('#stockFilters').serialize() + '&export=' + this.dataset.format; });
 window.performSearch = function(page = 1, perPage) {
  if (perPage) $('#stockFilters [name=per_page]').val(perPage);
  if (request) request.abort();
  $('#stockResults').attr('aria-busy', 'true').css('opacity', '.5');
  const query = $('#stockFilters').serialize() + '&page=' + page;
  request = $.getJSON(@json(route('inventory.stock.index')), query).done(function(data) {
   $('#stockResults').html(data.html); labelCards(); history.replaceState({}, '', '?' + query);
   const batches = $('#inventory_batch_id').empty().append(new Option('Select Batch', ''));
   (data.usableBatches || []).forEach(batch => { const option = new Option(batch.label, batch.id); option.dataset.qty = batch.quantity; batches.append(option); });
  }).fail(function(xhr, status) { if(status !== 'abort') alert('Unable to load stock. Please try again.'); })
  .always(function() { $('#stockResults').attr('aria-busy', 'false').css('opacity', '1'); });
 };
 $('#stockSearch').on('input', function() { clearTimeout(timer); timer = setTimeout(() => performSearch(), 300); });
 $('#stockFilters select').on('change', () => performSearch());
 $('#stockFilters').on('submit', function(e) { e.preventDefault(); performSearch(); });
 $('#stockReset').on('click', function() { $('#stockSearch').val(''); $('#stockFilters select').val(''); $('#stockSort').val('id'); $('#stockDirection').val('asc'); $('#stockFilters [name=tab]').val('all'); performSearch(); });
 $('#stockResults').on('click', '[data-stock-tab]', function() { $('#stockFilters [name=tab]').val(this.dataset.stockTab); performSearch(); });
 $('#stockResults').on('click', '.custom-pagination-container a', function(e) { e.preventDefault(); performSearch(new URL(this.href).searchParams.get('page')); });
});
</script>
@endpush
