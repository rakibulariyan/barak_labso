@extends('layouts.app')

@section('title', 'Role-Permission Matrix')
@section('page-title', 'Role-Permission Matrix')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role Access</a></li>
    <li class="breadcrumb-item active">Matrix</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h5 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-th mr-2 text-primary"></i>System Role-Permission Matrix
                    </h5>
                    <small class="text-muted">Direct multi-role permission overview and batch configuration</small>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <a href="{{ route('roles.index') }}" class="btn btn-sm btn-light border font-weight-bold">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Role List
                    </a>
                    @can('roles.edit')
                        <button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm" id="btn-open-save-modal">
                            <i class="fas fa-save mr-1"></i> Save Matrix Changes
                        </button>
                    @endcan
                </div>
            </div>

            <form action="{{ route('roles.matrix.update') }}" method="POST" id="matrixForm">
                @csrf
                <div class="card-body p-0">
                    <div class="table-responsive matrix-container">
                        <table class="table table-bordered table-hover mb-0 text-xs align-middle" id="matrixTable">
                            <thead class="bg-light">
                                <tr>
                                    <th class="sticky-col bg-light" style="width: 320px; min-width: 280px;">
                                        <div class="font-weight-bold text-uppercase text-muted">Permission Module & Capability</div>
                                    </th>
                                    @foreach($roles as $role)
                                        <th class="text-center" style="min-width: 140px;">
                                            <div class="font-weight-bold text-dark mb-1" style="font-size: 0.85rem;">
                                                {{ $role->name }}
                                            </div>
                                            @if($role->slug === 'admin')
                                                <span class="badge badge-light border text-primary font-weight-bold">Full Access</span>
                                            @else
                                                <button type="button" class="btn btn-xs btn-outline-secondary btn-toggle-role-col" data-role-id="{{ $role->id }}" title="Toggle all permissions for {{ $role->name }}">
                                                    Toggle All
                                                </button>
                                            @endif
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($permissionGroups as $group)
                                    <!-- Group Header Row -->
                                    <tr class="group-header-row bg-light cursor-pointer" data-target=".group-rows-{{ $group->id }}">
                                        <td colspan="{{ $roles->count() + 1 }}" class="font-weight-bold text-primary py-2">
                                            <i class="fas fa-chevron-down mr-1 group-icon"></i>
                                            {{ $group->name }}
                                            <span class="badge badge-secondary ml-1">{{ $group->permissions->count() }}</span>
                                        </td>
                                    </tr>

                                    <!-- Permission Rows -->
                                    @foreach($group->permissions as $perm)
                                        <tr class="group-rows-{{ $group->id }}">
                                            <td class="sticky-col bg-white">
                                                <strong class="d-block text-dark">{{ $perm->name }}</strong>
                                                <code class="text-muted" style="font-size: 0.7rem;">{{ $perm->slug }}</code>
                                            </td>
                                            @foreach($roles as $role)
                                                @php
                                                    $isAssigned = $role->permissions->contains($perm->id);
                                                    $isAdmin = $role->slug === 'admin';
                                                @endphp
                                                <td class="text-center align-middle">
                                                    @if($isAdmin)
                                                        <i class="fas fa-check-circle text-success" title="Administrator has all permissions"></i>
                                                    @else
                                                        <input type="checkbox"
                                                               name="matrix[{{ $role->id }}][{{ $perm->id }}]"
                                                               value="1"
                                                               class="matrix-check role-check-{{ $role->id }}"
                                                               data-role-id="{{ $role->id }}"
                                                               data-role-name="{{ $role->name }}"
                                                               data-perm-id="{{ $perm->id }}"
                                                               data-perm-slug="{{ $perm->slug }}"
                                                               data-initial="{{ $isAssigned ? '1' : '0' }}"
                                                               {{ $isAssigned ? 'checked' : '' }}
                                                               style="cursor: pointer; transform: scale(1.15);">
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <span class="text-muted text-xs">
                        <i class="fas fa-info-circle text-info mr-1"></i> Super Admin permissions remain protected. Custom and standard roles can be batch adjusted.
                    </span>
                    @can('roles.edit')
                        <button type="button" class="btn btn-primary px-4 font-weight-bold shadow-sm" id="btn-save-bottom">
                            <i class="fas fa-save mr-1"></i> Save Matrix Changes
                        </button>
                    @endcan
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Confirm Matrix Changes Diff -->
<div class="modal fade" id="matrixConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-clipboard-check mr-2"></i>Confirm Role-Permission Changes
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3 text-sm">Review the permissions that will be added or removed across roles:</p>
                <div id="diff-content" class="table-responsive border rounded mb-0"></div>
                <div id="no-diff-msg" class="alert alert-info border-0 mb-0" style="display: none;">
                    <i class="fas fa-info-circle mr-1"></i> No changes detected in the matrix.
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary px-4 font-weight-bold" id="btn-confirm-submit">
                    <i class="fas fa-check mr-1"></i> Confirm & Apply Changes
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.matrix-container {
    max-height: 72vh;
    overflow: auto;
}
#matrixTable th.sticky-col,
#matrixTable td.sticky-col {
    position: sticky;
    left: 0;
    z-index: 5;
    border-right: 2px solid #dee2e6;
}
#matrixTable th {
    position: sticky;
    top: 0;
    z-index: 6;
}
#matrixTable th.sticky-col {
    z-index: 7;
}
.cursor-pointer {
    cursor: pointer;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Group accordion toggle
    $('.group-header-row').on('click', function() {
        const targetClass = $(this).data('target');
        const rows = $(targetClass);
        const icon = $(this).find('.group-icon');

        rows.toggle();
        if (rows.is(':visible')) {
            icon.removeClass('fa-chevron-right').addClass('fa-chevron-down');
        } else {
            icon.removeClass('fa-chevron-down').addClass('fa-chevron-right');
        }
    });

    // Column Toggle for Role
    $('.btn-toggle-role-col').on('click', function(e) {
        e.stopPropagation();
        const roleId = $(this).data('role-id');
        const checks = $(`.role-check-${roleId}`);
        const allChecked = checks.length === checks.filter(':checked').length;
        checks.prop('checked', !allChecked);
    });

    function calculateDiff() {
        const diffMap = {};

        $('.matrix-check').each(function() {
            const roleId = $(this).data('role-id');
            const roleName = $(this).data('role-name');
            const permSlug = $(this).data('perm-slug');
            const initial = $(this).data('initial') === '1' || $(this).data('initial') === 1;
            const current = $(this).is(':checked');

            if (initial !== current) {
                if (!diffMap[roleName]) {
                    diffMap[roleName] = { added: [], removed: [] };
                }
                if (current) {
                    diffMap[roleName].added.push(permSlug);
                } else {
                    diffMap[roleName].removed.push(permSlug);
                }
            }
        });

        return diffMap;
    }

    $('#btn-open-save-modal, #btn-save-bottom').on('click', function() {
        const diff = calculateDiff();
        const roleNames = Object.keys(diff);

        if (roleNames.length === 0) {
            $('#diff-content').hide();
            $('#no-diff-msg').show();
            $('#btn-confirm-submit').prop('disabled', true);
        } else {
            $('#no-diff-msg').hide();
            let tableHtml = `
                <table class="table table-sm table-striped mb-0 text-xs">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 25%;">Role</th>
                            <th style="width: 37%;">Permissions Added</th>
                            <th style="width: 38%;">Permissions Removed</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            roleNames.forEach(function(rName) {
                const addedList = diff[rName].added.map(s => `<span class="badge badge-success mr-1 mb-1">+ ${s}</span>`).join('') || '<span class="text-muted">—</span>';
                const removedList = diff[rName].removed.map(s => `<span class="badge badge-danger mr-1 mb-1">- ${s}</span>`).join('') || '<span class="text-muted">—</span>';

                tableHtml += `
                    <tr>
                        <td class="font-weight-bold text-dark align-middle">${rName}</td>
                        <td class="align-middle">${addedList}</td>
                        <td class="align-middle">${removedList}</td>
                    </tr>
                `;
            });

            tableHtml += `</tbody></table>`;
            $('#diff-content').html(tableHtml).show();
            $('#btn-confirm-submit').prop('disabled', false);
        }

        $('#matrixConfirmModal').modal('show');
    });

    $('#btn-confirm-submit').on('click', function() {
        $('#matrixForm').submit();
    });
});
</script>
@endpush
