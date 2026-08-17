@extends('layouts.app')

@section('title', 'Patients Directory')
@section('page-title', 'Patient Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Patients</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-user-injured mr-2 text-primary"></i>Patient Directory</h5>
        @can('patients.create')
            <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-user-plus mr-1"></i> Register Patient
            </a>
        @endcan
    </div>
    <div class="card-body">
        <table id="patients-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th>Patient ID</th>
                    <th>Full Name</th>
                    <th>Gender</th>
                    <th>Age</th>
                    <th>Mobile</th>
                    <th>City</th>
                    <th>Registration Date</th>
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
    $('#patients-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('patients.index') }}",
        columns: [
            { data: 'patient_id', name: 'patient_id', className: 'font-weight-bold' },
            { data: 'name', name: 'name' },
            { 
                data: 'gender', 
                name: 'gender',
                render: function(data) {
                    return data ? data.charAt(0).toUpperCase() + data.slice(1) : '-';
                }
            },
            { data: 'age', name: 'age' },
            { data: 'mobile', name: 'mobile' },
            { data: 'city', name: 'city', defaultContent: '-' },
            { 
                data: 'created_at', 
                name: 'created_at',
                render: function(data) {
                    if(!data) return '-';
                    var date = new Date(data);
                    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                }
            },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
});
</script>
@endpush
