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
<!-- Modal: One-Time Credentials Confirmation Card -->
@php
    $credData = session('new_employee_credentials') ?: session('password_reset_credentials');
@endphp
@if($credData)
<div class="modal fade" id="credentialsModal" tabindex="-1" role="dialog" aria-labelledby="credentialsModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title font-weight-bold" id="credentialsModalLabel">
                    <i class="fas fa-check-circle mr-2"></i> Employee Account Credentials
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4" id="printableCredentials">
                <div class="text-center mb-3">
                    <h5 class="font-weight-bold text-dark mb-1">{{ $credData['full_name'] }}</h5>
                    <p class="text-xs text-muted mb-0">Official Login Credentials for Diagnostic Portal</p>
                </div>

                <div class="p-3 bg-light rounded border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <span class="text-xs text-uppercase font-weight-bold text-muted">Employee ID (Username)</span>
                        <span class="font-weight-bold text-primary" style="font-size: 1.1rem; font-family: monospace;" id="cred_employee_id">{{ $credData['employee_id'] }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-xs text-uppercase font-weight-bold text-muted">Login Password</span>
                        <span class="font-weight-bold text-dark" style="font-size: 1.1rem; font-family: monospace;" id="cred_password">{{ $credData['temporary_password'] ?: '[Configured Manually]' }}</span>
                    </div>
                </div>

                <div class="alert alert-warning text-xs mb-0">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    <strong>Important Security Note:</strong> Please record or share these credentials securely. The generated plaintext password cannot be retrieved once this window is closed.
                </div>
            </div>
            <div class="modal-footer bg-light justify-content-between">
                <div>
                    @if($credData['temporary_password'])
                        <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold mr-1" id="copyCredBtn">
                            <i class="fas fa-copy mr-1"></i> Copy Credentials
                        </button>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Print
                    </button>
                </div>
                <button type="button" class="btn btn-success btn-sm px-4 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    @if($credData)
        $('#credentialsModal').modal('show');
    @endif

    $('#copyCredBtn').click(function() {
        const empId = $('#cred_employee_id').text().trim();
        const pwd = $('#cred_password').text().trim();
        const textToCopy = "Portal Login Credentials\nEmployee ID: " + empId + "\nPassword: " + pwd;
        navigator.clipboard.writeText(textToCopy).then(function() {
            alert('Credentials copied to clipboard!');
        });
    });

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

    $(document).on('click', '.btn-delete-emp', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var name = $(this).data('name');
        var empid = $(this).data('empid');

        $('#deleteEmpForm').attr('action', "{{ url('/employees') }}/" + id);
        $('#delete_emp_name').text(name);
        $('#delete_emp_id').text(empid);
        $('#deleteEmpModal').modal('show');
    });
});
</script>
@endpush

<!-- Modal: Delete Employee Confirmation -->
@can('employees.delete')
<div class="modal fade" id="deleteEmpModal" tabindex="-1" role="dialog" aria-labelledby="deleteEmpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="deleteEmpForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deleteEmpModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Employee Record
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to delete employee <strong class="text-danger" id="delete_emp_name"></strong> (<span id="delete_emp_id"></span>)?
                    </p>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Deleting an employee will deactivate their login user account and soft-delete their staff profile while preserving historical audit logs.
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Confirm Delete
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan
