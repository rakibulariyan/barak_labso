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
    @can('inventory.consume')<div class="col-12 mb-3 text-right"><button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#consumptionsModal">Record Usage</button></div>@endcan
    @include('inventory.partials.consumptions_modal')
    <!-- Payouts Log -->
    <div class="col-12">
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

@include('inventory.partials.transaction_scripts')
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
