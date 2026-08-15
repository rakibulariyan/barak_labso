@extends('layouts.app')

@section('title', 'Refund Logs')
@section('page-title', 'Refunds History')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
    <li class="breadcrumb-item active">Refunds</li>
@endsection

@section('content')
<div class="card card-outline card-danger">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-undo mr-2"></i>Refund Logs Directory</h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Refund Date</th>
                    <th>Invoice No.</th>
                    <th>Patient Name</th>
                    <th>Amount Refunded (₹)</th>
                    <th>Reason</th>
                    <th>Refund Mode</th>
                    <th>Processed By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($refunds as $ref)
                    <tr>
                        <td class="font-weight-bold">{{ $ref->refund_date->format('d-M-Y') }}</td>
                        <td>{{ $ref->invoice->invoice_number }}</td>
                        <td class="font-weight-bold">{{ $ref->invoice->patient->name }}</td>
                        <td class="text-danger font-weight-bold">₹{{ number_format($ref->amount, 2) }}</td>
                        <td>{{ $ref->reason }}</td>
                        <td><span class="badge badge-light border">{{ strtoupper($ref->payment_method) }}</span></td>
                        <td>{{ $ref->processor->name }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No refunds recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
