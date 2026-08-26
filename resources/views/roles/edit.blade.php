@extends('layouts.app')

@section('title', 'Edit Role: ' . $role->name)
@section('page-title', 'Configure Role Permissions')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role Access</a></li>
    <li class="breadcrumb-item active">{{ $role->name }}</li>
@endsection

@section('content')
<form action="{{ route('roles.update', $role->id) }}" method="POST" id="roleEditForm">
    @csrf
    @method('PUT')

    <div class="row">
        <!-- Left Panel: Sticky Role Meta & Summary -->
        <div class="col-lg-4 col-xl-3 mb-4">
            <div class="sticky-top" style="top: 80px; z-index: 10;">
                <!-- Role Details Card -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-white border-bottom py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-user-shield mr-1"></i> Role Information
                        </h6>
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
                                <small class="text-muted d-block mt-1">Unique alphanumeric key</small>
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
                        </ul>

                        <div class="btn-group btn-group-sm w-100 mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold" id="btn-select-all-global">
                                <i class="fas fa-check-double mr-1"></i> Select All
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold" id="btn-deselect-all-global">
                                <i class="fas fa-times mr-1"></i> Deselect All
                            </button>
                        </div>
                    </div>
                    <div class="card-footer bg-light p-3">
                        <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm">
                            <i class="fas fa-save mr-1"></i> Save Changes
                        </button>
                        <a href="{{ route('roles.index') }}" class="btn btn-light border btn-block font-weight-bold mt-2">
                            Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel: Permission Groups & Granular Checkboxes -->
        <div class="col-lg-8 col-xl-9 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                <div>
                    <h5 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-key mr-2 text-primary"></i>Granular Permissions Matrix
                    </h5>
                    <small class="text-muted">Toggle specific capabilities assigned to this role</small>
                </div>
                <div class="text-muted text-xs">
                    <span class="mr-3"><i class="fas fa-shield-alt text-danger mr-1"></i> Critical / Administrative</span>
                    <span><i class="fas fa-info-circle text-primary mr-1"></i> Standard Operations</span>
                </div>
            </div>

            @foreach($permissionGroups as $group)
                @php
                    $groupPermIds = $group->permissions->pluck('id')->toArray();
                @endphp
                <div class="card shadow-sm border-0 mb-3 group-card" data-group-id="{{ $group->id }}">
                    <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap">
                        <div class="d-flex align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark mr-2">
                                <i class="fas fa-layer-group text-primary mr-1"></i> {{ $group->name }}
                            </h6>
                            <span class="badge badge-light border text-muted group-selected-badge" style="font-size: 0.75rem;">
                                <span class="group-selected-count">0</span> / {{ count($groupPermIds) }} Selected
                            </span>
                        </div>
                        <div class="btn-group btn-group-xs">
                            <button type="button" class="btn btn-xs btn-outline-primary btn-toggle-group" data-group-id="{{ $group->id }}" title="Toggle all in this module">
                                Toggle Module
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row">
                            @foreach($group->permissions as $perm)
                                @php
                                    $isCritical = Str::contains($perm->slug, ['delete', 'refund', 'verify', 'release', 'settings', 'salary', 'manage']);
                                    $isChecked = in_array($perm->id, old('permissions', $rolePermissionIds), true);
                                @endphp
                                <div class="col-md-6 col-lg-6 mb-2">
                                    <div class="custom-control custom-checkbox p-2 rounded border h-100 perm-checkbox-box {{ $isChecked ? 'bg-light border-primary' : 'bg-white' }}" style="transition: all 0.15s ease;">
                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                               id="perm_{{ $perm->id }}"
                                               class="custom-control-input perm-check group-check-{{ $group->id }}"
                                               data-group-id="{{ $group->id }}"
                                               {{ $isChecked ? 'checked' : '' }}>
                                        <label class="custom-control-label d-block cursor-pointer" for="perm_{{ $perm->id }}">
                                            <span class="font-weight-bold text-dark text-xs d-block">
                                                {{ $perm->name }}
                                                @if($isCritical)
                                                    <span class="badge badge-danger-soft text-danger ml-1 px-1" style="font-size: 0.68rem;">Risk</span>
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
    </div>
</form>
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
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const totalPermissions = {{ $totalPermissions }};

    function updateStats() {
        const checkedCount = $('.perm-check:checked').length;
        const unassignedCount = totalPermissions - checkedCount;
        const coveragePct = totalPermissions > 0 ? Math.round((checkedCount / totalPermissions) * 100) : 0;

        $('#badge-selected-count').text(checkedCount);
        $('#badge-unassigned-count').text(unassignedCount);
        $('#coverage-pct').text(coveragePct + '%');
        $('#progress-coverage').css('width', coveragePct + '%');

        // Update each group badge
        $('.group-card').each(function() {
            const groupId = $(this).data('group-id');
            const totalInGroup = $(`.group-check-${groupId}`).length;
            const checkedInGroup = $(`.group-check-${groupId}:checked`).length;

            $(this).find('.group-selected-count').text(checkedInGroup);
            if (checkedInGroup === totalInGroup && totalInGroup > 0) {
                $(this).find('.group-selected-badge').removeClass('badge-light text-muted').addClass('badge-success text-white');
            } else if (checkedInGroup > 0) {
                $(this).find('.group-selected-badge').removeClass('badge-success text-white').addClass('badge-primary text-white');
            } else {
                $(this).find('.group-selected-badge').removeClass('badge-success badge-primary text-white').addClass('badge-light text-muted');
            }
        });
    }

    // Checkbox styling toggle
    $(document).on('change', '.perm-check', function() {
        const box = $(this).closest('.perm-checkbox-box');
        if ($(this).is(':checked')) {
            box.addClass('bg-light border-primary');
        } else {
            box.removeClass('bg-light border-primary');
        }
        updateStats();
    });

    // Global Select All / Deselect All
    $('#btn-select-all-global').on('click', function() {
        $('.perm-check').prop('checked', true).trigger('change');
    });

    $('#btn-deselect-all-global').on('click', function() {
        $('.perm-check').prop('checked', false).trigger('change');
    });

    // Group toggle
    $('.btn-toggle-group').on('click', function() {
        const groupId = $(this).data('group-id');
        const checks = $(`.group-check-${groupId}`);
        const allChecked = checks.length === checks.filter(':checked').length;
        checks.prop('checked', !allChecked).trigger('change');
    });

    // Initial calculation
    updateStats();
});
</script>
@endpush
