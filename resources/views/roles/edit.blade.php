@extends('layouts.app')

@section('title', 'Edit Role: ' . $role->name)
@section('page-title', 'Configure Role Permissions')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role Access</a></li>
    <li class="breadcrumb-item active">{{ $role->name }}</li>
@endsection

@section('content')
@php
    $criticalSlugs = [
        'reports.release',
        'reports.verify',
        'billing.refund',
        'settings.edit',
        'roles.create',
        'roles.edit',
        'roles.delete',
        'employees.salary.edit',
        'employees.delete',
        'expenses.delete',
        'orders.cancel',
        'orders.delete',
        'patients.delete'
    ];
@endphp

<form action="{{ route('roles.update', $role->id) }}" method="POST" id="roleEditForm">
    @csrf
    @method('PUT')

    <div class="row">
        <!-- Left Panel: Sticky Role Meta & Summary -->
        <div class="col-lg-4 col-xl-3 mb-4">
            <div class="sticky-top role-sidebar-panel" style="top: 75px; z-index: 10;">
                <!-- Role Details Card -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-user-shield mr-1"></i> Role Information
                        </h6>
                        @if($role->is_system || $role->slug === 'admin')
                            <span class="badge badge-light border text-primary font-weight-bold" style="font-size: 0.72rem;">
                                <i class="fas fa-lock mr-1"></i> System Role
                            </span>
                        @else
                            <span class="badge badge-light border text-secondary font-weight-bold" style="font-size: 0.72rem;">
                                Custom Role
                            </span>
                        @endif
                    </div>
                    <div class="card-body p-3 text-sm">
                        <div class="form-group mb-3">
                            <label for="name" class="font-weight-bold text-xs text-uppercase text-muted">
                                Role Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" id="name" class="form-control form-control-sm @error('name') is-invalid @enderror" value="{{ old('name', $role->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="slug" class="font-weight-bold text-xs text-uppercase text-muted">
                                Role Identifier / Slug
                            </label>
                            <input type="text" name="slug" id="slug" class="form-control form-control-sm bg-light @error('slug') is-invalid @enderror" value="{{ old('slug', $role->slug) }}" {{ $role->is_system || $role->slug === 'admin' ? 'readonly' : '' }}>
                            @if($role->is_system || $role->slug === 'admin')
                                <small class="text-muted d-block mt-1"><i class="fas fa-lock mr-1"></i> Protected system identifier</small>
                            @else
                                <small class="text-muted d-block mt-1">Unique alphanumeric identifier</small>
                            @endif
                            @error('slug')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-0">
                            <label for="description" class="font-weight-bold text-xs text-uppercase text-muted">Description</label>
                            <textarea name="description" id="description" class="form-control form-control-sm" rows="3" placeholder="Scope and purpose of this role">{{ old('description', $role->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Live Permission Summary Card -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-chart-pie mr-1 text-info"></i> Permission Stats
                        </h6>
                        <span class="badge badge-primary font-weight-bold px-2 py-1" id="badge-total-count">
                            {{ $totalPermissions }} Total
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1 text-xs font-weight-bold">
                            <span class="text-muted">Coverage</span>
                            <span id="coverage-pct" class="text-primary font-weight-bold">0%</span>
                        </div>
                        <div class="progress mb-3" style="height: 8px;">
                            <div class="progress-bar bg-primary" id="progress-coverage" role="progressbar" style="width: 0%"></div>
                        </div>

                        <ul class="list-group list-group-flush text-xs mb-3">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-muted"><i class="fas fa-check-circle text-success mr-1"></i> Selected Permissions</span>
                                <span class="badge badge-success px-2 py-1 font-weight-bold" id="badge-selected-count">0</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top">
                                <span class="text-muted"><i class="fas fa-times-circle text-secondary mr-1"></i> Unassigned</span>
                                <span class="badge badge-light border text-muted px-2 py-1 font-weight-bold" id="badge-unassigned-count">0</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top">
                                <span class="text-danger font-weight-bold"><i class="fas fa-shield-alt mr-1"></i> Critical / High Risk</span>
                                <span class="badge badge-danger px-2 py-1 font-weight-bold" id="badge-critical-count">0</span>
                            </li>
                        </ul>

                        <div class="btn-group btn-group-sm w-100 mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold" id="btn-select-all-global">
                                <i class="fas fa-check-double mr-1"></i> Select All
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold" id="btn-clear-all-global">
                                <i class="fas fa-trash-alt mr-1"></i> Clear All
                            </button>
                        </div>
                    </div>
                    <div class="card-footer bg-light p-3">
                        <!-- Unsaved changes indicator -->
                        <div id="unsaved-changes-pill" class="alert alert-warning py-1 px-2 mb-2 text-center text-xs font-weight-bold shadow-none" style="display: none;">
                            <i class="fas fa-circle text-warning mr-1" style="font-size: 0.6rem;"></i> Unsaved changes
                        </div>

                        <button type="button" class="btn btn-primary btn-block font-weight-bold shadow-sm" id="btn-submit-form">
                            <i class="fas fa-save mr-1"></i> Save Changes
                        </button>
                        <a href="{{ route('roles.index') }}" class="btn btn-light border btn-block font-weight-bold mt-2" id="btn-cancel-link">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel: Permission Groups & Granular Checkboxes -->
        <div class="col-lg-8 col-xl-9 mb-4">
            <!-- Filter & Toolbar Header -->
            <div class="card shadow-sm border-0 mb-3 bg-white">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-md-7 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="permissionSearchInput" class="form-control border-left-0" placeholder="Search permissions by name, slug, description (e.g. refund, patient, verify)...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btnClearSearch" title="Clear Search" style="display: none;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5 text-md-right">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-light border text-dark font-weight-bold" id="btn-expand-all">
                                    <i class="fas fa-expand-alt mr-1"></i> Expand All
                                </button>
                                <button type="button" class="btn btn-light border text-dark font-weight-bold" id="btn-collapse-all">
                                    <i class="fas fa-compress-alt mr-1"></i> Collapse All
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Permission Groups Container -->
            <div id="permissionGroupsContainer">
                @foreach($permissionGroups as $group)
                    @php
                        $groupPermIds = $group->permissions->pluck('id')->toArray();
                        $selectedInGroup = count(array_intersect($groupPermIds, $rolePermissionIds));
                        $isDefaultExpanded = $selectedInGroup > 0;
                    @endphp
                    <div class="card shadow-sm border-0 mb-3 group-card" data-group-id="{{ $group->id }}">
                        <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap group-header cursor-pointer" data-group-id="{{ $group->id }}">
                            <div class="d-flex align-items-center">
                                <i class="fas {{ $isDefaultExpanded ? 'fa-chevron-down' : 'fa-chevron-right' }} text-muted mr-2 group-collapse-icon"></i>
                                <h6 class="m-0 font-weight-bold text-dark mr-2">
                                    <i class="fas fa-layer-group text-primary mr-1"></i> {{ $group->name }}
                                </h6>
                                <span class="badge badge-light border text-muted group-selected-badge" style="font-size: 0.75rem;">
                                    <span class="group-selected-count">{{ $selectedInGroup }}</span> / {{ count($groupPermIds) }} Selected
                                </span>
                            </div>
                            <div class="btn-group btn-group-xs">
                                <button type="button" class="btn btn-xs btn-outline-primary btn-group-select-action" data-group-id="{{ $group->id }}" title="Toggle all in this module">
                                    {{ $selectedInGroup === count($groupPermIds) ? 'Deselect All' : 'Select All' }}
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-3 group-body" style="{{ $isDefaultExpanded ? '' : 'display: none;' }}">
                            <div class="row">
                                @foreach($group->permissions as $perm)
                                    @php
                                        $isCritical = in_array($perm->slug, $criticalSlugs, true);
                                        $isChecked = in_array($perm->id, old('permissions', $rolePermissionIds), true);
                                    @endphp
                                    <div class="col-md-6 col-lg-6 mb-2 perm-card-col"
                                         data-perm-id="{{ $perm->id }}"
                                         data-perm-name="{{ strtolower($perm->name) }}"
                                         data-perm-slug="{{ strtolower($perm->slug) }}"
                                         data-perm-desc="{{ strtolower($perm->description) }}">
                                        <div class="custom-control custom-checkbox p-2 rounded border h-100 perm-checkbox-box {{ $isChecked ? 'bg-light border-primary' : 'bg-white' }}" style="transition: all 0.15s ease;">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                   id="perm_{{ $perm->id }}"
                                                   class="custom-control-input perm-check group-check-{{ $group->id }}"
                                                   data-group-id="{{ $group->id }}"
                                                   data-name="{{ $perm->name }}"
                                                   data-slug="{{ $perm->slug }}"
                                                   data-is-critical="{{ $isCritical ? '1' : '0' }}"
                                                   data-initial="{{ $isChecked ? '1' : '0' }}"
                                                   {{ $isChecked ? 'checked' : '' }}>
                                            <label class="custom-control-label d-block cursor-pointer" for="perm_{{ $perm->id }}">
                                                <span class="font-weight-bold text-dark text-xs d-block">
                                                    {{ $perm->name }}
                                                    @if($isCritical)
                                                        <span class="badge badge-danger-soft text-danger ml-1 px-1" style="font-size: 0.68rem;" title="Critical / High-Risk Permission">
                                                            <i class="fas fa-shield-alt mr-1"></i>Risk
                                                        </span>
                                                    @endif
                                                </span>
                                                <code class="text-muted d-block" style="font-size: 0.72rem;">{{ $perm->slug }}</code>
                                                @if($perm->description)
                                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">{{ $perm->description }}</small>
                                                @endif
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Empty Search State -->
            <div id="noSearchMatchMsg" class="card border-0 shadow-sm text-center py-5" style="display: none;">
                <div class="card-body">
                    <i class="fas fa-search fa-2x text-muted mb-2 opacity-5"></i>
                    <p class="mb-0 font-weight-bold text-dark">No permissions found matching your search.</p>
                    <span class="text-xs text-muted">Try typing a different capability, action, or module name.</span>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal: Confirm Clear All Permissions -->
<div class="modal fade" id="clearAllConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Clear All Permissions?
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <p class="text-sm mb-2">
                    This will deselect <strong>all permissions</strong> for the <strong>{{ $role->name }}</strong> role.
                </p>
                <div class="alert alert-warning border-0 text-xs mb-0">
                    <i class="fas fa-info-circle mr-1"></i> Users assigned to this role will lose access to protected features once changes are saved.
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger px-4 font-weight-bold" id="btn-confirm-clear-all">
                    <i class="fas fa-trash-alt mr-1"></i> Clear Permissions
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Confirm Granting High-Risk / Critical Permissions -->
<div class="modal fade" id="criticalConfirmModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-shield-alt mr-2"></i>Critical Permission Grant Confirmation
                </h5>
                <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <p class="text-sm mb-2">
                    You are granting <strong>high-impact administrative permissions</strong> that affect medical reports, pricing, finances, or system access:
                </p>
                <div class="border rounded bg-light p-2 mb-3" style="max-height: 180px; overflow-y: auto;">
                    <ul class="list-unstyled mb-0 text-xs" id="critical-permissions-list">
                        <!-- Populated dynamically -->
                    </ul>
                </div>
                <p class="text-xs text-muted mb-0">Please confirm that you intend to grant these high-risk capabilities to <strong>{{ $role->name }}</strong>.</p>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning px-4 font-weight-bold text-dark" id="btn-confirm-save-critical">
                    <i class="fas fa-check mr-1"></i> Confirm & Save
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.badge-danger-soft {
    background-color: rgba(220, 53, 69, 0.1) !important;
}
.cursor-pointer {
    cursor: pointer;
}
.perm-checkbox-box:hover {
    background-color: #f8fafc !important;
    border-color: #007bff !important;
}
.opacity-5 {
    opacity: 0.3;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const totalPermissions = {{ $totalPermissions }};
    let isFormSubmitting = false;

    // Track initial permission state
    const initialPermState = {};
    $('.perm-check').each(function() {
        initialPermState[$(this).val()] = $(this).data('initial') === '1' || $(this).data('initial') === 1;
    });

    function checkUnsavedChanges() {
        let hasChanges = false;
        $('.perm-check').each(function() {
            const permId = $(this).val();
            const currentChecked = $(this).is(':checked');
            if (initialPermState[permId] !== currentChecked) {
                hasChanges = true;
                return false; // break loop
            }
        });

        if (hasChanges) {
            $('#unsaved-changes-pill').show();
        } else {
            $('#unsaved-changes-pill').hide();
        }

        return hasChanges;
    }

    function updateStats() {
        const checkedBoxes = $('.perm-check:checked');
        const checkedCount = checkedBoxes.length;
        const unassignedCount = totalPermissions - checkedCount;
        const coveragePct = totalPermissions > 0 ? Math.round((checkedCount / totalPermissions) * 100) : 0;

        let criticalSelectedCount = 0;
        checkedBoxes.each(function() {
            if ($(this).data('is-critical') === '1' || $(this).data('is-critical') === 1) {
                criticalSelectedCount++;
            }
        });

        $('#badge-selected-count').text(checkedCount);
        $('#badge-unassigned-count').text(unassignedCount);
        $('#badge-critical-count').text(criticalSelectedCount);
        $('#coverage-pct').text(coveragePct + '%');
        $('#progress-coverage').css('width', coveragePct + '%');

        // Update each group badge and button text
        $('.group-card').each(function() {
            const groupId = $(this).data('group-id');
            const totalInGroup = $(`.group-check-${groupId}`).length;
            const checkedInGroup = $(`.group-check-${groupId}:checked`).length;

            $(this).find('.group-selected-count').text(checkedInGroup);

            const badge = $(this).find('.group-selected-badge');
            const selectBtn = $(this).find('.btn-group-select-action');

            if (checkedInGroup === totalInGroup && totalInGroup > 0) {
                badge.removeClass('badge-light text-muted badge-primary').addClass('badge-success text-white');
                selectBtn.text('Deselect All').removeClass('btn-outline-primary').addClass('btn-outline-secondary');
            } else if (checkedInGroup > 0) {
                badge.removeClass('badge-light text-muted badge-success').addClass('badge-primary text-white');
                selectBtn.text('Select All').removeClass('btn-outline-secondary').addClass('btn-outline-primary');
            } else {
                badge.removeClass('badge-success badge-primary text-white').addClass('badge-light text-muted');
                selectBtn.text('Select All').removeClass('btn-outline-secondary').addClass('btn-outline-primary');
            }
        });

        checkUnsavedChanges();
    }

    // Checkbox change handler
    $(document).on('change', '.perm-check', function() {
        const box = $(this).closest('.perm-checkbox-box');
        if ($(this).is(':checked')) {
            box.addClass('bg-light border-primary');
        } else {
            box.removeClass('bg-light border-primary');
        }
        updateStats();
    });

    // Global Select All
    $('#btn-select-all-global').on('click', function() {
        $('.perm-check').prop('checked', true).trigger('change');
    });

    // Global Clear All (with Confirmation Modal)
    $('#btn-clear-all-global').on('click', function() {
        $('#clearAllConfirmModal').modal('show');
    });

    $('#btn-confirm-clear-all').on('click', function() {
        $('.perm-check').prop('checked', false).trigger('change');
        $('#clearAllConfirmModal').modal('hide');
    });

    // Group Header Toggle Collapse/Expand
    $(document).on('click', '.group-header', function(e) {
        if ($(e.target).closest('.btn-group-select-action').length) {
            return; // Don't collapse when clicking action button
        }
        const groupId = $(this).data('group-id');
        const card = $(this).closest('.group-card');
        const body = card.find('.group-body');
        const icon = $(this).find('.group-collapse-icon');

        body.slideToggle(180, function() {
            if (body.is(':visible')) {
                icon.removeClass('fa-chevron-right').addClass('fa-chevron-down');
            } else {
                icon.removeClass('fa-chevron-down').addClass('fa-chevron-right');
            }
        });
    });

    // Group Select/Deselect Action Button
    $(document).on('click', '.btn-group-select-action', function(e) {
        e.stopPropagation();
        const groupId = $(this).data('group-id');
        const checks = $(`.group-check-${groupId}`);
        const allChecked = checks.length === checks.filter(':checked').length;
        checks.prop('checked', !allChecked).trigger('change');
    });

    // Expand All / Collapse All
    $('#btn-expand-all').on('click', function() {
        $('.group-body').slideDown(180);
        $('.group-collapse-icon').removeClass('fa-chevron-right').addClass('fa-chevron-down');
    });

    $('#btn-collapse-all').on('click', function() {
        $('.group-body').slideUp(180);
        $('.group-collapse-icon').removeClass('fa-chevron-down').addClass('fa-chevron-right');
    });

    // Client-side Permission Search
    $('#permissionSearchInput').on('input', function() {
        const query = $(this).val().toLowerCase().trim();

        if (query.length > 0) {
            $('#btnClearSearch').show();
            let totalMatches = 0;

            $('.group-card').each(function() {
                let groupHasMatch = false;
                const card = $(this);

                card.find('.perm-card-col').each(function() {
                    const name = $(this).data('perm-name') || '';
                    const slug = $(this).data('perm-slug') || '';
                    const desc = $(this).data('perm-desc') || '';

                    if (name.includes(query) || slug.includes(query) || desc.includes(query)) {
                        $(this).show();
                        groupHasMatch = true;
                        totalMatches++;
                    } else {
                        $(this).hide();
                    }
                });

                if (groupHasMatch) {
                    card.show();
                    card.find('.group-body').show();
                    card.find('.group-collapse-icon').removeClass('fa-chevron-right').addClass('fa-chevron-down');
                } else {
                    card.hide();
                }
            });

            if (totalMatches === 0) {
                $('#noSearchMatchMsg').show();
            } else {
                $('#noSearchMatchMsg').hide();
            }
        } else {
            $('#btnClearSearch').hide();
            $('#noSearchMatchMsg').hide();
            $('.group-card').show();
            $('.perm-card-col').show();
        }
    });

    $('#btnClearSearch').on('click', function() {
        $('#permissionSearchInput').val('').trigger('input');
    });

    // Save Changes with High-Risk Permissions Grant Confirmation Check
    $('#btn-submit-form').on('click', function(e) {
        e.preventDefault();

        // Check if any critical permission is being newly granted
        const newlyAddedCritical = [];
        $('.perm-check:checked').each(function() {
            const isCrit = $(this).data('is-critical') === '1' || $(this).data('is-critical') === 1;
            const wasInitial = $(this).data('initial') === '1' || $(this).data('initial') === 1;

            if (isCrit && !wasInitial) {
                newlyAddedCritical.push({
                    name: $(this).data('name'),
                    slug: $(this).data('slug')
                });
            }
        });

        if (newlyAddedCritical.length > 0) {
            let listHtml = '';
            newlyAddedCritical.forEach(function(item) {
                listHtml += `<li class="py-1 border-bottom d-flex justify-content-between align-items-center">
                    <span class="font-weight-bold text-dark"><i class="fas fa-exclamation-circle text-danger mr-1"></i> ${item.name}</span>
                    <code>${item.slug}</code>
                </li>`;
            });

            $('#critical-permissions-list').html(listHtml);
            $('#criticalConfirmModal').modal('show');
        } else {
            isFormSubmitting = true;
            $('#roleEditForm').submit();
        }
    });

    $('#btn-confirm-save-critical').on('click', function() {
        isFormSubmitting = true;
        $('#criticalConfirmModal').modal('hide');
        $('#roleEditForm').submit();
    });

    // Leaving Page with Unsaved Changes Guard
    window.addEventListener('beforeunload', function(e) {
        if (!isFormSubmitting && checkUnsavedChanges()) {
            e.preventDefault();
            e.returnValue = 'You have unsaved permission changes. Are you sure you want to leave?';
            return e.returnValue;
        }
    });

    $('#btn-cancel-link').on('click', function(e) {
        if (checkUnsavedChanges()) {
            if (!confirm('You have unsaved permission changes. Leave without saving?')) {
                e.preventDefault();
            }
        }
    });

    // Initial render
    updateStats();
});
</script>
@endpush
