@extends('layouts.app')

@section('title', 'Purchase Orders')
@section('page-title', 'Purchase Orders')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('inventory.items.index') }}">Inventory</a></li>
    <li class="breadcrumb-item active">Purchase Orders</li>
@endsection

@section('content')
<div class="lis-directory">
    <!-- Top Header Bar -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
        <div>
            <p class="text-muted mb-0 small">Record supplier deliveries, receive stock batches, and track purchase valuations.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            @php
                $initialExportQuery = array_filter([
                    'date_range' => $filters['date_range'],
                    'date_from' => $filters['date_from'],
                    'date_to' => $filters['date_to'],
                    'search' => $filters['search'],
                    'supplier_id' => $filters['supplier_id'] !== 'all' ? $filters['supplier_id'] : null,
                    'category_id' => $filters['category_id'] !== 'all' ? $filters['category_id'] : null,
                ], fn($v) => $v !== null && $v !== '');
            @endphp
            <div class="dropdown">
                <button type="button"
                        class="btn btn-outline-secondary btn-sm dropdown-toggle font-weight-semibold"
                        id="purchasesExportDropdown"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <i class="fas fa-download mr-1" aria-hidden="true"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="purchasesExportDropdown">
                    <a class="dropdown-item js-purchase-export-link"
                       data-base-href="{{ route('inventory.purchases.export.pdf') }}"
                       href="{{ route('inventory.purchases.export.pdf', $initialExportQuery) }}">
                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i> Export as PDF
                    </a>
                    <a class="dropdown-item js-purchase-export-link"
                       data-base-href="{{ route('inventory.purchases.export.excel') }}"
                       href="{{ route('inventory.purchases.export.excel', $initialExportQuery) }}">
                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i> Export as Excel
                    </a>
                </div>
            </div>

            <button type="button"
                    id="openRecordPurchaseBtn"
                    class="btn btn-primary btn-sm font-weight-semibold shadow-sm"
                    data-toggle="modal"
                    data-target="#purchasesModal">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i> Record Purchase
            </button>
        </div>
    </div>

    <!-- 4 Dynamic KPI Cards (Single Row on Desktop, 2-col on Tablet/Mobile) -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Total Purchases</div>
                    <div class="lis-kpi-value" id="kpiTotalPurchases">{{ number_format($kpis['totalPurchases']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-receipt"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label" id="kpiPurchaseValueLabel">
                        {{ $kpis['isCategoryFiltered'] ? 'Category Line Value' : 'Total Purchase Value' }}
                    </div>
                    <div class="lis-kpi-value text-success" id="kpiTotalPurchaseValue">₹{{ number_format($kpis['totalPurchaseValue'], 2) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-rupee-sign"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Distinct Items Received</div>
                    <div class="lis-kpi-value" id="kpiDistinctItems">{{ number_format($kpis['distinctItemsReceived']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-boxes"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="lis-kpi-card h-100">
                <div>
                    <div class="lis-kpi-label">Suppliers With Purchases</div>
                    <div class="lis-kpi-value" id="kpiSuppliersCount">{{ number_format($kpis['suppliersWithPurchases']) }}</div>
                </div>
                <div class="lis-kpi-icon lis-kpi-warning" aria-hidden="true"><i class="fas fa-truck"></i></div>
            </div>
        </div>
    </div>

    <!-- Unified Filter Card -->
    <div class="card lis-filter-card mb-3">
        <div class="card-body py-2 px-3">
            <form id="purchasesFilterForm" onsubmit="return false;">
                <div class="row align-items-end">
                    <div class="col-lg-3 col-md-6 mb-2">
                        <label for="purchaseSearch" class="lis-filter-label">Search Purchases</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0"><i class="fas fa-search text-muted" aria-hidden="true"></i></span>
                            </div>
                            <input type="text"
                                   id="purchaseSearch"
                                   name="search"
                                   value="{{ $filters['search'] }}"
                                   class="form-control border-left-0"
                                   placeholder="PO #, invoice #, supplier, or item...">
                        </div>
                    </div>

                    <x-date_range_filter
                        :date-range="$filters['date_range']"
                        :date-from="$filters['date_from']"
                        :date-to="$filters['date_to']"
                        select-id="purchaseDateRange"
                        from-id="purchaseDateFrom"
                        to-id="purchaseDateTo"
                        custom-wrap-id="purchaseCustomDatesWrap"
                        col-class="col-6 col-md-3 col-lg-2 mb-2"
                        custom-col-class="col-12 col-md-6 col-lg-3 mb-2" />

                    <div class="col-6 col-md-3 col-lg-3 mb-2">
                        <label for="purchaseSupplierFilter" class="lis-filter-label">Supplier</label>
                        <select id="purchaseSupplierFilter" name="supplier_id" class="form-control form-control-sm">
                            <option value="all">All Suppliers</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ (string)$filters['supplier_id'] === (string)$s->id ? 'selected' : '' }}>
                                    {{ $s->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-3 mb-2">
                        <label for="purchaseCategoryFilter" class="lis-filter-label">Inventory Category</label>
                        <select id="purchaseCategoryFilter" name="category_id" class="form-control form-control-sm">
                            <option value="all">All Categories</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ (string)$filters['category_id'] === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-lg-1 mb-2">
                        <button type="button"
                                id="purchaseResetBtn"
                                class="btn btn-outline-secondary btn-sm w-100"
                                title="Reset filters to Last 3 Days">
                            <i class="fas fa-undo mr-1" aria-hidden="true"></i> Reset
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Purchase Directory Table -->
    <div class="card lis-table-card">
        <div class="ajax-table-wrapper" id="purchasesResults" data-base-url="{{ route('inventory.purchases.index') }}">
            <div class="lis-loading-overlay">
                <div class="spinner-border spinner-border-sm text-primary mr-2" role="status"></div>
                <span class="small font-weight-semibold text-dark">Updating purchase orders...</span>
            </div>
            <div id="purchasesTableContainer">
                @include('inventory.partials.purchases_table')
            </div>
        </div>
    </div>
</div>

<!-- Right-Side Purchase Details Drawer -->
<div class="lis-drawer-backdrop d-none" id="purchaseDrawerBackdrop"></div>
<aside class="lis-drawer d-none" id="purchaseDetailsDrawer" role="dialog" aria-modal="true" aria-labelledby="drawerPurchaseTitle" tabindex="-1">
    <div class="lis-drawer-header">
        <div>
            <h6 class="font-weight-bold text-dark mb-0" id="drawerPurchaseTitle">Purchase Record Details</h6>
            <div class="small text-muted lis-mono" id="drawerPurchaseNumber">—</div>
        </div>
        <button type="button" class="close js-close-purchase-drawer" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    </div>
    <div class="lis-drawer-body" id="purchaseDrawerBody">
        <div class="text-center py-5 text-muted">Loading purchase details...</div>
    </div>
    <div class="lis-drawer-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
        <div class="d-flex" style="gap: 6px;">
            <a href="#" target="_blank" id="drawerPrintPurchaseBtn" class="btn btn-outline-primary btn-sm font-weight-semibold">
                <i class="fas fa-print mr-1" aria-hidden="true"></i> Print Record
            </a>
            <a href="#" id="drawerDownloadPurchaseBtn" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                <i class="fas fa-download mr-1" aria-hidden="true"></i> Download PDF
            </a>
        </div>
        <button type="button" class="btn btn-secondary btn-sm js-close-purchase-drawer">Close</button>
    </div>
</aside>

@include('inventory.partials.purchases_modal')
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
        width: 520px;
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
</style>
@endpush

@include('inventory.partials.transaction_scripts')
@include('inventory.partials.purchase_scripts')

@push('scripts')
<script>
(function () {
    const wrapper = document.getElementById('purchasesResults');
    const container = document.getElementById('purchasesTableContainer');
    const searchInput = document.getElementById('purchaseSearch');
    const dateRangeSelect = document.getElementById('purchaseDateRange');
    const dateFromInput = document.getElementById('purchaseDateFrom');
    const dateToInput = document.getElementById('purchaseDateTo');
    const customWrap = document.getElementById('purchaseCustomDatesWrap');
    const supplierFilter = document.getElementById('purchaseSupplierFilter');
    const categoryFilter = document.getElementById('purchaseCategoryFilter');
    const resetBtn = document.getElementById('purchaseResetBtn');
    const baseUrl = wrapper.dataset.baseUrl;

    let currentSortBy = @json($sortBy);
    let currentSortDir = @json($sortDir);
    let currentPerPage = {{ (int) $perPage }};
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
        if (supplierFilter.value !== 'all') params.set('supplier_id', supplierFilter.value);
        if (categoryFilter.value !== 'all') params.set('category_id', categoryFilter.value);
        if (currentSortBy !== 'purchase_date') params.set('sort_by', currentSortBy);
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
        document.querySelectorAll('.js-purchase-export-link').forEach(function (link) {
            link.href = link.dataset.baseHref + (qs ? '?' + qs : '');
        });
    }

    function updateKpis(kpis) {
        if (!kpis) return;
        document.getElementById('kpiTotalPurchases').textContent = Number(kpis.totalPurchases || 0).toLocaleString('en-IN');
        document.getElementById('kpiPurchaseValueLabel').textContent = kpis.isCategoryFiltered ? 'Category Line Value' : 'Total Purchase Value';
        document.getElementById('kpiTotalPurchaseValue').textContent = formatCurrency(kpis.totalPurchaseValue);
        document.getElementById('kpiDistinctItems').textContent = Number(kpis.distinctItemsReceived || 0).toLocaleString('en-IN');
        document.getElementById('kpiSuppliersCount').textContent = Number(kpis.suppliersWithPurchases || 0).toLocaleString('en-IN');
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
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            signal: activeController.signal,
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            container.innerHTML = data.html;
            updateKpis(data.kpis);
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

    [supplierFilter, categoryFilter].forEach(function (el) {
        el.addEventListener('change', function () { window.performSearch(1, currentPerPage); });
    });

    resetBtn.addEventListener('click', function () {
        searchInput.value = '';
        dateRangeSelect.value = 'last_3_days';
        if (dateFromInput) dateFromInput.value = '';
        if (dateToInput) dateToInput.value = '';
        if (customWrap) customWrap.classList.add('d-none');
        supplierFilter.value = 'all';
        categoryFilter.value = 'all';
        currentSortBy = 'purchase_date';
        currentSortDir = 'desc';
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
                currentSortDir = 'desc';
            }
            window.performSearch(1, currentPerPage);
        }
    });

    // Right-Side Purchase Details Drawer
    const drawer = document.getElementById('purchaseDetailsDrawer');
    const backdrop = document.getElementById('purchaseDrawerBackdrop');
    const drawerBody = document.getElementById('purchaseDrawerBody');

    function closeDrawer() {
        drawer.classList.add('d-none');
        backdrop.classList.add('d-none');
    }

    document.addEventListener('click', function (e) {
        const viewBtn = e.target.closest('.js-view-purchase');
        if (viewBtn) {
            e.preventDefault();
            const id = viewBtn.dataset.id;
            drawerBody.innerHTML = '<div class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary mr-2"></div>Loading purchase details...</div>';
            drawer.classList.remove('d-none');
            backdrop.classList.remove('d-none');

            fetch("{{ url('/inventory/purchases') }}/" + id + "/details", {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            .then(function (res) { return res.json(); })
            .then(function (d) {
                document.getElementById('drawerPurchaseNumber').textContent = d.purchase_number;
                document.getElementById('drawerPrintPurchaseBtn').href = d.print_url;
                document.getElementById('drawerDownloadPurchaseBtn').href = d.download_url;

                let itemsHtml = '';
                (d.items || []).forEach(function (it) {
                    itemsHtml += '<tr>' +
                        '<td><div class="font-weight-semibold text-dark">' + it.item_name + '</div><div class="lis-subtext lis-mono">' + it.item_code + '</div></td>' +
                        '<td class="lis-mono">' + it.batch_number + '</td>' +
                        '<td>' + it.expiry_date + '</td>' +
                        '<td class="text-right lis-mono">' + it.quantity + ' ' + it.unit + '</td>' +
                        '<td class="text-right lis-mono">' + formatCurrency(it.unit_cost) + '</td>' +
                        '<td class="text-right lis-mono font-weight-semibold">' + formatCurrency(it.total_cost) + '</td>' +
                        '</tr>';
                });

                drawerBody.innerHTML =
                    '<div class="row small bg-light border rounded p-2 mx-0 mb-3">' +
                        '<div class="col-6 mb-2"><div class="text-muted">Supplier</div><div class="font-weight-bold text-dark">' + d.supplier + '</div></div>' +
                        '<div class="col-6 mb-2"><div class="text-muted">Received Date</div><div class="font-weight-semibold">' + d.purchase_date + '</div></div>' +
                        '<div class="col-6"><div class="text-muted">Invoice No.</div><div class="lis-mono">' + d.invoice_number + '</div></div>' +
                        '<div class="col-6"><div class="text-muted">Recorded By</div><div>' + d.recorded_by + '</div></div>' +
                    '</div>' +
                    '<div class="small font-weight-bold text-muted text-uppercase mb-1">Purchased Items</div>' +
                    '<div class="table-responsive"><table class="table table-sm table-bordered mb-3 small"><thead class="bg-light"><tr><th>Item</th><th>Batch</th><th>Expiry</th><th class="text-right">Qty</th><th class="text-right">Cost</th><th class="text-right">Total</th></tr></thead><tbody>' + itemsHtml + '</tbody></table></div>' +
                    '<div class="text-right font-weight-bold text-dark">Grand Total: <span class="text-success h6 mb-0 lis-mono">' + formatCurrency(d.total_cost) + '</span></div>';
            });
            return;
        }

        if (e.target.closest('.js-close-purchase-drawer') || e.target === backdrop) {
            closeDrawer();
        }
    });

    initTooltips();

    @if(request()->integer('record_supplier'))
        var preselectSupplierId = {{ (int) request()->integer('record_supplier') }};
        if (window.jQuery && $('#supplier_id').length) {
            $('#supplier_id').val(String(preselectSupplierId)).trigger('change');
            $('#purchasesModal').modal('show');
        }
    @endif
})();
</script>
@endpush
