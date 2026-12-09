@extends('layouts.app')

@section('title', 'Stock Consumptions')
@section('page-title', 'Stock Consumptions')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Consumptions</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Top Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Monitor departmental material usage, FEFO batch deductions, and historical consumption costs.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @php
                $initialExportQuery = array_filter([
                    'date_range' => $filters['date_range'],
                    'date_from' => $filters['date_from'],
                    'date_to' => $filters['date_to'],
                    'search' => $filters['search'],
                    'department_id' => $filters['department_id'] !== 'all' ? $filters['department_id'] : null,
                    'category_id' => $filters['category_id'] !== 'all' ? $filters['category_id'] : null,
                    'item' => $filters['item'] !== 'all' ? $filters['item'] : null,
                    'consumed_by' => $filters['consumed_by'] !== 'all' ? $filters['consumed_by'] : null,
                ], fn($v) => $v !== null && $v !== '');
            @endphp
            <div class="dropdown">
                <button type="button"
                        class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                        id="consumptionsExportDropdown"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="consumptionsExportDropdown">
                    <a class="dropdown-item js-consumption-export-link"
                       data-base-href="{{ route('inventory.consumptions.export.pdf') }}"
                       href="{{ route('inventory.consumptions.export.pdf', $initialExportQuery) }}">
                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                    </a>
                    <a class="dropdown-item js-consumption-export-link"
                       data-base-href="{{ route('inventory.consumptions.export.excel') }}"
                       href="{{ route('inventory.consumptions.export.excel', $initialExportQuery) }}">
                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                    </a>
                </div>
            </div>

            @can('inventory.consume')
                <button type="button"
                        id="openRecordUsageBtn"
                        class="btn btn-primary btn-sm font-weight-semibold shadow-sm"
                        data-toggle="modal"
                        data-target="#consumptionsModal">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> Record Usage
                </button>
            @endcan
        </div>
    </div>

    <!-- 4 Dynamic KPI Cards -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Consumption Records</div>
                    <div class="lis-kpi-value" id="kpiConRecords">{{ number_format($kpis['consumptionRecords']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-clipboard-list"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Distinct Items Consumed</div>
                    <div class="lis-kpi-value" id="kpiConItems">{{ number_format($kpis['distinctItemsConsumed']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-vials"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Consumption Cost</div>
                    <div class="lis-kpi-value text-danger" id="kpiConCost">₹{{ number_format($kpis['totalConsumptionCost'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-rupee-sign"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Departments With Usage</div>
                    <div class="lis-kpi-value" id="kpiConDepts">{{ number_format($kpis['departmentsWithConsumption']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-hospital"></i></div>
            </div>
        </div>
    </div>

    <!-- Unified Filter Card -->
    <div class="card lis-filter-card mb-3">
        <div class="card-body py-2 px-3">
            <form id="consumptionsFilterForm" onsubmit="return false;">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-2">
                        <label for="conSearch" class="lis-filter-label">Search Consumptions</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                            </div>
                            <input type="text"
                                   id="conSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   class="form-control border-left-0"
                                   placeholder="Item name, code, batch #, or reason...">
                        </div>
                    </div>

                    <x-date_range_filter
                        :date-range="$filters['date_range']"
                        :date-from="$filters['date_from']"
                        :date-to="$filters['date_to']"
                        select-id="conDateRange"
                        from-id="conDateFrom"
                        to-id="conDateTo"
                        custom-wrap-id="conCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2" />

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="conDeptFilter" class="lis-filter-label">Department</label>
                        <select id="conDeptFilter" class="form-control form-control-sm">
                            <option value="all">All Departments</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ (string)$filters['department_id'] === (string)$d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="conCatFilter" class="lis-filter-label">Category</label>
                        <select id="conCatFilter" class="form-control form-control-sm">
                            <option value="all">All Categories</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ (string)$filters['category_id'] === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-2 mb-2">
                        <label for="conItemFilter" class="lis-filter-label">Item</label>
                        <select id="conItemFilter" class="form-control form-control-sm">
                            <option value="all">All Items</option>
                            @foreach($items as $it)
                                <option value="{{ $it->id }}" {{ (string)$filters['item'] === (string)$it->id ? 'selected' : '' }}>{{ $it->item_code }} · {{ $it->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-1 mb-2">
                        <button type="button" id="conResetBtn" class="btn btn-outline-secondary btn-sm w-100" title="Reset filters to Last 3 Days">
                            <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Consumption History Table -->
    <div class="card lis-table-card">
        <div class="ajax-table-wrapper" id="consumptionsResults" data-base-url="{{ route('inventory.consumptions.index') }}">
            <div class="lis-loading-overlay">
                <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                <span class="small font-weight-semibold text-dark">Updating consumption history...</span>
            </div>
            <div id="consumptionsTableContainer">
                @include('inventory.partials.consumptions_table')
            </div>
        </div>
    </div>
</div>

<!-- Right-Side Consumption Details Drawer -->
<div class="lis-drawer-backdrop d-none" id="consumptionDrawerBackdrop"></div>
<aside class="lis-drawer d-none" id="consumptionDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerConsumptionTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <h6 class="font-weight-bold text-dark mb-0" id="drawerConsumptionTitle">Consumption Details</h6>
            <div class="small text-muted lis-mono" id="drawerConBatch">—</div>
        </div>
        <button type="button" class="close js-close-con-drawer" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
    <div class="lis-drawer-body" id="consumptionDrawerBody">
        <div class="text-center py-5 text-muted">Loading...</div>
    </div>
    <div class="lis-drawer-footer d-flex justify-content-end">
        <button type="button" class="btn btn-secondary btn-sm js-close-con-drawer">Close</button>
    </div>
</aside>

@include('inventory.partials.consumptions_modal')
@endsection

@push('styles')
<style>
    .lis-drawer-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4); z-index: 1045; }
    .lis-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: 460px; max-width: 100vw; background: #fff; z-index: 1050; display: flex; flex-direction: column; box-shadow: -8px 0 24px rgba(15, 23, 42, 0.15); }
    .lis-drawer-header { padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .lis-drawer-body { padding: 16px 18px; overflow-y: auto; flex: 1; }
    .lis-drawer-footer { padding: 12px 18px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
</style>
@endpush

@include('inventory.partials.transaction_scripts')

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('consumptionsResults');
    const container = document.getElementById('consumptionsTableContainer');
    const searchInput = document.getElementById('conSearch');
    const dateRangeSelect = document.getElementById('conDateRange');
    const dateFromInput = document.getElementById('conDateFrom');
    const dateToInput = document.getElementById('conDateTo');
    const customWrap = document.getElementById('conCustomDatesWrap');
    const deptFilter = document.getElementById('conDeptFilter');
    const catFilter = document.getElementById('conCatFilter');
    const itemFilter = document.getElementById('conItemFilter');
    const resetBtn = document.getElementById('conResetBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $perPage }};
    let timer = null;
    let activeController = null;

    function formatCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildParams(page = 1, perPage = currentPerPage) {
        const params = new URLSearchParams();
        params.set('date_range', dateRangeSelect.value || 'last_3_days');
        if (dateRangeSelect.value === 'custom') {
            if (dateFromInput && dateFromInput.value) params.set('date_from', dateFromInput.value);
            if (dateToInput && dateToInput.value) params.set('date_to', dateToInput.value);
        }
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (deptFilter.value !== 'all') params.set('department_id', deptFilter.value);
        if (catFilter.value !== 'all') params.set('category_id', catFilter.value);
        if (itemFilter.value !== 'all') params.set('item', itemFilter.value);
        if (currentSortBy !== 'consumption_date') params.set('sort_by', currentSortBy);
        if (currentSortDir !== 'desc') params.set('sort_dir', currentSortDir);
        params.set('per_page', String(perPage));
        params.set('page', String(page));
        return params;
    }

    function syncExports(params) {
        const expParams = new URLSearchParams(params);
        expParams.delete('page'); expParams.delete('per_page');
        const qs = expParams.toString();
        document.querySelectorAll('.js-consumption-export-link').forEach(a => a.href = a.dataset.baseHref + (qs ? '?' + qs : ''));
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        document.getElementById('kpiConRecords').textContent = Number(kpis.consumptionRecords || 0).toLocaleString('en-IN');
        document.getElementById('kpiConItems').textContent = Number(kpis.distinctItemsConsumed || 0).toLocaleString('en-IN');
        document.getElementById('kpiConCost').textContent = formatCurrency(kpis.totalConsumptionCost);
        document.getElementById('kpiConDepts').textContent = Number(kpis.departmentsWithConsumption || 0).toLocaleString('en-IN');
    }

    function initTooltips() {
        if (window.jQuery && $.fn.tooltip) {
            $('[data-toggle="tooltip"]').tooltip('dispose').tooltip({ trigger: 'hover' });
        }
    }

    window.performSearch = function (page = 1, perPage = currentPerPage) {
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
        .then(r => r.json())
        .then(data => {
            container.innerHTML = data.html;
            updateKpis(data.kpis);
            if (Array.isArray(data.usableBatches)) {
                const sel = document.getElementById('inventory_batch_id');
                if (sel) {
                    sel.innerHTML = '<option value="">Select Batch</option>';
                    data.usableBatches.forEach(b => {
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = b.label;
                        opt.dataset.qty = b.quantity;
                        opt.dataset.unit = b.unit;
                        opt.dataset.expiry = b.expiry;
                        sel.appendChild(opt);
                    });
                }
            }
            initTooltips();
        })
        .catch(err => { if (err.name !== 'AbortError') console.error(err); })
        .finally(() => wrapper.classList.remove('is-loading'));
    };

    searchInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => window.performSearch(1, currentPerPage), 300); });
    dateRangeSelect.addEventListener('change', () => {
        if (customWrap) customWrap.classList.toggle('d-none', dateRangeSelect.value !== 'custom');
        window.performSearch(1, currentPerPage);
    });
    [dateFromInput, dateToInput].forEach(el => { if (el) el.addEventListener('change', () => { if (dateRangeSelect.value === 'custom') window.performSearch(1, currentPerPage); }); });
    [deptFilter, catFilter, itemFilter].forEach(el => el.addEventListener('change', () => window.performSearch(1, currentPerPage)));

    resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        dateRangeSelect.value = 'last_3_days';
        if (dateFromInput) dateFromInput.value = '';
        if (dateToInput) dateToInput.value = '';
        if (customWrap) customWrap.classList.add('d-none');
        deptFilter.value = 'all';
        catFilter.value = 'all';
        itemFilter.value = 'all';
        currentSortBy = 'consumption_date';
        currentSortDir = 'desc';
        window.performSearch(1, currentPerPage);
    });

    container.addEventListener('click', e => {
        const sortLink = e.target.closest('.js-sort-col');
        if (sortLink) {
            e.preventDefault();
            const col = sortLink.dataset.sort;
            currentSortDir = (currentSortBy === col && currentSortDir === 'asc') ? 'desc' : 'asc';
            currentSortBy = col;
            window.performSearch(1, currentPerPage);
        }
    });

    const drawer = document.getElementById('consumptionDetailsDrawer');
    const backdrop = document.getElementById('consumptionDrawerBackdrop');
    const drawerBody = document.getElementById('consumptionDrawerBody');
    document.addEventListener('click', e => {
        const btn = e.target.closest('.js-view-consumption');
        if (btn) {
            e.preventDefault();
            drawerBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary mr-2"></div>Loading...</div>';
            drawer.classList.remove('d-none'); backdrop.classList.remove('d-none');
            fetch("{{ url('/inventory/consumptions') }}/" + btn.dataset.id + "/details", { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(d => {
                    document.getElementById('drawerConBatch').textContent = 'Batch: ' + d.batch_number;
                    const costText = d.total_cost !== null ? formatCurrency(d.total_cost) : 'Unknown';
                    const unitCostText = d.unit_cost !== null ? formatCurrency(d.unit_cost) : 'Unknown';
                    drawerBody.innerHTML =
                        '<div class="mb-3"><div class="font-weight-bold text-dark h6 mb-0">' + d.item_name + '</div><div class="small text-muted lis-mono">' + d.item_code + ' &bull; ' + d.category + '</div></div>' +
                        '<div class="row small bg-light border rounded p-2 mx-0 mb-3">' +
                            '<div class="col-6 mb-2"><div class="text-muted">Consumption Date</div><div class="font-weight-semibold">' + d.consumption_date + '</div></div>' +
                            '<div class="col-6 mb-2"><div class="text-muted">Logged At</div><div>' + d.logged_at + '</div></div>' +
                            '<div class="col-6 mb-2"><div class="text-muted">Quantity Consumed</div><div class="font-weight-bold text-danger lis-mono">' + d.quantity + ' ' + d.unit + '</div></div>' +
                            '<div class="col-6 mb-2"><div class="text-muted">Department</div><div>' + d.department + '</div></div>' +
                            '<div class="col-6 mb-2"><div class="text-muted">Batch Unit Cost</div><div class="lis-mono">' + unitCostText + '</div></div>' +
                            '<div class="col-6 mb-2"><div class="text-muted">Consumption Cost</div><div class="font-weight-bold text-dark lis-mono">' + costText + '</div></div>' +
                            '<div class="col-6"><div class="text-muted">Batch Expiry</div><div>' + d.expiry_date + '</div></div>' +
                            '<div class="col-6"><div class="text-muted">Remaining Batch Qty</div><div class="lis-mono">' + (d.remaining_batch_qty !== null ? d.remaining_batch_qty + ' ' + d.unit : '—') + '</div></div>' +
                        '</div>' +
                        '<div class="small"><strong>Reason:</strong> ' + d.reason + '</div>' +
                        '<div class="small mt-1"><strong>Recorded By:</strong> ' + d.recorded_by + '</div>';
                });
        }
        if (e.target.closest('.js-close-con-drawer') || e.target === backdrop) {
            drawer.classList.add('d-none'); backdrop.classList.add('d-none');
        }
    });

    initTooltips();
})();
</script>
@endpush
