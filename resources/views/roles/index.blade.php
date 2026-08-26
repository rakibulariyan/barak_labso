@extends('layouts.app')

@section('title', 'Role Access Management')
@section('page-title', 'Role Access Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Role Access</li>
@endsection

@section('content')
<div class="row">
    <!-- Top Summary Stat Cards -->
    <div class="col-md-4 col-sm-6 mb-3">
        <div class="card shadow-sm border-0 border-left-primary h-100 py-2">
            <div class="card-body py-2">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Defined System Roles</div>
                        <div class="h5 mb-0 font-weight-bold text-dark">{{ $roles->count() }} Roles</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-user-shield fa-2x text-primary opacity-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-sm-6 mb-3">
        <div class="card shadow-sm border-0 border-left-success h-100 py-2">
            <div class="card-body py-2">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Granular Permissions</div>
                        <div class="h5 mb-0 font-weight-bold text-dark">{{ $totalPermissions }} Across {{ $permissionGroups->count() }} Modules</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-key fa-2x text-success opacity-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4 col-sm-12 mb-3">
        <div class="card shadow-sm border-0 border-left-info h-100 py-2">
            <div class="card-body py-2">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Active Assigned Users</div>
                        <div class="h5 mb-0 font-weight-bold text-dark">{{ $roles->sum('users_count') }} Users</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-info opacity-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-shield-alt mr-2 text-primary"></i>System Roles & Authorization Profiles
                </h5>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <a href="{{ route('roles.matrix') }}" class="btn btn-sm btn-outline-info font-weight-bold">
                        <i class="fas fa-th mr-1"></i> Role-Permission Matrix
                    </a>
                    @can('roles.create')
                        <button type="button" class="btn btn-sm btn-primary font-weight-bold" data-toggle="modal" data-target="#createRoleModal">
                            <i class="fas fa-plus mr-1"></i> Add Custom Role
                        </button>
                    @endcan
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0 text-sm">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th style="width: 5%;">ID</th>
                                <th style="width: 20%;">Role Name & Slug</th>
                                <th style="width: 25%;">Description</th>
                                <th style="width: 12%;" class="text-center">Role Type</th>
                                <th style="width: 10%;" class="text-center">Users</th>
                                <th style="width: 15%;">Permissions</th>
                                <th style="width: 13%;" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $role)
                                @php
                                    $permPct = $totalPermissions > 0 ? round(($role->permissions_count / $totalPermissions) * 100) : 0;
                                @endphp
                                <tr>
                                    <td class="font-weight-bold text-muted">{{ $role->id }}</td>
                                    <td>
                                        <strong class="d-block text-dark font-weight-bold" style="font-size: 0.95rem;">
                                            {{ $role->name }}
                                        </strong>
                                        <code class="text-muted" style="font-size: 0.82rem;">{{ $role->slug }}</code>
                                    </td>
                                    <td>
                                        <span class="text-muted">{{ $role->description ?: 'Standard laboratory operations role' }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($role->is_system || $role->slug === 'admin')
                                            <span class="badge badge-light border text-primary font-weight-bold px-2 py-1">
                                                <i class="fas fa-lock mr-1"></i> System Role
                                            </span>
                                        @else
                                            <span class="badge badge-light border text-secondary px-2 py-1">
                                                Custom Role
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-info px-2 py-1" style="font-size: 0.85rem;">
                                            {{ $role->users_count }} User{{ $role->users_count === 1 ? '' : 's' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between text-xs mb-1 font-weight-bold">
                                            <span>{{ $role->permissions_count }} / {{ $totalPermissions }}</span>
                                            <span>{{ $permPct }}%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar {{ $permPct == 100 ? 'bg-success' : ($permPct > 30 ? 'bg-primary' : 'bg-warning') }}"
                                                 role="progressbar" style="width: {{ $permPct }}%"></div>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group btn-group-sm">
                                            @can('roles.edit')
                                                <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-outline-primary font-weight-bold" title="Edit Permissions">
                                                    <i class="fas fa-user-cog mr-1"></i> Permissions
                                                </a>
                                            @endcan
                                            @if(!$role->is_system && $role->slug !== 'admin')
                                                @can('roles.delete')
                                                    <button type="button" class="btn btn-outline-danger btn-delete-role"
                                                            data-id="{{ $role->id }}"
                                                            data-name="{{ $role->name }}"
                                                            data-users="{{ $role->users_count }}"
                                                            title="Delete Custom Role">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">No roles defined in the system.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create Custom Role -->
@can('roles.create')
<div class="modal fade" id="createRoleModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('roles.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white py-3">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-user-shield mr-2"></i>Create New Custom Role
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label for="name" class="font-weight-bold small text-uppercase text-muted">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Senior Billing Clerk" required>
                    </div>

                    <div class="form-group mb-3">
                        <label for="slug" class="font-weight-bold small text-uppercase text-muted">Role Identifier / Slug</label>
                        <input type="text" name="slug" id="slug" class="form-control" placeholder="e.g. senior_billing_clerk (auto-generated if empty)">
                        <small class="text-muted d-block mt-1">Lowercase alphanumeric identifier without spaces</small>
                    </div>

                    <div class="form-group mb-0">
                        <label for="description" class="font-weight-bold small text-uppercase text-muted">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="2" placeholder="Responsibilities and scope for this role"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fas fa-plus mr-1"></i> Create Role & Configure Permissions
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<!-- Hidden Delete Role Form -->
<form action="" method="POST" id="deleteRoleForm" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('styles')
<style>
.border-left-primary {
    border-left: 0.25rem solid #007bff !important;
}
.border-left-success {
    border-left: 0.25rem solid #28a745 !important;
}
.border-left-info {
    border-left: 0.25rem solid #17a2b8 !important;
}
.opacity-5 {
    opacity: 0.25;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-delete-role').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const users = $(this).data('users');

        if (users > 0) {
            alert(`Cannot delete role "${name}" because it is currently assigned to ${users} user(s). Reassign them first.`);
            return;
        }

        if (confirm(`Are you sure you want to permanently delete custom role "${name}"?`)) {
            const form = $('#deleteRoleForm');
            form.attr('action', `/roles/${id}`);
            form.submit();
        }
    });
});
</script>
@endpush
