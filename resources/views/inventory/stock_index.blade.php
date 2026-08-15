@extends('layouts.app')

@section('title', 'Warehouse Stock status')
@section('page-title', 'Stock Batches Status')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Stock Status</li>
@endsection

@section('content')
<!-- Expiry & Low Stock Alerts -->
<div class="row">
    <!-- Low Stock warning box -->
    <div class="col-md-6">
        <div class="card card-danger card-outline">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-danger"><i class="fas fa-exclamation-triangle mr-2"></i>Critical Low Stock Warnings</h6>
            </div>
            <div class="card-body p-0 text-sm">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Min Level</th>
                            <th>Current Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStock as $item)
                            <tr class="table-danger">
                                <td class="font-weight-bold">{{ $item->name }}</td>
                                <td>{{ $item->minimum_stock }} units</td>
                                <td class="font-weight-bold">{{ $item->stock }} units</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-3">All materials stock levels within normal ranges.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Near Expiry box -->
    <div class="col-md-6">
        <div class="card card-warning card-outline">
            <div class="card-header bg-light">
                <h6 class="m-0 font-weight-bold text-warning"><i class="fas fa-hourglass-half mr-2"></i>Near Expiry Batches (&lt; 6 Months)</h6>
            </div>
            <div class="card-body p-0 text-sm">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Batch No.</th>
                            <th>Expiry Date</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($nearExpiry as $batch)
                            <tr class="table-warning">
                                <td class="font-weight-bold">{{ $batch->inventoryItem->name }}</td>
                                <td>{{ $batch->batch_number }}</td>
                                <td class="font-weight-bold">{{ $batch->expiry_date->format('d-M-Y') }}</td>
                                <td>{{ $batch->quantity }} units</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">No batches nearing expiry limits.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Stock Batches directory list -->
<div class="card card-outline card-primary mt-4">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-warehouse mr-2 text-primary"></i>Active Stock Batches</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Batch No.</th>
                    <th>Expiry Date</th>
                    <th>Available Quantity</th>
                    <th>Unit Cost (₹)</th>
                    <th>Supplier</th>
                </tr>
            </thead>
            <tbody>
                @forelse($batches as $batch)
                    <tr>
                        <td>{{ $batch->inventoryItem->item_code }}</td>
                        <td class="font-weight-bold">{{ $batch->inventoryItem->name }}</td>
                        <td class="font-weight-bold">{{ $batch->batch_number }}</td>
                        <td class="font-weight-bold {{ $batch->expiry_date->isPast() ? 'text-danger' : ($batch->expiry_date->diffInMonths(now()) < 6 ? 'text-warning' : 'text-muted') }}">
                            {{ $batch->expiry_date->format('d-M-Y') }}
                        </td>
                        <td class="font-weight-bold text-success">{{ $batch->quantity }} units</td>
                        <td>₹{{ number_format($batch->cost, 2) }}</td>
                        <td>{{ $batch->supplier->name ?? 'N/A' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No active stock batches found. Please record purchases to add stock.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
