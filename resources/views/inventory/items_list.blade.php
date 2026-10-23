@extends('layouts.app')

@section('title', 'Items Master')
@section('page-title', 'Inventory Items Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Items Master</li>
@endsection

@section('content')
<div class="row">
    <!-- Register Item Form -->
    @can('inventory.create')
        <div class="col-md-4">
            <div class="card card-primary card-outline shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-box-open mr-2 text-primary"></i>Register New Item</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('inventory.items.store') }}" method="POST">
                        @csrf
                        
                        <div class="form-group">
                            <label for="name">Item Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="Reagent Bottle, Blood Collection Tubes" required>
                        </div>

                        <div class="form-group">
                            <label for="inventory_category_id">Inventory Category <span class="text-danger">*</span></label>
                            <select name="inventory_category_id" id="inventory_category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="unit">Packaging Unit <span class="text-danger">*</span></label>
                            <input type="text" name="unit" id="unit" class="form-control" placeholder="e.g. Box of 100, 500ml Bottle, Vial" required>
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="minimum_stock">Min Stock Level <span class="text-danger">*</span></label>
                                    <input type="number" name="minimum_stock" id="minimum_stock" class="form-control" value="5" required min="0">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="maximum_stock">Max Stock Level <span class="text-danger">*</span></label>
                                    <input type="number" name="maximum_stock" id="maximum_stock" class="form-control" value="50" required min="0">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Register Item
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Items Directory list -->
    <div class="col-md-{{ auth()->user()->hasPermission('inventory.create') ? '8' : '12' }}">
        <div class="card card-outline card-success shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-list mr-2"></i>Items Master Directory</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th>Item Code</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Packaging Unit</th>
                                <th>Min / Max Level</th>
                                <th>Aggregate Stock</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $item)
                                <tr>
                                    <td class="font-weight-bold text-primary">{{ $item->item_code }}</td>
                                    <td class="font-weight-bold text-dark">{{ $item->name }}</td>
                                    <td><span class="badge badge-light border">{{ $item->category->name ?? 'N/A' }}</span></td>
                                    <td>{{ $item->unit }}</td>
                                    <td>{{ $item->minimum_stock }} / {{ $item->maximum_stock }}</td>
                                    <td>
                                        @php
                                            $stock = $item->stock;
                                            $lbl = $item->is_low_stock ? 'danger font-weight-bold' : 'success';
                                        @endphp
                                        <span class="text-{{ $lbl }}">{{ $stock }} units</span>
                                    </td>
                                    <td class="text-center">
                                        @if($item->is_active)
                                            <span class="badge badge-pill badge-success px-2 py-1">Active</span>
                                        @else
                                            <span class="badge badge-pill badge-secondary px-2 py-1">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <div class="btn-group btn-group-sm">
                                            @can('inventory.create')
                                                <!-- Edit Item Button -->
                                                <button type="button" class="btn btn-outline-primary btn-xs px-2 shadow-none btn-edit-item" 
                                                    data-id="{{ $item->id }}"
                                                    data-name="{{ $item->name }}"
                                                    data-category-id="{{ $item->inventory_category_id }}"
                                                    data-unit="{{ $item->unit }}"
                                                    data-min="{{ $item->minimum_stock }}"
                                                    data-max="{{ $item->maximum_stock }}"
                                                    data-active="{{ $item->is_active ? '1' : '0' }}"
                                                    title="Edit Item" data-toggle="tooltip">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <!-- Toggle Status Form -->
                                                <form action="{{ route('inventory.items.toggle', $item->id) }}" method="POST" class="d-inline ml-1">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-{{ $item->is_active ? 'warning' : 'success' }} btn-xs px-2 shadow-none" 
                                                        title="{{ $item->is_active ? 'Deactivate' : 'Activate' }}" data-toggle="tooltip">
                                                        <i class="fas fa-{{ $item->is_active ? 'ban' : 'check' }}"></i>
                                                    </button>
                                                </form>

                                                <!-- Delete Item Button -->
                                                <button type="button" class="btn btn-outline-danger btn-xs px-2 shadow-none ml-1 btn-delete-item" 
                                                    data-id="{{ $item->id }}"
                                                    data-name="{{ $item->name }}"
                                                    data-code="{{ $item->item_code }}"
                                                    title="Delete Item" data-toggle="tooltip">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No inventory items registered.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @include('components.pagination', ['paginator' => $items, 'itemName' => 'items'])
        </div>
    </div>
</div>

<!-- Modal: Edit Inventory Item -->
@can('inventory.create')
<div class="modal fade" id="editItemModal" tabindex="-1" role="dialog" aria-labelledby="editItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="editItemForm" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="editItemModalLabel">
                        <i class="fas fa-edit mr-2"></i> Edit Inventory Item
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label for="edit_name" class="font-weight-bold small text-uppercase text-muted">Item Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_inventory_category_id" class="font-weight-bold small text-uppercase text-muted">Category <span class="text-danger">*</span></label>
                        <select name="inventory_category_id" id="edit_inventory_category_id" class="form-control" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_unit" class="font-weight-bold small text-uppercase text-muted">Packaging Unit <span class="text-danger">*</span></label>
                        <input type="text" name="unit" id="edit_unit" class="form-control" required>
                    </div>

                    <div class="row">
                        <div class="col-6">
                            <div class="form-group">
                                <label for="edit_minimum_stock" class="font-weight-bold small text-uppercase text-muted">Min Stock <span class="text-danger">*</span></label>
                                <input type="number" name="minimum_stock" id="edit_minimum_stock" class="form-control" required min="0">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label for="edit_maximum_stock" class="font-weight-bold small text-uppercase text-muted">Max Stock <span class="text-danger">*</span></label>
                                <input type="number" name="maximum_stock" id="edit_maximum_stock" class="form-control" required min="0">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="edit_is_active" class="font-weight-bold small text-uppercase text-muted">Status</label>
                        <select name="is_active" id="edit_is_active" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold">
                        <i class="fas fa-save mr-1"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Delete Inventory Item Confirmation -->
<div class="modal fade" id="deleteItemModal" tabindex="-1" role="dialog" aria-labelledby="deleteItemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="deleteItemForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deleteItemModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Inventory Item
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to delete the inventory item <strong class="text-danger" id="delete_item_name"></strong> (<span id="delete_item_code"></span>)?
                    </p>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Items with historical batches, purchases, or consumptions cannot be deleted to preserve clinical stock audit trails. If referenced, please deactivate instead.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Delete Item
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-edit-item').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var categoryId = $(this).data('category-id');
        var unit = $(this).data('unit');
        var min = $(this).data('min');
        var max = $(this).data('max');
        var active = $(this).data('active');

        $('#editItemForm').attr('action', "{{ url('/inventory/items') }}/" + id);
        $('#edit_name').val(name);
        $('#edit_inventory_category_id').val(categoryId);
        $('#edit_unit').val(unit);
        $('#edit_minimum_stock').val(min);
        $('#edit_maximum_stock').val(max);
        $('#edit_is_active').val(active);

        $('#editItemModal').modal('show');
    });

    $('.btn-delete-item').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var code = $(this).data('code');

        $('#deleteItemForm').attr('action', "{{ url('/inventory/items') }}/" + id);
        $('#delete_item_name').text(name);
        $('#delete_item_code').text(code);

        $('#deleteItemModal').modal('show');
    });
});
</script>
@endpush
