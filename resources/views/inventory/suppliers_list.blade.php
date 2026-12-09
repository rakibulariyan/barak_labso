@extends('layouts.app')

@section('title', 'Suppliers')
@section('page-title', 'Suppliers')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Suppliers</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Top Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Manage laboratory suppliers, vendor contacts, categories, and lifetime purchase activity.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @php
                $initialExportQuery = array_filter([
                    'search' => $filters['search'],
                    'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
                    'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                    'city' => $filters['city'] !== 'all' ? $filters['city'] : null,
                ], fn($v) => $v !== null && $v !== '');
            @endphp
            <div class="dropdown">
                <button type="button"
                        class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                        id="suppliersExportDropdown"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="suppliersExportDropdown">
                    <a class="dropdown-item js-supplier-export-link"
                       data-base-href="{{ route('inventory.suppliers.export.pdf') }}"
                       href="{{ route('inventory.suppliers.export.pdf', $initialExportQuery) }}">
                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                    </a>
                    <a class="dropdown-item js-supplier-export-link"
                       data-base-href="{{ route('inventory.suppliers.export.excel') }}"
                       href="{{ route('inventory.suppliers.export.excel', $initialExportQuery) }}">
                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                    </a>
                </div>
            </div>

            @can('inventory.purchase')
                <button type="button"
                        id="openAddSupplierModalBtn"
                        class="btn btn-primary btn-sm font-weight-semibold shadow-sm">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> Add Supplier
                </button>
            @endcan
        </div>
    </div>

    <!-- 4 Dynamic KPI Cards (Single Row on Desktop, 2-col on Tablet/Mobile) -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Suppliers</div>
                    <div class="lis-kpi-value" id="kpiTotalSuppliers">{{ number_format($kpis['totalSuppliers']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-truck"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Active Suppliers</div>
                    <div class="lis-kpi-value text-success" id="kpiActiveSuppliers">{{ number_format($kpis['activeSuppliers']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-check-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Inactive Suppliers</div>
                    <div class="lis-kpi-value text-muted" id="kpiInactiveSuppliers">{{ number_format($kpis['inactiveSuppliers']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-secondary" aria-hidden="true"><i class="fas fa-pause-circle"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Purchase Value <span class="text-muted font-weight-normal">(Lifetime)</span></div>
                    <div class="lis-kpi-value text-primary" id="kpiTotalPurchaseValue">₹{{ number_format($kpis['totalPurchaseValue'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-rupee-sign"></i></div>
            </div>
        </div>
    </div>

    <!-- Compact Filter Toolbar -->
    <div class="card lis-filter-card mb-3">
        <div class="card-body py-2 px-3">
            <form id="suppliersFilterForm" onsubmit="return false;">
                <div class="row align-items-end">
                    <div class="col-lg-4 col-md-6 mb-2">
                        <label for="supplierSearch" class="lis-filter-label">Search Suppliers</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                            </div>
                            <input type="text"
                                   id="supplierSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   class="form-control border-left-0"
                                   placeholder="Name, code, contact, mobile, email, GSTIN...">
                        </div>
                    </div>

                    <div class="col-6 col-md-3 col-lg-3 mb-2">
                        <label for="supplierCategoryFilter" class="lis-filter-label">Supplier Category</label>
                        <select id="supplierCategoryFilter" name="category" class="form-control form-control-sm">
                            <option value="all">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ $filters['category'] === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="supplierStatusFilter" class="lis-filter-label">Status</label>
                        <select id="supplierStatusFilter" name="status" class="form-control form-control-sm">
                            <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>All Statuses</option>
                            <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="supplierCityFilter" class="lis-filter-label">City / Location</label>
                        <select id="supplierCityFilter" name="city" class="form-control form-control-sm">
                            <option value="all">All Cities</option>
                            @foreach($cities as $cityName)
                                <option value="{{ $cityName }}" {{ $filters['city'] === $cityName ? 'selected' : '' }}>{{ $cityName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-1 mb-2">
                        <button type="button" id="supplierResetBtn" class="btn btn-outline-secondary btn-sm w-100" title="Reset Filters">
                            <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Suppliers Directory Table -->
    <div class="card lis-table-card">
        <div class="ajax-table-wrapper" id="suppliersResults" data-base-url="{{ route('inventory.suppliers.index') }}">
            <div class="lis-loading-overlay">
                <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                <span class="small font-weight-semibold text-dark">Updating suppliers...</span>
            </div>
            <div id="suppliersTableContainer">
                @include('inventory.partials.suppliers_table')
            </div>
        </div>
    </div>
</div>

<!-- Right-Side Supplier Details Drawer -->
<div class="lis-drawer-backdrop d-none" id="supplierDrawerBackdrop"></div>
<aside class="lis-drawer d-none" id="supplierDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerSupplierTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <h6 class="font-weight-bold text-dark mb-0" id="drawerSupplierTitle">Supplier Details</h6>
            <div class="small text-muted lis-mono" id="drawerSupplierCode">—</div>
        </div>
        <button type="button" class="close js-close-supplier-drawer" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="lis-drawer-body" id="supplierDrawerBody">
        <div class="text-center py-5 text-muted">Loading supplier details...</div>
    </div>
    <div class="lis-drawer-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div class="d-flex flex-wrap" style="gap: 6px;">
            <a href="#" id="drawerHistoryBtn" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                <i class="fas fa-history mr-1" aria-hidden="true"></i> Purchase History
            </a>
            @can('inventory.purchase')
                <button type="button" id="drawerEditSupplierBtn" class="btn btn-outline-primary btn-sm font-weight-semibold">
                    <i class="fas fa-edit mr-1" aria-hidden="true"></i> Edit
                </button>
                <a href="#" id="drawerRecordPurchaseBtn" class="btn btn-primary btn-sm font-weight-semibold">
                    <i class="fas fa-cart-plus mr-1" aria-hidden="true"></i> Record Purchase
                </a>
            @endcan
        </div>
        <button type="button" class="btn btn-secondary btn-sm js-close-supplier-drawer">Close</button>
    </div>
</aside>

@can('inventory.purchase')
<!-- Centered Add/Edit Supplier Modal -->
<div class="modal fade lis-supplier-modal"
     id="supplierFormModal"
     tabindex="-1"
     role="dialog"
     aria-labelledby="supplierFormModalTitle"
     aria-modal="true"
     data-backdrop="static"
     data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 780px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-3 px-4 align-items-center">
                <div class="d-flex align-items-center" style="gap: 12px;">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white flex-shrink-0" style="width: 38px; height: 38px;" aria-hidden="true">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold text-dark mb-0" id="supplierFormModalTitle" style="font-size: 1.05rem;">
                            Add Supplier
                        </h5>
                        <p class="text-muted mb-0 small" style="font-size: 0.8rem;">
                            Register or update laboratory supplier business, contact, and address details.
                        </p>
                    </div>
                </div>
                <button type="button" class="close ml-2 js-supplier-modal-close" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <form id="supplierModalForm" action="{{ route('inventory.suppliers.store') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="_method" id="supFormMethod" value="POST">

                <div class="modal-body px-4 py-3" style="max-height: calc(100vh - 210px); overflow-y: auto;">
                    <div class="alert alert-danger py-2 px-3 small d-none" id="supFormError" role="alert"></div>

                    <!-- Section 1: Business Information -->
                    <div class="mb-3">
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-building mr-1 text-primary" aria-hidden="true"></i> Business Information
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-2">
                                <label for="sup_name" class="small font-weight-semibold text-dark mb-1">
                                    Supplier / Company Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="name" id="sup_name" class="form-control form-control-sm js-sup-field" required maxlength="255" placeholder="e.g., BioMed Diagnostics Pvt. Ltd.">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-5 mb-2">
                                <label for="sup_gstin" class="small font-weight-semibold text-dark mb-1">GSTIN</label>
                                <input type="text" name="gstin" id="sup_gstin" class="form-control form-control-sm js-sup-field text-uppercase lis-mono" maxlength="15" placeholder="15-char GSTIN (optional)">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-12">
                                <label class="small font-weight-semibold text-dark mb-1 d-block">Supplier Categories</label>
                                <div class="d-flex flex-wrap" style="gap: 8px;">
                                    @foreach($categories as $cat)
                                        <label class="border rounded px-2 py-1 mb-0 small d-inline-flex align-items-center bg-light" style="cursor: pointer; gap: 5px;">
                                            <input type="checkbox" name="categories[]" value="{{ $cat }}" class="js-sup-cat-cb js-sup-field">
                                            <span>{{ $cat }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Contact Information -->
                    <div class="mb-3">
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-address-book mr-1 text-primary" aria-hidden="true"></i> Contact Information
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label for="sup_contact_person" class="small font-weight-semibold text-dark mb-1">Contact Person</label>
                                <input type="text" name="contact_person" id="sup_contact_person" class="form-control form-control-sm js-sup-field" maxlength="255" placeholder="Account Manager / Representative">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label for="sup_mobile" class="small font-weight-semibold text-dark mb-1">
                                    Mobile Number <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="mobile" id="sup_mobile" class="form-control form-control-sm js-sup-field" required maxlength="15" placeholder="Primary mobile number">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6 mb-2 mb-md-0">
                                <label for="sup_alt_mobile" class="small font-weight-semibold text-dark mb-1">Alternate Mobile Number</label>
                                <input type="text" name="alternate_mobile" id="sup_alt_mobile" class="form-control form-control-sm js-sup-field" maxlength="15" placeholder="Optional alternate number">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-6">
                                <label for="sup_email" class="small font-weight-semibold text-dark mb-1">Email Address</label>
                                <input type="email" name="email" id="sup_email" class="form-control form-control-sm js-sup-field" maxlength="255" placeholder="orders@supplier.com">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Business Address -->
                    <div class="mb-3">
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-map-marker-alt mr-1 text-primary" aria-hidden="true"></i> Business Address
                        </div>
                        <div class="row">
                            <div class="col-12 mb-2">
                                <label for="sup_street" class="small font-weight-semibold text-dark mb-1">Street Address</label>
                                <input type="text" name="street_address" id="sup_street" class="form-control form-control-sm js-sup-field" maxlength="255" placeholder="Building, street, industrial area">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3 col-6 mb-2 mb-md-0">
                                <label for="sup_city" class="small font-weight-semibold text-dark mb-1">City / Town</label>
                                <input type="text" name="city" id="sup_city" class="form-control form-control-sm js-sup-field" maxlength="100" placeholder="City">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3 col-6 mb-2 mb-md-0">
                                <label for="sup_district" class="small font-weight-semibold text-dark mb-1">District</label>
                                <input type="text" name="district" id="sup_district" class="form-control form-control-sm js-sup-field" maxlength="100" placeholder="District">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label for="sup_state" class="small font-weight-semibold text-dark mb-1">State</label>
                                <input type="text" name="state" id="sup_state" class="form-control form-control-sm js-sup-field" maxlength="100" placeholder="State">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="col-md-3 col-6">
                                <label for="sup_pin" class="small font-weight-semibold text-dark mb-1">PIN Code</label>
                                <input type="text" name="pin_code" id="sup_pin" class="form-control form-control-sm js-sup-field lis-mono" maxlength="6" placeholder="6-digit PIN">
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Additional Information -->
                    <div>
                        <div class="text-uppercase font-weight-bold text-muted mb-2 pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.6px;">
                            <i class="fas fa-sticky-note mr-1 text-primary" aria-hidden="true"></i> Additional Information
                        </div>
                        <div class="row align-items-center">
                            <div class="col-md-9 mb-2 mb-md-0">
                                <label for="sup_notes" class="small font-weight-semibold text-dark mb-1">Remarks / Notes</label>
                                <input type="text" name="notes" id="sup_notes" class="form-control form-control-sm js-sup-field" maxlength="1000" placeholder="Delivery terms, cold-chain notes, etc.">
                            </div>
                            <div class="col-md-3">
                                <label for="sup_is_active" class="small font-weight-semibold text-dark mb-1">Status</label>
                                <select name="is_active" id="sup_is_active" class="form-control form-control-sm js-sup-field">
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-end" style="gap: 8px;">
                    <button type="button" class="btn btn-outline-secondary btn-sm font-weight-semibold px-3 js-supplier-modal-close">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-semibold px-4 shadow-sm" id="supSubmitBtn">
                        <span class="js-btn-label"><i class="fas fa-save mr-1" aria-hidden="true"></i> Save Supplier</span>
                        <span class="js-btn-loading d-none">
                            <span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span> Saving...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan
@endsection

@push('styles')
<style>
    .lis-drawer-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4); z-index: 1045; }
    .lis-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: 490px; max-width: 100vw; background: #fff; z-index: 1050; display: flex; flex-direction: column; box-shadow: -8px 0 24px rgba(15, 23, 42, 0.15); }
    .lis-drawer-header { padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .lis-drawer-body { padding: 16px 18px; overflow-y: auto; flex: 1; }
    .lis-drawer-footer { padding: 12px 18px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
    @media (max-width: 575.98px) {
        .lis-supplier-modal .modal-dialog { margin: 0; max-width: 100% !important; height: 100%; }
        .lis-supplier-modal .modal-content { border-radius: 0 !important; min-height: 100vh; }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('suppliersResults');
    const container = document.getElementById('suppliersTableContainer');
    const searchInput = document.getElementById('supplierSearch');
    const categoryFilter = document.getElementById('supplierCategoryFilter');
    const statusFilter = document.getElementById('supplierStatusFilter');
    const cityFilter = document.getElementById('supplierCityFilter');
    const resetBtn = document.getElementById('supplierResetBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $perPage }};
    let currentPage = {{ (int) $suppliers->currentPage() }};
    let searchTimer = null;
    let activeController = null;

    function formatCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildParams(page = 1, perPage = currentPerPage) {
        const params = new URLSearchParams();
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (categoryFilter.value !== 'all') params.set('category', categoryFilter.value);
        if (statusFilter.value !== 'all') params.set('status', statusFilter.value);
        if (cityFilter.value !== 'all') params.set('city', cityFilter.value);
        if (currentSortBy !== 'name') params.set('sort_by', currentSortBy);
        if (currentSortDir !== 'asc') params.set('sort_dir', currentSortDir);
        params.set('per_page', String(perPage));
        params.set('page', String(page));
        return params;
    }

    function syncExports(params) {
        const exportParams = new URLSearchParams(params);
        exportParams.delete('page');
        exportParams.delete('per_page');
        const qs = exportParams.toString();
        document.querySelectorAll('.js-supplier-export-link').forEach(function (link) {
            link.href = link.dataset.baseHref + (qs ? '?' + qs : '');
        });
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        document.getElementById('kpiTotalSuppliers').textContent = Number(kpis.totalSuppliers || 0).toLocaleString('en-IN');
        document.getElementById('kpiActiveSuppliers').textContent = Number(kpis.activeSuppliers || 0).toLocaleString('en-IN');
        document.getElementById('kpiInactiveSuppliers').textContent = Number(kpis.inactiveSuppliers || 0).toLocaleString('en-IN');
        document.getElementById('kpiTotalPurchaseValue').textContent = formatCurrency(kpis.totalPurchaseValue);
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
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: activeController.signal,
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            container.innerHTML = data.html;
            updateKpis(data.kpis);
            initTooltips();
        })
        .catch(function (err) { if (err.name !== 'AbortError') console.error(err); })
        .finally(function () { wrapper.classList.remove('is-loading'); });
    };

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { window.performSearch(1, currentPerPage); }, 300);
    });

    [categoryFilter, statusFilter, cityFilter].forEach(function (el) {
        el.addEventListener('change', function () { window.performSearch(1, currentPerPage); });
    });

    resetBtn.addEventListener('click', function () {
        searchInput.value = '';
        categoryFilter.value = 'all';
        statusFilter.value = 'all';
        cityFilter.value = 'all';
        currentSortBy = 'name';
        currentSortDir = 'asc';
        window.performSearch(1, currentPerPage);
    });

    container.addEventListener('click', function (e) {
        const sortLink = e.target.closest('.js-sort-col');
        if (sortLink) {
            e.preventDefault();
            const col = sortLink.dataset.sort;
            if (currentSortBy === col) {
                currentSortDir = currentSortDir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSortBy = col;
                currentSortDir = 'asc';
            }
            window.performSearch(1, currentPerPage);
        }
    });

    // Right-Side Supplier Details Drawer
    const drawer = document.getElementById('supplierDetailsDrawer');
    const backdrop = document.getElementById('supplierDrawerBackdrop');
    const drawerBody = document.getElementById('supplierDrawerBody');
    let activeDrawerSupplierId = null;

    function closeDrawer() {
        drawer.classList.add('d-none');
        backdrop.classList.add('d-none');
    }

    document.addEventListener('click', function (e) {
        const viewBtn = e.target.closest('.js-view-supplier');
        if (viewBtn) {
            e.preventDefault();
            const id = viewBtn.dataset.id;
            activeDrawerSupplierId = id;
            drawerBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary mr-2"></div>Loading supplier details...</div>';
            drawer.classList.remove('d-none');
            backdrop.classList.remove('d-none');

            fetch("{{ url('/inventory/suppliers') }}/" + id + "/details", {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            .then(function (res) { return res.json(); })
            .then(function (d) {
                document.getElementById('drawerSupplierTitle').textContent = d.name;
                document.getElementById('drawerSupplierCode').textContent = d.supplier_code;
                document.getElementById('drawerHistoryBtn').href = d.history_url;
                const recBtn = document.getElementById('drawerRecordPurchaseBtn');
                if (recBtn) {
                    recBtn.href = "{{ route('inventory.purchases.index') }}?record_supplier=" + d.id;
                    recBtn.classList.toggle('d-none', !d.is_active);
                }

                const cats = (d.categories || []).map(c => '<span class="lis-badge lis-badge-info mr-1">' + c + '</span>').join('') || '<span class="text-muted">None</span>';
                const statusBadge = d.is_active ? '<span class="lis-badge lis-badge-success">Active</span>' : '<span class="lis-badge lis-badge-neutral">Inactive</span>';

                let purRows = '';
                (d.recent_purchases || []).forEach(p => {
                    purRows += '<tr><td class="lis-mono font-weight-semibold">' + p.purchase_number + '</td><td>' + p.purchase_date + '</td><td class="text-right lis-mono">' + formatCurrency(p.total_cost) + '</td></tr>';
                });
                if (!purRows) purRows = '<tr><td colspan="3" class="text-center text-muted py-2">No purchases recorded.</td></tr>';

                let batchRows = '';
                (d.batches || []).forEach(b => {
                    batchRows += '<tr><td>' + b.item_name + '</td><td class="lis-mono">' + b.batch_number + '</td><td class="text-right">' + b.quantity + ' ' + b.unit + '</td><td>' + b.expiry_date + '</td></tr>';
                });
                if (!batchRows) batchRows = '<tr><td colspan="4" class="text-center text-muted py-2">No active stock batches.</td></tr>';

                drawerBody.innerHTML =
                    '<div class="d-flex justify-content-between align-items-center mb-2">' +
                        '<div>' + cats + '</div>' +
                        '<div>' + statusBadge + '</div>' +
                    '</div>' +
                    '<div class="row small bg-light border rounded p-2 mx-0 mb-3 text-center">' +
                        '<div class="col-4 border-right"><div class="text-muted">Purchases</div><div class="font-weight-bold">' + d.purchases_count + '</div></div>' +
                        '<div class="col-4 border-right"><div class="text-muted">Lifetime Value</div><div class="font-weight-bold text-success lis-mono">' + formatCurrency(d.lifetime_purchase_value) + '</div></div>' +
                        '<div class="col-4"><div class="text-muted">Last Purchase</div><div class="font-weight-bold">' + d.last_purchase_date + '</div></div>' +
                    '</div>' +
                    '<div class="small mb-3">' +
                        '<div><strong>Contact Person:</strong> ' + (d.contact_person || '—') + '</div>' +
                        '<div><strong>Mobile:</strong> <span class="lis-mono">' + (d.mobile || '—') + '</span>' + (d.alternate_mobile ? ' / <span class="lis-mono">' + d.alternate_mobile + '</span>' : '') + '</div>' +
                        '<div><strong>Email:</strong> ' + (d.email || '—') + '</div>' +
                        '<div><strong>GSTIN:</strong> <span class="lis-mono">' + (d.gstin || '—') + '</span></div>' +
                        '<div><strong>Address:</strong> ' + (d.address || '—') + '</div>' +
                        (d.notes ? '<div><strong>Notes:</strong> ' + d.notes + '</div>' : '') +
                    '</div>' +
                    '<div class="small font-weight-bold text-muted text-uppercase mb-1">Recent Purchases</div>' +
                    '<table class="table table-sm table-bordered small mb-3"><thead class="bg-light"><tr><th>PO #</th><th>Date</th><th class="text-right">Amount</th></tr></thead><tbody>' + purRows + '</tbody></table>' +
                    '<div class="small font-weight-bold text-muted text-uppercase mb-1">Associated Stock Batches</div>' +
                    '<table class="table table-sm table-bordered small mb-0"><thead class="bg-light"><tr><th>Item</th><th>Batch</th><th class="text-right">Qty</th><th>Expiry</th></tr></thead><tbody>' + batchRows + '</tbody></table>';
            });
            return;
        }

        if (e.target.closest('.js-close-supplier-drawer') || e.target === backdrop) {
            closeDrawer();
            return;
        }
    });

    @can('inventory.purchase')
    const modal = document.getElementById('supplierFormModal');
    const form = document.getElementById('supplierModalForm');
    const modalTitle = document.getElementById('supplierFormModalTitle');
    const methodInput = document.getElementById('supFormMethod');
    const submitBtn = document.getElementById('supSubmitBtn');
    const formError = document.getElementById('supFormError');

    let isDirty = false;
    let isSubmitting = false;
    let triggerEl = null;

    function clearErrors() {
        formError.classList.add('d-none');
        formError.textContent = '';
        form.querySelectorAll('.js-sup-field').forEach(el => {
            el.classList.remove('is-invalid');
            const fb = el.parentElement.querySelector('.invalid-feedback');
            if (fb) fb.textContent = '';
        });
    }

    function setFieldError(name, msg) {
        const el = form.querySelector('[name="' + name + '"]');
        if (!el) return;
        el.classList.add('is-invalid');
        const fb = el.parentElement.querySelector('.invalid-feedback');
        if (fb) fb.textContent = msg;
    }

    function openAddModal(opener) {
        triggerEl = opener || document.activeElement;
        form.reset();
        form.action = "{{ route('inventory.suppliers.store') }}";
        methodInput.value = 'POST';
        modalTitle.textContent = 'Add Supplier';
        document.getElementById('sup_is_active').value = '1';
        form.querySelectorAll('.js-sup-cat-cb').forEach(cb => cb.checked = false);
        isDirty = false;
        clearErrors();
        $(modal).modal('show');
    }

    function openEditModal(id, opener) {
        triggerEl = opener || document.activeElement;
        clearErrors();
        fetch("{{ url('/inventory/suppliers') }}/" + id + "/details", {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        })
        .then(res => res.json())
        .then(d => {
            form.action = "{{ url('/inventory/suppliers') }}/" + id;
            methodInput.value = 'PUT';
            modalTitle.textContent = 'Edit Supplier — ' + d.supplier_code;
            document.getElementById('sup_name').value = d.name || '';
            document.getElementById('sup_gstin').value = d.gstin || '';
            document.getElementById('sup_contact_person').value = d.contact_person || '';
            document.getElementById('sup_mobile').value = d.mobile || '';
            document.getElementById('sup_alt_mobile').value = d.alternate_mobile || '';
            document.getElementById('sup_email').value = d.email || '';
            document.getElementById('sup_street').value = d.street_address || '';
            document.getElementById('sup_city').value = d.city || '';
            document.getElementById('sup_district').value = d.district || '';
            document.getElementById('sup_state').value = d.state || '';
            document.getElementById('sup_pin').value = d.pin_code || '';
            document.getElementById('sup_notes').value = d.notes || '';
            document.getElementById('sup_is_active').value = d.is_active ? '1' : '0';

            const cats = d.categories || [];
            form.querySelectorAll('.js-sup-cat-cb').forEach(cb => {
                cb.checked = cats.includes(cb.value);
            });

            isDirty = false;
            $(modal).modal('show');
        });
    }

    document.getElementById('openAddSupplierModalBtn').addEventListener('click', function () {
        openAddModal(this);
    });

    const drawerEditBtn = document.getElementById('drawerEditSupplierBtn');
    if (drawerEditBtn) {
        drawerEditBtn.addEventListener('click', function () {
            if (activeDrawerSupplierId) {
                closeDrawer();
                openEditModal(activeDrawerSupplierId, this);
            }
        });
    }

    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.js-edit-supplier');
        if (editBtn) {
            e.preventDefault();
            openEditModal(editBtn.dataset.id, editBtn);
            return;
        }

        const toggleBtn = e.target.closest('.js-toggle-supplier');
        if (toggleBtn) {
            e.preventDefault();
            const isActive = toggleBtn.dataset.active === '1';
            const actionWord = isActive ? 'Deactivate' : 'Activate';
            const proceed = function () {
                fetch("{{ url('/inventory/suppliers') }}/" + toggleBtn.dataset.id + "/toggle-status", {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                }).then(r => r.json()).then(res => {
                    if (res.success) window.performSearch(currentPage, currentPerPage);
                });
            };
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: actionWord + ' supplier?',
                    text: toggleBtn.dataset.name,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: actionWord,
                }).then(r => { if (r.isConfirmed) proceed(); });
            } else if (confirm(actionWord + ' ' + toggleBtn.dataset.name + '?')) {
                proceed();
            }
            return;
        }

        const delBtn = e.target.closest('.js-delete-supplier');
        if (delBtn) {
            e.preventDefault();
            const proceedDel = function () {
                fetch("{{ url('/inventory/suppliers') }}/" + delBtn.dataset.id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                }).then(async r => {
                    const data = await r.json().catch(() => ({}));
                    if (r.ok && data.success) {
                        window.performSearch(currentPage, currentPerPage);
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire('Cannot Delete', data.message || 'Unable to delete supplier.', 'error');
                    }
                });
            };
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Archive supplier?',
                    text: delBtn.dataset.name,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Archive',
                    confirmButtonColor: '#d33',
                }).then(r => { if (r.isConfirmed) proceedDel(); });
            } else if (confirm('Archive ' + delBtn.dataset.name + '?')) {
                proceedDel();
            }
        }
    });

    form.querySelectorAll('.js-sup-field').forEach(el => {
        el.addEventListener('input', () => { isDirty = true; el.classList.remove('is-invalid'); });
        el.addEventListener('change', () => { isDirty = true; el.classList.remove('is-invalid'); });
    });

    function requestClose() {
        if (isSubmitting) return;
        if (!isDirty) { $(modal).modal('hide'); return; }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Discard unsaved changes?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Discard & Close',
                confirmButtonColor: '#d33',
            }).then(r => { if (r.isConfirmed) { isDirty = false; $(modal).modal('hide'); } });
        } else if (confirm('Discard unsaved changes?')) {
            isDirty = false;
            $(modal).modal('hide');
        }
    }

    modal.querySelectorAll('.js-supplier-modal-close').forEach(btn => btn.addEventListener('click', requestClose));
    modal.addEventListener('mousedown', e => { if (e.target === modal) requestClose(); });
    modal.addEventListener('keydown', e => {
        if (e.key === 'Escape') { e.preventDefault(); requestClose(); }
        else if (e.key === 'Tab') {
            const focusables = Array.from(modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])')).filter(el => el.offsetParent !== null);
            if (!focusables.length) return;
            const first = focusables[0], last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    $(modal).on('shown.bs.modal', () => document.getElementById('sup_name').focus());
    $(modal).on('hidden.bs.modal', () => {
        isDirty = false;
        clearErrors();
        if (triggerEl && typeof triggerEl.focus === 'function') triggerEl.focus();
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (isSubmitting) return;
        clearErrors();

        isSubmitting = true;
        submitBtn.disabled = true;
        submitBtn.querySelector('.js-btn-label').classList.add('d-none');
        submitBtn.querySelector('.js-btn-loading').classList.remove('d-none');

        fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: new FormData(form),
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
                isDirty = false;
                $(modal).modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: data.message, showConfirmButton: false, timer: 3000 });
                }
                window.performSearch(currentPage, currentPerPage);
                return;
            }
            if (res.status === 422 && data.errors) {
                Object.keys(data.errors).forEach(k => setFieldError(k, data.errors[k][0]));
                return;
            }
            formError.textContent = data.message || 'Unable to save supplier.';
            formError.classList.remove('d-none');
        })
        .finally(() => {
            isSubmitting = false;
            submitBtn.disabled = false;
            submitBtn.querySelector('.js-btn-label').classList.remove('d-none');
            submitBtn.querySelector('.js-btn-loading').classList.add('d-none');
        });
    });
    @endcan

    initTooltips();
})();
</script>
@endpush
