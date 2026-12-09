@extends('layouts.app')

@section('title', 'Referral Settlements')
@section('page-title', 'Referral Settlements')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('partners.index') }}">Referral Partners</a></li>
    <li class="breadcrumb-item active">Settlements</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Top Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Record partner commission payouts, preview FIFO allocations, and track outstanding liabilities.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @can('referrals.view')
                @php
                    $initialExportQuery = array_filter([
                        'date_range' => $filters['date_range'],
                        'date_from' => $filters['date_from'],
                        'date_to' => $filters['date_to'],
                        'search' => $filters['search'],
                        'partner_id' => $filters['partner_id'] !== 'all' ? $filters['partner_id'] : null,
                        'payment_method' => $filters['payment_method'] !== 'all' ? $filters['payment_method'] : null,
                        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    ], fn($v) => $v !== null && $v !== '');
                @endphp
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                            id="settlementsExportDropdown"
                            data-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false">
                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                    </button>
                    <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="settlementsExportDropdown">
                        <a class="dropdown-item js-settlement-export-link"
                           data-base-href="{{ route('settlements.export.pdf') }}"
                           href="{{ route('settlements.export.pdf', $initialExportQuery) }}">
                            <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                        </a>
                        <a class="dropdown-item js-settlement-export-link"
                           data-base-href="{{ route('settlements.export.excel') }}"
                           href="{{ route('settlements.export.excel', $initialExportQuery) }}">
                            <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                        </a>
                    </div>
                </div>
            @endcan

            @can('referrals.manage')
                <button type="button"
                        id="openRecordPayoutModalBtn"
                        class="btn btn-primary btn-sm font-weight-semibold shadow-sm"
                        data-toggle="modal"
                        data-target="#recordPayoutModal">
                    <i class="fas fa-wallet mr-1" aria-hidden="true"></i> Record Payout
                </button>
            @endcan
        </div>
    </div>

    <!-- 4 Dynamic KPI Cards (Single Row on Desktop, 2-col on Tablet/Mobile) -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Settled</div>
                    <div class="lis-kpi-value text-success" id="kpiTotalSettled">₹{{ number_format($kpis['totalSettled'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Outstanding Commission</div>
                    <div class="lis-kpi-value {{ $kpis['outstandingCommission'] > 0 ? 'text-danger' : 'text-success' }}" id="kpiOutstandingCommission">
                        ₹{{ number_format($kpis['outstandingCommission'], 2) }}
                    </div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-balance-scale"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Settlement Transactions</div>
                    <div class="lis-kpi-value" id="kpiSettlementTransactions">{{ number_format($kpis['settlementTransactions']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Partners With Dues</div>
                    <div class="lis-kpi-value text-warning" id="kpiPartnersWithDues">{{ number_format($kpis['partnersWithDues']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-user-clock"></i></div>
            </div>
        </div>
    </div>

    <!-- Unified Filter Card -->
    <div class="card lis-filter-card mb-3">
        <div class="card-body py-2 px-3">
            <form id="settlementsFilterForm" onsubmit="return false;">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-2">
                        <label for="settlementSearch" class="lis-filter-label">Search</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                            </div>
                            <input type="text"
                                   id="settlementSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   class="form-control border-left-0"
                                   placeholder="Partner, ID, settlement # or ref #...">
                        </div>
                    </div>

                    <x-date_range_filter
                        :date-range="$filters['date_range']"
                        :date-from="$filters['date_from']"
                        :date-to="$filters['date_to']"
                        select-id="settlementDateRange"
                        from-id="settlementDateFrom"
                        to-id="settlementDateTo"
                        custom-wrap-id="settlementCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2" />

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="settlementPartnerFilter" class="lis-filter-label">Partner</label>
                        <select id="settlementPartnerFilter" name="partner_id" class="form-control form-control-sm">
                            <option value="all">All Partners</option>
                            @foreach($partners as $p)
                                <option value="{{ $p->id }}" {{ (string)$filters['partner_id'] === (string)$p->id ? 'selected' : '' }}>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="settlementModeFilter" class="lis-filter-label">Payment Mode</label>
                        <select id="settlementModeFilter" name="payment_method" class="form-control form-control-sm">
                            <option value="all" {{ $filters['payment_method'] === 'all' ? 'selected' : '' }}>All Modes</option>
                            <option value="cash" {{ $filters['payment_method'] === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bank_transfer" {{ $filters['payment_method'] === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="UPI" {{ $filters['payment_method'] === 'UPI' ? 'selected' : '' }}>UPI</option>
                            <option value="cheque" {{ $filters['payment_method'] === 'cheque' ? 'selected' : '' }}>Cheque</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="settlementStatusFilter" class="lis-filter-label">Status</label>
                        <select id="settlementStatusFilter" name="status" class="form-control form-control-sm">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="posted" {{ $filters['status'] === 'posted' ? 'selected' : '' }}>Posted</option>
                            <option value="voided" {{ $filters['status'] === 'voided' ? 'selected' : '' }}>Voided</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-1 mb-2">
                        <button type="button"
                                id="settlementResetBtn"
                                class="btn btn-outline-secondary btn-sm w-100"
                                title="Reset filters to Last 3 Days">
                            <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabbed Workspace -->
    <div class="card lis-table-card">
        <div class="card-header bg-white px-3 pt-2 pb-0 border-bottom">
            <ul class="nav nav-tabs card-header-tabs" id="settlementsTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-semibold"
                       id="tab-link-settlement-history"
                       data-toggle="tab"
                       href="#tab-settlement-history"
                       role="tab"
                       aria-controls="tab-settlement-history"
                       aria-selected="true">
                        <i class="fas fa-history mr-1 text-primary" aria-hidden="true"></i>
                        Settlement History
                        <span class="badge badge-light border ml-1" id="tabSettlementHistoryCount">{{ number_format($settlements->total()) }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-semibold"
                       id="tab-link-outstanding-dues"
                       data-toggle="tab"
                       href="#tab-outstanding-dues"
                       role="tab"
                       aria-controls="tab-outstanding-dues"
                       aria-selected="false">
                        <i class="fas fa-balance-scale mr-1 text-danger" aria-hidden="true"></i>
                        Outstanding Dues
                        <span class="badge badge-light border ml-1" id="tabOutstandingDuesCount">{{ number_format($duePartners->count()) }}</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content" id="settlementsTabContent">
            <!-- Tab 1: Settlement History -->
            <div class="tab-pane fade show active" id="tab-settlement-history" role="tabpanel" aria-labelledby="tab-link-settlement-history">
                <div class="ajax-table-wrapper" id="settlementsTableWrapper" data-base-url="{{ route('settlements.index') }}">
                    <div class="lis-loading-overlay">
                        <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                        <span class="small font-weight-semibold text-dark">Updating settlements...</span>
                    </div>
                    <div id="settlementsTableContainer">
                        @include('referrals.partials.settlements_table')
                    </div>
                </div>
            </div>

            <!-- Tab 2: Outstanding Dues -->
            <div class="tab-pane fade" id="tab-outstanding-dues" role="tabpanel" aria-labelledby="tab-link-outstanding-dues">
                <div id="outstandingDuesContainer">
                    @include('referrals.partials.settlements_outstanding_table')
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Right-Side Settlement Details Drawer -->
<div class="lis-drawer-backdrop d-none" id="settlementDrawerBackdrop"></div>
<aside class="lis-drawer d-none" id="settlementDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerSettlementTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <h6 class="font-weight-bold text-dark mb-0" id="drawerSettlementTitle">Settlement Details</h6>
            <div class="small text-muted lis-mono" id="drawerSettlementNumber">—</div>
        </div>
        <button type="button" class="close js-close-settlement-drawer" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="lis-drawer-body" id="settlementDrawerBody">
        <div class="text-center py-5 text-muted">Loading settlement details...</div>
    </div>
    <div class="lis-drawer-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div class="d-flex" style="gap: 6px;">
            <a href="#" target="_blank" id="drawerViewVoucherBtn" class="btn btn-outline-primary btn-sm font-weight-semibold">
                <i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i> View Voucher
            </a>
            <a href="#" id="drawerDownloadPdfBtn" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                <i class="fas fa-download mr-1" aria-hidden="true"></i> Download PDF
            </a>
        </div>
        <button type="button" class="btn btn-secondary btn-sm js-close-settlement-drawer">Close</button>
    </div>
</aside>

@can('referrals.manage')
<!-- Centered Record Payout Modal -->
<div class="modal fade lis-payout-modal"
     id="recordPayoutModal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="recordPayoutModalTitle"
     aria-modal="true"
     data-backdrop="static"
     data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 780px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white flex-shrink-0"
                         style="width: 38px; height: 38px;" aria-hidden="true">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-dark mb-0" id="recordPayoutModalTitle" style="font-size: 1.05rem;">
                            Record Referral Payout
                        </h5>
                        <p class="text-muted mb-0 small" style="font-size: 0.8rem;">
                            Disburse commission payouts with automatic FIFO order allocation.
                        </p>
                    </div>
                </div>
                <button type="button" class="close ml-2 js-payout-modal-close" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="recordPayoutForm" action="{{ route('settlements.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="idempotency_key" id="payoutIdempotencyKey" value="">

                <div class="modal-body px-4 py-3" style="max-height: calc(100vh - 200px); overflow-y: auto;">
                    <div class="alert alert-danger py-2 px-3 small d-none" id="payoutFormError" role="alert"></div>

                    <!-- Step 1: Entry & FIFO Preview -->
                    <div id="payoutStepEntry">
                        <!-- Partner Selection -->
                        <div class="mb-3">
                            <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                                <i class="fas fa-user-md mr-1 text-primary" aria-hidden="true"></i> Partner Selection
                            </div>
                            <div class="row">
                                <div class="col-md-5 mb-2 mb-md-0">
                                    <label for="payoutPartnerSearch" class="small font-weight-semibold text-dark mb-1">Quick Search Partner</label>
                                    <input type="text"
                                           id="payoutPartnerSearch"
                                           class="form-control form-control-sm"
                                           placeholder="Type name, ID, or mobile...">
                                </div>
                                <div class="col-md-7">
                                    <label for="payoutPartnerId" class="small font-weight-semibold text-dark mb-1">
                                        Select Partner <span class="text-danger">*</span>
                                    </label>
                                    <select name="partner_id" id="payoutPartnerId" class="form-control form-control-sm js-payout-field" required>
                                        <option value="">-- Choose Referral Partner --</option>
                                        @foreach($partners as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->partner_id }})</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Partner Financial Summary Strip -->
                        <div class="row bg-light border rounded py-2 px-2 mx-0 mb-3 d-none" id="payoutPartnerSummaryBox">
                            <div class="col-4 text-center border-right">
                                <div class="text-muted small">Accrued Comm.</div>
                                <div class="font-weight-bold text-dark lis-mono" id="psAccrued">₹0.00</div>
                            </div>
                            <div class="col-4 text-center border-right">
                                <div class="text-muted small">Previously Settled</div>
                                <div class="font-weight-bold text-success lis-mono" id="psSettled">₹0.00</div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="text-muted small">Outstanding Due</div>
                                <div class="font-weight-bold text-danger lis-mono" id="psOutstanding">₹0.00</div>
                            </div>
                        </div>

                        <!-- Payout Details -->
                        <div class="mb-3">
                            <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                                <i class="fas fa-money-bill-wave mr-1 text-primary" aria-hidden="true"></i> Payout Details
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <label for="payoutAmount" class="small font-weight-semibold text-dark mb-1">
                                        Payout Amount (₹) <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text font-weight-bold">₹</span>
                                        </div>
                                        <input type="number"
                                               step="0.01"
                                               min="0.01"
                                               name="amount"
                                               id="payoutAmount"
                                               class="form-control js-payout-field font-weight-bold lis-mono"
                                               placeholder="0.00"
                                               required>
                                        <div class="input-group-append">
                                            <button type="button"
                                                    class="btn btn-outline-primary font-weight-semibold"
                                                    id="payFullDueBtn"
                                                    disabled>
                                                Pay Full Due
                                            </button>
                                        </div>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-2">
                                    <label for="payoutPaymentMethod" class="small font-weight-semibold text-dark mb-1">
                                        Payment Mode <span class="text-danger">*</span>
                                    </label>
                                    <select name="payment_method" id="payoutPaymentMethod" class="form-control form-control-sm js-payout-field" required>
                                        <option value="cash">Cash</option>
                                        <option value="bank_transfer">Bank Transfer / NEFT</option>
                                        <option value="UPI">UPI / GPay / PhonePe</option>
                                        <option value="cheque">Cheque</option>
                                    </select>
                                    <div class="invalid-feedback"></div>
                                </div>

                                <div class="col-md-6 mb-2 mb-md-0" id="payoutReferenceGroup">
                                    <label for="payoutReferenceNumber" class="small font-weight-semibold text-dark mb-1">
                                        <span id="payoutReferenceLabel">Transaction Reference</span>
                                        <span class="text-danger d-none" id="payoutReferenceReq">*</span>
                                    </label>
                                    <input type="text"
                                           name="reference_number"
                                           id="payoutReferenceNumber"
                                           class="form-control form-control-sm js-payout-field"
                                           maxlength="100"
                                           placeholder="Optional for Cash">
                                    <div class="invalid-feedback"></div>
                                </div>

                                <div class="col-md-6">
                                    <label for="payoutNotes" class="small font-weight-semibold text-dark mb-1">Remarks / Notes</label>
                                    <input type="text"
                                           name="notes"
                                           id="payoutNotes"
                                           class="form-control form-control-sm js-payout-field"
                                           maxlength="500"
                                           placeholder="Optional settlement notes...">
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Real-time Settlement Summary & FIFO Preview -->
                        <div class="border rounded p-2 bg-light d-none" id="payoutPreviewWrapper">
                            <div class="d-flex justify-content-between align-items-center flex-wrap small mb-2 px-1" style="gap: 8px;">
                                <span>Outstanding: <strong class="lis-mono" id="sumCurrentDue">₹0.00</strong></span>
                                <span>Payout: <strong class="text-primary lis-mono" id="sumProposedAmt">₹0.00</strong></span>
                                <span>Remaining: <strong class="text-danger lis-mono" id="sumRemainingAmt">₹0.00</strong></span>
                            </div>
                            <div class="small font-weight-bold text-muted text-uppercase mb-1 px-1">FIFO Commission Allocation Preview</div>
                            <div class="table-responsive bg-white border rounded" style="max-height: 150px; overflow-y: auto;">
                                <table class="table table-sm mb-0 small">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Request #</th>
                                            <th>Patient</th>
                                            <th class="text-right">Due (₹)</th>
                                            <th class="text-right">Allocated (₹)</th>
                                            <th class="text-right">After (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="fifoPreviewBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Final Confirmation Summary -->
                    <div id="payoutStepConfirm" class="d-none">
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fas fa-shield-alt mr-1" aria-hidden="true"></i>
                            Please review the payout summary and FIFO allocations before posting this settlement.
                        </div>
                        <div class="border rounded p-3 bg-light mb-3 small">
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <div class="text-muted">Partner Identity</div>
                                    <div class="font-weight-bold text-dark" id="confPartnerName">—</div>
                                </div>
                                <div class="col-6 mb-2">
                                    <div class="text-muted">Payout Amount</div>
                                    <div class="font-weight-bold text-success h6 mb-0 lis-mono" id="confAmount">₹0.00</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Payment Mode</div>
                                    <div class="font-weight-semibold text-dark" id="confMode">—</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Transaction Reference</div>
                                    <div class="font-weight-semibold lis-mono text-dark" id="confReference">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="small font-weight-bold text-muted text-uppercase mb-1">Allocation Summary (<span id="confAllocCount">0</span> orders)</div>
                        <div class="table-responsive border rounded" style="max-height: 170px; overflow-y: auto;">
                            <table class="table table-sm mb-0 small">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Request #</th>
                                        <th>Patient</th>
                                        <th class="text-right">Allocated (₹)</th>
                                        <th class="text-right">Remaining (₹)</th>
                                    </tr>
                                </thead>
                                <tbody id="confAllocBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-end" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3 js-payout-modal-close" id="payoutCancelBtn">
                        Cancel
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3 d-none" id="payoutBackBtn">
                        Back to Edit
                    </button>
                    <button type="button" class="btn btn-primary btn-sm font-weight-semibold px-4 shadow-sm" id="payoutReviewBtn" disabled>
                        Review Payout
                    </button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-semibold px-4 shadow-sm d-none" id="payoutConfirmSubmitBtn">
                        <span class="js-btn-label"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Confirm &amp; Record Payout</span>
                        <span class="js-btn-loading d-none">
                            <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Recording...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Void Settlement Modal -->
<div class="modal fade" id="voidSettlementModal" tabindex="-1" role="dialog" aria-labelledby="voidSettlementModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <form id="voidSettlementForm" method="POST">
                @csrf
                <div class="modal-header bg-light py-2 px-3 border-bottom">
                    <h6 class="modal-title font-weight-bold text-danger" id="voidSettlementModalLabel">
                        <i class="fas fa-ban mr-1" aria-hidden="true"></i> Void Settlement <span id="voidSettlementNumber" class="lis-mono"></span>
                    </h6>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-3">
                    <p class="small text-muted mb-2">
                        Voiding settlement for <strong id="voidSettlementPartner"></strong> (<strong id="voidSettlementAmount" class="lis-mono"></strong>) will restore all allocated commissions back to pending/partial balances.
                    </p>
                    <div class="form-group mb-0">
                        <label for="voidReasonInput" class="small font-weight-semibold text-dark">Reason for Voiding <span class="text-danger">*</span></label>
                        <textarea name="void_reason" id="voidReasonInput" rows="2" class="form-control form-control-sm" required placeholder="e.g., Cheque bounced, incorrect entry..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm font-weight-semibold" id="voidConfirmBtn">Confirm Void</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    .lis-drawer-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.4);
        z-index: 1045;
    }
    .lis-drawer {
        position: fixed;
        top: 0;
        right: 0;
        bottom: 0;
        width: 480px;
        max-width: 100vw;
        background: #fff;
        z-index: 1050;
        display: flex;
        flex-direction: column;
        box-shadow: -8px 0 24px rgba(15, 23, 42, 0.15);
    }
    .lis-drawer-header {
        padding: 14px 18px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .lis-drawer-body {
        padding: 16px 18px;
        overflow-y: auto;
        flex: 1;
    }
    .lis-drawer-footer {
        padding: 12px 18px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    @media (max-width: 575.98px) {
        .lis-payout-modal .modal-dialog {
            margin: 0;
            max-width: 100% !important;
            height: 100%;
        }
        .lis-payout-modal .modal-content {
            border-radius: 0 !important;
            min-height: 100vh;
        }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('settlementsTableWrapper');
    const historyContainer = document.getElementById('settlementsTableContainer');
    const outstandingContainer = document.getElementById('outstandingDuesContainer');
    const searchInput = document.getElementById('settlementSearch');
    const dateRangeSelect = document.getElementById('settlementDateRange');
    const dateFromInput = document.getElementById('settlementDateFrom');
    const dateToInput = document.getElementById('settlementDateTo');
    const customWrap = document.getElementById('settlementCustomDatesWrap');
    const partnerFilter = document.getElementById('settlementPartnerFilter');
    const modeFilter = document.getElementById('settlementModeFilter');
    const statusFilter = document.getElementById('settlementStatusFilter');
    const resetBtn = document.getElementById('settlementResetBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $perPage }};
    let currentPage = {{ (int) $settlements->currentPage() }};
    let searchTimer = null;
    let activeController = null;

    function formatCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function buildParams(page = 1, perPage = currentPerPage) {
        const params = new URLSearchParams();
        params.set('date_range', dateRangeSelect.value || 'last_3_days');
        if (dateRangeSelect.value === 'custom') {
            if (dateFromInput && dateFromInput.value) params.set('date_from', dateFromInput.value);
            if (dateToInput && dateToInput.value) params.set('date_to', dateToInput.value);
        }
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (partnerFilter.value !== 'all') params.set('partner_id', partnerFilter.value);
        if (modeFilter.value !== 'all') params.set('payment_method', modeFilter.value);
        if (statusFilter.value !== 'all') params.set('status', statusFilter.value);
        if (currentSortBy !== 'created_at') params.set('sort_by', currentSortBy);
        if (currentSortDir !== 'desc') params.set('sort_dir', currentSortDir);
        params.set('per_page', String(perPage));
        params.set('page', String(page));
        return params;
    }

    function syncExports(params) {
        const exportParams = new URLSearchParams(params);
        exportParams.delete('page');
        exportParams.delete('per_page');
        const qs = exportParams.toString();
        document.querySelectorAll('.js-settlement-export-link').forEach(function (link) {
            link.href = link.dataset.baseHref + (qs ? '?' + qs : '');
        });
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        document.getElementById('kpiTotalSettled').textContent = formatCurrency(kpis.totalSettled);
        const outEl = document.getElementById('kpiOutstandingCommission');
        outEl.textContent = formatCurrency(kpis.outstandingCommission);
        outEl.className = 'lis-kpi-value ' + (Number(kpis.outstandingCommission) > 0 ? 'text-danger' : 'text-success');
        document.getElementById('kpiSettlementTransactions').textContent = Number(kpis.settlementTransactions || 0).toLocaleString('en-IN');
        document.getElementById('kpiPartnersWithDues').textContent = Number(kpis.partnersWithDues || 0).toLocaleString('en-IN');
    }

    function initTooltips() {
        if (window.jQuery && $.fn.tooltip) {
            $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({ trigger: 'hover' });
        }
    }

    window.performSearch = function (page = 1, perPage = currentPerPage) {
        currentPage = page;
        currentPerPage = perPage || currentPerPage;
        const params = buildParams(page, currentPerPage);
        syncExports(params);

        if (activeController) activeController.abort();
        activeController = new AbortController();
        wrapper.classList.add('is-loading');

        fetch(baseUrl + '?' + params.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            signal: activeController.signal,
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            historyContainer.innerHTML = data.html;
            if (typeof data.outstandingHtml !== 'undefined') {
                outstandingContainer.innerHTML = data.outstandingHtml;
            }
            updateKpis(data.kpis);
            document.getElementById('tabSettlementHistoryCount').textContent = Number(data.totalCount || 0).toLocaleString('en-IN');
            document.getElementById('tabOutstandingDuesCount').textContent = Number(data.outstandingCount || 0).toLocaleString('en-IN');
            initTooltips();
        })
        .catch(function (err) {
            if (err.name !== 'AbortError') console.error(err);
        })
        .finally(function () {
            wrapper.classList.remove('is-loading');
        });
    };

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { window.performSearch(1, currentPerPage); }, 300);
    });

    dateRangeSelect.addEventListener('change', function () {
        if (customWrap) customWrap.classList.toggle('d-none', this.value !== 'custom');
        window.performSearch(1, currentPerPage);
    });

    [dateFromInput, dateToInput].forEach(function (el) {
        if (el) {
            el.addEventListener('change', function () {
                if (dateRangeSelect.value === 'custom') window.performSearch(1, currentPerPage);
            });
        }
    });

    [partnerFilter, modeFilter, statusFilter].forEach(function (el) {
        el.addEventListener('change', function () { window.performSearch(1, currentPerPage); });
    });

    resetBtn.addEventListener('click', function () {
        searchInput.value = '';
        dateRangeSelect.value = 'last_3_days';
        if (dateFromInput) dateFromInput.value = '';
        if (dateToInput) dateToInput.value = '';
        if (customWrap) customWrap.classList.add('d-none');
        partnerFilter.value = 'all';
        modeFilter.value = 'all';
        statusFilter.value = 'all';
        currentSortBy = 'created_at';
        currentSortDir = 'desc';
        window.performSearch(1, currentPerPage);
    });

    historyContainer.addEventListener('click', function (e) {
        const sortLink = e.target.closest('.js-sort-col');
        if (sortLink) {
            e.preventDefault();
            const col = sortLink.dataset.sort;
            if (currentSortBy === col) {
                currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = col;
                currentSortDir = 'desc';
            }
            window.performSearch(1, currentPerPage);
        }
    });

    // Right-Side Settlement Details Drawer
    const drawer = document.getElementById('settlementDetailsDrawer');
    const backdrop = document.getElementById('settlementDrawerBackdrop');
    const drawerBody = document.getElementById('settlementDrawerBody');

    function closeDrawer() {
        drawer.classList.add('d-none');
        backdrop.classList.add('d-none');
    }

    document.addEventListener('click', function (e) {
        const viewBtn = e.target.closest('.js-view-settlement');
        if (viewBtn) {
            e.preventDefault();
            const id = viewBtn.dataset.id;
            drawerBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary mr-2"></div>Loading details...</div>';
            drawer.classList.remove('d-none');
            backdrop.classList.remove('d-none');

            fetch("{{ url('/settlements') }}/" + id + "/details", {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            .then(function (res) { return res.json(); })
            .then(function (d) {
                document.getElementById('drawerSettlementNumber').textContent = d.settlement_number;
                document.getElementById('drawerViewVoucherBtn').href = d.voucher_url;
                document.getElementById('drawerDownloadPdfBtn').href = d.download_url;

                let itemsHtml = '';
                if (Array.isArray(d.items) && d.items.length > 0) {
                    d.items.forEach(function (it) {
                        itemsHtml += '<tr>' +
                            '<td class="lis-mono font-weight-semibold">' + it.order_number + '</td>' +
                            '<td>' + it.patient_name + '</td>' +
                            '<td class="text-right lis-mono">' + formatCurrency(it.allocated_amount) + '</td>' +
                            '<td class="text-right lis-mono">' + formatCurrency(it.remaining_balance) + '</td>' +
                            '</tr>';
                    });
                } else {
                    itemsHtml = '<tr><td colspan="4" class="text-center text-muted py-3">No allocation records.</td></tr>';
                }

                const statusBadge = d.status === 'posted'
                    ? '<span class="lis-badge lis-badge-success">Posted</span>'
                    : '<span class="lis-badge lis-badge-danger">Voided</span>';

                drawerBody.innerHTML =
                    '<div class="d-flex justify-content-between align-items-center mb-3">' +
                        '<div><div class="small text-muted">Partner</div><div class="font-weight-bold text-dark">' + d.partner.name + ' <span class="lis-mono text-muted">(' + d.partner.partner_id + ')</span></div></div>' +
                        '<div>' + statusBadge + '</div>' +
                    '</div>' +
                    '<div class="row small bg-light border rounded p-2 mx-0 mb-3">' +
                        '<div class="col-6 mb-2"><div class="text-muted">Payout Amount</div><div class="font-weight-bold text-success lis-mono">' + formatCurrency(d.amount) + '</div></div>' +
                        '<div class="col-6 mb-2"><div class="text-muted">Payment Mode</div><div class="font-weight-semibold">' + d.payment_method + '</div></div>' +
                        '<div class="col-6 mb-2"><div class="text-muted">Reference No.</div><div class="lis-mono">' + d.reference_number + '</div></div>' +
                        '<div class="col-6 mb-2"><div class="text-muted">Transaction Date</div><div>' + d.transaction_date + '</div></div>' +
                        '<div class="col-6"><div class="text-muted">Processed By</div><div>' + d.processed_by + '</div></div>' +
                        '<div class="col-6"><div class="text-muted">Remarks</div><div>' + d.notes + '</div></div>' +
                    '</div>' +
                    (d.void_reason ? '<div class="alert alert-danger py-2 px-3 small mb-3"><strong>Voided:</strong> ' + d.void_reason + '</div>' : '') +
                    '<div class="small font-weight-bold text-muted text-uppercase mb-1">FIFO Allocated Commissions</div>' +
                    '<table class="table table-sm table-bordered mb-0 small"><thead class="bg-light"><tr><th>Request #</th><th>Patient</th><th class="text-right">Allocated</th><th class="text-right">Balance</th></tr></thead><tbody>' + itemsHtml + '</tbody></table>';
            });
            return;
        }

        if (e.target.closest('.js-close-settlement-drawer') || e.target === backdrop) {
            closeDrawer();
            return;
        }
    });

    @can('referrals.manage')
    // Record Payout Modal Logic
    const payoutModal = document.getElementById('recordPayoutModal');
    const payoutForm = document.getElementById('recordPayoutForm');
    const partnerSearchInput = document.getElementById('payoutPartnerSearch');
    const partnerSelect = document.getElementById('payoutPartnerId');
    const amountInput = document.getElementById('payoutAmount');
    const payFullBtn = document.getElementById('payFullDueBtn');
    const modeSelect = document.getElementById('payoutPaymentMethod');
    const refInput = document.getElementById('payoutReferenceNumber');
    const refReq = document.getElementById('payoutReferenceReq');
    const refLabel = document.getElementById('payoutReferenceLabel');
    const notesInput = document.getElementById('payoutNotes');
    const idemInput = document.getElementById('payoutIdempotencyKey');
    const summaryBox = document.getElementById('payoutPartnerSummaryBox');
    const previewWrapper = document.getElementById('payoutPreviewWrapper');
    const stepEntry = document.getElementById('payoutStepEntry');
    const stepConfirm = document.getElementById('payoutStepConfirm');
    const cancelBtn = document.getElementById('payoutCancelBtn');
    const backBtn = document.getElementById('payoutBackBtn');
    const reviewBtn = document.getElementById('payoutReviewBtn');
    const confirmSubmitBtn = document.getElementById('payoutConfirmSubmitBtn');
    const formError = document.getElementById('payoutFormError');

    let currentOutstandingDue = 0;
    let lastPreviewData = null;
    let payoutDirty = false;
    let payoutSubmitting = false;
    let payoutTriggerEl = null;
    let previewTimer = null;
    let partnerSearchTimer = null;

    function generateIdemKey() {
        return 'stl-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    }

    function clearPayoutErrors() {
        formError.classList.add('d-none');
        formError.textContent = '';
        payoutForm.querySelectorAll('.js-payout-field').forEach(function (el) {
            el.classList.remove('is-invalid');
            const fb = el.closest('.form-group, div').querySelector('.invalid-feedback');
            if (fb) fb.textContent = '';
        });
    }

    function setPayoutFieldError(name, msg) {
        const el = payoutForm.querySelector('[name="' + name + '"]');
        if (!el) return;
        el.classList.add('is-invalid');
        const fb = el.closest('.input-group, div').querySelector('.invalid-feedback');
        if (fb) fb.textContent = msg;
    }

    function updateReferenceRequirement() {
        const m = modeSelect.value;
        const needsRef = (m === 'bank_transfer' || m === 'UPI' || m === 'cheque');
        refReq.classList.toggle('d-none', !needsRef);
        if (m === 'cheque') {
            refLabel.textContent = 'Cheque Number';
            refInput.placeholder = 'Enter 6-digit cheque number';
        } else if (m === 'UPI') {
            refLabel.textContent = 'UPI Transaction ID';
            refInput.placeholder = 'Enter UPI ref / UTR number';
        } else if (m === 'bank_transfer') {
            refLabel.textContent = 'NEFT / IMPS / UTR Reference';
            refInput.placeholder = 'Enter bank transaction reference';
        } else {
            refLabel.textContent = 'Transaction Reference';
            refInput.placeholder = 'Optional for Cash';
        }
    }

    function showEntryStep() {
        stepEntry.classList.remove('d-none');
        stepConfirm.classList.add('d-none');
        cancelBtn.classList.remove('d-none');
        reviewBtn.classList.remove('d-none');
        backBtn.classList.add('d-none');
        confirmSubmitBtn.classList.add('d-none');
    }

    function updateReviewButtonState() {
        const amt = parseFloat(amountInput.value || '0');
        const valid = partnerSelect.value && amt > 0 && amt <= currentOutstandingDue + 0.001 && currentOutstandingDue > 0;
        reviewBtn.disabled = !valid;
    }

    function loadPartnerSummary(partnerId) {
        if (!partnerId) {
            currentOutstandingDue = 0;
            summaryBox.classList.add('d-none');
            previewWrapper.classList.add('d-none');
            payFullBtn.disabled = true;
            updateReviewButtonState();
            return;
        }
        fetch("{{ url('/settlements/partners') }}/" + partnerId + "/summary", {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            currentOutstandingDue = Number(data.outstanding_due || 0);
            document.getElementById('psAccrued').textContent = formatCurrency(data.accrued_commission);
            document.getElementById('psSettled').textContent = formatCurrency(data.settled_amount);
            document.getElementById('psOutstanding').textContent = formatCurrency(currentOutstandingDue);
            summaryBox.classList.remove('d-none');
            payFullBtn.disabled = currentOutstandingDue <= 0;
            updateReviewButtonState();
            fetchFifoPreview();
        });
    }

    function fetchFifoPreview() {
        const partnerId = partnerSelect.value;
        const amt = parseFloat(amountInput.value || '0');
        if (!partnerId || !(amt > 0)) {
            previewWrapper.classList.add('d-none');
            lastPreviewData = null;
            updateReviewButtonState();
            return;
        }

        fetch("{{ url('/settlements/partners') }}/" + partnerId + "/preview-fifo", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({ amount: amt }),
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            lastPreviewData = data;
            document.getElementById('sumCurrentDue').textContent = formatCurrency(data.total_outstanding);
            document.getElementById('sumProposedAmt').textContent = formatCurrency(data.proposed_amount);
            document.getElementById('sumRemainingAmt').textContent = formatCurrency(data.remaining_after_payout);

            const tbody = document.getElementById('fifoPreviewBody');
            tbody.innerHTML = '';
            (data.allocations || []).forEach(function (a) {
                const tr = document.createElement('tr');
                tr.innerHTML = '<td class="lis-mono font-weight-semibold"></td><td></td><td class="text-right lis-mono"></td><td class="text-right lis-mono text-success font-weight-semibold"></td><td class="text-right lis-mono"></td>';
                tr.children[0].textContent = a.order_number;
                tr.children[1].textContent = a.patient_name;
                tr.children[2].textContent = formatCurrency(a.current_due);
                tr.children[3].textContent = formatCurrency(a.allocated_amount);
                tr.children[4].textContent = formatCurrency(a.remaining_after);
                tbody.appendChild(tr);
            });
            previewWrapper.classList.remove('d-none');

            if (data.exceeds_due) {
                setPayoutFieldError('amount', 'Amount cannot exceed eligible outstanding due (' + formatCurrency(data.total_outstanding) + ').');
            }
            updateReviewButtonState();
        });
    }

    partnerSearchInput.addEventListener('input', function () {
        clearTimeout(partnerSearchTimer);
        const q = this.value.trim();
        partnerSearchTimer = setTimeout(function () {
            fetch("{{ route('settlements.partners.search') }}?q=" + encodeURIComponent(q), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                const currentVal = partnerSelect.value;
                partnerSelect.innerHTML = '<option value="">-- Choose Referral Partner --</option>';
                (data.results || []).forEach(function (item) {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.text;
                    if (String(item.id) === String(currentVal)) opt.selected = true;
                    partnerSelect.appendChild(opt);
                });
            });
        }, 250);
    });

    partnerSelect.addEventListener('change', function () {
        payoutDirty = true;
        clearPayoutErrors();
        loadPartnerSummary(this.value);
    });

    amountInput.addEventListener('input', function () {
        payoutDirty = true;
        clearPayoutErrors();
        updateReviewButtonState();
        clearTimeout(previewTimer);
        previewTimer = setTimeout(fetchFifoPreview, 250);
    });

    payFullBtn.addEventListener('click', function () {
        if (currentOutstandingDue > 0) {
            amountInput.value = currentOutstandingDue.toFixed(2);
            payoutDirty = true;
            clearPayoutErrors();
            updateReviewButtonState();
            fetchFifoPreview();
        }
    });

    modeSelect.addEventListener('change', function () {
        payoutDirty = true;
        clearPayoutErrors();
        updateReferenceRequirement();
    });

    [refInput, notesInput].forEach(function (el) {
        el.addEventListener('input', function () { payoutDirty = true; clearPayoutErrors(); });
    });

    reviewBtn.addEventListener('click', function () {
        clearPayoutErrors();
        const amt = parseFloat(amountInput.value || '0');
        const mode = modeSelect.value;
        const needsRef = (mode === 'bank_transfer' || mode === 'UPI' || mode === 'cheque');

        if (!partnerSelect.value) {
            setPayoutFieldError('partner_id', 'Please select a partner.');
            return;
        }
        if (!(amt > 0) || amt > currentOutstandingDue + 0.001) {
            setPayoutFieldError('amount', 'Enter a valid payout amount within outstanding due.');
            return;
        }
        if (needsRef && !refInput.value.trim()) {
            setPayoutFieldError('reference_number', 'Reference number is required for ' + modeSelect.options[modeSelect.selectedIndex].text + '.');
            refInput.focus();
            return;
        }

        document.getElementById('confPartnerName').textContent = partnerSelect.options[partnerSelect.selectedIndex].text;
        document.getElementById('confAmount').textContent = formatCurrency(amt);
        document.getElementById('confMode').textContent = modeSelect.options[modeSelect.selectedIndex].text;
        document.getElementById('confReference').textContent = refInput.value.trim() || '—';

        const allocs = (lastPreviewData && lastPreviewData.allocations) ? lastPreviewData.allocations : [];
        document.getElementById('confAllocCount').textContent = String(allocs.length);
        const confBody = document.getElementById('confAllocBody');
        confBody.innerHTML = '';
        allocs.forEach(function (a) {
            const tr = document.createElement('tr');
            tr.innerHTML = '<td class="lis-mono font-weight-semibold"></td><td></td><td class="text-right lis-mono text-success font-weight-semibold"></td><td class="text-right lis-mono"></td>';
            tr.children[0].textContent = a.order_number;
            tr.children[1].textContent = a.patient_name;
            tr.children[2].textContent = formatCurrency(a.allocated_amount);
            tr.children[3].textContent = formatCurrency(a.remaining_after);
            confBody.appendChild(tr);
        });

        stepEntry.classList.add('d-none');
        stepConfirm.classList.remove('d-none');
        cancelBtn.classList.add('d-none');
        reviewBtn.classList.add('d-none');
        backBtn.classList.remove('d-none');
        confirmSubmitBtn.classList.remove('d-none');
    });

    backBtn.addEventListener('click', showEntryStep);

    function requestPayoutClose() {
        if (payoutSubmitting) return;
        if (!payoutDirty) {
            $(payoutModal).modal('hide');
            return;
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Discard payout entry?',
                text: 'Unsaved payout details will be lost.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Discard & Close',
                cancelButtonText: 'Continue',
                confirmButtonColor: '#d33',
            }).then(function (r) {
                if (r.isConfirmed) {
                    payoutDirty = false;
                    $(payoutModal).modal('hide');
                }
            });
        } else if (window.confirm('Discard unsaved payout details?')) {
            payoutDirty = false;
            $(payoutModal).modal('hide');
        }
    }

    payoutModal.querySelectorAll('.js-payout-modal-close').forEach(function (btn) {
        btn.addEventListener('click', requestPayoutClose);
    });
    payoutModal.addEventListener('mousedown', function (e) {
        if (e.target === payoutModal) requestPayoutClose();
    });
    payoutModal.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            requestPayoutClose();
        } else if (e.key === 'Tab') {
            const focusables = Array.from(payoutModal.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])'
            )).filter(function (el) { return el.offsetParent !== null; });
            if (!focusables.length) return;
            const first = focusables[0], last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    $(payoutModal).on('show.bs.modal', function (event) {
        payoutTriggerEl = event.relatedTarget || document.activeElement;
        idemInput.value = generateIdemKey();
        clearPayoutErrors();
        updateReferenceRequirement();
        showEntryStep();
    });

    $(payoutModal).on('shown.bs.modal', function () {
        partnerSearchInput.focus();
    });

    $(payoutModal).on('hidden.bs.modal', function () {
        payoutForm.reset();
        payoutDirty = false;
        currentOutstandingDue = 0;
        lastPreviewData = null;
        summaryBox.classList.add('d-none');
        previewWrapper.classList.add('d-none');
        payFullBtn.disabled = true;
        reviewBtn.disabled = true;
        showEntryStep();
        clearPayoutErrors();
        if (payoutTriggerEl && typeof payoutTriggerEl.focus === 'function') {
            payoutTriggerEl.focus();
        }
    });

    // Pay Now button from Outstanding Dues tab
    document.addEventListener('click', function (e) {
        const payBtn = e.target.closest('.js-pay-now-btn');
        if (payBtn) {
            const pid = payBtn.dataset.partnerId;
            $(payoutModal).modal('show');
            partnerSelect.value = pid;
            loadPartnerSummary(pid);
        }
    });

    payoutForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (payoutSubmitting) return;

        payoutSubmitting = true;
        confirmSubmitBtn.disabled = true;
        confirmSubmitBtn.querySelector('.js-btn-label').classList.add('d-none');
        confirmSubmitBtn.querySelector('.js-btn-loading').classList.remove('d-none');

        fetch(payoutForm.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: new FormData(payoutForm),
        })
        .then(async function (res) {
            const data = await res.json().catch(function () { return {}; });
            if (res.ok && data.success) {
                payoutDirty = false;
                $(payoutModal).modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message || 'Settlement recorded successfully.',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                }
                window.performSearch(currentPage, currentPerPage);
                return;
            }
            showEntryStep();
            if (res.status === 422 && data.errors) {
                Object.keys(data.errors).forEach(function (k) {
                    setPayoutFieldError(k, Array.isArray(data.errors[k]) ? data.errors[k][0] : data.errors[k]);
                });
            } else {
                formError.textContent = data.message || 'Unable to record settlement.';
                formError.classList.remove('d-none');
            }
        })
        .catch(function () {
            showEntryStep();
            formError.textContent = 'Network error occurred while recording settlement.';
            formError.classList.remove('d-none');
        })
        .finally(function () {
            payoutSubmitting = false;
            confirmSubmitBtn.disabled = false;
            confirmSubmitBtn.querySelector('.js-btn-label').classList.remove('d-none');
            confirmSubmitBtn.querySelector('.js-btn-loading').classList.add('d-none');
        });
    });

    // Void Settlement Modal
    const voidForm = document.getElementById('voidSettlementForm');
    document.addEventListener('click', function (e) {
        const voidBtn = e.target.closest('.js-void-settlement');
        if (voidBtn) {
            voidForm.action = "{{ url('/settlements') }}/" + voidBtn.dataset.id + "/void";
            document.getElementById('voidSettlementNumber').textContent = voidBtn.dataset.number;
            document.getElementById('voidSettlementPartner').textContent = voidBtn.dataset.partner;
            document.getElementById('voidSettlementAmount').textContent = voidBtn.dataset.amount;
            document.getElementById('voidReasonInput').value = '';
            $('#voidSettlementModal').modal('show');
        }
    });

    voidForm.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(voidForm.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: new FormData(voidForm),
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                $('#voidSettlementModal').modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 3000 });
                }
                window.performSearch(currentPage, currentPerPage);
            }
        });
    });
    @endcan

    initTooltips();
})();
</script>
@endpush
