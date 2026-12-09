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
    <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center" style="gap: 10px;">
                <div>
                    <div class="font-weight-bold text-dark" style="font-size: 0.95rem;">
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

    <!-- 1. Primary KPI Cards -->
    <div class="row mb-3">
        @if($caps['patients'])
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <a href="{{ route('patients.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']]) }}"
                   class="lis-kpi-card h-100 text-decoration-none js-dash-link" data-base-href="{{ route('patients.index') }}">
                    <div>
                        <div class="lis-kpi-label">New Patients</div>
                        <div class="lis-kpi-value" id="kpiNewPatients">{{ number_format($kpis['newPatients']) }}</div>
                        <div class="lis-subtext mt-1">
                            <span class="js-dash-period-label">{{ $dateInfo['label'] }}</span>
                            <span id="kpiNewPatientsDelta" class="ml-1"></span>
                        </div>
                    </div>
                    <div class="lis-kpi-icon lis-kpi-primary" aria-hidden="true"><i class="fas fa-user-plus"></i></div>
                </a>
            </div>
        @endif

        @if($caps['orders'])
            <div class="col-6 col-md-3 mb-2 mb-md-0">
                <a href="{{ route('orders.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']]) }}"
                   class="lis-kpi-card h-100 text-decoration-none js-dash-link" data-base-href="{{ route('orders.index') }}">
                    <div>
                        <div class="lis-kpi-label">Test Requests</div>
                        <div class="lis-kpi-value" id="kpiTestRequests">{{ number_format($kpis['testRequests']) }}</div>
                        <div class="lis-subtext mt-1">
                            <span class="js-dash-period-label">{{ $dateInfo['label'] }}</span>
                            <span id="kpiTestRequestsDelta" class="ml-1"></span>
                        </div>
                    </div>
                    <div class="lis-kpi-icon lis-kpi-info" aria-hidden="true"><i class="fas fa-vials"></i></div>
                </a>
            </div>
        @endif

        @if($caps['billing'])
            <div class="col-6 col-md-3">
                <a href="{{ route('payments.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']]) }}"
                   class="lis-kpi-card h-100 text-decoration-none js-dash-link" data-base-href="{{ route('payments.index') }}">
                    <div>
                        <div class="lis-kpi-label">Net Collection</div>
                        <div class="lis-kpi-value text-success" id="kpiNetCollection">₹{{ number_format($kpis['netCollection'], 2) }}</div>
                        <div class="lis-subtext mt-1">
                            <span class="js-dash-period-label">{{ $dateInfo['label'] }}</span>
                            <span id="kpiNetCollectionDelta" class="ml-1"></span>
                        </div>
                    </div>
                    <div class="lis-kpi-icon lis-kpi-success" aria-hidden="true"><i class="fas fa-rupee-sign"></i></div>
                </a>
            </div>
        @endif

        @if($caps['expenses'])
            <div class="col-6 col-md-3">
                <a href="{{ route('expenses.index') }}" class="lis-kpi-card h-100 text-decoration-none">
                    <div>
                        <div class="lis-kpi-label">Total Expenses</div>
                        <div class="lis-kpi-value text-danger" id="kpiTotalExpenses">₹{{ number_format($kpis['totalExpenses'], 2) }}</div>
                        <div class="lis-subtext mt-1">
                            <span class="js-dash-period-label">{{ $dateInfo['label'] }}</span>
                            <span id="kpiTotalExpensesDelta" class="ml-1"></span>
                        </div>
                    </div>
                    <div class="lis-kpi-icon lis-kpi-danger" aria-hidden="true"><i class="fas fa-receipt"></i></div>
                </a>
            </div>
        @endif
    </div>

    <!-- 2. Quick Actions -->
    @if($caps['quick_order'] || $caps['quick_patient'] || $caps['quick_collect'] || $caps['quick_results'] || $caps['quick_verify'] || $caps['quick_purchase'])
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <span class="small font-weight-bold text-muted text-uppercase" style="letter-spacing: 0.6px;">Quick Actions</span>
                    <div class="d-flex flex-wrap" style="gap: 6px;">
                        @if($caps['quick_order'])
                            <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm font-weight-semibold">
                                <i class="fas fa-plus-circle mr-1" aria-hidden="true"></i> New Test Request
                            </a>
                        @endif
                        @if($caps['quick_patient'])
                            <a href="{{ route('patients.create') }}" class="btn btn-outline-primary btn-sm font-weight-semibold">
                                <i class="fas fa-user-plus mr-1" aria-hidden="true"></i> Register Patient
                            </a>
                        @endif
                        @if($caps['quick_collect'])
                            <a href="{{ route('invoices.index') }}" class="btn btn-outline-success btn-sm font-weight-semibold">
                                <i class="fas fa-cash-register mr-1" aria-hidden="true"></i> Collect Payment
                            </a>
                        @endif
                        @if($caps['quick_results'])
                            <a href="{{ route('results.entry') }}" class="btn btn-outline-info btn-sm font-weight-semibold">
                                <i class="fas fa-microscope mr-1" aria-hidden="true"></i> Enter Results
                            </a>
                        @endif
                        @if($caps['quick_verify'])
                            <a href="{{ route('reports.verification') }}" class="btn btn-outline-warning btn-sm font-weight-semibold">
                                <i class="fas fa-check-double mr-1" aria-hidden="true"></i> Verify Reports
                            </a>
                        @endif
                        @if($caps['quick_purchase'])
                            <a href="{{ route('inventory.purchases.index') }}" class="btn btn-outline-secondary btn-sm font-weight-semibold">
                                <i class="fas fa-truck-loading mr-1" aria-hidden="true"></i> Receive Stock
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- 3. Laboratory Workflow Overview -->
    @if($workflow)
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-flask text-primary mr-2" aria-hidden="true"></i>Laboratory Workflow Overview</h6>
                <span class="small text-muted">Pending counts show current active queue</span>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    @if($workflow['pendingSampleCollection'] !== null)
                        <div class="col-6 col-md-3 mb-2 mb-md-0">
                            <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                                <div class="small text-muted font-weight-semibold">Pending Sample / Queue</div>
                                <div class="h5 font-weight-bold text-dark mb-0" id="wfPendingSample">{{ number_format($workflow['pendingSampleCollection']) }}</div>
                                <div class="lis-subtext">Current Queue</div>
                            </a>
                        </div>
                    @endif
                    @if($workflow['pendingResultEntry'] !== null)
                        <div class="col-6 col-md-3 mb-2 mb-md-0">
                            <a href="{{ route('results.entry') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                                <div class="small text-muted font-weight-semibold">Pending Result Entry</div>
                                <div class="h5 font-weight-bold text-warning mb-0" id="wfPendingResults">{{ number_format($workflow['pendingResultEntry']) }}</div>
                                <div class="lis-subtext">Current Queue</div>
                            </a>
                        </div>
                    @endif
                    @if($workflow['pendingVerification'] !== null)
                        <div class="col-6 col-md-3">
                            <a href="{{ route('reports.verification') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                                <div class="small text-muted font-weight-semibold">Pending Verification</div>
                                <div class="h5 font-weight-bold text-info mb-0" id="wfPendingVerification">{{ number_format($workflow['pendingVerification']) }}</div>
                                <div class="lis-subtext">Current Queue</div>
                            </a>
                        </div>
                    @endif
                    @if($workflow['reportsReleased'] !== null)
                        <div class="col-6 col-md-3">
                            <a href="{{ route('reports.index') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                                <div class="small text-muted font-weight-semibold">Reports Released</div>
                                <div class="h5 font-weight-bold text-success mb-0" id="wfReportsReleased">{{ number_format($workflow['reportsReleased']) }}</div>
                                <div class="lis-subtext js-dash-period-label">{{ $dateInfo['label'] }}</div>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- 4. Charts Row -->
    @if($dashboard['charts']['financialTrend'] || $dashboard['charts']['labActivityTrend'])
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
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
                            <div style="height: 220px; position: relative;">
                                <canvas id="financialTrendChart"></canvas>
                            </div>
                        </div>
                    @endif
                    @if($dashboard['charts']['labActivityTrend'])
                        <div class="col-lg-6">
                            <div class="small font-weight-bold text-muted text-uppercase mb-2">Laboratory Activity (Requests vs Released Reports)</div>
                            <div style="height: 220px; position: relative;">
                                <canvas id="labActivityChart"></canvas>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- 5. Financial Summary & Inventory Alerts -->
    @if($financial || $inventory)
        <div class="row mb-3">
            @if($financial)
                <div class="col-lg-{{ $inventory ? '6' : '12' }} mb-3 mb-lg-0">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 10px;">
                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-coins text-success mr-2" aria-hidden="true"></i>Financial Summary</h6>
                            <span class="small text-muted js-dash-period-label">{{ $dateInfo['label'] }}</span>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0 small">
                                <tbody>
                                    @if($financial['grossCollection'] !== null)
                                        <tr><td class="pl-3">Gross Collection</td><td class="text-right pr-3 lis-mono font-weight-semibold" id="finGross">₹{{ number_format($financial['grossCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 text-muted">&bull; Cash Collection</td><td class="text-right pr-3 lis-mono" id="finCash">₹{{ number_format($financial['cashCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 text-muted">&bull; Online Collection</td><td class="text-right pr-3 lis-mono" id="finOnline">₹{{ number_format($financial['onlineCollection'], 2) }}</td></tr>
                                        <tr><td class="pl-3 text-danger">Less: Refunds</td><td class="text-right pr-3 lis-mono text-danger" id="finRefunds">₹{{ number_format($financial['refunds'], 2) }}</td></tr>
                                        <tr class="bg-light"><td class="pl-3 font-weight-bold">Net Collection</td><td class="text-right pr-3 lis-mono font-weight-bold text-success" id="finNet">₹{{ number_format($financial['netCollection'], 2) }}</td></tr>
                                    @endif
                                    @if($financial['totalExpenses'] !== null)
                                        <tr><td class="pl-3">Total Expenses</td><td class="text-right pr-3 lis-mono font-weight-semibold text-danger" id="finExpenses">₹{{ number_format($financial['totalExpenses'], 2) }}</td></tr>
                                    @endif
                                    @if($financial['currentOutstandingDues'] !== null)
                                        <tr class="bg-light"><td class="pl-3 font-weight-bold">Current Outstanding Dues <span class="text-muted font-weight-normal">(As of Now)</span></td><td class="text-right pr-3 lis-mono font-weight-bold text-warning" id="finDues">₹{{ number_format($financial['currentOutstandingDues'], 2) }}</td></tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            @if($inventory)
                <div class="col-lg-{{ $financial ? '6' : '12' }}">
                    <div class="card border-0 shadow-sm h-100" style="border-radius: 10px;">
                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-boxes text-warning mr-2" aria-hidden="true"></i>Inventory Alerts</h6>
                            <span class="small text-muted">Current Stock Conditions</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row">
                                <div class="col-6 mb-2">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'low']) }}" id="invLowCard"
                                       class="d-block border rounded p-2 text-decoration-none {{ $inventory['lowStockItems'] > 0 ? 'border-warning bg-light' : '' }}">
                                        <div class="small text-muted font-weight-semibold">Low Stock Items</div>
                                        <div class="h5 font-weight-bold mb-0 {{ $inventory['lowStockItems'] > 0 ? 'text-warning' : 'text-success' }}" id="invLowCount">{{ number_format($inventory['lowStockItems']) }}</div>
                                    </a>
                                </div>
                                <div class="col-6 mb-2">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'out']) }}" id="invOutCard"
                                       class="d-block border rounded p-2 text-decoration-none {{ $inventory['outOfStockItems'] > 0 ? 'border-danger bg-light' : '' }}">
                                        <div class="small text-muted font-weight-semibold">Out of Stock Items</div>
                                        <div class="h5 font-weight-bold mb-0 {{ $inventory['outOfStockItems'] > 0 ? 'text-danger' : 'text-success' }}" id="invOutCount">{{ number_format($inventory['outOfStockItems']) }}</div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'near']) }}" id="invNearCard"
                                       class="d-block border rounded p-2 text-decoration-none {{ $inventory['nearExpiryBatches'] > 0 ? 'border-warning bg-light' : '' }}">
                                        <div class="small text-muted font-weight-semibold">Near Expiry Batches</div>
                                        <div class="h5 font-weight-bold mb-0 {{ $inventory['nearExpiryBatches'] > 0 ? 'text-warning' : 'text-success' }}" id="invNearCount">{{ number_format($inventory['nearExpiryBatches']) }}</div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="{{ route('inventory.stock.index', ['tab' => 'expired']) }}" id="invExpiredCard"
                                       class="d-block border rounded p-2 text-decoration-none {{ $inventory['expiredBatches'] > 0 ? 'border-danger bg-light' : '' }}">
                                        <div class="small text-muted font-weight-semibold">Expired Batches</div>
                                        <div class="h5 font-weight-bold mb-0 {{ $inventory['expiredBatches'] > 0 ? 'text-danger' : 'text-success' }}" id="invExpiredCount">{{ number_format($inventory['expiredBatches']) }}</div>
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
        <div class="card lis-table-card mb-3">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-list-alt text-primary mr-2" aria-hidden="true"></i>Recent Test Requests</h6>
                <a href="{{ route('orders.index', ['date_range' => $dateInfo['preset'], 'date_from' => $dateInfo['date_from'], 'date_to' => $dateInfo['date_to']]) }}"
                   class="btn btn-outline-primary btn-xs font-weight-semibold js-dash-link" data-base-href="{{ route('orders.index') }}">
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
                                <td class="text-center"><span class="lis-badge lis-badge-info">{{ ucfirst($ord['payment_status']) }}</span></td>
                                <td class="text-center"><span class="lis-badge lis-badge-neutral">{{ ucfirst(str_replace('_', ' ', $ord['status'])) }}</span></td>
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
        <div class="card border-0 shadow-sm mb-3" style="border-radius: 10px;">
            <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-users text-info mr-2" aria-hidden="true"></i>Staff &amp; Attendance</h6>
                <span class="small text-muted">Today's Attendance</span>
            </div>
            <div class="card-body p-3">
                <div class="row">
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="{{ route('attendance.manage') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                            <div class="small text-muted font-weight-semibold">Present Today</div>
                            <div class="h5 font-weight-bold text-success mb-0" id="hrPresent">{{ number_format($attendance['presentToday']) }}</div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3 mb-2 mb-md-0">
                        <a href="{{ route('attendance.manage') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                            <div class="small text-muted font-weight-semibold">Absent Today</div>
                            <div class="h5 font-weight-bold text-danger mb-0" id="hrAbsent">{{ number_format($attendance['absentToday']) }}</div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('attendance.manage') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                            <div class="small text-muted font-weight-semibold">On Leave Today</div>
                            <div class="h5 font-weight-bold text-info mb-0" id="hrOnLeave">{{ number_format($attendance['onLeaveToday']) }}</div>
                        </a>
                    </div>
                    <div class="col-6 col-md-3">
                        <a href="{{ route('leaves.manage') }}" class="d-block border rounded p-2 text-decoration-none bg-light">
                            <div class="small text-muted font-weight-semibold">Pending Leave Requests</div>
                            <div class="h5 font-weight-bold text-warning mb-0" id="hrPendingLeaves">{{ number_format($attendance['pendingLeaveRequests']) }}</div>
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
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.1)',
                    tension: 0.3,
                    fill: true,
                });
            }
            if (chartsData.financialTrend.totalExpenses.length) {
                datasets.push({
                    label: 'Total Expenses (₹)',
                    data: chartsData.financialTrend.totalExpenses,
                    borderColor: '#dc2626',
                    backgroundColor: 'rgba(220, 38, 38, 0.08)',
                    tension: 0.3,
                    fill: true,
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
                        { label: 'Test Requests', data: chartsData.labActivityTrend.testRequests, backgroundColor: '#2563eb' },
                        { label: 'Reports Released', data: chartsData.labActivityTrend.reportsReleased, backgroundColor: '#16a34a' },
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

        // Update deep links with active date range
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
                tbody.innerHTML = d.recentOrders.map(ord => (
                    '<tr>' +
                        '<td class="text-nowrap"><a href="' + ord.show_url + '" class="lis-mono font-weight-semibold text-primary">' + ord.order_number + '</a></td>' +
                        '<td><div class="font-weight-semibold text-dark">' + ord.patient_name + '</div><div class="lis-subtext lis-mono">' + ord.patient_id + '</div></td>' +
                        '<td class="text-nowrap"><div>' + ord.date + '</div><div class="lis-subtext">' + ord.time + '</div></td>' +
                        '<td class="text-center"><span class="lis-badge lis-badge-neutral">' + ord.test_count + '</span></td>' +
                        '<td class="text-right text-nowrap lis-mono font-weight-semibold">' + formatInr(ord.net_amount) + '</td>' +
                        '<td class="text-center"><span class="lis-badge lis-badge-info">' + ord.payment_status + '</span></td>' +
                        '<td class="text-center"><span class="lis-badge lis-badge-neutral">' + ord.status + '</span></td>' +
                        '<td class="text-center text-nowrap"><a href="' + ord.show_url + '" class="btn-icon-action" title="View Request"><i class="fas fa-eye"></i></a></td>' +
                    '</tr>'
                )).join('');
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

    // Initial render
    renderDelta('kpiNewPatientsDelta', @json($kpis['newPatientsDelta']), false);
    renderDelta('kpiTestRequestsDelta', @json($kpis['testRequestsDelta']), false);
    renderDelta('kpiNetCollectionDelta', @json($kpis['netCollectionDelta']), false);
    renderDelta('kpiTotalExpensesDelta', @json($kpis['totalExpensesDelta']), true);
    renderCharts(@json($dashboard['charts']));
})();
</script>
@endpush
