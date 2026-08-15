@extends('layouts.app')

@section('title', 'Test Requests')
@section('page-title', 'Test Requests Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Test Requests</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-file-medical mr-2 text-primary"></i>All Registrations</h5>
        @can('orders.create')
            <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-user-plus mr-1"></i> New Registration
            </a>
        @endcan
    </div>
    <div class="card-body">
        <table id="orders-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Referral Partner</th>
                    <th>Net Amount</th>
                    <th>Status</th>
                    <th>Registered By</th>
                    <th>Request Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('#orders-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('orders.index') }}",
        order: [[6, 'desc']],
        columns: [
            { data: 'order_number', name: 'order_number', className: 'font-weight-bold' },
            { data: 'patient.name', name: 'patient.name' },
            { data: 'referral_partner.name', name: 'referralPartner.name', defaultContent: 'Direct' },
            { 
                data: 'net_amount', 
                name: 'net_amount',
                render: function(data) {
                    return '₹' + parseFloat(data).toFixed(2);
                }
            },
            { 
                data: 'status', 
                name: 'status',
                render: function(data) {
                    var badge = 'secondary';
                    if (data === 'processing') badge = 'info';
                    if (data === 'released') badge = 'success';
                    if (data === 'cancelled') badge = 'danger';
                    return '<span class="badge badge-' + badge + '">' + data.charAt(0).toUpperCase() + data.slice(1) + '</span>';
                }
            },
            { data: 'creator.name', name: 'creator.name' },
            { 
                data: 'created_at', 
                name: 'created_at',
                render: function(data) {
                    if(!data) return '-';
                    var date = new Date(data);
                    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
            },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
});
</script>
@endpush
