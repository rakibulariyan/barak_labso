@extends('layouts.app')

@section('title', 'Log Purchases')
@section('page-title', 'Purchase Orders Ledger')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Purchases</li>
@endsection

@section('content')
<div class="row">
    <!-- Log Payout Form -->
    @can('inventory.purchase')
        <div class="col-md-5">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-truck-loading mr-2 text-primary"></i>Receive Incoming Stock</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('inventory.purchases.store') }}" method="POST">
                        @csrf
                        
                        <div class="form-group">
                            <label for="supplier_id">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="form-control" required>
                                <option value="">Select Supplier</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="invoice_number">Supplier Invoice No.</label>
                                    <input type="text" name="invoice_number" id="invoice_number" class="form-control">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="purchase_date">Received Date <span class="text-danger">*</span></label>
                                    <input type="date" name="purchase_date" id="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="dropdown-divider my-3"></div>
                        <h6 class="font-weight-bold text-muted mb-2">Replenish Items</h6>
                        
                        <div id="p-items-wrapper">
                            <!-- Dynamic Row 1 -->
                            <div class="p-item-row border rounded p-2 mb-2 bg-light text-xs">
                                <div class="form-group mb-1">
                                    <label class="mb-0 font-weight-bold">Select Material Item</label>
                                    <select name="items[0][inventory_item_id]" class="form-control form-control-sm" required>
                                        <option value="">Choose Material</option>
                                        @foreach($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->item_code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group mb-1">
                                            <label class="mb-0 font-weight-bold">Batch Number</label>
                                            <input type="text" name="items[0][batch_number]" class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group mb-1">
                                            <label class="mb-0 font-weight-bold">Expiry Date</label>
                                            <input type="date" name="items[0][expiry_date]" class="form-control form-control-sm" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="mb-0 font-weight-bold">Qty Received</label>
                                            <input type="number" name="items[0][quantity]" class="form-control form-control-sm" required min="1">
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group mb-0">
                                            <label class="mb-0 font-weight-bold">Unit Cost (₹)</label>
                                            <input type="number" step="0.01" name="items[0][unit_cost]" class="form-control form-control-sm" required min="0.01">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="btn btn-xs btn-outline-primary mt-2" id="add-row-btn">
                            <i class="fas fa-plus mr-1"></i> Add Another Row
                        </button>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold mt-4"><i class="fas fa-save mr-1"></i> Log Purchase Order</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Purchases log directory -->
    <div class="col-md-{{ auth()->user()->hasPermission('inventory.purchase') ? '7' : '12' }}">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>Purchase Log Ledger</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Purchase No.</th>
                            <th>Supplier</th>
                            <th>Invoice No.</th>
                            <th>Total Cost (₹)</th>
                            <th>Received Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $pur)
                            <tr>
                                <td class="font-weight-bold">{{ $pur->purchase_number }}</td>
                                <td class="font-weight-bold">{{ $pur->supplier->name }}</td>
                                <td>{{ $pur->invoice_number ?? '-' }}</td>
                                <td class="font-weight-bold text-success">₹{{ number_format($pur->total_cost, 2) }}</td>
                                <td>{{ $pur->purchase_date->format('d-M-Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No purchases received yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var rowIndex = 1;
    $('#add-row-btn').click(function() {
        var newRow = `
            <div class="p-item-row border rounded p-2 mb-2 bg-light text-xs position-relative">
                <button type="button" class="close text-danger remove-row-btn" style="position: absolute; right: 5px; top: 2px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <div class="form-group mb-1">
                    <label class="mb-0 font-weight-bold">Select Material Item</label>
                    <select name="items[\${rowIndex}][inventory_item_id]" class="form-control form-control-sm" required>
                        <option value="">Choose Material</option>
                        @foreach($items as $item)
                            <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->item_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-1">
                            <label class="mb-0 font-weight-bold">Batch Number</label>
                            <input type="text" name="items[\${rowIndex}][batch_number]" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-1">
                            <label class="mb-0 font-weight-bold">Expiry Date</label>
                            <input type="date" name="items[\${rowIndex}][expiry_date]" class="form-control form-control-sm" required>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label class="mb-0 font-weight-bold">Qty Received</label>
                            <input type="number" name="items[\${rowIndex}][quantity]" class="form-control form-control-sm" required min="1">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group mb-0">
                            <label class="mb-0 font-weight-bold">Unit Cost (₹)</label>
                            <input type="number" step="0.01" name="items[\${rowIndex}][unit_cost]" class="form-control form-control-sm" required min="0.01">
                        </div>
                    </div>
                </div>
            </div>
        `;
        $('#p-items-wrapper').append(newRow);
        rowIndex++;
    });

    $(document).on('click', '.remove-row-btn', function() {
        $(this).closest('.p-item-row').remove();
    });
});
</script>
@endpush
