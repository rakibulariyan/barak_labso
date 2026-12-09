@extends('layouts.app')

@section('title', 'Supplier Purchase History - ' . $supplier->name)
@section('page-title', 'Supplier Purchase History')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.suppliers.index') }}">Suppliers</a></li>
    <li class="breadcrumb-item active">{{ $supplier->supplier_code ?? $supplier->name }}</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Compact Supplier Header -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
        <div class="card-body py-3 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap: 12px;">
                <div>
                    <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 8px;">
                        <h5 class="font-weight-bold text-dark mb-0">{{ $supplier->name }}</h5>
                        <span class="lis-badge lis-badge-neutral lis-mono">{{ $supplier->supplier_code ?? ('SUP-' . str_pad((string)$supplier->id, 4, '0', STR_PAD_LEFT)) }}</span>
                        @if($supplier->is_active)
                            <span class="lis-badge lis-badge-success">Active</span>
                        @else
                            <span class="lis-badge lis-badge-neutral">Inactive</span>
                        @endif
                    </div>
                    <div class="text-muted small d-flex flex-wrap align-items-center" style="gap: 14px;">
                        @if($supplier->contact_person)<span><i class="fas fa-user mr-1"></i>{{ $supplier->contact_person }}</span>@endif
                        @if($supplier->mobile)<span class="lis-mono"><i class="fas fa-phone mr-1"></i>{{ $supplier->mobile }}</span>@endif
                        @if($supplier->gstin)<span class="lis-mono"><i class="fas fa-file-invoice mr-1"></i>GSTIN: {{ $supplier->gstin }}</span>@endif
                        <span><i class="fas fa-map-marker-alt mr-1"></i>{{ $supplier->location_display }}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <a href="{{ route('inventory.suppliers.index') }}" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Suppliers
                    </a>
                    @php
                        $initialQuery = array_filter([
                            'date_range' => $filters['date_range'],
                            'date_from' => $filters['date_from'],
                            'date_to' => $filters['date_to'],
                            'search' => $filters['search'],
                            'category_id' => $filters['category_id'] !== 'all' ? $filters['category_id'] : null,
                        ], fn($v) => $v !== null && $v !== '');
                    @endphp
                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                        </button>
                        <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border">
                            <a class="dropdown-item js-sup-hist-export"
                               data-base-href="{{ route('inventory.suppliers.history.export.pdf', $supplier->id) }}"
                               href="{{ route('inventory.suppliers.history.export.pdf', array_merge(['id' => $supplier->id], $initialQuery)) }}">
                                <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                            </a>
                            <a class="dropdown-item js-sup-hist-export"
                               data-base-href="{{ route('inventory.suppliers.history.export.excel', $supplier->id) }}"
                               href="{{ route('inventory.suppliers.history.export.excel', array_merge(['id' => $supplier->id], $initialQuery)) }}">
                                <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                            </a>
                        </div>
                    </div>
                    @if($supplier->is_active && auth()->user()->can('inventory.purchase'))
                        <a href="{{ route('inventory.purchases.index', ['record_supplier' => $supplier->id]) }}" class="btn btn-primary btn-sm font-weight-semibold shadow-sm">
                            <i class="fas fa-cart-plus mr-1" aria-hidden="true"></i> Record Purchase
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Dynamic KPI Cards -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Purchases</div>
                    <div class="lis-kpi-value" id="kpiSupTotalPurchases">{{ number_format($kpis['totalPurchases']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Purchase Value</div>
                    <div class="lis-kpi-value text-success" id="kpiSupTotalValue">₹{{ number_format($kpis['totalPurchaseValue'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-rupee-sign"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Distinct Items Purchased</div>
                    <div class="lis-kpi-value" id="kpiSupDistinctItems">{{ number_format($kpis['distinctItemsPurchased']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-boxes"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Last Purchase Date</div>
                    <div class="lis-kpi-value" id="kpiSupLastDate">{{ $kpis['lastPurchaseDate'] }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-calendar-check"></i></div>
            </div>
        </div>
    </div>

    <!-- Filter Bar (Default All Time) -->
    <div class="card lis-filter-card mb-3">
        <div class="card-body py-2 px-3">
            <form id="supHistoryFilterForm" onsubmit="return false;">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-2">
                        <label for="supHistSearch" class="lis-filter-label">Search Purchases</label>
                        <input type="text" id="supHistSearch" class="form-control form-control-sm" value="{{ $filters['search'] }}" placeholder="PO #, invoice #, or item...">
                    </div>
                    <x-date_range_filter
                        :date-range="$filters['date_range']"
                        :date-from="$filters['date_from']"
                        :date-to="$filters['date_to']"
                        select-id="supHistDateRange"
                        from-id="supHistDateFrom"
                        to-id="supHistDateTo"
                        custom-wrap-id="supHistCustomWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2" />
                    <div class="col-6 col-md-3 col-lg-3 mb-2">
                        <label for="supHistCategory" class="lis-filter-label">Inventory Category</label>
                        <select id="supHistCategory" class="form-control form-control-sm">
                            <option value="all">All Categories</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ (string)$filters['category_id'] === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-1 mb-2">
                        <button type="button" id="supHistResetBtn" class="btn btn-outline-secondary btn-sm w-100">Reset</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card lis-table-card">
        <div class="ajax-table-wrapper" id="supHistoryResults" data-base-url="{{ route('inventory.suppliers.history', $supplier->id) }}">
            <div class="lis-loading-overlay">
                <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                <span class="small font-weight-semibold text-dark">Updating history...</span>
            </div>
            <div id="supHistoryTableContainer">
                @include('inventory.partials.supplier_history_table')
            </div>
        </div>
    </div>
</div>

<!-- Reused Purchase Details Drawer -->
<div class="lis-drawer-backdrop d-none" id="purchaseDrawerBackdrop"></div>
<aside class="lis-drawer d-none" id="purchaseDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerPurchaseTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <h6 class="font-weight-bold text-dark mb-0" id="drawerPurchaseTitle">Purchase Record Details</h6>
            <div class="small text-muted lis-mono" id="drawerPurchaseNumber">—</div>
        </div>
        <button type="button" class="close js-close-purchase-drawer" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
    <div class="lis-drawer-body" id="purchaseDrawerBody"></div>
    <div class="lis-drawer-footer d-flex justify-content-between align-items-center">
        <div class="d-flex" style="gap: 6px;">
            <a href="#" target="_blank" id="drawerPrintPurchaseBtn" class="btn btn-outline-primary btn-sm font-weight-semibold"><i class="fas fa-print mr-1"></i> Print</a>
            <a href="#" id="drawerDownloadPurchaseBtn" class="btn btn-outline-secondary btn-sm font-weight-semibold"><i class="fas fa-download mr-1"></i> PDF</a>
        </div>
        <button type="button" class="btn btn-secondary btn-sm js-close-purchase-drawer">Close</button>
    </div>
</aside>
@endsection

@push('styles')
<style>
    .lis-drawer-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4); z-index: 1045; }
    .lis-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: 520px; max-width: 100vw; background: #fff; z-index: 1050; display: flex; flex-direction: column; box-shadow: -8px 0 24px rgba(15, 23, 42, 0.15); }
    .lis-drawer-header { padding: 14px 18px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .lis-drawer-body { padding: 16px 18px; overflow-y: auto; flex: 1; }
    .lis-drawer-footer { padding: 12px 18px; border-top: 1px solid #e2e8f0; background: #f8fafc; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('supHistoryResults');
    const container = document.getElementById('supHistoryTableContainer');
    const searchInput = document.getElementById('supHistSearch');
    const dateRangeSelect = document.getElementById('supHistDateRange');
    const dateFromInput = document.getElementById('supHistDateFrom');
    const dateToInput = document.getElementById('supHistDateTo');
    const customWrap = document.getElementById('supHistCustomWrap');
    const categorySelect = document.getElementById('supHistCategory');
    const resetBtn = document.getElementById('supHistResetBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $perPage }};
    let timer = null;

    function formatCurrency(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function buildParams(page = 1, perPage = currentPerPage) {
        const params = new URLSearchParams();
        params.set('date_range', dateRangeSelect.value || 'all');
        if (dateRangeSelect.value === 'custom') {
            if (dateFromInput && dateFromInput.value) params.set('date_from', dateFromInput.value);
            if (dateToInput && dateToInput.value) params.set('date_to', dateToInput.value);
        }
        if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
        if (categorySelect.value !== 'all') params.set('category_id', categorySelect.value);
        if (currentSortBy !== 'purchase_date') params.set('sort_by', currentSortBy);
        if (currentSortDir !== 'desc') params.set('sort_dir', currentSortDir);
        params.set('per_page', String(perPage));
        params.set('page', String(page));
        return params;
    }

    window.performSearch = function (page = 1, perPage = currentPerPage) {
        currentPerPage = perPage || currentPerPage;
        const params = buildParams(page, currentPerPage);
        const expParams = new URLSearchParams(params);
        expParams.delete('page'); expParams.delete('per_page');
        document.querySelectorAll('.js-sup-hist-export').forEach(a => a.href = a.dataset.baseHref + '?' + expParams.toString());

        wrapper.classList.add('is-loading');
        fetch(baseUrl + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                container.innerHTML = d.html;
                if (d.kpis) {
                    document.getElementById('kpiSupTotalPurchases').textContent = Number(d.kpis.totalPurchases || 0).toLocaleString('en-IN');
                    document.getElementById('kpiSupTotalValue').textContent = formatCurrency(d.kpis.totalPurchaseValue);
                    document.getElementById('kpiSupDistinctItems').textContent = Number(d.kpis.distinctItemsPurchased || 0).toLocaleString('en-IN');
                    document.getElementById('kpiSupLastDate').textContent = d.kpis.lastPurchaseDate || '—';
                }
            })
            .finally(() => wrapper.classList.remove('is-loading'));
    };

    searchInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(() => window.performSearch(1, currentPerPage), 300); });
    dateRangeSelect.addEventListener('change', () => {
        if (customWrap) customWrap.classList.toggle('d-none', dateRangeSelect.value !== 'custom');
        window.performSearch(1, currentPerPage);
    });
    [dateFromInput, dateToInput].forEach(el => { if (el) el.addEventListener('change', () => { if (dateRangeSelect.value === 'custom') window.performSearch(1, currentPerPage); }); });
    categorySelect.addEventListener('change', () => window.performSearch(1, currentPerPage));
    resetBtn.addEventListener('click', () => {
        searchInput.value = ''; dateRangeSelect.value = 'all';
        if (dateFromInput) dateFromInput.value = ''; if (dateToInput) dateToInput.value = '';
        if (customWrap) customWrap.classList.add('d-none');
        categorySelect.value = 'all'; currentSortBy = 'purchase_date'; currentSortDir = 'desc';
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

    const drawer = document.getElementById('purchaseDetailsDrawer');
    const backdrop = document.getElementById('purchaseDrawerBackdrop');
    const drawerBody = document.getElementById('purchaseDrawerBody');
    document.addEventListener('click', e => {
        const btn = e.target.closest('.js-view-purchase');
        if (btn) {
            e.preventDefault();
            drawerBody.innerHTML = '<div class="text-center py-5 text-muted">Loading...</div>';
            drawer.classList.remove('d-none'); backdrop.classList.remove('d-none');
            fetch("{{ url('/inventory/purchases') }}/" + btn.dataset.id + "/details", { headers: { 'Accept': 'application/json' } })
                .then(r => r.json())
                .then(d => {
                    document.getElementById('drawerPurchaseNumber').textContent = d.purchase_number;
                    document.getElementById('drawerPrintPurchaseBtn').href = d.print_url;
                    document.getElementById('drawerDownloadPurchaseBtn').href = d.download_url;
                    let rows = (d.items || []).map(it => '<tr><td>' + it.item_name + '</td><td class="lis-mono">' + it.batch_number + '</td><td class="text-right">' + it.quantity + ' ' + it.unit + '</td><td class="text-right lis-mono">' + formatCurrency(it.total_cost) + '</td></tr>').join('');
                    drawerBody.innerHTML = '<div class="small mb-2"><strong>Invoice:</strong> ' + d.invoice_number + ' | <strong>Date:</strong> ' + d.purchase_date + '</div>' +
                        '<table class="table table-sm table-bordered small"><thead class="bg-light"><tr><th>Item</th><th>Batch</th><th class="text-right">Qty</th><th class="text-right">Total</th></tr></thead><tbody>' + rows + '</tbody></table>';
                });
        }
        if (e.target.closest('.js-close-purchase-drawer') || e.target === backdrop) {
            drawer.classList.add('d-none'); backdrop.classList.add('d-none');
        }
    });
})();
</script>
@endpush
