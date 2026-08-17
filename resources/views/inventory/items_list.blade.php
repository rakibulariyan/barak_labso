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
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-box-open mr-2 text-primary"></i>Register New Item</h5>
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

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold"><i class="fas fa-save mr-1"></i> Register Item</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Items Directory list -->
    <div class="col-md-{{ auth()->user()->hasPermission('inventory.create') ? '8' : '12' }}">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-list mr-2"></i>Items Master Directory</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Item Code</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Packaging Unit</th>
                            <th>Min / Max Level</th>
                            <th>Aggregate Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td class="font-weight-bold">{{ $item->item_code }}</td>
                                <td class="font-weight-bold">{{ $item->name }}</td>
                                <td><span class="badge badge-light border">{{ $item->category->name }}</span></td>
                                <td>{{ $item->unit }}</td>
                                <td>{{ $item->minimum_stock }} / {{ $item->maximum_stock }}</td>
                                <td>
                                    @php
                                        $stock = $item->stock;
                                        $lbl = 'success';
                                        if($stock <= $item->minimum_stock) $lbl = 'danger font-weight-bold';
                                    @endphp
                                    <span class="text-{{ $lbl }}">{{ $stock }} units</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No inventory items registered.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('components.pagination', ['paginator' => $items, 'itemName' => 'items'])
        </div>
    </div>
</div>
@endsection
