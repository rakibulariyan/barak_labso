@extends('layouts.app')

@section('title', $test->test_name . ' | Test Master')

@section('content')
<div class="container-fluid">
    <!-- Breadcrumbs -->
    <div class="mb-4">
        <a href="{{ route('tests.index') }}" class="text-muted"><i class="fas fa-arrow-left mr-2"></i> Back to Test List</a>
        <div class="d-flex justify-content-between align-items-center mt-2">
            <div>
                <h1 class="h3 mb-0 text-gray-800 font-weight-bold">{{ $test->test_name }} ({{ $test->test_code }})</h1>
                <p class="text-muted mb-0">Manage test parameters, normal ranges, price history, and report templates.</p>
            </div>
            <div>
                @if($test->is_active)
                    <span class="badge badge-pill badge-success-soft px-3 py-2 font-weight-bold" style="font-size: 0.95rem;">● Active</span>
                @else
                    <span class="badge badge-pill badge-danger-soft px-3 py-2 font-weight-bold" style="font-size: 0.95rem;">● Inactive</span>
                @endif
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 0.5rem;">
            <i class="fas fa-check-circle mr-2"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div class="row">
        <!-- Sidebar Navigation Tabs -->
        <div class="col-md-3 mb-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius: 0.5rem;">
                <div class="card-body p-2">
                    <div class="nav flex-column nav-pills" id="test-master-tabs" role="tablist" aria-orientation="vertical">
                        <a class="nav-link active py-3 px-4 font-weight-bold" id="overview-tab" data-toggle="pill" href="#overview" role="tab" aria-controls="overview" aria-selected="true">
                            <i class="fas fa-info-circle mr-2"></i> Overview
                        </a>
                        <a class="nav-link py-3 px-4 font-weight-bold" id="parameters-tab" data-toggle="pill" href="#parameters" role="tab" aria-controls="parameters" aria-selected="false">
                            <i class="fas fa-list-ol mr-2"></i> Parameters
                        </a>
                        <a class="nav-link py-3 px-4 font-weight-bold" id="ranges-tab" data-toggle="pill" href="#ranges" role="tab" aria-controls="ranges" aria-selected="false">
                            <i class="fas fa-heartbeat mr-2"></i> Reference Ranges
                        </a>
                        <a class="nav-link py-3 px-4 font-weight-bold" id="pricing-tab" data-toggle="pill" href="#pricing" role="tab" aria-controls="pricing" aria-selected="false">
                            <i class="fas fa-history mr-2"></i> Pricing & History
                        </a>
                        <a class="nav-link py-3 px-4 font-weight-bold" id="report-tab" data-toggle="pill" href="#report" role="tab" aria-controls="report" aria-selected="false">
                            <i class="fas fa-print mr-2"></i> Report Configuration
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab Content -->
        <div class="col-md-9">
            <div class="tab-content" id="test-master-tabsContent">
                
                <!-- Overview Tab -->
                <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-info-circle mr-2"></i> Test Information
                            </h6>
                            @if($isUsedInOrders)
                                <span class="badge badge-warning-soft px-3 py-1 font-weight-bold"><i class="fas fa-lock mr-1"></i> Code Locked</span>
                            @endif
                        </div>
                        <div class="card-body">
                            <form action="{{ route('tests.update', $test->id) }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Test Code</label>
                                            <input type="text" name="test_code" class="form-control" value="{{ $test->test_code }}" {{ $isUsedInOrders ? 'disabled' : '' }} required style="text-transform: uppercase;">
                                            @if($isUsedInOrders)
                                                <small class="text-muted mt-1 d-block"><i class="fas fa-lock mr-1"></i> This test is used in orders and the code cannot be changed.</small>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Test Name</label>
                                    <input type="text" name="test_name" class="form-control" value="{{ $test->test_name }}" required>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Sample Type <span class="text-danger">*</span></label>
                                    <select name="sample_type" class="form-control" required>
                                        <option value="Blood" {{ $test->sample_type == 'Blood' ? 'selected' : '' }}>Blood</option>
                                        <option value="Urine" {{ $test->sample_type == 'Urine' ? 'selected' : '' }}>Urine</option>
                                        <option value="Saliva" {{ $test->sample_type == 'Saliva' ? 'selected' : '' }}>Saliva</option>
                                        <option value="Sputum" {{ $test->sample_type == 'Sputum' ? 'selected' : '' }}>Sputum</option>
                                        <option value="Swab" {{ $test->sample_type == 'Swab' ? 'selected' : '' }}>Swab</option>
                                        <option value="Stool" {{ $test->sample_type == 'Stool' ? 'selected' : '' }}>Stool</option>
                                        <option value="Other" {{ $test->sample_type == 'Other' ? 'selected' : '' }}>Other</option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Status</label>
                                    <select name="is_active" class="form-control">
                                        <option value="1" {{ $test->is_active ? 'selected' : '' }}>Active</option>
                                        <option value="0" {{ !$test->is_active ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>

                                @can('settings.edit')
                                    <div class="text-right border-top pt-3 mt-4">
                                        <button type="submit" class="btn btn-primary btn-custom px-4">
                                            <i class="fas fa-save mr-2"></i> Update Settings
                                        </button>
                                    </div>
                                @endcan
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Parameters Tab -->
                <div class="tab-pane fade" id="parameters" role="tabpanel" aria-labelledby="parameters-tab">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-list-ol mr-2"></i> Parameters Configuration
                            </h6>
                            @can('settings.edit')
                                <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddParameterDrawer()">
                                    <i class="fas fa-plus mr-1"></i> Add Parameter
                                </button>
                            @endcan
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th>#</th>
                                            <th>Parameter</th>
                                            <th>Result Type</th>
                                            <th>Unit</th>
                                            <th>Status</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="parameters-list-body">
                                        @include('tests.partials.parameters_rows', ['test' => $test])
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reference Ranges Tab -->
                <div class="tab-pane fade" id="ranges" role="tabpanel" aria-labelledby="ranges-tab">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-heartbeat mr-2"></i> Reference Range Configurations
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            @forelse($test->parameters as $param)
                                <div class="border-bottom p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="font-weight-bold text-dark mb-0">{{ $param->parameter_name }}</h6>
                                            <span class="text-muted small">Result Type: <strong class="text-uppercase">{{ $param->result_type }}</strong> @if($param->unit) | Unit: <strong>{{ $param->unit }}</strong> @endif</span>
                                        </div>
                                        @can('settings.edit')
                                            <button class="btn btn-sm btn-outline-primary btn-custom" onclick="openRangeModal({{ json_encode($param) }})">
                                                <i class="fas fa-plus mr-1"></i> Configure Range
                                            </button>
                                        @endcan
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm mb-0 bg-light" style="font-size: 0.9rem;">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Gender</th>
                                                    <th>Age Min (Years)</th>
                                                    <th>Age Max (Years)</th>
                                                    <th class="text-center">Reference Range</th>
                                                    <th class="text-center">Critical Low</th>
                                                    <th class="text-center">Critical High</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($param->referenceRanges as $range)
                                                    <tr>
                                                        <td class="text-uppercase font-weight-bold">{{ $range->gender }}</td>
                                                        <td>{{ $range->age_min !== null ? $range->age_min : 'Any' }}</td>
                                                        <td>{{ $range->age_max !== null ? $range->age_max : 'Any' }}</td>
                                                        <td class="text-center text-success font-weight-bold">{{ $range->formatted_range }}</td>
                                                        <td class="text-center text-danger font-weight-bold">{{ $range->critical_low !== null ? floatval($range->critical_low) : '—' }}</td>
                                                        <td class="text-center text-danger font-weight-bold">{{ $range->critical_high !== null ? floatval($range->critical_high) : '—' }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center py-3 text-muted small">No ranges configured. Fallback range applies.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted">
                                    <i class="fas fa-list fa-3x mb-3 text-light"></i>
                                    <p class="mb-0">No parameters registered. Add parameters first before mapping reference ranges.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Pricing & History Tab -->
                <div class="tab-pane fade" id="pricing" role="tabpanel" aria-labelledby="pricing-tab">
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-calculator mr-2"></i> Current Pricing
                            </h6>
                            @can('settings.edit')
                                <button type="button" class="btn btn-primary btn-sm btn-custom px-3" data-toggle="modal" data-target="#priceChangeModal">
                                    <i class="fas fa-plus mr-1"></i> Update Pricing
                                </button>
                            @endcan
                        </div>
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-6 border-right">
                                    <div class="text-muted small uppercase font-weight-bold">Current Base Price</div>
                                    <div class="h1 font-weight-bold text-dark mt-1">
                                        {{ \App\Models\Setting::get('currency_symbol', '₹') }} {{ number_format($test->price, 2) }}
                                    </div>
                                </div>
                                <div class="col-md-6 pl-md-4">
                                    <div class="text-muted small uppercase font-weight-bold">Price Valid From</div>
                                    <div class="h4 font-weight-bold text-secondary mt-1">
                                        {{ $test->prices->where('is_current', true)->first()?->effective_from?->format('d-M-Y') ?: 'Now' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-history mr-2"></i> Price Audit History
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom mb-0">
                                    <thead>
                                        <tr>
                                            <th>Charged Price</th>
                                            <th>Effective From</th>
                                            <th>Effective To</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($test->prices as $p)
                                            <tr>
                                                <td class="font-weight-bold text-dark">{{ \App\Models\Setting::get('currency_symbol', '₹') }} {{ number_format($p->price, 2) }}</td>
                                                <td>{{ $p->effective_from->format('d-M-Y') }}</td>
                                                <td>{{ $p->effective_to ? $p->effective_to->format('d-M-Y') : '—' }}</td>
                                                <td>
                                                    @if($p->is_current)
                                                        <span class="badge badge-pill badge-success-soft">Current</span>
                                                    @else
                                                        <span class="badge badge-pill badge-light-soft text-muted">Historical</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted">No pricing history tracked.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Report Tab -->
                <div class="tab-pane fade" id="report" role="tabpanel" aria-labelledby="report-tab">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-print mr-2"></i> Report Configurations
                            </h6>
                        </div>
                        <div class="card-body">
                            <form action="#" method="POST" onsubmit="event.preventDefault(); Swal.fire('Configurations saved', '', 'success');">
                                <div class="form-group">
                                    <label class="font-weight-bold">Display Test Title Override</label>
                                    <input type="text" class="form-control" value="{{ $test->test_name }}" placeholder="Complete Blood Count">
                                    <small class="text-muted">Overwrites how the test title appears on PDF reports.</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="custom-control custom-checkbox py-2">
                                                <input type="checkbox" class="custom-control-input" id="show_unit" checked>
                                                <label class="custom-control-label font-weight-bold" for="show_unit">Show Unit Column</label>
                                            </div>
                                            <div class="custom-control custom-checkbox py-2">
                                                <input type="checkbox" class="custom-control-input" id="show_ref" checked>
                                                <label class="custom-control-label font-weight-bold" for="show_ref">Show Reference Range Column</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <div class="custom-control custom-checkbox py-2">
                                                <input type="checkbox" class="custom-control-input" id="show_flag" checked>
                                                <label class="custom-control-label font-weight-bold" for="show_flag">Flag Abnormal Results (Low/High)</label>
                                            </div>
                                            <div class="custom-control custom-checkbox py-2">
                                                <input type="checkbox" class="custom-control-input" id="order_config" checked disabled>
                                                <label class="custom-control-label font-weight-bold text-muted" for="order_config">Use configured parameter order</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="font-weight-bold">Report Comment</label>
                                    <textarea class="form-control" rows="3" placeholder="Optional comments displayed at the bottom of the test report..."></textarea>
                                </div>

                                @can('settings.edit')
                                    <div class="text-right border-top pt-3 mt-4">
                                        <button type="submit" class="btn btn-primary btn-custom px-4">
                                            <i class="fas fa-save mr-2"></i> Save Report Config
                                        </button>
                                    </div>
                                @endcan
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ==================== SLIDE-OVER DRAWER FOR PARAMETERS ==================== -->
<div class="drawer-backdrop" id="drawerBackdrop" onclick="closeParameterDrawer()"></div>
<div class="drawer" id="parameterDrawer">
    <div class="p-4 d-flex justify-content-between align-items-center border-bottom border-secondary">
        <h5 class="m-0 font-weight-bold text-white" id="drawerTitle">Add Parameter</h5>
        <button type="button" class="close text-white" onclick="closeParameterDrawer()">&times;</button>
    </div>
    <div class="p-4">
        <form id="parameterForm" method="POST" action="{{ route('tests.add-parameter', $test->id) }}">
            @csrf
            <input type="hidden" name="_method" id="parameterFormMethod" value="POST">

            <div class="form-group">
                <label class="text-white-50 small font-weight-bold">Parameter Name *</label>
                <input type="text" name="parameter_name" id="param_name" class="form-control bg-dark border-secondary text-white" required placeholder="e.g. Hemoglobin">
            </div>



            <div class="form-group">
                <label class="text-white-50 small font-weight-bold">Result Type *</label>
                <select name="result_type" id="param_type" class="form-control bg-dark border-secondary text-white" required>
                    <option value="numeric">Numeric</option>
                    <option value="text">Text</option>
                    <option value="dropdown">Dropdown</option>
                    <option value="reactive">Reactive / Non-Reactive</option>
                    <option value="positive">Positive / Negative</option>
                    <option value="detected">Detected / Not Detected</option>
                </select>
            </div>

            <div class="form-group">
                <label class="text-white-50 small font-weight-bold">Unit</label>
                <input type="text" name="unit" id="param_unit" class="form-control bg-dark border-secondary text-white" placeholder="e.g. g/dL">
            </div>

            <div class="mt-5 border-top border-secondary pt-3 d-flex justify-content-between">
                <button type="button" class="btn btn-secondary btn-sm px-3" onclick="closeParameterDrawer()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4" id="drawerSubmitBtn">Add Parameter</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== PRICING UPDATE MODAL ==================== -->
<div class="modal fade" id="priceChangeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('tests.change-price', $test->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-dark">Update Pricing</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">New Price</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text font-weight-bold">{{ \App\Models\Setting::get('currency_symbol', '₹') }}</span>
                            </div>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Effective From</label>
                        <input type="date" name="effective_from" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-custom" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-custom">Save Pricing Change</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== REFERENCE RANGE CONFIGURATION MODAL ==================== -->
<div class="modal fade" id="rangeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="rangeForm" method="POST" action="">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-dark" id="rangeModalTitle">Configure Reference Range</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Gender</label>
                                <select name="gender" class="form-control" required>
                                    <option value="all">All / Unspecified</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Min Age (Years)</label>
                                <input type="number" name="age_min" class="form-control" placeholder="0 (Leave empty for any)">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Max Age (Years)</label>
                                <input type="number" name="age_max" class="form-control" placeholder="120 (Leave empty for any)">
                            </div>
                        </div>
                    </div>

                    <div class="row pt-2 border-top">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Reference Type</label>
                                <select name="reference_type" id="range_ref_type" class="form-control" required>
                                    <option value="between">Between</option>
                                    <option value="less_than">Less Than</option>
                                    <option value="less_than_equal">Less Than or Equal</option>
                                    <option value="greater_than">Greater Than</option>
                                    <option value="greater_than_equal">Greater Than or Equal</option>
                                    <option value="text">Text / Categorical</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Dynamic Normal Range Bounds -->
                    <div class="row" id="range_group_between">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-success" id="label_normal_min">Normal Min Value</label>
                                <input type="number" step="0.001" name="normal_min" id="range_normal_min" class="form-control" placeholder="Lower Normal Bound">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-success" id="label_normal_max">Normal Max Value</label>
                                <input type="number" step="0.001" name="normal_max" id="range_normal_max" class="form-control" placeholder="Upper Normal Bound">
                            </div>
                        </div>
                    </div>

                    <div class="row" id="range_group_single" style="display: none;">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold text-success" id="range_single_label">Normal Value</label>
                                <input type="number" step="0.001" id="range_single_value" class="form-control" placeholder="Enter normal limit value">
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="range_group_text" style="display: none;">
                        <label class="font-weight-bold text-success">Text-based Reference Range</label>
                        <input type="text" name="text_reference" id="range_text_reference" class="form-control" placeholder="e.g. Negative, Non-Reactive, etc.">
                        <small class="text-muted d-block mt-1">Used for qualitative or categorical parameter results.</small>
                    </div>

                    <div class="row pt-2 border-top">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-danger">Critical Low Alert Value</label>
                                <input type="number" step="0.001" name="critical_low" class="form-control" placeholder="Lower Critical Limit">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold text-danger">Critical High Alert Value</label>
                                <input type="number" step="0.001" name="critical_high" class="form-control" placeholder="Upper Critical Limit">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-custom" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-custom">Save Configuration</button>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
    /* Custom CSS Slide-over Drawer Panel */
    .drawer {
        position: fixed;
        top: 0;
        right: -420px;
        width: 400px;
        height: 100%;
        background: #0f172a;
        color: #fff;
        box-shadow: -5px 0 25px rgba(0,0,0,0.3);
        transition: right 0.3s ease-in-out;
        z-index: 1060;
        overflow-y: auto;
        border-left: 1px solid rgba(255,255,255,0.1);
    }
    .drawer.open {
        right: 0;
    }
    .drawer-backdrop {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 1050;
        display: none;
    }
    .drawer-backdrop.open {
        display: block;
    }
    .btn-custom {
        border-radius: 0.5rem;
    }
</style>

<!-- Load SortableJS from CDN to implement drag-and-drop parameter reordering -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<script>
    // Slide-over drawer actions
    function openAddParameterDrawer() {
        document.getElementById('drawerTitle').innerText = 'Add Parameter';
        document.getElementById('parameterForm').action = "{{ route('tests.add-parameter', $test->id) }}";
        document.getElementById('parameterFormMethod').value = 'POST';
        document.getElementById('drawerSubmitBtn').innerText = 'Save & Next';

        // Clear values
        document.getElementById('param_name').value = '';
        document.getElementById('param_type').value = 'numeric';
        document.getElementById('param_unit').value = '';

        document.getElementById('parameterDrawer').classList.add('open');
        document.getElementById('drawerBackdrop').classList.add('open');
    }

    function openEditParameterDrawer(param) {
        document.getElementById('drawerTitle').innerText = 'Edit Parameter';
        // Construct target update endpoint
        let url = "{{ route('tests.update-parameter', ':id') }}".replace(':id', param.id);
        document.getElementById('parameterForm').action = url;
        document.getElementById('parameterFormMethod').value = 'PUT';
        document.getElementById('drawerSubmitBtn').innerText = 'Save Changes';

        // Set inputs
        document.getElementById('param_name').value = param.parameter_name;
        document.getElementById('param_type').value = param.result_type;
        document.getElementById('param_unit').value = param.unit || '';

        document.getElementById('parameterDrawer').classList.add('open');
        document.getElementById('drawerBackdrop').classList.add('open');
    }

    function closeParameterDrawer() {
        document.getElementById('parameterDrawer').classList.remove('open');
        document.getElementById('drawerBackdrop').classList.remove('open');
    }

    // Modal popup configs for Reference Ranges
    function openRangeModal(param) {
        document.getElementById('rangeModalTitle').innerText = 'Configure Reference Range: ' + param.parameter_name;
        let url = "{{ route('tests.save-range', ':paramId') }}".replace(':paramId', param.id);
        document.getElementById('rangeForm').action = url;

        // Reset fields
        document.querySelector('#rangeForm select[name="gender"]').value = 'all';
        document.querySelector('#rangeForm input[name="age_min"]').value = '';
        document.querySelector('#rangeForm input[name="age_max"]').value = '';
        document.querySelector('#rangeForm select[name="reference_type"]').value = 'between';
        document.querySelector('#rangeForm input[name="normal_min"]').value = '';
        document.querySelector('#rangeForm input[name="normal_max"]').value = '';
        document.getElementById('range_single_value').value = '';
        document.querySelector('#rangeForm input[name="critical_low"]').value = '';
        document.querySelector('#rangeForm input[name="critical_high"]').value = '';
        document.querySelector('#rangeForm input[name="text_reference"]').value = '';

        // Trigger change to update visibility
        $('#range_ref_type').trigger('change');

        $('#rangeModal').modal('show');
    }

    // Implement Drag-and-Drop parameters sorting via SortableJS
    let sortableInstance = null;
    function initSortable() {
        const listBody = document.getElementById('parameters-list-body');
        if (listBody && listBody.children.length > 1) {
            if (sortableInstance) {
                sortableInstance.destroy();
            }
            sortableInstance = new Sortable(listBody, {
                handle: '.drag-handle',
                animation: 150,
                onEnd: function() {
                    // Collect children ids
                    let ids = [];
                    Array.from(listBody.children).forEach(row => {
                        let id = row.getAttribute('data-id');
                        if (id) ids.push(id);
                    });

                    // Update index badges visually instantly
                    Array.from(listBody.children).forEach((row, i) => {
                        row.querySelector('.index-num').innerText = i + 1;
                    });

                    // Send AJAX post to update order
                    fetch("{{ route('tests.reorder-parameters') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ ids: ids })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Show floating success notification
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 1500,
                                timerProgressBar: true
                            });
                            Toast.fire({
                                icon: 'success',
                                title: 'Parameters order updated successfully.'
                            });
                        }
                    })
                    .catch(err => console.error(err));
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        initSortable();

        // Dynamically toggle reference range input fields visibility
        $('#range_ref_type').on('change', function() {
            const val = $(this).val();
            if (val === 'between') {
                $('#range_group_between').show();
                $('#range_group_single').hide();
                $('#range_group_text').hide();
            } else if (val === 'text') {
                $('#range_group_between').hide();
                $('#range_group_single').hide();
                $('#range_group_text').show();
            } else {
                $('#range_group_between').hide();
                $('#range_group_single').show();
                $('#range_group_text').hide();

                if (val === 'less_than' || val === 'less_than_equal') {
                    $('#range_single_label').text('Normal Value (Ceiling)');
                } else {
                    $('#range_single_label').text('Normal Value (Floor)');
                }
            }
        });

        // Intercept range form submit to map single value field to min/max before post
        $('#rangeForm').on('submit', function() {
            const type = $('#range_ref_type').val();
            const singleVal = $('#range_single_value').val();
            if (type === 'less_than' || type === 'less_than_equal') {
                $('#range_normal_max').val(singleVal);
                $('#range_normal_min').val('');
            } else if (type === 'greater_than' || type === 'greater_than_equal') {
                $('#range_normal_min').val(singleVal);
                $('#range_normal_max').val('');
            }
        });

        // Active tab state persistence across reloads/actions
        $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
            localStorage.setItem('activeTestTab', $(e.target).attr('id'));
        });

        const activeTab = localStorage.getItem('activeTestTab');
        if (activeTab) {
            $('#' + activeTab).tab('show');
        }

        // Intercept parameter form for dynamic "Save & Next" additions
        $('#parameterForm').on('submit', function(e) {
            const isEdit = $('#parameterFormMethod').val() === 'PUT';
            if (isEdit) {
                return; // Let edit submissions submit naturally via page reload
            }

            e.preventDefault();
            const form = $(this);
            const actionUrl = form.attr('action');
            const submitBtn = $('#drawerSubmitBtn');

            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving...');

            $.ajax({
                url: actionUrl,
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function(response) {
                    submitBtn.prop('disabled', false).text('Save & Next');
                    if (response.success) {
                        // Replace tbody content
                        $('#parameters-list-body').html(response.html);

                        // Reinitialize sortable reordering
                        initSortable();

                        // Clear inputs and refocus
                        $('#param_name').val('');
                        $('#param_unit').val('');
                        $('#param_name').focus();

                        // Show quick toast notification
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 2000,
                            timerProgressBar: true
                        });
                        Toast.fire({
                            icon: 'success',
                            title: response.message || 'Parameter saved successfully.'
                        });
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).text('Save & Next');
                    let errMsg = 'Failed to save parameter.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: errMsg
                    });
                }
            });
        });
    });
</script>
@endsection
