@extends('layouts.app')

@section('title', 'Expenses Directory')
@section('page-title', 'Administrative Cost Tracking')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Expenses</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-receipt mr-2 text-primary"></i>All Recorded Expenses</h5>
        @can('expenses.create')
            <a href="{{ route('expenses.create') }}" class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-plus mr-1"></i> Log Expense
            </a>
        @endcan
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
            <thead>
                <tr>
                    <th>Expense Number</th>
                    <th>Category</th>
                    <th>Amount (₹)</th>
                    <th>Expense Date</th>
                    <th>Payee</th>
                    <th>Payment Mode</th>
                    <th>Ref Number</th>
                    <th>Attachment</th>
                    <th>Created By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($expenses as $exp)
                    <tr>
                        <td class="font-weight-bold">{{ $exp->expense_number }}</td>
                        <td><span class="badge badge-light border">{{ $exp->category->name }}</span></td>
                        <td class="font-weight-bold text-danger">₹{{ number_format($exp->amount, 2) }}</td>
                        <td>{{ $exp->expense_date->format('d-M-Y') }}</td>
                        <td class="font-weight-bold">{{ $exp->payee }}</td>
                        <td><span class="badge badge-light border">{{ strtoupper($exp->payment_method) }}</span></td>
                        <td>{{ $exp->reference_number ?? '-' }}</td>
                        <td>
                            @if($exp->attachment)
                                <a href="{{ asset('storage/' . $exp->attachment) }}" target="_blank" class="btn btn-xs btn-outline-secondary">
                                    <i class="fas fa-download mr-1"></i> View file
                                </a>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $exp->creator->name }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">No expenses logged.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $expenses, 'itemName' => 'expenses'])
</div>
@endsection
