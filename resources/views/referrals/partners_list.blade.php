@extends('layouts.app')

@section('title', 'Referral Partners')
@section('page-title', 'Referral Partners Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Partners</li>
@endsection

@section('content')
<div class="container-fluid">
    <!-- Search and Filter Toolbar -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px;">
        <div class="card-body">
            <form action="{{ route('partners.index') }}" method="GET" id="filter-form">
                <div class="row align-items-end">
                    <!-- Text Search input -->
                    <div class="col-lg-4 col-md-6 col-sm-12 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Search Partner</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control input-custom" placeholder="ID, Name, Contact Person, Mobile, Email...">
                    </div>

                    <!-- Partner Type Selector -->
                    <div class="col-lg-3 col-md-3 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Partner Type</label>
                        <select name="partner_type_id" class="form-control select-custom">
                            <option value="all" {{ $typeId == 'all' ? 'selected' : '' }}>All Types</option>
                            @foreach($types as $type)
                                <option value="{{ $type->id }}" {{ $typeId == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status Selector -->
                    <div class="col-lg-3 col-md-3 col-sm-6 mb-3">
                        <label class="font-weight-bold text-muted small text-uppercase">Status</label>
                        <select name="status" class="form-control select-custom">
                            <option value="all" {{ $status == 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <!-- Action buttons -->
                    <div class="col-lg-2 col-md-12 col-sm-12 mb-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary font-weight-bold btn-custom-action w-50 mr-2">Apply</button>
                        <a href="{{ route('partners.index') }}" class="btn btn-outline-secondary font-weight-bold btn-custom-action w-50">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Directory Table Card -->
    <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-handshake mr-2 text-primary"></i>Referral Partners List</h5>
            @can('referrals.manage')
                <a href="{{ route('partners.create') }}" class="btn btn-primary font-weight-bold px-4 btn-custom-action shadow-sm" style="color: #ffffff !important;">
                    <i class="fas fa-plus mr-1" style="color: #ffffff !important;"></i> <span style="color: #ffffff !important;">Register Partner</span>
                </a>
            @endcan
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-sm" id="partners-table">
                    <thead class="bg-light text-muted">
                        <tr>
                            <th class="border-top-0 pl-4 py-3">Partner ID</th>
                            <th class="border-top-0 py-3">Name</th>
                            <th class="border-top-0 py-3 text-center">Type</th>
                            <th class="border-top-0 py-3 text-center">Patients Referred</th>
                            <th class="border-top-0 py-3 text-right">Total Test Amount</th>
                            <th class="border-top-0 py-3 text-center">Commission Rate</th>
                            <th class="border-top-0 py-3 text-right">Commission Accrued</th>
                            <th class="border-top-0 py-3 text-right">Settled Payouts</th>
                            <th class="border-top-0 py-3 text-right">Outstanding Due</th>
                            <th class="border-top-0 py-3 text-center">Status</th>
                            <th class="border-top-0 pr-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($partners as $partner)
                            @php
                                $hasCommission = $partner->has_commission_configured;
                                $patientsCount = $partner->patients_referred_count;
                                $totalTestAmount = $partner->total_test_amount;
                                $rateDisplay = $partner->commission_rate_display;
                                $accrued = $partner->total_accrued_commission;
                                $settled = $partner->total_settled_commission;
                                $due = $partner->total_outstanding_due;
                            @endphp
                            <tr>
                                <td class="pl-4 py-3 font-weight-bold text-primary">{{ $partner->partner_id }}</td>
                                <td class="font-weight-bold text-dark">
                                    {{ $partner->name }}
                                    @if($partner->contact_person)
                                        <div class="small text-muted font-weight-normal">{{ $partner->contact_person }}</div>
                                    @endif
                                </td>
                                <td class="text-center"><span class="badge badge-light border px-2 py-1">{{ $partner->type->name }}</span></td>
                                <td class="text-center font-weight-bold text-dark">
                                    <span class="badge badge-pill badge-light border px-2.5 py-1 font-weight-bold text-sm">{{ $patientsCount }}</span>
                                </td>
                                <td class="text-right font-weight-bold text-dark">
                                    ₹{{ number_format($totalTestAmount, 2) }}
                                </td>
                                <td class="text-center font-weight-bold">
                                    @if($hasCommission && $rateDisplay)
                                        <span class="badge badge-info px-2 py-1 font-weight-bold">{{ $rateDisplay }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if($hasCommission)
                                        <span class="text-info">₹{{ number_format($accrued, 2) }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if($hasCommission)
                                        <span class="text-success">₹{{ number_format($settled, 2) }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="text-right font-weight-bold">
                                    @if($hasCommission)
                                        <span class="{{ $due > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($due, 2) }}</span>
                                    @else
                                        <span class="text-muted font-weight-normal">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($partner->is_active)
                                        <span class="badge badge-pill badge-success px-3 py-1 font-weight-bold text-xs">Active</span>
                                    @else
                                        <span class="badge badge-pill badge-secondary px-3 py-1 font-weight-bold text-xs">Inactive</span>
                                    @endif
                                </td>
                                <td class="pr-4 text-center text-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('partners.history', $partner->id) }}" class="btn btn-outline-info btn-xs px-2 shadow-none" title="View Referral History" data-toggle="tooltip" aria-label="View Referral History">
                                            <i class="fas fa-history"></i>
                                        </a>
                                        <a href="{{ route('partners.statement', $partner->id) }}" target="_blank" class="btn btn-outline-danger btn-xs px-2 shadow-none ml-1" title="Print Incentive Statement" data-toggle="tooltip" aria-label="Print Incentive Statement">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                        @can('referrals.manage')
                                            <a href="{{ route('partners.edit', $partner->id) }}" class="btn btn-outline-primary btn-xs px-2 shadow-none ml-1" title="Edit Commission Configuration" data-toggle="tooltip" aria-label="Edit Commission Configuration">
                                                <i class="fas fa-cog"></i>
                                            </a>
                                            @if($partner->id !== 1 && strtolower(trim($partner->name)) !== 'self')
                                                <button type="button" class="btn btn-outline-danger btn-xs px-2 shadow-none ml-1 btn-delete-partner" 
                                                    data-id="{{ $partner->id }}" 
                                                    data-name="{{ $partner->name }}"
                                                    data-code="{{ $partner->partner_id }}"
                                                    data-patients="{{ $patientsCount }}"
                                                    title="Delete Referral Partner" data-toggle="tooltip">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-muted py-5">
                                    <i class="fas fa-search-minus fa-3x mb-3 text-muted opacity-5"></i>
                                    <p class="mb-0 font-weight-bold">No referral partners found matching the selected filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('components.pagination', ['paginator' => $partners, 'itemName' => 'referral partners'])
        </div>
    </div>
</div>
<!-- Modal: Delete Referral Partner Confirmation -->
@can('referrals.manage')
<div class="modal fade" id="deletePartnerModal" tabindex="-1" role="dialog" aria-labelledby="deletePartnerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="deletePartnerForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="deletePartnerModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Referral Partner
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-2">
                        Are you sure you want to delete the partner <strong class="text-danger" id="delete_partner_name"></strong> (<span id="delete_partner_code"></span>)?
                    </p>
                    <div class="alert alert-warning text-xs mb-0">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Partners with existing patient referrals or payout settlements cannot be deleted to protect financial audit integrity. If referenced, please deactivate the partner instead.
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
    $('.btn-delete-partner').on('click', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var name = $(this).data('name');
        var code = $(this).data('code');
        var patients = parseInt($(this).data('patients') || 0);

        if (patients > 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Partner In Use',
                    text: 'Partner "' + name + '" has ' + patients + ' linked patient referral(s). Active referral partners cannot be deleted to preserve audit trails. You can deactivate this partner in Edit settings.'
                });
            } else {
                alert('Partner "' + name + '" has ' + patients + ' linked patient referral(s). You can deactivate this partner instead.');
            }
            return;
        }

        $('#deletePartnerForm').attr('action', "{{ url('/partners') }}/" + id);
        $('#delete_partner_name').text(name);
        $('#delete_partner_code').text(code);
        $('#deletePartnerModal').modal('show');
    });
});
</script>
@endpush

@push('styles')
<style>
    /* Professional directory layout styling */
    .select-custom, .input-custom {
        border-radius: 8px;
        height: 38px;
        border: 1px solid #ced4da;
        box-shadow: none !important;
        font-weight: 500;
        color: #495057;
    }
    .select-custom:focus, .input-custom:focus {
        border-color: var(--admin-primary);
    }
    .btn-custom-action {
        border-radius: 8px;
        font-weight: 600;
        height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .btn-primary, .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
        color: #ffffff !important;
    }
    
    #partners-table thead th {
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.72rem;
        letter-spacing: 0.8px;
        border-bottom-width: 1px;
    }
    
    #partners-table tbody tr {
        transition: background-color 0.1s;
    }
    #partners-table tbody tr:hover {
        background-color: rgba(0,0,0,0.015);
    }
</style>
@endpush

