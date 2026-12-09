@extends('layouts.app')

@section('title', 'Laboratory Overview')
@section('page-title', 'Laboratory Overview')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Laboratory Overview</li>
@endsection

@section('content')
@php
    $caps = $dashboard['capabilities'];
    $kpis = $dashboard['kpis'];
    $workflow = $dashboard['workflow'];
    $financial = $dashboard['financial'];
    $inventory = $dashboard['inventory'];
    $attendance = $dashboard['attendance'];
    $recentOrders = $dashboard['recentOrders'];
    $dateInfo = $dashboard['date'];
@endphp

<div class="lis-directory" id="labDashboardRoot">
    <!-- Dashboard Header Bar -->
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                <div>
                    <div class="font-weight-bold text-dark" style="font-size: 0.96rem;">
                        <i class="fas fa-hospital-alt text-primary mr-1" aria-hidden="true"></i> {{ $labName }}
                    </div>
                    <div class="small text-muted">
                        <span>{{ $currentDate }}</span>
                        <span class="mx-1">&bull;</span>
                        <span>Last updated: <strong id="dashboardLastUpdated">{{ $dashboard['lastUpdated'] }}</strong></span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <select id="dashDateRange" class="form-control form-control-sm" style="width: auto; min-width: 155px;" aria-label="Dashboard date range">
                        @foreach($presets as $key => $label)
                            <option value="{{ $key }}" {{ $dateInfo['preset'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div id="dashCustomDates" class="d-flex align-items-center {{ $dateInfo['preset'] === 'custom' ? '' : 'd-none' }}" style="gap: 6px;">
                        <input type="date" id="dashDateFrom" class="form-control form-control-sm" value="{{ $dateInfo['date_from'] }}" aria-label="Start date">
                        <span class="small text-muted">to</span>
                        <input type="date" id="dashDateTo" class="form-control form-control-sm" value="{{ $dateInfo['date_to'] }}" aria-label="End date">
                    </div>

                    <button type="button" id="dashboardRefreshBtn" class="btn btn-outline-primary btn-sm font-weight-semibold" title="Refresh dashboard metrics">
                        <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Refresh
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. Colorful Primary KPI Statboxes -->
    <div class="row mb-3">
        @if($caps['patients'])
            <div class="col-12 col-sm-6 col-xl-3 mb-2 mb-xl-0">
                <x-dashboard_kpi_card
                    title="New Patients"
                    :value="number_format($kpis['newPatients'])"
                    value-id="kpiNewPatients"
                    delta-id="kpiNewPatientsDelta"
                    :period-label="$dateInfo['label']"
                    icon="fas fa-user-plus"
                    scheme="blue"
                    :href="route('patients.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']])"
                    :base-href="route('patients.index')" />
            </div>
        @endif

        @if($caps['orders'])
            <div class="col-12 col-sm-6 col-xl-3 mb-2 mb-xl-0">
                <x-dashboard_kpi_card
                    title="Test Requests"
                    :value="number_format($kpis['testRequests'])"
                    value-id="kpiTestRequests"
                    delta-id="kpiTestRequestsDelta"
                    :period-label="$dateInfo['label']"
                    icon="fas fa-vials"
                    scheme="purple"
                    :href="route('orders.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']])"
                    :base-href="route('orders.index')" />
            </div>
        @endif

        @if($caps['billing'])
            <div class="col-12 col-sm-6 col-xl-3 mb-2 mb-sm-0">
                <x-dashboard_kpi_card
                    title="Net Collection"
                    :value="'₹' . number_format($kpis['netCollection'], 2)"
                    value-id="kpiNetCollection"
                    delta-id="kpiNetCollectionDelta"
                    :period-label="$dateInfo['label']"
                    icon="fas fa-rupee-sign"
                    scheme="emerald"
                    :href="route('payments.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']])"
                    :base-href="route('payments.index')" />
            </div>
        @endif

        @if($caps['expenses'])
            <div class="col-12 col-sm-6 col-xl-3">
                <x-dashboard_kpi_card
                    title="Total Expenses"
                    :value="'₹' . number_format($kpis['totalExpenses'], 2)"
                    value-id="kpiTotalExpenses"
                    delta-id="kpiTotalExpensesDelta"
                    :period-label="$dateInfo['label']"
                    icon="fas fa-receipt"
                    scheme="orange"
                    :href="route('expenses.index')" />
            </div>
        @endif
    </div>

    <!-- 2. Full-Width Quick Actions Shortcut Grid -->
    @if($caps['quick_order'] || $caps['quick_patient'] || $caps['quick_collect'] || $caps['quick_results'] || $caps['quick_verify'] || $caps['quick_purchase'])
        <div class="mb-3">
            <div class="small font-weight-bold text-muted text-uppercase mb-2" style="letter-spacing: 0.6px;">
                <i class="fas fa-bolt text-primary mr-1" aria-hidden="true"></i> Quick Actions
            </div>
            <div class="row">
                @if($caps['quick_order'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="New Test Request"
                            description="Book lab order & invoice"
                            icon="fas fa-plus-circle"
                            scheme="blue"
                            :href="route('registration.create')" />
                    </div>
                @endif
                @if($caps['quick_patient'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="Register Patient"
                            description="Create patient profile"
                            icon="fas fa-user-plus"
                            scheme="purple"
                            :href="route('patients.create')" />
                    </div>
                @endif
                @if($caps['quick_collect'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="Collect Payment"
                            description="Settle pending invoices"
                            icon="fas fa-cash-register"
                            scheme="emerald"
                            :href="route('invoices.index')" />
                    </div>
                @endif
                @if($caps['quick_results'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="Enter Results"
                            description="Rapid bench entry"
                            icon="fas fa-microscope"
                            scheme="cyan"
                            :href="route('results.entry')" />
                    </div>
                @endif
                @if($caps['quick_verify'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="Verify Reports"
                            description="Review & approve results"
                            icon="fas fa-check-double"
                            scheme="amber"
                            :href="route('reports.verification')" />
                    </div>
                @endif
                @if($caps['quick_purchase'])
                    <div class="col-6 col-md-4 col-xl-2 mb-2">
                        <x-dashboard_quick_action
                            title="Receive Stock"
                            description="Log supplier purchase"
                            icon="fas fa-truck-loading"
                            scheme="slate"
                            :href="route('inventory.purchases.index')" />
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- 3. Laboratory Workflow Statboxes -->
    @if($workflow)
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
            <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 6px;">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-flask text-primary mr-2" aria-hidden="true"></i>Laboratory Workflow Overview</h6>
                <span class="small text-muted">Pending counts reflect active queue</span>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    @if($workflow['pendingSampleCollection'] !== null)
                        <div class="col-12 col-sm-6 col-lg-3 mb-2 mb-lg-0">
                            <a href="{{ route('orders.index', ['status' => 'pending']) }}"
                               class="saas-workflow-card {{ $workflow['pendingSampleCollection'] > 0 ? 'saas-wf-purple' : 'saas-wf-neutral' }} text-decoration-none h-100">
                                <div>
                                    <div class="small font-weight-semibold text-muted">Pending Sample Collection</div>
                                    <div class="h4 font-weight-bold mb-0 {{ $workflow['pendingSampleCollection'] > 0 ? 'text-dark' : 'text-success' }}" id="wfPendingSample">{{ number_format($workflow['pendingSampleCollection']) }}</div>
                                    <div class="lis-subtext">Current Queue</div>
                                </div>
                                <div class="saas-wf-icon bg-white border" style="color: #7c3aed;" aria-hidden="true">
                                    <i class="fas fa-vial"></i>
                                </div>
                            </a>
                        </div>
                    @endif

                    @if($workflow['pendingResultEntry'] !== null)
                        <div class="col-12 col-sm-6 col-lg-3 mb-2 mb-lg-0">
                            <a href="{{ route('results.entry') }}"
                               class="saas-workflow-card {{ $workflow['pendingResultEntry'] > 0 ? 'saas-wf-amber' : 'saas-wf-neutral' }} text-decoration-none h-100">
                                <div>
                                    <div class="small font-weight-semibold text-muted">Pending Result Entry</div>
                                    <div class="h4 font-weight-bold mb-0 {{ $workflow['pendingResultEntry'] > 0 ? 'text-warning' : 'text-success' }}" id="wfPendingResults">{{ number_format($workflow['pendingResultEntry']) }}</div>
                                    <div class="lis-subtext">Current Queue</div>
                                </div>
                                <div class="saas-wf-icon bg-white border" style="color: #d97706;" aria-hidden="true">
                                    <i class="fas fa-keyboard"></i>
                                </div>
                            </a>
                        </div>
                    @endif

                    @if($workflow['pendingVerification'] !== null)
                        <div class="col-12 col-sm-6 col-lg-3 mb-2 mb-sm-0">
                            <a href="{{ route('reports.verification') }}"
                               class="saas-workflow-card {{ $workflow['pendingVerification'] > 0 ? 'saas-wf-cyan' : 'saas-wf-neutral' }} text-decoration-none h-100">
                                <div>
                                    <div class="small font-weight-semibold text-muted">Pending Verification</div>
                                    <div class="h4 font-weight-bold mb-0 {{ $workflow['pendingVerification'] > 0 ? 'text-info' : 'text-success' }}" id="wfPendingVerification">{{ number_format($workflow['pendingVerification']) }}</div>
                                    <div class="lis-subtext">Current Queue</div>
                                </div>
                                <div class="saas-wf-icon bg-white border" style="color: #0891b2;" aria-hidden="true">
                                    <i class="fas fa-user-check"></i>
                                </div>
                            </a>
                        </div>
                    @endif

                    @if($workflow['reportsReleased'] !== null)
                        <div class="col-12 col-sm-6 col-lg-3">
                            <a href="{{ route('reports.index') }}" class="saas-workflow-card saas-wf-green text-decoration-none h-100">
                                <div>
                                    <div class="small font-weight-semibold text-muted">Reports Released</div>
                                    <div class="h4 font-weight-bold mb-0 text-success" id="wfReportsReleased">{{ number_format($workflow['reportsReleased']) }}</div>
                                    <div class="lis-subtext js-dash-period-label">{{ $dateInfo['label'] }}</div>
                                </div>
                                <div class="saas-wf-icon bg-white border text-success" aria-hidden="true">
                                    <i class="fas fa-file-medical-alt"></i>
                                </div>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- 4. Charts Row -->
    @if($dashboard['charts']['financialTrend'] || $dashboard['charts']['labActivityTrend'])
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
            <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center" style="gap: 8px;">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-chart-line text-primary mr-2" aria-hidden="true"></i>Operational &amp; Financial Trends</h6>
                <div class="btn-group btn-group-sm" role="group" aria-label="Chart period">
                    <button type="button" class="btn btn-outline-primary active js-chart-days" data-days="7">7 Days</button>
                    <button type="button" class="btn btn-outline-primary js-chart-days" data-days="30">30 Days</button>
                    <button type="button" class="btn btn-outline-primary js-chart-days" data-days="90">90 Days</button>
                </div>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    @if($dashboard['charts']['financialTrend'])
                        <div class="col-lg-6 mb-3 mb-lg-0">
                            <div class="small font-weight-bold text-muted text-uppercase mb-2">Collection &amp; Expense Trends (INR)</div>
                            <div style="height: 230px; position: relative;">
                                <canvas id="financialTrendChart"></canvas>
                            </div>
                        </div>
                    @endif
                    @if($dashboard['charts']['labActivityTrend'])
                        <div class="col-lg-6">
                            <div class="small font-weight-bold text-muted text-uppercase mb-2">Laboratory Activity (Requests vs Released Reports)</div>
                            <div style="height: 230px; position: relative;">
                                <canvas id="labActivityChart"></canvas>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- 5. Financial Summary & Inventory Alerts (align-items-start so Inventory doesn't stretch) -->
    @if($financial || $inventory)
        <div class="row align-items-start mb-3">
            @if($financial)
                <div class="col-lg-{{ $inventory ? '6' : '12' }} mb-3 mb-lg-0">
                    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-coins text-success mr-2" aria-hidden="true"></i>Financial Summary</h6>
                            <span class="small text-muted js-dash-period-label">{{ $dateInfo['label'] }}</span>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0 small">
                                <tbody>
                                    @if($financial['grossCollection'] !== null)
                                        <tr><td class="pl-3 py-2">Gross Collection</td><td class="text-right pr-3 py-2 lis-mono font-weight-semibold" id="finGross">₹{{ number_format($financial['grossCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 py-2 text-muted">&bull; Cash Collection</td><td class="text-right pr-3 py-2 lis-mono" id="finCash">₹{{ number_format($financial['cashCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 py-2 text-muted">&bull; Online Collection</td><td class="text-right pr-3 py-2 lis-mono" id="finOnline">₹{{ number_format($financial['onlineCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 py-2 text-danger">Less: Refunds</td><td class="text-right pr-3 py-2 lis-mono text-danger font-weight-semibold" id="finRefunds">₹{{ number_format($financial['refunds'], 2) }}</td></tr>
                                        <tr style="background-color: #ecfdf5;">
                                            <td class="pl-3 py-2 font-weight-bold" style="color: #065f46;">Net Collection</td>
                                            <td class="text-right pr-3 py-2 lis-mono font-weight-bold" style="color: #059669;" id="finNet">₹{{ number_format($financial['netCollection'], 2) }}</td>
                                        </tr>
                                    @endif
                                    @if($financial['totalExpenses'] !== null)
                                        <tr><td class="pl-3 py-2 text-danger">Total Expenses</td><td class="text-right pr-3 py-2 lis-mono font-weight-semibold text-danger" id="finExpenses">₹{{ number_format($financial['totalExpenses'], 2) }}</td></tr>
                                    @endif
                                    @if($financial['currentOutstandingDues'] !== null)
                                        <tr style="background-color: {{ $financial['currentOutstandingDues'] > 0 ? '#fffbeb' : '#f8fafc' }};">
                                            <td class="pl-3 py-2 font-weight-bold">Current Outstanding Dues <span class="text-muted font-weight-normal">(As of Now)</span></td>
                                            <td class="text-right pr-3 py-2 lis-mono font-weight-bold {{ $financial['currentOutstandingDues'] > 0 ? 'text-warning' : 'text-success' }}" id="finDues">₹{{ number_format($financial['currentOutstandingDues'], 2) }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if($inventory)
                <div class="col-lg-{{ $financial ? '6' : '12' }}">
                    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-boxes text-warning mr-2" aria-hidden="true"></i>Inventory Alerts</h6>
                            <span class="small text-muted">Current Stock Conditions</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'low']) }}"
                                       class="saas-workflow-card {{ $inventory['lowStockItems'] > 0 ? 'saas-wf-amber' : 'saas-wf-green' }} text-decoration-none">
                                        <div>
                                            <div class="small font-weight-semibold text-muted">Low Stock Items</div>
                                            <div class="h5 font-weight-bold mb-0 {{ $inventory['lowStockItems'] > 0 ? 'text-warning' : 'text-success' }}" id="invLowCount">{{ number_format($inventory['lowStockItems']) }}</div>
                                        </div>
                                        <div class="saas-wf-icon bg-white border {{ $inventory['lowStockItems'] > 0 ? 'text-warning' : 'text-success' }}" aria-hidden="true"><i class="fas fa-exclamation-triangle"></i></div>
                                    </a>
                                </div>
                                <div class="col-6 mb-2">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'out']) }}"
                                       class="saas-workflow-card text-decoration-none"
                                       style="background: {{ $inventory['outOfStockItems'] > 0 ? '#fef2f2' : '#ecfdf5' }}; border-color: {{ $inventory['outOfStockItems'] > 0 ? '#fecaca' : '#a7f3d0' }};">
                                        <div>
                                            <div class="small font-weight-semibold text-muted">Out of Stock</div>
                                            <div class="h5 font-weight-bold mb-0 {{ $inventory['outOfStockItems'] > 0 ? 'text-danger' : 'text-success' }}" id="invOutCount">{{ number_format($inventory['outOfStockItems']) }}</div>
                                        </div>
                                        <div class="saas-wf-icon bg-white border {{ $inventory['outOfStockItems'] > 0 ? 'text-danger' : 'text-success' }}" aria-hidden="true"><i class="fas fa-times-circle"></i></div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'near']) }}"
                                       class="saas-workflow-card {{ $inventory['nearExpiryBatches'] > 0 ? 'saas-wf-amber' : 'saas-wf-green' }} text-decoration-none">
                                        <div>
                                            <div class="small font-weight-semibold text-muted">Near Expiry</div>
                                            <div class="h5 font-weight-bold mb-0 {{ $inventory['nearExpiryBatches'] > 0 ? 'text-warning' : 'text-success' }}" id="invNearCount">{{ number_format($inventory['nearExpiryBatches']) }}</div>
                                        </div>
                                        <div class="saas-wf-icon bg-white border {{ $inventory['nearExpiryBatches'] > 0 ? 'text-warning' : 'text-success' }}" aria-hidden="true"><i class="fas fa-hourglass-half"></i></div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'expired']) }}"
                                       class="saas-workflow-card text-decoration-none"
                                       style="background: {{ $inventory['expiredBatches'] > 0 ? '#fef2f2' : '#ecfdf5' }}; border-color: {{ $inventory['expiredBatches'] > 0 ? '#fecaca' : '#a7f3d0' }};">
                                        <div>
                                            <div class="small font-weight-semibold text-muted">Expired Batches</div>
                                            <div class="h5 font-weight-bold mb-0 {{ $inventory['expiredBatches'] > 0 ? 'text-danger' : 'text-success' }}" id="invExpiredCount">{{ number_format($inventory['expiredBatches']) }}</div>
                                        </div>
                                        <div class="saas-wf-icon bg-white border {{ $inventory['expiredBatches'] > 0 ? 'text-danger' : 'text-success' }}" aria-hidden="true"><i class="fas fa-calendar-times"></i></div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- 6. Recent Test Requests -->
    @if($caps['orders'])
        <div class="card lis-table-card mb-3" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-list-alt text-primary mr-2" aria-hidden="true"></i>Recent Test Requests</h6>
                <a href="{{ route('orders.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']]) }}"
                   class="btn btn-outline-primary btn-xs font-weight-semibold ml-auto js-dash-link" data-base-href="{{ route('orders.index') }}">
                    View All <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table lis-table mb-0" id="dashRecentOrdersTable">
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Patient</th>
                            <th>Registered</th>
                            <th class="text-center">Tests</th>
                            <th class="text-right">Amount</th>
                            <th class="text-center">Payment</th>
                            <th class="text-center">Lab Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="dashRecentOrdersBody">
                        @forelse($recentOrders as $ord)
                            @php
                                $payBadge = match ($ord['payment_status']) {
                                    'paid' => 'lis-badge-success',
                                    'partial', 'pending' => 'lis-badge-warning',
                                    'cancelled', 'refunded' => 'lis-badge-danger',
                                    default => 'lis-badge-neutral',
                                };
                                $labBadge = match ($ord['status']) {
                                    'released', 'verified' => 'lis-badge-success',
                                    'pending', 'in_progress', 'processing' => 'lis-badge-warning',
                                    'cancelled' => 'lis-badge-danger',
                                    default => 'lis-badge-info',
                                };
                            @endphp
                            <tr>
                                <td class="text-nowrap"><a href="{{ $ord['show_url'] }}" class="lis-mono font-weight-semibold text-primary">{{ $ord['order_number'] }}</a></td>
                                <td>
                                    <div class="font-weight-semibold text-dark">{{ $ord['patient_name'] }}</div>
                                    <div class="lis-subtext lis-mono">{{ $ord['patient_id'] }}</div>
                                </td>
                                <td class="text-nowrap">
                                    <div>{{ $ord['date'] }}</div>
                                    <div class="lis-subtext">{{ $ord['time'] }}</div>
                                </td>
                                <td class="text-center"><span class="lis-badge lis-badge-neutral">{{ $ord['test_count'] }}</span></td>
                                <td class="text-right text-nowrap lis-mono font-weight-semibold">₹{{ number_format($ord['net_amount'], 2) }}</td>
                                <td class="text-center"><span class="lis-badge {{ $payBadge }}">{{ ucfirst($ord['payment_status']) }}</span></td>
                                <td class="text-center"><span class="lis-badge {{ $labBadge }}">{{ ucfirst(str_replace('_', ' ', $ord['status'])) }}</span></td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ $ord['show_url'] }}" class="btn-icon-action" data-toggle="tooltip" title="View Request"><i class="fas fa-eye" aria-hidden="true"></i></a>
                                    @if($caps['billing'] && $ord['invoice_url'])
                                        <a href="{{ $ord['invoice_url'] }}" target="_blank" class="btn-icon-action" data-toggle="tooltip" title="View Receipt"><i class="fas fa-file-invoice" aria-hidden="true"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center py-4 text-muted">No test requests in the selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- 7. Staff & Attendance -->
    @if($attendance)
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-users text-info mr-2" aria-hidden="true"></i>Staff &amp; Attendance</h6>
                <span class="small text-muted">Today's Attendance</span>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="{{ route('attendance.manage') }}" class="saas-workflow-card saas-wf-green text-decoration-none">
                            <div>
                                <div class="small font-weight-semibold text-muted">Present Today</div>
                                <div class="h5 font-weight-bold text-success mb-0" id="hrPresent">{{ number_format($attendance['presentToday']) }}</div>
                            </div>
                            <div class="saas-wf-icon bg-white border text-success" aria-hidden="true"><i class="fas fa-user-check"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="{{ route('attendance.manage') }}"
                           class="saas-workflow-card text-decoration-none"
                           style="background: {{ $attendance['absentToday'] > 0 ? '#fef2f2' : '#f8fafc' }}; border-color: {{ $attendance['absentToday'] > 0 ? '#fecaca' : '#e2e8f0' }};">
                            <div>
                                <div class="small font-weight-semibold text-muted">Absent Today</div>
                                <div class="h5 font-weight-bold {{ $attendance['absentToday'] > 0 ? 'text-danger' : 'text-dark' }} mb-0" id="hrAbsent">{{ number_format($attendance['absentToday']) }}</div>
                            </div>
                            <div class="saas-wf-icon bg-white border {{ $attendance['absentToday'] > 0 ? 'text-danger' : 'text-muted' }}" aria-hidden="true"><i class="fas fa-user-times"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('attendance.manage') }}"
                           class="saas-workflow-card text-decoration-none"
                           style="background: #eff6ff; border-color: #bfdbfe;">
                            <div>
                                <div class="small font-weight-semibold text-muted">On Leave Today</div>
                                <div class="h5 font-weight-bold text-primary mb-0" id="hrOnLeave">{{ number_format($attendance['onLeaveToday']) }}</div>
                            </div>
                            <div class="saas-wf-icon bg-white border text-primary" aria-hidden="true"><i class="fas fa-calendar-minus"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('leaves.manage') }}"
                           class="saas-workflow-card {{ $attendance['pendingLeaveRequests'] > 0 ? 'saas-wf-amber' : 'saas-wf-neutral' }} text-decoration-none">
                            <div>
                                <div class="small font-weight-semibold text-muted">Pending Leave Requests</div>
                                <div class="h5 font-weight-bold {{ $attendance['pendingLeaveRequests'] > 0 ? 'text-warning' : 'text-dark' }} mb-0" id="hrPendingLeaves">{{ number_format($attendance['pendingLeaveRequests']) }}</div>
                            </div>
                            <div class="saas-wf-icon bg-white border {{ $attendance['pendingLeaveRequests'] > 0 ? 'text-warning' : 'text-muted' }}" aria-hidden="true"><i class="fas fa-envelope-open-text"></i></div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const dateRangeSelect = document.getElementById('dashDateRange');
    const customWrap = document.getElementById('dashCustomDates');
    const dateFromInput = document.getElementById('dashDateFrom');
    const dateToInput = document.getElementById('dashDateTo');
    const refreshBtn = document.getElementById('dashboardRefreshBtn');
    const dataUrl = @json(route('dashboard.data'));

    let currentChartDays = {{ (int) ($dashboard['charts']['days'] ?? 7) }};
    let activeController = null;
    let finChart = null;
    let actChart = null;

    function formatInr(val) {
        return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function renderDelta(elId, delta, invertGood) {
        const el = document.getElementById(elId);
        if (!el) return;
        if (delta === null || typeof delta === 'undefined') {
            el.textContent = '';
            return;
        }
        const sign = delta > 0 ? '+' : '';
        const isPos = delta >= 0;
        const good = invertGood ? !isPos : isPos;
        el.className = 'ml-1 font-weight-semibold ' + (good ? 'text-success' : 'text-danger');
        el.textContent = '(' + sign + delta + '%)';
    }

    function renderCharts(chartsData) {
        if (typeof Chart === 'undefined' || !chartsData) return;

        const finCtx = document.getElementById('financialTrendChart');
        if (finCtx && chartsData.financialTrend) {
            if (finChart) finChart.destroy();
            const datasets = [];
            if (chartsData.financialTrend.netCollection.length) {
                datasets.push({
                    label: 'Net Collection (₹)',
                    data: chartsData.financialTrend.netCollection,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.1)',
                    tension: 0,
                    fill: true,
                    pointRadius: 3,
                });
            }
            if (chartsData.financialTrend.totalExpenses.length) {
                datasets.push({
                    label: 'Total Expenses (₹)',
                    data: chartsData.financialTrend.totalExpenses,
                    borderColor: '#ea580c',
                    backgroundColor: 'rgba(234, 88, 12, 0.08)',
                    tension: 0,
                    fill: true,
                    pointRadius: 3,
                });
            }
            finChart = new Chart(finCtx, {
                type: 'line',
                data: { labels: chartsData.financialTrend.labels, datasets: datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: v => '₹' + Number(v).toLocaleString('en-IN') },
                        },
                    },
                },
            });
        }

        const actCtx = document.getElementById('labActivityChart');
        if (actCtx && chartsData.labActivityTrend) {
            if (actChart) actChart.destroy();
            actChart = new Chart(actCtx, {
                type: 'bar',
                data: {
                    labels: chartsData.labActivityTrend.labels,
                    datasets: [
                        { label: 'Test Requests', data: chartsData.labActivityTrend.testRequests, backgroundColor: '#7c3aed', borderRadius: 4 },
                        { label: 'Reports Released', data: chartsData.labActivityTrend.reportsReleased, backgroundColor: '#059669', borderRadius: 4 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                },
            });
        }
    }

    function applyDashboardData(d) {
        if (!d) return;
        document.getElementById('dashboardLastUpdated').textContent = d.lastUpdated || '';
        document.querySelectorAll('.js-dash-period-label').forEach(el => {
            el.textContent = d.date?.label || '';
        });

        const qs = new URLSearchParams({
            date_range: d.date?.preset || 'today',
            date_from: d.date?.date_from || '',
            date_to: d.date?.date_to || '',
        }).toString();
        document.querySelectorAll('.js-dash-link').forEach(a => {
            a.href = a.dataset.baseHref + '?' + qs;
        });

        if (d.kpis) {
            if (document.getElementById('kpiNewPatients')) {
                document.getElementById('kpiNewPatients').textContent = Number(d.kpis.newPatients || 0).toLocaleString('en-IN');
                renderDelta('kpiNewPatientsDelta', d.kpis.newPatientsDelta, false);
            }
            if (document.getElementById('kpiTestRequests')) {
                document.getElementById('kpiTestRequests').textContent = Number(d.kpis.testRequests || 0).toLocaleString('en-IN');
                renderDelta('kpiTestRequestsDelta', d.kpis.testRequestsDelta, false);
            }
            if (document.getElementById('kpiNetCollection')) {
                document.getElementById('kpiNetCollection').textContent = formatInr(d.kpis.netCollection);
                renderDelta('kpiNetCollectionDelta', d.kpis.netCollectionDelta, false);
            }
            if (document.getElementById('kpiTotalExpenses')) {
                document.getElementById('kpiTotalExpenses').textContent = formatInr(d.kpis.totalExpenses);
                renderDelta('kpiTotalExpensesDelta', d.kpis.totalExpensesDelta, true);
            }
        }

        if (d.workflow) {
            if (document.getElementById('wfPendingSample')) document.getElementById('wfPendingSample').textContent = Number(d.workflow.pendingSampleCollection || 0).toLocaleString('en-IN');
            if (document.getElementById('wfPendingResults')) document.getElementById('wfPendingResults').textContent = Number(d.workflow.pendingResultEntry || 0).toLocaleString('en-IN');
            if (document.getElementById('wfPendingVerification')) document.getElementById('wfPendingVerification').textContent = Number(d.workflow.pendingVerification || 0).toLocaleString('en-IN');
            if (document.getElementById('wfReportsReleased')) document.getElementById('wfReportsReleased').textContent = Number(d.workflow.reportsReleased || 0).toLocaleString('en-IN');
        }

        if (d.financial) {
            if (document.getElementById('finGross')) document.getElementById('finGross').textContent = formatInr(d.financial.grossCollection);
            if (document.getElementById('finCash')) document.getElementById('finCash').textContent = formatInr(d.financial.cashCollection);
            if (document.getElementById('finOnline')) document.getElementById('finOnline').textContent = formatInr(d.financial.onlineCollection);
            if (document.getElementById('finRefunds')) document.getElementById('finRefunds').textContent = formatInr(d.financial.refunds);
            if (document.getElementById('finNet')) document.getElementById('finNet').textContent = formatInr(d.financial.netCollection);
            if (document.getElementById('finExpenses')) document.getElementById('finExpenses').textContent = formatInr(d.financial.totalExpenses);
            if (document.getElementById('finDues')) document.getElementById('finDues').textContent = formatInr(d.financial.currentOutstandingDues);
        }

        if (d.recentOrders && document.getElementById('dashRecentOrdersBody')) {
            const tbody = document.getElementById('dashRecentOrdersBody');
            if (!d.recentOrders.length) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No test requests in the selected period.</td></tr>';
            } else {
                tbody.innerHTML = d.recentOrders.map(ord => {
                    const pCls = ord.payment_status === 'paid' ? 'lis-badge-success' : ((ord.payment_status === 'partial' || ord.payment_status === 'pending') ? 'lis-badge-warning' : 'lis-badge-danger');
                    const lCls = (ord.status === 'released' || ord.status === 'verified') ? 'lis-badge-success' : (ord.status === 'cancelled' ? 'lis-badge-danger' : 'lis-badge-warning');
                    return '<tr>' +
                        '<td class="text-nowrap"><a href="' + ord.show_url + '" class="lis-mono font-weight-semibold text-primary">' + ord.order_number + '</a></td>' +
                        '<td><div class="font-weight-semibold text-dark">' + ord.patient_name + '</div><div class="lis-subtext lis-mono">' + ord.patient_id + '</div></td>' +
                        '<td class="text-nowrap"><div>' + ord.date + '</div><div class="lis-subtext">' + ord.time + '</div></td>' +
                        '<td class="text-center"><span class="lis-badge lis-badge-neutral">' + ord.test_count + '</span></td>' +
                        '<td class="text-right text-nowrap lis-mono font-weight-semibold">' + formatInr(ord.net_amount) + '</td>' +
                        '<td class="text-center"><span class="lis-badge ' + pCls + '">' + ord.payment_status + '</span></td>' +
                        '<td class="text-center"><span class="lis-badge ' + lCls + '">' + ord.status + '</span></td>' +
                        '<td class="text-center text-nowrap"><a href="' + ord.show_url + '" class="btn-icon-action" title="View Request"><i class="fas fa-eye"></i></a></td>' +
                    '</tr>';
                }).join('');
            }
        }

        renderCharts(d.charts);
    }

    function fetchDashboard(forceRefresh = false) {
        if (activeController) activeController.abort();
        activeController = new AbortController();

        const params = new URLSearchParams({
            date_range: dateRangeSelect.value || 'today',
            chart_days: String(currentChartDays),
        });
        if (dateRangeSelect.value === 'custom') {
            if (dateFromInput.value) params.set('date_from', dateFromInput.value);
            if (dateToInput.value) params.set('date_to', dateToInput.value);
        }
        if (forceRefresh) params.set('refresh', '1');

        refreshBtn.disabled = true;
        fetch(dataUrl + '?' + params.toString(), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            signal: activeController.signal,
        })
        .then(r => r.json())
        .then(applyDashboardData)
        .finally(() => { refreshBtn.disabled = false; });
    }

    dateRangeSelect.addEventListener('change', function () {
        customWrap.classList.toggle('d-none', this.value !== 'custom');
        fetchDashboard(false);
    });
    [dateFromInput, dateToInput].forEach(el => {
        el.addEventListener('change', () => {
            if (dateRangeSelect.value === 'custom') fetchDashboard(false);
        });
    });
    refreshBtn.addEventListener('click', () => fetchDashboard(true));

    document.querySelectorAll('.js-chart-days').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.js-chart-days').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentChartDays = parseInt(this.dataset.days, 10) || 7;
            fetchDashboard(false);
        });
    });

    renderDelta('kpiNewPatientsDelta', @json($kpis['newPatientsDelta']), false);
    renderDelta('kpiTestRequestsDelta', @json($kpis['testRequestsDelta']), false);
    renderDelta('kpiNetCollectionDelta', @json($kpis['netCollectionDelta']), false);
    renderDelta('kpiTotalExpensesDelta', @json($kpis['totalExpensesDelta']), true);
    renderCharts(@json($dashboard['charts']));
})();
</script>
@endpush
