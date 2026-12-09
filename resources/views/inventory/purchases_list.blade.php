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
    @can('inventory.purchase')<div class="col-12 mb-3 text-right"><button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#purchasesModal">Receive Stock</button></div>@endcan
    @include('inventory.partials.purchases_modal')
    <!-- Purchases log directory -->
    <div class="col-12">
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
            @include('components.pagination', ['paginator' => $purchases, 'itemName' => 'purchases'])
        </div>
    </div>
</div>
@endsection

@include('inventory.partials.transaction_scripts')
@include('inventory.partials.purchase_scripts')
