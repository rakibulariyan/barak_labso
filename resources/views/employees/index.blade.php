@extends('layouts.app')

@section('title', 'Employees Directory')
@section('page-title', 'Staff Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Employees</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-users mr-2 text-primary"></i>All Registered Employees</h5>
        @can('employees.create')
            <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-user-plus mr-1"></i> Register Employee
            </a>
        @endcan
    </div>
    <div class="card-body">
        <table id="employees-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Employee ID</th>
                    <th>Full Name</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Mobile</th>
                    <th>Status</th>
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
    $('#employees-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('employees.index') }}",
        columns: [
            {
                data: 'photo',
                name: 'photo',
                orderable: false,
                searchable: false,
                render: function(data) {
                    var src = data ? "{{ asset('storage') }}/" + data : "https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png";
                    return '<img src="' + src + '" class="img-circle elevation-1" style="width: 40px; height: 40px; object-fit: cover;">';
                }
            },
            { data: 'employee_id', name: 'user.employee_id' },
            { data: 'full_name', name: 'full_name' },
            { data: 'department.name', name: 'department.name', defaultContent: 'N/A' },
            { data: 'designation.name', name: 'designation.name', defaultContent: 'N/A' },
            { data: 'mobile', name: 'mobile' },
            { data: 'status', name: 'user.status', searchable: false },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });
});
</script>
@endpush
