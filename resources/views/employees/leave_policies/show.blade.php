@extends('layouts.app')

@section('title', $policy->name)
@section('page-title', 'Leave Policy: ' . $policy->name)

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<!-- Top Policy Overview Card -->
<div class="card card-outline card-primary shadow-sm mb-4">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center mb-2">
                    <h3 class="font-weight-bold text-dark mb-0 mr-3">{{ $policy->name }}</h3>
                    <span class="badge badge-light border text-primary font-weight-bold px-2 py-1 mr-2" style="font-size: 0.85rem;">
                        <i class="fas fa-calendar mr-1"></i> Year: {{ $policy->leave_year }}
                    </span>
                    @if($policy->is_active)
                        <span class="badge badge-success px-2 py-1 font-weight-bold">Active</span>
                    @else
                        <span class="badge badge-secondary px-2 py-1">Inactive</span>
                    @endif
                </div>
                <p class="text-muted mb-2">{{ $policy->description ?: 'No detailed description provided.' }}</p>
                <div class="d-flex flex-wrap text-xs text-muted">
                    <span class="mr-3">
                        <i class="fas fa-percent text-info mr-1"></i> Pro-Rata Allocation: <strong>{{ $policy->is_pro_rata ? 'Enabled' : 'Disabled' }}</strong>
                    </span>
                    <span class="mr-3">
                        <i class="fas fa-users text-primary mr-1"></i> Assigned Employees: <strong>{{ $policy->currentEmployees->count() }} Staff</strong>
                    </span>
                    <span>
                        <i class="fas fa-user-check text-success mr-1"></i> Created By: <strong>{{ $policy->creator->name ?? 'System' }}</strong>
                    </span>
                </div>
            </div>

            <div class="col-md-4 text-md-right mt-3 mt-md-0">
                @can('employees.leave.approve')
                    <a href="{{ route('leave-policies.edit', $policy->id) }}" class="btn btn-primary btn-sm font-weight-bold px-3 shadow-sm mr-1">
                        <i class="fas fa-edit mr-1"></i> Edit Policy
                    </a>
                    <a href="{{ route('leave-policies.index') }}" class="btn btn-outline-secondary btn-sm px-3 font-weight-bold">
                        <i class="fas fa-arrow-left mr-1"></i> All Policies
                    </a>
                @endcan
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Entitlement Rules Table -->
    <div class="col-lg-6 mb-4">
        <div class="card card-outline card-success shadow-sm h-100">
            <div class="card-header bg-light py-3">
                <h5 class="m-0 font-weight-bold text-success">
                    <i class="fas fa-list-check mr-2"></i> Configured Leave Entitlements
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Leave Type</th>
                                <th>Annual Quota</th>
                                <th>Accrual Method</th>
                                <th>Carry Forward</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($policy->rules as $rule)
                                <tr>
                                    <td class="font-weight-600 align-middle">
                                        {{ $rule->leaveType->name ?? 'N/A' }}
                                        <span class="badge badge-light border text-xs ml-1">{{ $rule->leaveType->code ?? '' }}</span>
                                    </td>
                                    <td class="align-middle font-weight-bold text-primary font-monospace">
                                        {{ (float)$rule->annual_entitlement }} days
                                    </td>
                                    <td class="align-middle">
                                        <span class="badge badge-light border font-weight-bold">
                                            {{ ucfirst($rule->accrual_method) }}
                                        </span>
                                    </td>
                                    <td class="align-middle">
                                        @if($rule->carry_forward)
                                            <span class="text-success"><i class="fas fa-check-circle mr-1"></i> Max {{ (float)$rule->max_carry_forward }}d</span>
                                        @else
                                            <span class="text-muted"><i class="fas fa-times-circle mr-1"></i> No</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No entitlement rules configured.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Assigned Employees Table -->
    <div class="col-lg-6 mb-4">
        <div class="card card-outline card-info shadow-sm h-100">
            <div class="card-header bg-light py-3">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-users mr-2 text-info"></i> Assigned Employees ({{ $policy->currentEmployees->count() }})
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                    <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                        <thead class="bg-light">
                            <tr>
                                <th>Employee ID</th>
                                <th>Employee Name</th>
                                <th>Department</th>
                                <th>Effective Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($policy->currentEmployees as $assign)
                                <tr>
                                    <td class="align-middle font-weight-bold text-primary font-monospace">
                                        {{ $assign->employee->user->employee_id ?? 'N/A' }}
                                    </td>
                                    <td class="align-middle font-weight-600">
                                        <a href="{{ route('employees.show', $assign->employee_id) }}" class="text-dark">
                                            {{ $assign->employee->full_name ?? 'N/A' }}
                                        </a>
                                    </td>
                                    <td class="align-middle text-muted">
                                        {{ $assign->employee->department->name ?? 'N/A' }}
                                    </td>
                                    <td class="align-middle text-xs text-muted">
                                        {{ $assign->effective_from->format('d-M-Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">No employees currently assigned to this policy.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
