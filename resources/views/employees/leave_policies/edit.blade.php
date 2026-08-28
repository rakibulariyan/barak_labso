@extends('layouts.app')

@section('title', 'Edit Leave Policy')
@section('page-title', 'Edit Leave Policy: ' . $policy->name)

{{-- Breadcrumbs skipped per project conventions --}}

@section('content')
<form action="{{ route('leave-policies.update', $policy->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row">
        <!-- 1. Policy General Details -->
        <div class="col-lg-5 mb-4">
            <div class="card card-outline card-primary shadow-sm h-100">
                <div class="card-header bg-light py-3">
                    <h5 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-file-contract mr-2"></i> Policy Details
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="form-group">
                        <label for="name" class="font-weight-bold text-sm">Policy Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $policy->name) }}" required>
                        @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="leave_year" class="font-weight-bold text-sm">Leave Year <span class="text-danger">*</span></label>
                        <input type="number" name="leave_year" id="leave_year" class="form-control font-monospace @error('leave_year') is-invalid @enderror" value="{{ old('leave_year', $policy->leave_year) }}" min="2020" max="2050" required>
                        @error('leave_year')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="description" class="font-weight-bold text-sm">Description / Policy Notes</label>
                        <textarea name="description" id="description" rows="3" class="form-control">{{ old('description', $policy->description) }}</textarea>
                    </div>

                    <div class="p-3 bg-light rounded border">
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="is_pro_rata" name="is_pro_rata" value="1" {{ old('is_pro_rata', $policy->is_pro_rata) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-sm" for="is_pro_rata">
                                Enable Pro-Rata Allocation
                            </label>
                            <small class="text-muted d-block">Allocates entitlement proportionally based on employee joining month.</small>
                        </div>

                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1" {{ old('is_active', $policy->is_active) ? 'checked' : '' }}>
                            <label class="custom-control-label font-weight-bold text-sm" for="is_active">
                                Active Status
                            </label>
                            <small class="text-muted d-block">Active policies are available for employee assignment.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Policy Entitlement Rules -->
        <div class="col-lg-7 mb-4">
            <div class="card card-outline card-success shadow-sm h-100">
                <div class="card-header bg-light py-3">
                    <h5 class="m-0 font-weight-bold text-success">
                        <i class="fas fa-list-check mr-2"></i> Leave Entitlement Rules
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover mb-0 text-sm">
                            <thead class="bg-light">
                                <tr>
                                    <th>Leave Type</th>
                                    <th style="width: 140px;">Annual Days <span class="text-danger">*</span></th>
                                    <th style="width: 150px;">Accrual Method <span class="text-danger">*</span></th>
                                    <th style="width: 120px;">Carry Forward</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leaveTypes as $type)
                                    @php
                                        $existingRule = $policy->rules->where('leave_type_id', $type->id)->first();
                                        $entitlement = $existingRule ? $existingRule->annual_entitlement : ($type->annual_allocation ?: 12);
                                        $accrual = $existingRule ? $existingRule->accrual_method : 'annual';
                                        $carryForward = $existingRule ? $existingRule->carry_forward : false;
                                    @endphp
                                    <tr>
                                        <td class="align-middle">
                                            <strong class="text-dark">{{ $type->name }}</strong>
                                            <span class="badge badge-light border text-xs ml-1">{{ $type->code }}</span>
                                        </td>
                                        <td class="align-middle">
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.5" min="0" max="365" name="rules[{{ $type->id }}][annual_entitlement]" class="form-control font-monospace font-weight-bold" value="{{ old("rules.{$type->id}.annual_entitlement", $entitlement) }}" required>
                                                <div class="input-group-append">
                                                    <span class="input-group-text text-xs">days</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="align-middle">
                                            <select name="rules[{{ $type->id }}][accrual_method]" class="form-control form-control-sm font-weight-bold" required>
                                                <option value="annual" {{ old("rules.{$type->id}.accrual_method", $accrual) === 'annual' ? 'selected' : '' }}>Annual (Upfront)</option>
                                                <option value="monthly" {{ old("rules.{$type->id}.accrual_method", $accrual) === 'monthly' ? 'selected' : '' }}>Monthly Accrual</option>
                                                <option value="manual" {{ old("rules.{$type->id}.accrual_method", $accrual) === 'manual' ? 'selected' : '' }}>Manual Grant</option>
                                            </select>
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="cf_{{ $type->id }}" name="rules[{{ $type->id }}][carry_forward]" value="1" {{ old("rules.{$type->id}.carry_forward", $carryForward) ? 'checked' : '' }}>
                                                <label class="custom-control-label text-xs" for="cf_{{ $type->id }}">Allow</label>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No active Leave Types found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Submit -->
    <div class="row mb-5">
        <div class="col-12 text-right">
            <a href="{{ route('leave-policies.show', $policy->id) }}" class="btn btn-secondary px-4 mr-2">Cancel</a>
            <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm">
                <i class="fas fa-save mr-1"></i> Update Leave Policy & Sync Balances
            </button>
        </div>
    </div>
</form>
@endsection
