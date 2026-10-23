@extends('layouts.app')

@section('title', 'Leave Policies')
@section('page-title', 'Leave Policy Management')

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<div class="card card-outline card-primary shadow-sm mb-4">
    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center py-3">
        <h5 class="m-0 font-weight-bold text-primary">
            <i class="fas fa-book-reader mr-2"></i> Leave Policies Directory
        </h5>
        @can('employees.leave.approve')
            <a href="{{ route('leave-policies.create') }}" class="btn btn-primary btn-sm font-weight-bold px-3 shadow-sm">
                <i class="fas fa-plus mr-1"></i> Create Leave Policy
            </a>
        @endcan
    </div>

    <div class="card-body p-3 border-bottom">
        <form action="{{ route('leave-policies.index') }}" method="GET" class="form-row align-items-center">
            <div class="col-md-3 mb-2 mb-md-0">
                <label for="search" class="text-xs font-weight-bold text-muted mb-1 d-block">Search Policy</label>
                <input type="text" name="search" id="search" class="form-control form-control-sm" placeholder="Policy Name..." value="{{ $search }}">
            </div>
            
            <div class="col-md-3 mb-2 mb-md-0">
                <label for="year" class="text-xs font-weight-bold text-muted mb-1 d-block">Leave Year</label>
                <select name="year" id="year" class="form-control form-control-sm">
                    <option value="">All Years</option>
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ $year == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3 mb-2 mb-md-0">
                <label for="status" class="text-xs font-weight-bold text-muted mb-1 d-block">Status</label>
                <select name="status" id="status" class="form-control form-control-sm">
                    <option value="">All Statuses</option>
                    <option value="1" {{ $status === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ $status === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-md-3 text-md-right mt-3 mt-md-0 d-flex align-items-end justify-content-end">
                <button type="submit" class="btn btn-primary btn-sm px-3 font-weight-bold mr-1">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('leave-policies.index') }}" class="btn btn-outline-secondary btn-sm px-2 font-weight-bold">
                    <i class="fas fa-sync-alt"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                <thead class="bg-light">
                    <tr>
                        <th>Policy Name</th>
                        <th style="width: 100px;">Leave Year</th>
                        <th>Leave Types & Entitlements</th>
                        <th style="width: 150px;">Assigned Employees</th>
                        <th style="width: 120px;">Pro-Rata</th>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 120px;" class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($policies as $pol)
                        <tr>
                            <td class="align-middle">
                                <a href="{{ route('leave-policies.show', $pol->id) }}" class="font-weight-bold text-primary">
                                    {{ $pol->name }}
                                </a>
                                @if($pol->description)
                                    <small class="text-muted d-block text-xs">{{ \Illuminate\Support\Str::limit($pol->description, 60) }}</small>
                                @endif
                            </td>
                            <td class="align-middle font-weight-bold font-monospace">
                                {{ $pol->leave_year }}
                            </td>
                            <td class="align-middle">
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($pol->rules as $rule)
                                        <span class="badge badge-light border text-dark mr-1 mb-1">
                                            <strong>{{ $rule->leaveType->name ?? 'N/A' }}:</strong> {{ (float)$rule->annual_entitlement }}d ({{ ucfirst($rule->accrual_method) }})
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="align-middle">
                                <span class="badge badge-info px-2 py-1 font-weight-bold">
                                    <i class="fas fa-users mr-1"></i> {{ $pol->currentEmployees->count() }} Staff
                                </span>
                            </td>
                            <td class="align-middle">
                                @if($pol->is_pro_rata)
                                    <span class="badge badge-success px-2 py-1">Enabled</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1">Disabled</span>
                                @endif
                            </td>
                            <td class="align-middle">
                                @if($pol->is_active)
                                    <span class="badge badge-success px-2 py-1 font-weight-bold">Active</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1">Inactive</span>
                                @endif
                            </td>
                            <td class="align-middle text-center">
                                <div class="btn-group btn-group-xs">
                                    <a href="{{ route('leave-policies.show', $pol->id) }}" class="btn btn-outline-info btn-xs" title="View Policy & Rules">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @can('employees.leave.approve')
                                        <a href="{{ route('leave-policies.edit', $pol->id) }}" class="btn btn-outline-primary btn-xs ml-1" title="Edit Policy">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('leave-policies.toggle', $pol->id) }}" method="POST" class="d-inline ml-1">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-{{ $pol->is_active ? 'warning' : 'success' }} btn-xs" title="{{ $pol->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i class="fas fa-power-off"></i>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-outline-danger btn-xs ml-1 btn-delete-policy"
                                            data-id="{{ $pol->id }}"
                                            data-name="{{ $pol->name }}"
                                            data-year="{{ $pol->leave_year }}"
                                            data-staff="{{ $pol->currentEmployees->count() }}"
                                            title="Delete Policy">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No Leave Policies configured. Click "Create Leave Policy" to set up your first policy.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Delete Leave Policy Confirmation -->
@can('employees.leave.approve')
<div class="modal fade" id="deletePolicyModal" tabindex="-1" role="dialog" aria-labelledby="deletePolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="deletePolicyForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deletePolicyModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Leave Policy
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to delete the leave policy <strong class="text-danger" id="delete_policy_name"></strong> (<span id="delete_policy_year"></span>)?
                    </p>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Policies currently assigned to staff members cannot be deleted. If in use, please deactivate the policy instead.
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

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-delete-policy').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var name = $(this).data('name');
        var year = $(this).data('year');
        var staff = parseInt($(this).data('staff') || 0);

        if (staff > 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Policy In Use',
                    text: 'Leave Policy "' + name + '" is currently assigned to ' + staff + ' staff member(s). In-use policies cannot be deleted. You can deactivate it instead.'
                });
            } else {
                alert('Leave Policy "' + name + '" is currently assigned to ' + staff + ' staff member(s). You can deactivate it instead.');
            }
            return;
        }

        $('#deletePolicyForm').attr('action', "{{ url('/leave-policies') }}/" + id);
        $('#delete_policy_name').text(name);
        $('#delete_policy_year').text(year);
        $('#deletePolicyModal').modal('show');
    });
});
</script>
@endpush
