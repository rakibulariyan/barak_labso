@extends('layouts.app')

@section('title', 'Log Consumptions')
@section('page-title', 'Stock Consumption History')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Consumptions</li>
@endsection

@section('content')
<div class="row">
    <!-- Log Payout Form -->
    @can('inventory.consume')
        <div class="col-md-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h5 class="m-0 font-weight-bold"><i class="fas fa-dolly-flatbed mr-2 text-primary"></i>Record Material Usage</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('inventory.consumptions.store') }}" method="POST">
                        @csrf
                        
                        <div class="form-group">
                            <label for="inventory_batch_id">Select Stock Batch <span class="text-danger">*</span></label>
                            <select name="inventory_batch_id" id="inventory_batch_id" class="form-control" required>
                                <option value="">Select Batch</option>
                                @foreach($batches as $batch)
                                    <option value="{{ $batch->id }}" data-qty="{{ $batch->quantity }}">
                                        {{ $batch->inventoryItem->name }} (Batch: {{ $batch->batch_number }} - Avail: {{ $batch->quantity }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="quantity">Quantity Consumed <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="quantity" class="form-control" required min="1">
                        </div>

                        <div class="form-group">
                            <label for="department_id">Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="department_id" class="form-control" required>
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="reason">Reason / Purpose</label>
                            <input type="text" name="reason" id="reason" class="form-control" placeholder="CBC testing app, general laboratory usage...">
                        </div>

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold"><i class="fas fa-save mr-1"></i> Log Consumption</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan

    <!-- Payouts Log -->
    <div class="col-md-{{ auth()->user()->hasPermission('inventory.consume') ? '8' : '12' }}">
        <div class="card card-outline card-success">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold text-success"><i class="fas fa-history mr-2"></i>Consumption Logs Ledger</h5>
            </div>
            <div class="card-body p-0">
                <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                    <thead>
                        <tr>
                            <th>Consumption Date</th>
                            <th>Item Name</th>
                            <th>Batch No.</th>
                            <th>Quantity</th>
                            <th>Department</th>
                            <th>Reason</th>
                            <th>Logged By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($consumptions as $con)
                            <tr>
                                <td class="font-weight-bold">{{ $con->consumption_date->format('d-M-Y') }}</td>
                                <td class="font-weight-bold">{{ $con->inventoryItem->name }}</td>
                                <td>{{ $con->batch->batch_number ?? 'N/A' }}</td>
                                <td class="font-weight-bold text-danger">{{ $con->quantity }} units</td>
                                <td><span class="badge badge-light border">{{ $con->department->name ?? 'N/A' }}</span></td>
                                <td>{{ $con->reason ?? '-' }}</td>
                                <td>{{ $con->consumer->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No consumptions logged.</td>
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
    $('#inventory_batch_id').change(function() {
        var selectedOpt = $(this).find('option:selected');
        var qty = selectedOpt.data('qty');
        if (qty) {
            $('#quantity').attr('max', qty);
        } else {
            $('#quantity').removeAttr('max');
        }
    });
});
</script>
@endpush
