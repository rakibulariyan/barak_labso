@php
    $isModalEmbed = request()->boolean('modal') || request()->header('Sec-Fetch-Dest') === 'iframe';
@endphp
@extends($isModalEmbed ? 'layouts.modal' : 'layouts.app')

@section('title', $test->test_name . ' | Test Master')

@section('content')
<div class="container-fluid">
    @if($isModalEmbed)
        <div class="d-none"
             data-test-modal-heading="{{ $test->test_name }} ({{ $test->test_code }})"
             data-test-modal-active="{{ $test->is_active ? '1' : '0' }}"></div>
    @else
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
    @endif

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
                        @if($test->report_type === 'matrix')
                        <a class="nav-link py-3 px-4 font-weight-bold" id="matrix-tab" data-toggle="pill" href="#matrix" role="tab" aria-controls="matrix" aria-selected="false">
                            <i class="fas fa-th mr-2"></i> Matrix Columns
                        </a>
                        @endif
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
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Test Code</label>
                                            <input type="text" name="test_code" class="form-control" value="{{ $test->test_code }}" {{ $isUsedInOrders ? 'disabled' : '' }} required style="text-transform: uppercase;">
                                            @if($isUsedInOrders)
                                                <small class="text-muted mt-1 d-block"><i class="fas fa-lock mr-1"></i> Locked: Used in orders</small>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Test Type</label>
                                            <select name="test_type" id="edit_test_type" class="form-control" required {{ $isUsedInOrders ? 'disabled' : '' }}>
                                                <option value="single" {{ $test->test_type == 'single' ? 'selected' : '' }}>Single / Standalone Test</option>
                                                <option value="parameterized" {{ $test->test_type == 'parameterized' ? 'selected' : '' }}>Parameterized / Profile Test</option>
                                                <option value="manual_external" {{ $test->test_type == 'manual_external' ? 'selected' : '' }}>Manual / External Test</option>
                                            </select>
                                            @if($isUsedInOrders)
                                                <input type="hidden" name="test_type" value="{{ $test->test_type }}">
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Report Type</label>
                                            <select name="report_type" id="edit_report_type" class="form-control">
                                                <option value="standard" {{ ($test->report_type ?? 'standard') == 'standard' ? 'selected' : '' }}>Standard (CBC, LFT, etc.)</option>
                                                <option value="grouped" {{ ($test->report_type ?? '') == 'grouped' ? 'selected' : '' }}>Grouped (Urine R/E, etc.)</option>
                                                <option value="matrix" {{ ($test->report_type ?? '') == 'matrix' ? 'selected' : '' }}>Matrix / Agglutination (Widal, etc.)</option>
                                            </select>
                                            <small class="text-muted">Changing this may require a page reload to see the Matrix Columns tab.</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Method <small class="font-weight-normal text-muted">(optional)</small></label>
                                            <input type="text" name="method" class="form-control" value="{{ $test->method ?? '' }}" placeholder="e.g. Slide Method">
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Test Name</label>
                                            <input type="text" name="test_name" class="form-control" value="{{ $test->test_name }}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Department</label>
                                            <select name="test_department_id" class="form-control" required>
                                                <option value="">Select Department</option>
                                                @foreach($departments as $dept)
                                                    <option value="{{ $dept->id }}" {{ $test->test_department_id == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row" id="edit_single_test_fields">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Result Type</label>
                                            <select name="result_type" id="edit_result_type" class="form-control">
                                                <option value="numeric" {{ $test->result_type == 'numeric' ? 'selected' : '' }}>Numeric</option>
                                                <option value="text" {{ $test->result_type == 'text' ? 'selected' : '' }}>Text / Qualitative</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Unit</label>
                                            <input type="text" name="unit" class="form-control" value="{{ $test->unit }}" placeholder="e.g. mg/dL">
                                        </div>
                                    </div>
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

                    @if($test->test_type === 'single')
                    <!-- Predefined Result Options Card for Single Qualitative Tests -->
                    <div class="card shadow-sm border-0 mb-4" id="predefined_options_card" style="{{ $test->result_type === 'text' ? '' : 'display: none;' }}">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                    <i class="fas fa-list-check mr-2"></i> Predefined Result Options
                                </h6>
                                <small class="text-muted">Configure database-driven qualitative choices (e.g. Negative, Positive, Reactive, Non-Reactive).</small>
                            </div>
                            @can('settings.edit')
                                <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddOptionModal('test', {{ $test->id }})">
                                    <i class="fas fa-plus mr-1"></i> Add Option
                                </button>
                            @endcan
                        </div>
                        <div class="card-body">
                            @can('settings.edit')
                            <form action="{{ route('tests.options.config', $test->id) }}" method="POST" class="mb-4 p-3 bg-light rounded border">
                                @csrf
                                <div class="row align-items-center">
                                    <div class="col-md-5">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="has_predefined_options_test" name="has_predefined_options" value="1" {{ $test->has_predefined_options ? 'checked' : '' }} onchange="this.form.submit()">
                                            <label class="custom-control-label font-weight-bold text-dark" for="has_predefined_options_test">
                                                Enable Predefined Selection
                                            </label>
                                            <div class="text-muted small">Show dropdown instead of free text during result entry.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="allow_custom_text_test" name="allow_custom_text" value="1" {{ $test->allow_custom_text ? 'checked' : '' }} onchange="this.form.submit()">
                                            <label class="custom-control-label font-weight-bold text-dark" for="allow_custom_text_test">
                                                Allow Custom Text Fallback
                                            </label>
                                            <div class="text-muted small">Allow technicians to select "[Other / Custom Text]" if needed.</div>
                                        </div>
                                    </div>
                                    <div class="col-md-2 text-right">
                                        <button type="submit" class="btn btn-outline-primary btn-sm">Save Config</button>
                                    </div>
                                </div>
                            </form>
                            @endcan

                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th style="width: 50px;">#</th>
                                            <th>Result Option</th>
                                            <th>Status</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="test-options-list-body" class="sortable-options">
                                        @forelse($test->resultOptions as $index => $opt)
                                            <tr data-id="{{ $opt->id }}">
                                                <td class="option-drag-handle text-muted" style="cursor: move;"><i class="fas fa-grip-vertical"></i></td>
                                                <td class="option-index font-weight-bold">{{ $index + 1 }}</td>
                                                <td><strong>{{ $opt->option_label ?: $opt->option_value }}</strong></td>
                                                <td>
                                                    <form action="{{ route('tests.options.toggle', $opt->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none" title="Click to toggle status">
                                                            <span class="badge badge-pill badge-{{ $opt->is_active ? 'success' : 'secondary' }}-soft">
                                                                {{ $opt->is_active ? '● Active' : '○ Inactive' }}
                                                            </span>
                                                        </button>
                                                    </form>
                                                </td>
                                                <td class="text-right">
                                                    @can('settings.edit')
                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditOptionModal({!! json_encode($opt) !!})'>
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <form action="{{ route('tests.options.destroy', $opt->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Delete result option \'{{ $opt->option_label }}\'? Historical results with this value will remain intact.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-light btn-custom text-danger">
                                                                <i class="fas fa-trash-alt"></i> Delete
                                                            </button>
                                                        </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">
                                                    <i class="fas fa-list-ul fa-2x mb-2 text-muted opacity-50 d-block"></i>
                                                    No predefined result options configured yet for this test.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                <!-- Parameters Tab -->
                <div class="tab-pane fade" id="parameters" role="tabpanel" aria-labelledby="parameters-tab">
                    
                    @if($test->test_type === 'parameterized')
                        <!-- Sections Management List -->
                        <div class="card shadow-sm border-0 mb-4">
                            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                    <i class="fas fa-folder mr-2"></i> Report Sections Configuration
                                </h6>
                                @can('settings.edit')
                                    <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddSectionModal()">
                                        <i class="fas fa-plus mr-1"></i> Add Section
                                    </button>
                                @endcan
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-custom table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th style="width: 50px;"></th>
                                                <th style="width: 50px;">#</th>
                                                <th>Section Name</th>
                                                <th>Code</th>
                                                <th>Display Order</th>
                                                <th class="text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="sections-list-body">
                                            @forelse($test->reportSections as $index => $sec)
                                                <tr data-id="{{ $sec->id }}">
                                                    <td class="section-drag-handle text-muted" style="cursor: move;">
                                                        <i class="fas fa-grip-vertical"></i>
                                                    </td>
                                                    <td class="section-index font-weight-bold">{{ $index + 1 }}</td>
                                                    <td><strong>{{ $sec->name }}</strong></td>
                                                    <td><code>{{ $sec->code }}</code></td>
                                                    <td>{{ $sec->display_order }}</td>
                                                    <td class="text-right">
                                                        @can('settings.edit')
                                                            <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick="openEditSectionModal({{ json_encode($sec) }})">
                                                                <i class="fas fa-edit"></i> Edit
                                                            </button>
                                                            <form action="{{ route('tests.delete-section', $sec->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Are you sure you want to delete this section? Parameters in this section will become ungrouped.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-light btn-custom text-danger">
                                                                    <i class="fas fa-trash text-danger"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-muted">No report sections created yet.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Parameters List (Grouped) -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-list-ol mr-2"></i> Parameters Configuration
                            </h6>
                            @if($test->test_type === 'parameterized')
                                @can('settings.edit')
                                    <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddParameterDrawer()">
                                        <i class="fas fa-plus mr-1"></i> Add Parameter
                                    </button>
                                @endcan
                            @endif
                        </div>
                        <div class="card-body {{ in_array($test->test_type, ['single', 'manual_external']) ? 'py-5 text-center' : 'p-3' }}">
                            @if($test->test_type === 'manual_external')
                                <div class="text-muted">
                                    <i class="fas fa-file-medical-alt fa-3x mb-3 text-info"></i>
                                    <h5 class="font-weight-bold text-dark">Manual / External Test</h5>
                                    <p class="mb-0">This test is performed manually or externally (e.g. Imaging, Culture, Biopsy). Parameter mapping is not applicable.</p>
                                </div>
                            @elseif($test->test_type === 'single')
                                <div class="text-muted">
                                    <i class="fas fa-info-circle fa-3x mb-3 text-info"></i>
                                    <h5 class="font-weight-bold text-dark">Single Test</h5>
                                    <p class="mb-0">This test produces one direct result. No parameters are required.</p>
                                </div>
                            @else
                                <!-- Loop over sections and display their parameters -->
                                @php
                                    $hasParameters = $test->parameters->isNotEmpty();
                                @endphp
                                @if(!$hasParameters)
                                    <div class="text-center py-5 text-muted">
                                        <i class="fas fa-list fa-3x mb-3 text-light"></i>
                                        <p class="mb-0">No parameters mapped to this test yet. Click "Add Parameter" to configure.</p>
                                    </div>
                                @else
                                    @foreach($test->reportSections as $sec)
                                        @php
                                            $secParams = $test->parameters->where('report_section_id', $sec->id)->sortBy('sort_order');
                                        @endphp
                                        <div class="mb-4">
                                            <div class="bg-light p-2 mb-2 font-weight-bold text-dark border-left border-primary d-flex justify-content-between align-items-center">
                                                <span><i class="fas fa-folder-open mr-2 text-primary"></i> {{ $sec->name }}</span>
                                                <span class="badge badge-secondary">Section Order: {{ $sec->display_order }}</span>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-custom table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 50px;"></th>
                                                            <th style="width: 50px;">#</th>
                                                            <th>Parameter Name</th>
                                                            <th>Result Type</th>
                                                            <th>Unit</th>
                                                            <th>Status</th>
                                                            <th class="text-right">Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="sortable-parameters" id="parameters-list-body-sec-{{ $sec->id }}">
                                                        @forelse($secParams as $index => $param)
                                                            <tr data-id="{{ $param->id }}">
                                                                <td class="drag-handle text-muted" style="cursor: move;"><i class="fas fa-grip-vertical"></i></td>
                                                                <td class="index-num font-weight-bold">{{ $index + 1 }}</td>
                                                                <td>
                                                                    <strong>{{ $param->parameter_name }}</strong>
                                                                    @php
                                                                        $pCalc = $test->calculators->firstWhere('target_parameter_id', $param->id);
                                                                    @endphp
                                                                    @if($pCalc && $pCalc->is_active)
                                                                        <span class="badge badge-info-soft ml-1 font-weight-bold" title="Auto-Calculated: {{ $pCalc->display_expression }}">
                                                                            <i class="fas fa-calculator mr-1"></i> Auto-Calculated
                                                                        </span>
                                                                    @elseif($pCalc)
                                                                        <span class="badge badge-warning-soft ml-1" title="Formula Inactive: {{ $pCalc->display_expression }}">
                                                                            <i class="fas fa-calculator mr-1"></i> Formula Inactive
                                                                        </span>
                                                                    @else
                                                                        <span class="badge badge-light-soft text-muted ml-1" title="Manually entered by technician">
                                                                            <i class="fas fa-keyboard mr-1"></i> Manual
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-light-soft text-uppercase">{{ $param->result_type }}</span>
                                                                    @if($param->result_type === 'text' && ($param->has_predefined_options || ($param->parameter_test_id && $param->parameterTest && $param->parameterTest->has_predefined_options)))
                                                                        @php $pOptCount = $param->getActiveOptions()->count(); @endphp
                                                                        <span class="badge badge-primary-soft ml-1" title="{{ $pOptCount }} active predefined option(s)">
                                                                            <i class="fas fa-list-check mr-1"></i> {{ $pOptCount }} opts
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td class="font-weight-bold">{{ $param->unit ?: '—' }}</td>
                                                                <td><span class="badge badge-pill badge-{{ $param->is_active ? 'success' : 'danger' }}-soft">{{ $param->is_active ? 'Active' : 'Inactive' }}</span></td>
                                                                <td class="text-right">
                                                                    @can('settings.edit')
                                                                        @if($param->result_type === 'text')
                                                                            <button type="button" class="btn btn-sm btn-light btn-custom text-info mr-1" onclick='openParamOptionsModal({!! json_encode($param) !!}, {!! json_encode($param->resultOptions) !!}, {!! json_encode($param->parameter_test_id && $param->parameterTest ? $param->parameterTest->activeResultOptions : []) !!})' title="Configure Predefined Options">
                                                                                <i class="fas fa-list-check mr-1"></i> Options
                                                                            </button>
                                                                        @endif
                                                                        <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditParameterDrawer({!! json_encode($param) !!})'>
                                                                            <i class="fas fa-edit"></i> Edit
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-danger" onclick="confirmRemoveParameter({{ $param->id }})">
                                                                            <i class="fas fa-trash-alt mr-1"></i> Remove
                                                                        </button>
                                                                    @endcan
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="7" class="text-center py-3 text-muted small">No parameters inside this section.</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach

                                    <!-- Ungrouped parameters -->
                                    @php
                                        $ungroupedParams = $test->parameters->whereNull('report_section_id')->sortBy('sort_order');
                                    @endphp
                                    @if($ungroupedParams->isNotEmpty() || $test->reportSections->isEmpty())
                                        <div class="mb-4">
                                            <div class="bg-light p-2 mb-2 font-weight-bold text-dark border-left border-secondary">
                                                <i class="fas fa-list mr-2 text-secondary"></i> Ungrouped Parameters
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-custom table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 50px;"></th>
                                                            <th style="width: 50px;">#</th>
                                                            <th>Parameter Name</th>
                                                            <th>Result Type</th>
                                                            <th>Unit</th>
                                                            <th>Status</th>
                                                            <th class="text-right">Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="sortable-parameters" id="parameters-list-body-ungrouped">
                                                        @foreach($ungroupedParams as $index => $param)
                                                            <tr data-id="{{ $param->id }}">
                                                                <td class="drag-handle text-muted" style="cursor: move;"><i class="fas fa-grip-vertical"></i></td>
                                                                <td class="index-num font-weight-bold">{{ $index + 1 }}</td>
                                                                <td>
                                                                    <strong>{{ $param->parameter_name }}</strong>
                                                                    @php
                                                                        $pCalc = $test->calculators->firstWhere('target_parameter_id', $param->id);
                                                                    @endphp
                                                                    @if($pCalc && $pCalc->is_active)
                                                                        <span class="badge badge-info-soft ml-1 font-weight-bold" title="Auto-Calculated: {{ $pCalc->display_expression }}">
                                                                            <i class="fas fa-calculator mr-1"></i> Auto-Calculated
                                                                        </span>
                                                                    @elseif($pCalc)
                                                                        <span class="badge badge-warning-soft ml-1" title="Formula Inactive: {{ $pCalc->display_expression }}">
                                                                            <i class="fas fa-calculator mr-1"></i> Formula Inactive
                                                                        </span>
                                                                    @else
                                                                        <span class="badge badge-light-soft text-muted ml-1" title="Manually entered by technician">
                                                                            <i class="fas fa-keyboard mr-1"></i> Manual
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-light-soft text-uppercase">{{ $param->result_type }}</span>
                                                                    @if($param->result_type === 'text' && ($param->has_predefined_options || ($param->parameter_test_id && $param->parameterTest && $param->parameterTest->has_predefined_options)))
                                                                        @php $pOptCount = $param->getActiveOptions()->count(); @endphp
                                                                        <span class="badge badge-primary-soft ml-1" title="{{ $pOptCount }} active predefined option(s)">
                                                                            <i class="fas fa-list-check mr-1"></i> {{ $pOptCount }} opts
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td class="font-weight-bold">{{ $param->unit ?: '—' }}</td>
                                                                <td><span class="badge badge-pill badge-{{ $param->is_active ? 'success' : 'danger' }}-soft">{{ $param->is_active ? 'Active' : 'Inactive' }}</span></td>
                                                                <td class="text-right">
                                                                    @can('settings.edit')
                                                                        @if($param->result_type === 'text')
                                                                            <button type="button" class="btn btn-sm btn-light btn-custom text-info mr-1" onclick='openParamOptionsModal({!! json_encode($param) !!}, {!! json_encode($param->resultOptions) !!}, {!! json_encode($param->parameter_test_id && $param->parameterTest ? $param->parameterTest->activeResultOptions : []) !!})' title="Manage Predefined Options">
                                                                                <i class="fas fa-list-check mr-1"></i> Options
                                                                            </button>
                                                                        @endif
                                                                        <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditParameterDrawer({!! json_encode($param) !!})'>
                                                                            <i class="fas fa-edit"></i> Edit
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-danger" onclick="confirmRemoveParameter({{ $param->id }})">
                                                                            <i class="fas fa-trash-alt mr-1"></i> Remove
                                                                        </button>
                                                                    @endcan
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            @endif
                        </div>
                    </div>

                    <!-- CALCULATED PARAMETERS & FORMULAS SECTION -->
                    @if($test->test_type === 'parameterized')
                        <div class="card shadow-sm border-0 mt-4">
                            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                        <i class="fas fa-calculator mr-2"></i> Calculated Parameters & Formulas
                                        <span class="badge badge-primary ml-2">{{ $test->calculators->count() }}</span>
                                    </h6>
                                    <small class="text-muted">Database-driven clinical calculations, decimal precision, and chained formula dependencies.</small>
                                </div>
                                @can('settings.edit')
                                    <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddCalculatorDrawer()">
                                        <i class="fas fa-plus mr-1"></i> Add Calculator
                                    </button>
                                @endcan
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-custom table-hover mb-0" id="calculatorsTable">
                                        <thead>
                                            <tr>
                                                <th style="width: 50px;">#</th>
                                                <th>Target Parameter</th>
                                                <th>Calculation Formula</th>
                                                <th>Source Parameters</th>
                                                <th>Decimal Precision</th>
                                                <th>Calculation Status</th>
                                                <th class="text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="calculators-list-body">
                                            @forelse($test->calculators as $index => $calc)
                                                <tr data-calc-id="{{ $calc->id }}">
                                                    <td class="font-weight-bold text-muted">{{ $index + 1 }}</td>
                                                    <td>
                                                        <div class="font-weight-bold text-dark">{{ $calc->targetParameter->parameter_name ?? '—' }}</div>
                                                        <small class="text-muted">Unit: <strong class="text-dark">{{ $calc->targetParameter->unit ?: '—' }}</strong></small>
                                                    </td>
                                                    <td>
                                                        <code class="p-1 px-2 rounded bg-light border text-primary font-weight-bold" style="font-size: 0.9rem;">
                                                            {{ $calc->display_expression }}
                                                        </code>
                                                        <div class="text-xs text-muted mt-1">Priority: {{ $calc->calculation_priority }} &bull; v{{ $calc->version }}</div>
                                                    </td>
                                                    <td>
                                                        @foreach($calc->sources as $source)
                                                            <span class="badge badge-light border text-dark mb-1">
                                                                <i class="fas fa-tag mr-1 text-info"></i>{{ $source->sourceParameter->parameter_name ?? "Param #{$source->source_parameter_id}" }}
                                                            </span>
                                                        @endforeach
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light-soft font-weight-bold">
                                                            {{ $calc->decimal_precision }} Decimals ({{ str_replace('_', ' ', ucfirst($calc->rounding_mode)) }})
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-pill badge-{{ $calc->is_active ? 'success' : 'secondary' }}-soft">
                                                            <i class="fas fa-circle mr-1" style="font-size: 0.5rem;"></i> {{ $calc->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                    <td class="text-right text-nowrap">
                                                        <!-- Test Formula -->
                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-info mr-1" title="Test Formula Simulation" onclick='openTestFormulaModal({!! json_encode($calc) !!})'>
                                                            <i class="fas fa-vial"></i> Test
                                                        </button>
                                                        <!-- Dependencies -->
                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-secondary mr-1" title="View Dependencies" onclick="viewCalculatorDependencies({{ $calc->id }})">
                                                            <i class="fas fa-project-diagram"></i>
                                                        </button>
                                                        <!-- Version History -->
                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-secondary mr-1" title="View Formula History" onclick="viewCalculatorHistory({{ $calc->id }})">
                                                            <i class="fas fa-history"></i>
                                                        </button>
                                                        @can('settings.edit')
                                                            <!-- Edit -->
                                                            <button type="button" class="btn btn-sm btn-light btn-custom text-primary mr-1" title="Edit Calculator" onclick='openEditCalculatorDrawer({!! json_encode($calc) !!})'>
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <!-- Toggle Active -->
                                                            <form action="{{ route('calculators.toggle', [$test->id, $calc->id]) }}" method="POST" class="d-inline-block">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-light btn-custom text-{{ $calc->is_active ? 'warning' : 'success' }} mr-1" title="{{ $calc->is_active ? 'Deactivate' : 'Activate' }}">
                                                                    <i class="fas fa-{{ $calc->is_active ? 'toggle-on' : 'toggle-off' }}"></i>
                                                                </button>
                                                            </form>
                                                            <!-- Delete -->
                                                            <form action="{{ route('calculators.destroy', [$test->id, $calc->id]) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Are you sure you want to delete this calculator? This will also remove formula version history.');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-light btn-custom text-danger" title="Delete Calculator">
                                                                    <i class="fas fa-trash-alt"></i>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center py-4 text-muted">
                                                        <i class="fas fa-calculator fa-2x mb-2 text-muted opacity-50 d-block"></i>
                                                        No automated calculators configured yet for this test.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Reference Ranges Tab -->
                @if($test->report_type === 'matrix')
                <!-- Matrix Columns Tab -->
                <div class="tab-pane fade" id="matrix" role="tabpanel" aria-labelledby="matrix-tab">

                    <!-- Antigen Rows (Parameters) -->
                    <div class="card shadow-sm border-0 mb-4">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-microscope mr-2"></i> Antigens / Row Labels
                            </h6>
                            @can('settings.edit')
                                <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddParameterDrawer()">
                                    <i class="fas fa-plus mr-1"></i> Add Antigen
                                </button>
                            @endcan
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;"></th>
                                            <th style="width:50px;">#</th>
                                            <th>Antigen / Row Name</th>
                                            <th>Status</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="sortable-parameters" id="parameters-list-body-matrix">
                                        @forelse($test->parameters->sortBy('sort_order') as $idx => $param)
                                            <tr data-id="{{ $param->id }}">
                                                <td class="drag-handle text-muted" style="cursor:move;"><i class="fas fa-grip-vertical"></i></td>
                                                <td class="index-num font-weight-bold">{{ $idx + 1 }}</td>
                                                <td><strong>{{ $param->parameter_name }}</strong></td>
                                                <td><span class="badge badge-pill badge-{{ $param->is_active ? 'success' : 'danger' }}-soft">{{ $param->is_active ? 'Active' : 'Inactive' }}</span></td>
                                                <td class="text-right">
                                                    @can('settings.edit')
                                                        <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditParameterDrawer({!! json_encode($param) !!})'>
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-light btn-custom text-danger" onclick="confirmRemoveParameter({{ $param->id }})">
                                                            <i class="fas fa-trash-alt mr-1"></i> Remove
                                                        </button>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center py-4 text-muted">No antigens configured yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Dilution Ratio Columns (MatrixColumns) -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-columns mr-2"></i> Dilution Ratio Columns
                            </h6>
                            @can('settings.edit')
                                <button type="button" class="btn btn-primary btn-sm btn-custom px-3" onclick="openAddColModal()">
                                    <i class="fas fa-plus mr-1"></i> Add Dilution
                                </button>
                            @endcan
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;"></th>
                                            <th style="width:50px;">#</th>
                                            <th>Dilution / Column Header</th>
                                            <th>Display Order</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="matrix-cols-body">
                                        @forelse($test->matrixColumns as $cidx => $col)
                                            <tr data-id="{{ $col->id }}">
                                                <td class="col-drag-handle text-muted" style="cursor:move;"><i class="fas fa-grip-vertical"></i></td>
                                                <td class="col-index font-weight-bold">{{ $cidx + 1 }}</td>
                                                <td><strong>{{ $col->header_name }}</strong></td>
                                                <td>{{ $col->display_order }}</td>
                                                <td class="text-right">
                                                    @can('settings.edit')
                                                        <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditColModal({!! json_encode($col) !!})'>
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <form action="{{ route('tests.delete-matrix-column', $col->id) }}" method="POST" class="d-inline-block" onsubmit="return confirm('Delete this dilution column? Existing result data will be dissociated.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-light btn-custom text-danger"><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    @endcan
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center py-4 text-muted">No dilution columns configured yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <div class="tab-pane fade" id="ranges" role="tabpanel" aria-labelledby="ranges-tab">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                                <i class="fas fa-heartbeat mr-2"></i> Reference Range Configurations
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            @if($test->test_type === 'manual_external')
                                <div class="p-5 text-center text-muted">
                                    <i class="fas fa-heartbeat fa-3x mb-3 text-secondary"></i>
                                    <h5 class="font-weight-bold text-dark">No Reference Ranges Required</h5>
                                    <p class="mb-0">Reference ranges and critical thresholds are not applicable for manual or external diagnostic reports.</p>
                                </div>
                            @elseif($test->test_type === 'single')
                                <div class="border-bottom p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <div>
                                            <h6 class="font-weight-bold text-dark mb-0">{{ $test->test_name }}</h6>
                                            <span class="text-muted small">Result Type: <strong class="text-uppercase">{{ $test->result_type ?: 'numeric' }}</strong> @if($test->unit) | Unit: <strong>{{ $test->unit }}</strong> @endif</span>
                                        </div>
                                        @can('settings.edit')
                                            <button class="btn btn-sm btn-outline-primary btn-custom" onclick='openRangeModal({ id: "test-{{ $test->id }}", parameter_name: @json($test->test_name), result_type: "{{ $test->result_type ?: 'numeric' }}", unit: @json($test->unit ?? ''), auto_interpretation_enabled: {{ ($test->auto_interpretation_enabled ?? true) ? 'true' : 'false' }}, ranges: @json($test->referenceRanges) })'>
                                                <i class="fas fa-plus mr-1"></i> Configure Range
                                            </button>
                                        @endcan
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm mb-0 bg-light" style="font-size: 0.9rem;">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Gender</th>
                                                    <th>Age Group / Category</th>
                                                    <th>Age Min (Years)</th>
                                                    <th>Age Max (Years)</th>
                                                    <th class="text-center">Reference Range</th>
                                                    <th class="text-center">Critical Low</th>
                                                    <th class="text-center">Critical High</th>
                                                    @can('settings.edit')
                                                        <th class="text-right" style="width: 90px;">Actions</th>
                                                    @endcan
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($test->referenceRanges as $range)
                                                    <tr>
                                                        <td class="text-uppercase font-weight-bold">{{ $range->gender }}</td>
                                                        <td>{{ $range->age_group_label ?: '—' }}</td>
                                                        <td>{{ $range->age_min !== null ? $range->age_min : 'Any' }}</td>
                                                        <td>{{ $range->age_max !== null ? $range->age_max : 'Any' }}</td>
                                                        <td class="text-center text-success font-weight-bold">{{ $range->formatted_range }}</td>
                                                        <td class="text-center text-danger font-weight-bold">{{ $range->critical_low !== null ? floatval($range->critical_low) : '—' }}</td>
                                                        <td class="text-center text-danger font-weight-bold">{{ $range->critical_high !== null ? floatval($range->critical_high) : '—' }}</td>
                                                        @can('settings.edit')
                                                            <td class="text-right text-nowrap">
                                                                <button type="button" class="btn btn-xs btn-outline-info mr-1" onclick='editRangeModal({ id: "test-{{ $test->id }}", parameter_name: @json($test->test_name), result_type: "{{ $test->result_type ?: 'numeric' }}", unit: @json($test->unit ?? ''), auto_interpretation_enabled: {{ ($test->auto_interpretation_enabled ?? true) ? 'true' : 'false' }}, ranges: @json($test->referenceRanges) }, @json($range))' title="Edit Range">
                                                                    <i class="fas fa-edit"></i>
                                                                </button>
                                                                <form action="{{ route('tests.delete-range', $range->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this reference range?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete Range">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        @endcan
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="@can('settings.edit') 8 @else 7 @endcan" class="text-center py-3 text-muted small">No ranges configured. Fallback range applies.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @else
                                @forelse($test->parameters as $param)
                                    <div class="border-bottom p-4">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h6 class="font-weight-bold text-dark mb-0">{{ $param->parameter_name }}</h6>
                                                <span class="text-muted small">
                                                    Result Type: <strong class="text-uppercase">{{ $param->result_type }}</strong> 
                                                    @if($param->unit) | Unit: <strong>{{ $param->unit }}</strong> @endif
                                                    @if($param->parameter_test_id)
                                                        <span class="badge badge-info-soft ml-2"><i class="fas fa-link mr-1"></i> Reusable Test</span>
                                                    @endif
                                                </span>
                                            </div>
                                            @can('settings.edit')
                                                @if($param->parameter_test_id)
                                                    <button class="btn btn-sm btn-outline-primary btn-custom" onclick='openRangeModal({ id: "test-{{ $param->parameter_test_id }}", parameter_name: @json($param->parameter_name), result_type: "{{ $param->result_type }}", unit: @json($param->unit ?? ''), auto_interpretation_enabled: {{ ($param->parameterTest?->auto_interpretation_enabled ?? true) ? 'true' : 'false' }}, ranges: @json($param->ranges) })'>
                                                        <i class="fas fa-plus mr-1"></i> Configure Range
                                                    </button>
                                                @else
                                                    <button class="btn btn-sm btn-outline-primary btn-custom" onclick='openRangeModal(@json($param->loadMissing("referenceRanges")))'>
                                                        <i class="fas fa-plus mr-1"></i> Configure Range
                                                    </button>
                                                @endif
                                            @endcan
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-bordered table-sm mb-0 bg-light" style="font-size: 0.9rem;">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Gender</th>
                                                        <th>Age Group / Category</th>
                                                        <th>Age Min (Years)</th>
                                                        <th>Age Max (Years)</th>
                                                        <th class="text-center">Reference Range</th>
                                                        <th class="text-center">Critical Low</th>
                                                        <th class="text-center">Critical High</th>
                                                        @can('settings.edit')
                                                            <th class="text-right" style="width: 90px;">Actions</th>
                                                        @endcan
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($param->ranges as $range)
                                                        <tr>
                                                            <td class="text-uppercase font-weight-bold">{{ $range->gender }}</td>
                                                            <td>{{ $range->age_group_label ?: '—' }}</td>
                                                            <td>{{ $range->age_min !== null ? $range->age_min : 'Any' }}</td>
                                                            <td>{{ $range->age_max !== null ? $range->age_max : 'Any' }}</td>
                                                            <td class="text-center text-success font-weight-bold">{{ $range->formatted_range }}</td>
                                                            <td class="text-center text-danger font-weight-bold">{{ $range->critical_low !== null ? floatval($range->critical_low) : '—' }}</td>
                                                            <td class="text-center text-danger font-weight-bold">{{ $range->critical_high !== null ? floatval($range->critical_high) : '—' }}</td>
                                                            @can('settings.edit')
                                                                <td class="text-right text-nowrap">
                                                                    @php
                                                                        $paramModalArg = $param->parameter_test_id
                                                                            ? ['id' => 'test-' . $param->parameter_test_id, 'parameter_name' => $param->parameter_name, 'result_type' => $param->result_type, 'unit' => $param->unit, 'auto_interpretation_enabled' => (bool)($param->parameterTest?->auto_interpretation_enabled ?? true), 'ranges' => $param->ranges]
                                                                            : ['id' => $param->id, 'parameter_name' => $param->parameter_name, 'result_type' => $param->result_type, 'unit' => $param->unit, 'auto_interpretation_enabled' => (bool)($param->auto_interpretation_enabled ?? true), 'ranges' => $param->ranges];
                                                                    @endphp
                                                                    <button type="button" class="btn btn-xs btn-outline-info mr-1" onclick='editRangeModal(@json($paramModalArg), @json($range))' title="Edit Range">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <form action="{{ route('tests.delete-range', $range->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this reference range?');">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete Range">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                </td>
                                                            @endcan
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="@can('settings.edit') 8 @else 7 @endcan" class="text-center py-3 text-muted small">No ranges configured. Fallback range applies.</td>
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
                            @endif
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

            <!-- Parameter Source Select -->
            <div class="form-group" id="parameter_source_group">
                <label class="text-white-50 small font-weight-bold">Parameter Source</label>
                <select id="parameter_source" class="form-control bg-dark border-secondary text-white">
                    <option value="custom">Custom Parameter</option>
                    <option value="test">Existing Reusable Test</option>
                </select>
            </div>

            <!-- Existing Test Selector -->
            <div class="form-group" id="existing_test_group" style="display: none;">
                <label class="text-white-50 small font-weight-bold">Search Existing Test *</label>
                <div class="position-relative">
                    <input type="text" id="existing_test_search" class="form-control bg-dark border-secondary text-white" placeholder="Type name or code (e.g. TSH)..." autocomplete="off">
                    
                    <!-- Search Results Container -->
                    <div id="test_search_results" class="list-group mt-1 border border-secondary shadow" style="max-height: 220px; overflow-y: auto; display: none; background: #1e293b; z-index: 1000; position: absolute; width: 100%;"></div>
                </div>

                <!-- Selected Tests Container (Multi-select list) -->
                <div id="selected_tests_container" class="mt-3" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-white-50 small font-weight-bold mb-0">
                            Selected Tests (<span id="selected_tests_count">0</span>)
                        </label>
                        <button type="button" class="btn btn-link btn-sm text-danger p-0 font-weight-bold text-decoration-none" style="font-size: 0.75rem;" onclick="clearAllSelectedTests()">
                            Clear All
                        </button>
                    </div>
                    <div id="selected_tests_list" class="d-flex flex-column" style="max-height: 220px; overflow-y: auto; gap: 6px;"></div>
                </div>

                <!-- Hidden inputs container for batch form serialization -->
                <div id="selected_tests_inputs"></div>
                <input type="hidden" name="parameter_test_id" id="param_test_id">
            </div>

            <!-- Custom Parameter Fields -->
            <div id="custom_parameter_fields">
                <div class="form-group">
                    <label class="text-white-50 small font-weight-bold">Parameter Name *</label>
                    <input type="text" name="parameter_name" id="param_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Hemoglobin">
                </div>

                <div class="form-group">
                    <label class="text-white-50 small font-weight-bold">Result Type *</label>
                    <select name="result_type" id="param_type" class="form-control bg-dark border-secondary text-white">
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
            </div>

            <!-- Report Section Selection -->
            <div class="form-group" id="report_section_group">
                <label class="text-white-50 small font-weight-bold">Report Section</label>
                <select name="report_section_id" id="param_section_id" class="form-control bg-dark border-secondary text-white">
                    <option value="">None (Ungrouped)</option>
                    @foreach($test->reportSections as $sec)
                        <option value="{{ $sec->id }}">{{ $sec->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4 border-top border-secondary pt-3 d-flex justify-content-between">
                <button type="button" class="btn btn-secondary btn-sm px-3" onclick="closeParameterDrawer()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4" id="drawerSubmitBtn">Save & Next</button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== SLIDE-OVER DRAWER FOR CALCULATOR BUILDER ==================== -->
<div class="drawer-backdrop" id="calcDrawerBackdrop" onclick="closeCalculatorDrawer()"></div>
<div class="drawer drawer-wide" id="calculatorDrawer">
    <div class="p-4 d-flex justify-content-between align-items-center border-bottom border-secondary">
        <div>
            <h5 class="m-0 font-weight-bold text-white" id="calcDrawerTitle">
                <i class="fas fa-calculator mr-2 text-primary"></i> Add Calculator
            </h5>
            <small class="text-white-50">Build and validate database-driven calculation formula</small>
        </div>
        <button type="button" class="close text-white" onclick="closeCalculatorDrawer()">&times;</button>
    </div>
    <div class="p-4">
        <form id="calculatorForm" method="POST" action="{{ route('calculators.store', $test->id) }}">
            @csrf
            <input type="hidden" name="_method" id="calcFormMethod" value="POST">
            <input type="hidden" name="calculator_id" id="calc_id" value="">

            <!-- Calculator Name -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Calculator Name *</label>
                <input type="text" name="name" id="calc_name" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Indirect Bilirubin" required>
            </div>

            <!-- Laboratory Test (Read-only) -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Laboratory Test</label>
                <input type="text" class="form-control bg-dark border-secondary text-white-50" value="{{ $test->test_name }} ({{ $test->test_code }})" readonly>
            </div>

            <!-- Target Parameter -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Target Parameter (To Calculate) *</label>
                <select name="target_parameter_id" id="calc_target_param" class="form-control bg-dark border-secondary text-white" required onchange="onTargetParamChanged()">
                    <option value="">-- Select Target Parameter --</option>
                    @foreach($test->parameters as $p)
                        <option value="{{ $p->id }}" data-name="{{ $p->parameter_name }}" data-unit="{{ $p->unit }}">
                            {{ $p->parameter_name }} ({{ $p->unit ?: 'no unit' }})
                        </option>
                    @endforeach
                </select>
                <small class="text-muted d-block mt-1">Select the parameter whose value will be computed automatically by this formula.</small>
            </div>

            <!-- Source Parameter Insertion -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold d-flex justify-content-between align-items-center">
                    <span>Source Parameters (Click to Insert)</span>
                    <span class="badge badge-secondary text-xs">{{ $test->parameters->count() }} parameters</span>
                </label>
                <div class="p-2 bg-dark rounded border border-secondary" style="max-height: 120px; overflow-y: auto;">
                    @foreach($test->parameters as $p)
                        <button type="button" class="btn btn-outline-info btn-xs mr-1 mb-1 font-weight-bold"
                                onclick="insertFormulaToken('[PARAM:{{ $p->id }}]', '{{ addslashes($p->parameter_name) }}')">
                            <i class="fas fa-plus-circle mr-1"></i> {{ $p->parameter_name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Operator and Function Keypad -->
            <div class="form-group mb-2">
                <label class="text-white-50 small font-weight-bold">Operators & Approved Functions</label>
                <div class="d-flex flex-wrap gap-1 mb-1">
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(' + ')">+</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(' - ')">−</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(' * ')">×</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(' / ')">÷</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken('(')">(</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(')')">)</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(' ^ ')">^</button>
                    <button type="button" class="btn btn-secondary btn-sm px-2 font-weight-bold" onclick="insertFormulaToken(', ')">,</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('ROUND(', '', true)">ROUND(x, d)</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('ABS(', '', true)">ABS(x)</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('SQRT(', '', true)">SQRT(x)</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('MIN(', '', true)">MIN(a, b)</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('MAX(', '', true)">MAX(a, b)</button>
                    <button type="button" class="btn btn-dark btn-sm px-2 border-secondary font-weight-bold text-info" onclick="insertFormulaToken('POW(', '', true)">POW(b, e)</button>
                    <button type="button" class="btn btn-outline-danger btn-sm px-2 ml-auto" onclick="clearFormulaExpression()" title="Clear formula">Clear</button>
                </div>
            </div>

            <!-- Formula Expression Editor -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Formula Definition (Expression) *</label>
                <textarea name="formula_expression" id="calc_formula_expression" rows="3" class="form-control bg-dark border-secondary text-white font-monospace" placeholder="e.g. [PARAM:36] - [PARAM:37]" required oninput="onFormulaInputChanged()"></textarea>
                <small class="text-muted d-block mt-1">Stores stable parameter IDs: <code>[PARAM:id]</code>. Never relies on volatile parameter display names.</small>
            </div>

            <!-- Live Formula Preview -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Live Formula Preview</label>
                <div id="calc_formula_preview" class="p-2 rounded bg-dark border border-secondary text-success font-weight-bold" style="min-height: 40px; word-break: break-all;">
                    <span class="text-muted font-italic font-weight-normal">Formula preview will appear here as you construct...</span>
                </div>
                <div id="calc_validation_alert" class="mt-2 text-xs" style="display: none;"></div>
            </div>

            <!-- Precision, Rounding & Priority Grid -->
            <div class="row">
                <div class="col-6">
                    <div class="form-group mb-3">
                        <label class="text-white-50 small font-weight-bold">Decimal Precision</label>
                        <input type="number" name="decimal_precision" id="calc_precision" class="form-control bg-dark border-secondary text-white" min="0" max="6" value="2" required>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group mb-3">
                        <label class="text-white-50 small font-weight-bold">Rounding Mode</label>
                        <select name="rounding_mode" id="calc_rounding" class="form-control bg-dark border-secondary text-white">
                            <option value="half_up">Half Up (Standard)</option>
                            <option value="half_even">Half Even (Bankers)</option>
                            <option value="floor">Floor (Truncate down)</option>
                            <option value="ceil">Ceil (Round up)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="form-group mb-3">
                        <label class="text-white-50 small font-weight-bold">Priority Order</label>
                        <input type="number" name="calculation_priority" id="calc_priority" class="form-control bg-dark border-secondary text-white" min="1" max="100" value="1" required>
                        <small class="text-muted d-block">Lower numbers run first (e.g. 1 before 2 for chained formulas).</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group mb-3">
                        <label class="text-white-50 small font-weight-bold d-block">Status</label>
                        <div class="custom-control custom-switch mt-2">
                            <input type="checkbox" name="is_active" class="custom-control-input" id="calc_is_active" value="1" checked>
                            <label class="custom-control-label text-white" for="calc_is_active">Enable Automatic Calculation</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Change Summary (Only shown when editing) -->
            <div class="form-group mb-3" id="calc_change_summary_group" style="display: none;">
                <label class="text-white-50 small font-weight-bold">Change Reason / Audit Summary</label>
                <input type="text" name="change_summary" id="calc_change_summary" class="form-control bg-dark border-secondary text-white" placeholder="e.g. Updated formula to reflect revised clinical reference guidelines">
            </div>

            <!-- Description -->
            <div class="form-group mb-3">
                <label class="text-white-50 small font-weight-bold">Clinical Notes / Literature Reference</label>
                <textarea name="description" id="calc_description" rows="2" class="form-control bg-dark border-secondary text-white" placeholder="Optional notes for pathologist or administrative review..."></textarea>
            </div>

            <!-- Drawer Action Buttons -->
            <div class="mt-4 border-top border-secondary pt-3 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-outline-info btn-sm px-3" onclick="testCurrentDrawerFormula()">
                    <i class="fas fa-vial mr-1"></i> Test Formula
                </button>
                <div>
                    <button type="button" class="btn btn-secondary btn-sm px-3 mr-2" onclick="closeCalculatorDrawer()">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold" id="calcDrawerSubmitBtn">Save Calculator</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL: TEST FORMULA SIMULATION ==================== -->
<div class="modal fade" id="testFormulaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-vial mr-2"></i> Test Calculator Formula Simulation
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted text-xs text-uppercase font-weight-bold">Target Parameter</span>
                            <h6 class="font-weight-bold text-dark mb-0" id="testModalTargetName">—</h6>
                        </div>
                        <div class="text-right">
                            <span class="text-muted text-xs text-uppercase font-weight-bold">Settings</span>
                            <div class="text-sm font-weight-bold text-dark" id="testModalSettingsSummary">—</div>
                        </div>
                    </div>
                    <hr class="my-2">
                    <div>
                        <span class="text-muted text-xs text-uppercase font-weight-bold">Formula</span>
                        <div class="font-monospace text-primary font-weight-bold mt-1" id="testModalFormulaDisplay">—</div>
                    </div>
                </div>

                <div class="card shadow-sm border mb-3">
                    <div class="card-header bg-light py-2">
                        <h6 class="m-0 font-weight-bold text-dark text-sm">
                            <i class="fas fa-keyboard mr-1 text-primary"></i> Simulation Sample Values
                        </h6>
                    </div>
                    <div class="card-body p-3">
                        <p class="text-muted small mb-3">Enter sample numeric inputs to test calculation output, precision, rounding, and edge cases (e.g. division by zero).</p>
                        <form id="testFormulaInputsForm">
                            <div class="row" id="testFormulaInputsContainer">
                                <!-- Dynamically populated parameter input fields -->
                            </div>
                        </form>
                        <div class="text-right mt-2">
                            <button type="button" class="btn btn-info btn-sm px-4 font-weight-bold" id="btnExecuteSimulation" onclick="executeFormulaSimulation()">
                                <i class="fas fa-play mr-1"></i> Run Calculation Test
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Simulation Output Box -->
                <div id="testSimulationResultBox" style="display: none;">
                    <div class="card border-0 shadow-sm" id="testResultCard">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="font-weight-bold text-uppercase text-xs" id="testResultStatusBadge">Result Status</span>
                                <span class="text-xs text-muted" id="testTimestamp">Just now</span>
                            </div>
                            <div class="d-flex align-items-baseline">
                                <div class="display-4 font-weight-bold mr-3" id="testResultValueDisplay">0.00</div>
                                <div class="text-muted font-weight-bold" id="testResultUnitDisplay">unit</div>
                            </div>
                            <div id="testResultErrorAlert" class="alert alert-danger py-2 px-3 mt-2 text-sm" style="display: none;"></div>
                            <div class="mt-2 text-xs text-muted" id="testResultDetails"></div>
                        </div>
                    </div>
                </div>

                <div class="alert alert-secondary py-2 px-3 mb-0 text-xs text-muted">
                    <i class="fas fa-shield-alt mr-1 text-info"></i> Simulation only: No clinical records, patient orders, or released diagnostic reports will be modified.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL: FORMULA DEPENDENCIES ==================== -->
<div class="modal fade" id="dependenciesModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-project-diagram mr-2 text-primary"></i> Parameter Dependencies
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4" id="dependenciesModalBody">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p class="mt-2 mb-0">Loading dependency hierarchy...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ==================== MODAL: FORMULA VERSION HISTORY ==================== -->
<div class="modal fade" id="formulaHistoryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-history mr-2 text-primary"></i> Formula Version History & Provenance
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4" id="formulaHistoryModalBody">
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p class="mt-2 mb-0">Loading formula version audit history...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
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
            <input type="hidden" name="range_id" id="range_id" value="">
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
                                <select name="gender" id="range_gender" class="form-control" required>
                                    <option value="all">All / Unspecified</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Min Age (Years)</label>
                                <input type="number" name="age_min" id="range_age_min" class="form-control" placeholder="0 (Leave empty for any)">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="font-weight-bold">Max Age (Years)</label>
                                <input type="number" name="age_max" id="range_age_max" class="form-control" placeholder="120 (Leave empty for any)">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="font-weight-bold">Custom Age Group / Category Label <span class="text-muted font-weight-normal">(Optional)</span></label>
                                <input type="text" name="age_group_label" id="range_age_group_label" class="form-control" placeholder="e.g. 20–24 years, Premenopausal (&lt;50 years), Postmenopausal (&gt;50 years), PCOS">
                                <small class="text-muted">Displays this custom label on diagnostic reports (e.g. clinical stages or specific age brackets).</small>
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
                                    <option value="interpretation">Interpretation Range</option>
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

                    <div id="range_group_interpretation" style="display: none;" class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                            <div>
                                <label class="font-weight-bold text-primary mb-0">Interpretation Intervals</label>
                                <small class="text-muted d-block">Configure bounded or open-ended numerical intervals (e.g. &ge;4 to &lt;6: Excellent).</small>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 10px;">
                                <div class="custom-control custom-switch mb-0">
                                    <input type="hidden" name="auto_interpretation_enabled" value="0">
                                    <input type="checkbox" class="custom-control-input" id="range_auto_interpretation" name="auto_interpretation_enabled" value="1" checked>
                                    <label class="custom-control-label small font-weight-bold" for="range_auto_interpretation">Enable Automatic Interpretation</label>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddInterpRow">
                                    <i class="fas fa-plus mr-1"></i> Add Interpretation Range
                                </button>
                            </div>
                        </div>

                        <div id="interp_replace_ids_container"></div>

                        <div class="table-responsive border rounded">
                            <table class="table table-sm mb-0" style="font-size: 0.85rem;">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width: 14%;">Min Value</th>
                                        <th style="width: 10%;">Min Op</th>
                                        <th style="width: 14%;">Max Value</th>
                                        <th style="width: 10%;">Max Op</th>
                                        <th style="width: 28%;">Interpretation Label <span class="text-danger">*</span></th>
                                        <th style="width: 16%;">Clinical Flag (Opt.)</th>
                                        <th style="width: 8%;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="interp_rows_body"></tbody>
                            </table>
                        </div>

                        <div id="interp_validation_box" class="mt-2" style="display: none;"></div>

                        <div class="row mt-3">
                            <div class="col-md-6">
                                <div class="border rounded p-2 bg-light h-100">
                                    <div class="small font-weight-bold text-dark mb-1"><i class="fas fa-file-pdf text-danger mr-1"></i> Live Report Preview (Reference Range Column)</div>
                                    <div id="interp_pdf_preview" class="bg-white border rounded p-2" style="font-size: 9.5px; line-height: 1.3; min-height: 54px; color: #000;">—</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded p-2 bg-light h-100">
                                    <div class="small font-weight-bold text-dark mb-1"><i class="fas fa-vial text-primary mr-1"></i> Numerical Result Simulator</div>
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="number" step="0.001" id="interp_sim_input" class="form-control" placeholder="Enter sample value (e.g. 5.4)">
                                        <div class="input-group-append">
                                            <span class="input-group-text" id="interp_sim_unit">Unit</span>
                                        </div>
                                    </div>
                                    <div id="interp_sim_output" class="small text-muted">Enter a numeric value above to test interval matching.</div>
                                </div>
                            </div>
                        </div>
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

<!-- ==================== REPORT SECTION CONFIGURATION MODAL ==================== -->
<div class="modal fade" id="sectionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="sectionForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="sectionFormMethod" value="POST">
            <div class="modal-content border-0 shadow" style="border-radius: 0.5rem;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="sectionModalTitle">Add Report Section</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Section Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="sec_name" class="form-control" placeholder="e.g. PHYSICAL EXAMINATION" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Section Code</label>
                        <input type="text" name="code" id="sec_code" class="form-control" placeholder="e.g. PHYSICAL (Optional)">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Display Order</label>
                        <input type="number" name="display_order" id="sec_display_order" class="form-control" placeholder="e.g. 1" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-custom" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-custom" id="sectionSubmitBtn">Save Section</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MATRIX COLUMN MODAL ==================== -->
<div class="modal fade" id="matrixColModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="matrixColForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="matrixColFormMethod" value="POST">
            <div class="modal-content border-0 shadow" style="border-radius: 0.5rem;">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="matrixColModalTitle">Add Dilution Column</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Column Header <span class="text-danger">*</span></label>
                        <input type="text" name="header_name" id="col_header_name" class="form-control" placeholder="e.g. 1:20" required>
                        <small class="text-muted">The dilution ratio label shown as a column header in the result matrix.</small>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Display Order</label>
                        <input type="number" name="display_order" id="col_display_order" class="form-control" placeholder="e.g. 1" min="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-custom" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary btn-custom">Save Column</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== REMOVE PARAMETER CONFIRMATION MODAL ==================== -->
<div class="modal fade" id="removeParameterModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 420px;">
        <form id="removeParameterForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="modal-content border-0 shadow" style="border-radius: 0.5rem;">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 text-danger">
                        <i class="fas fa-exclamation-circle fa-3x"></i>
                    </div>
                    <h5 class="font-weight-bold text-dark mb-2">Remove Parameter?</h5>
                    <p class="text-muted mb-4" style="font-size: 0.95rem;">
                        Are you sure you want to remove this parameter from this test?
                    </p>
                    <div class="d-flex justify-content-center">
                        <button type="button" class="btn btn-secondary btn-custom px-4 mr-2" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger btn-custom px-4 font-weight-bold" id="confirmRemoveParamBtn">Remove</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== ADD / EDIT RESULT OPTION MODAL ==================== -->
<div class="modal fade" id="addEditOptionModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="optionForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_method" id="optionFormMethod" value="POST">
            <input type="hidden" name="test_id" id="option_test_id" value="">
            <input type="hidden" name="test_parameter_id" id="option_test_parameter_id" value="">
            
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold text-dark" id="optionModalTitle">Add Predefined Result Option</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Result Option <span class="text-danger">*</span></label>
                        <input type="text" name="result_option" id="modal_result_option" class="form-control" placeholder="e.g. Negative, Positive, Reactive, Non-Reactive" required>
                        <small class="text-muted">The predefined option shown in the dropdown and stored for lab reports.</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Sort Order</label>
                                <input type="number" name="sort_order" id="modal_option_sort_order" class="form-control" placeholder="0">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold">Status</label>
                                <div class="custom-control custom-switch mt-2">
                                    <input type="checkbox" class="custom-control-input" id="modal_option_is_active" name="is_active" value="1" checked>
                                    <label class="custom-control-label" for="modal_option_is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-custom" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-custom" id="optionModalSubmitBtn">
                        <i class="fas fa-save mr-1"></i> Save Option
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== PARAMETER PREDEFINED OPTIONS MANAGEMENT MODAL ==================== -->
<div class="modal fade" id="paramOptionsModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-list-check text-primary mr-2"></i> Predefined Result Options
                    </h5>
                    <span class="text-muted small" id="paramOptionsModalSubtitle">Parameter Name</span>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <!-- Parameter config switch form -->
                <form id="paramConfigForm" method="POST" action="" class="mb-4 p-3 bg-light rounded border">
                    @csrf
                    <div class="row align-items-center">
                        <div class="col-md-5">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="param_has_predefined" name="has_predefined_options" value="1">
                                <label class="custom-control-label font-weight-bold text-dark" for="param_has_predefined">
                                    Enable Predefined Dropdown
                                </label>
                                <div class="text-muted small">Show dropdown instead of free text.</div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="param_allow_custom" name="allow_custom_text" value="1">
                                <label class="custom-control-label font-weight-bold text-dark" for="param_allow_custom">
                                    Allow Custom Text Fallback
                                </label>
                                <div class="text-muted small">Permits "[Other / Custom Text]" entry.</div>
                            </div>
                        </div>
                        <div class="col-md-2 text-right">
                            <button type="submit" class="btn btn-outline-primary btn-sm">Save Config</button>
                        </div>
                    </div>
                </form>

                <div id="param_inherited_notice" class="alert alert-info border-0 mb-3" style="display: none;">
                    <i class="fas fa-info-circle mr-1"></i>
                    <span id="param_inherited_notice_text">This parameter currently inherits options from its reusable test.</span>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="font-weight-bold text-dark m-0">Configured Options for this Parameter</h6>
                    <button type="button" class="btn btn-primary btn-sm btn-custom" id="paramAddOptionBtn">
                        <i class="fas fa-plus mr-1"></i> Add Parameter Option
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover mb-0 text-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Result Option</th>
                                <th style="width: 100px;">Status</th>
                                <th style="width: 140px;" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="param_options_table_body">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-custom" data-dismiss="modal">Close</button>
            </div>
        </div>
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
    .drawer-wide {
        width: 520px;
        right: -540px;
        max-width: 95vw;
    }
    .drawer-wide.open {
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
    .btn-xs {
        padding: 0.2rem 0.45rem;
        font-size: 0.75rem;
        line-height: 1.2;
        border-radius: 0.25rem;
    }
    .font-monospace {
        font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace !important;
    }
</style>

<!-- Load SortableJS from CDN to implement drag-and-drop parameter reordering -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<script>
    // Selected reusable tests state for multi-selection
    let selectedReusableTests = [];

    function renderSelectedReusableTests() {
        const container = $('#selected_tests_container');
        const list = $('#selected_tests_list');
        const inputs = $('#selected_tests_inputs');
        const countSpan = $('#selected_tests_count');
        const fallbackSingleInput = $('#param_test_id');

        list.empty();
        inputs.empty();
        fallbackSingleInput.val('');

        countSpan.text(selectedReusableTests.length);

        if (selectedReusableTests.length === 0) {
            container.hide();
            return;
        }

        container.show();

        selectedReusableTests.forEach(function(test) {
            // Add hidden input for batch parameter_test_ids[]
            inputs.append(`<input type="hidden" name="parameter_test_ids[]" value="${test.id}">`);

            // Render list item chip/card
            const item = $(`
                <div class="p-2 rounded border border-secondary d-flex justify-content-between align-items-center" style="background: rgba(30, 41, 59, 0.9); font-size: 0.85rem;">
                    <div class="text-truncate mr-2">
                        <span class="font-weight-bold text-white">${test.test_name}</span>
                        <span class="badge badge-secondary ml-1">${test.test_code}</span>
                        <div class="text-muted small">${test.dept_name || ''}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-circle" style="line-height: 1.4; font-size: 0.85rem;" title="Remove test">
                        &times;
                    </button>
                </div>
            `);

            item.find('button').on('click', function(e) {
                e.preventDefault();
                removeSelectedReusableTest(test.id);
            });

            list.append(item);
        });

        // Set fallback single parameter_test_id to first item for backward compat
        if (selectedReusableTests.length > 0) {
            fallbackSingleInput.val(selectedReusableTests[0].id);
        }
    }

    function addSelectedReusableTest(test) {
        if (selectedReusableTests.some(t => t.id == test.id)) {
            return;
        }
        selectedReusableTests.push(test);
        renderSelectedReusableTests();
    }

    function removeSelectedReusableTest(testId) {
        selectedReusableTests = selectedReusableTests.filter(t => t.id != testId);
        renderSelectedReusableTests();
    }

    function clearAllSelectedTests() {
        selectedReusableTests = [];
        renderSelectedReusableTests();
    }

    // Slide-over drawer actions
    function triggerParameterSourceChange() {
        const source = document.getElementById('parameter_source').value;
        if (source === 'test') {
            document.getElementById('existing_test_group').style.display = 'block';
            document.getElementById('custom_parameter_fields').style.display = 'none';
            document.getElementById('param_name').removeAttribute('required');
            document.getElementById('param_type').removeAttribute('required');
            setTimeout(() => {
                const searchEl = document.getElementById('existing_test_search');
                if (searchEl) searchEl.focus();
            }, 100);
        } else {
            document.getElementById('existing_test_group').style.display = 'none';
            document.getElementById('custom_parameter_fields').style.display = 'block';
            document.getElementById('param_name').setAttribute('required', 'required');
            document.getElementById('param_type').setAttribute('required', 'required');
        }
    }

    function openAddSectionModal() {
        document.getElementById('sectionModalTitle').innerText = 'Add Report Section';
        document.getElementById('sectionForm').action = "{{ route('tests.add-section', $test->id) }}";
        document.getElementById('sectionFormMethod').value = 'POST';
        document.getElementById('sec_name').value = '';
        document.getElementById('sec_code').value = '';
        document.getElementById('sec_display_order').value = '';
        $('#sectionModal').modal('show');
    }

    function openEditSectionModal(sec) {
        document.getElementById('sectionModalTitle').innerText = 'Edit Report Section';
        let url = "{{ route('tests.update-section', ':id') }}".replace(':id', sec.id);
        document.getElementById('sectionForm').action = url;
        document.getElementById('sectionFormMethod').value = 'PUT';
        document.getElementById('sec_name').value = sec.name;
        document.getElementById('sec_code').value = sec.code || '';
        document.getElementById('sec_display_order').value = sec.display_order;
        $('#sectionModal').modal('show');
    }

    function openAddParameterDrawer() {
        document.getElementById('drawerTitle').innerText = 'Add Parameter';
        document.getElementById('parameterForm').action = "{{ route('tests.add-parameter', $test->id) }}";
        document.getElementById('parameterFormMethod').value = 'POST';
        document.getElementById('drawerSubmitBtn').innerText = 'Save & Next';

        // Reset toggles
        document.getElementById('parameter_source_group').style.display = 'block';
        document.getElementById('parameter_source').value = 'custom';
        triggerParameterSourceChange();

        // Clear values
        document.getElementById('param_name').value = '';
        document.getElementById('param_type').value = 'numeric';
        document.getElementById('param_unit').value = '';
        document.getElementById('param_section_id').value = '';
        document.getElementById('existing_test_search').value = '';
        document.getElementById('test_search_results').style.display = 'none';
        
        clearAllSelectedTests();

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

        // Hide toggle source when editing
        document.getElementById('parameter_source_group').style.display = 'none';
        document.getElementById('existing_test_group').style.display = 'none';
        document.getElementById('custom_parameter_fields').style.display = 'block';

        // Set inputs
        document.getElementById('param_name').value = param.parameter_name;
        document.getElementById('param_type').value = param.result_type;
        document.getElementById('param_unit').value = param.unit || '';
        document.getElementById('param_section_id').value = param.report_section_id || '';
        
        clearAllSelectedTests();

        document.getElementById('parameterDrawer').classList.add('open');
        document.getElementById('drawerBackdrop').classList.add('open');
    }

    function closeParameterDrawer() {
        document.getElementById('parameterDrawer').classList.remove('open');
        document.getElementById('drawerBackdrop').classList.remove('open');
    }

    function confirmRemoveParameter(paramId) {
        let url = "{{ route('tests.delete-parameter', ':id') }}".replace(':id', paramId);
        document.getElementById('removeParameterForm').action = url;
        $('#removeParameterModal').modal('show');
    }

    // Modal popup configs for Reference Ranges
    window._activeRangeParam = null;

    function buildInterpRowHtml(idx, row) {
        row = row || {};
        const minVal = (row.normal_min !== null && row.normal_min !== undefined && row.normal_min !== '') ? parseFloat(row.normal_min) : '';
        const maxVal = (row.normal_max !== null && row.normal_max !== undefined && row.normal_max !== '') ? parseFloat(row.normal_max) : '';
        const minOp = row.min_operator || '>=';
        const maxOp = row.max_operator || '<=';
        const label = row.interpretation_label || '';
        const flag = row.interpretation_flag || '';

        return `<tr class="interp-row">
            <td><input type="number" step="0.001" name="interpretations[${idx}][normal_min]" class="form-control form-control-sm interp-min interp-input" value="${minVal}" placeholder="Open"></td>
            <td>
                <select name="interpretations[${idx}][min_operator]" class="form-control form-control-sm interp-min-op interp-input">
                    <option value=">=" ${minOp === '>=' ? 'selected' : ''}>&ge;</option>
                    <option value=">" ${minOp === '>' ? 'selected' : ''}>&gt;</option>
                </select>
            </td>
            <td><input type="number" step="0.001" name="interpretations[${idx}][normal_max]" class="form-control form-control-sm interp-max interp-input" value="${maxVal}" placeholder="Open"></td>
            <td>
                <select name="interpretations[${idx}][max_operator]" class="form-control form-control-sm interp-max-op interp-input">
                    <option value="<=" ${maxOp === '<=' ? 'selected' : ''}>&le;</option>
                    <option value="<" ${maxOp === '<' ? 'selected' : ''}>&lt;</option>
                </select>
            </td>
            <td><input type="text" name="interpretations[${idx}][interpretation_label]" class="form-control form-control-sm interp-label interp-input" value="${$('<div>').text(label).html()}" placeholder="e.g. Excellent"></td>
            <td>
                <select name="interpretations[${idx}][interpretation_flag]" class="form-control form-control-sm interp-flag interp-input">
                    <option value="" ${flag === '' ? 'selected' : ''}>None</option>
                    <option value="normal" ${flag === 'normal' ? 'selected' : ''}>Normal</option>
                    <option value="low" ${flag === 'low' ? 'selected' : ''}>Low</option>
                    <option value="high" ${flag === 'high' ? 'selected' : ''}>High</option>
                    <option value="critical_low" ${flag === 'critical_low' ? 'selected' : ''}>Critical Low</option>
                    <option value="critical_high" ${flag === 'critical_high' ? 'selected' : ''}>Critical High</option>
                    <option value="abnormal" ${flag === 'abnormal' ? 'selected' : ''}>Abnormal</option>
                </select>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-xs btn-outline-danger btn-remove-interp" title="Delete Row"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    }

    function reindexInterpRows() {
        $('#interp_rows_body tr.interp-row').each(function(idx) {
            $(this).find('.interp-min').attr('name', `interpretations[${idx}][normal_min]`);
            $(this).find('.interp-min-op').attr('name', `interpretations[${idx}][min_operator]`);
            $(this).find('.interp-max').attr('name', `interpretations[${idx}][normal_max]`);
            $(this).find('.interp-max-op').attr('name', `interpretations[${idx}][max_operator]`);
            $(this).find('.interp-label').attr('name', `interpretations[${idx}][interpretation_label]`);
            $(this).find('.interp-flag').attr('name', `interpretations[${idx}][interpretation_flag]`);
        });
    }

    function collectInterpRowsFromDom() {
        const rows = [];
        $('#interp_rows_body tr.interp-row').each(function() {
            const minStr = $(this).find('.interp-min').val();
            const maxStr = $(this).find('.interp-max').val();
            rows.push({
                normal_min: minStr !== '' ? parseFloat(minStr) : null,
                min_operator: $(this).find('.interp-min-op').val() || '>=',
                normal_max: maxStr !== '' ? parseFloat(maxStr) : null,
                max_operator: $(this).find('.interp-max-op').val() || '<=',
                interpretation_label: ($(this).find('.interp-label').val() || '').trim(),
                interpretation_flag: $(this).find('.interp-flag').val() || '',
            });
        });
        return rows;
    }

    function formatInterpLineJs(r) {
        const hasMin = r.normal_min !== null && !isNaN(r.normal_min);
        const hasMax = r.normal_max !== null && !isNaN(r.normal_max);
        const minSym = r.min_operator === '>' ? '>' : '≥';
        const maxSym = r.max_operator === '<' ? '<' : '≤';
        let part = 'Any';
        if (hasMin && hasMax) part = `${minSym}${r.normal_min} to ${maxSym}${r.normal_max}`;
        else if (hasMin) part = `${minSym}${r.normal_min}`;
        else if (hasMax) part = `${maxSym}${r.normal_max}`;
        return r.interpretation_label ? `${part}: ${r.interpretation_label}` : part;
    }

    function interpIntervalsOverlapJs(a, b) {
        let lVal = null, lInc = true;
        if (a.normal_min !== null && b.normal_min !== null) {
            if (a.normal_min > b.normal_min) { lVal = a.normal_min; lInc = a.min_operator === '>='; }
            else if (b.normal_min > a.normal_min) { lVal = b.normal_min; lInc = b.min_operator === '>='; }
            else { lVal = a.normal_min; lInc = (a.min_operator === '>=') && (b.min_operator === '>='); }
        } else if (a.normal_min !== null) { lVal = a.normal_min; lInc = a.min_operator === '>='; }
        else if (b.normal_min !== null) { lVal = b.normal_min; lInc = b.min_operator === '>='; }

        let uVal = null, uInc = true;
        if (a.normal_max !== null && b.normal_max !== null) {
            if (a.normal_max < b.normal_max) { uVal = a.normal_max; uInc = a.max_operator === '<='; }
            else if (b.normal_max < a.normal_max) { uVal = b.normal_max; uInc = b.max_operator === '<='; }
            else { uVal = a.normal_max; uInc = (a.max_operator === '<=') && (b.max_operator === '<='); }
        } else if (a.normal_max !== null) { uVal = a.normal_max; uInc = a.max_operator === '<='; }
        else if (b.normal_max !== null) { uVal = b.normal_max; uInc = b.max_operator === '<='; }

        if (lVal === null || uVal === null) return true;
        if (lVal < uVal) return true;
        if (lVal === uVal) return lInc && uInc;
        return false;
    }

    function refreshInterpPreviewAndValidation() {
        const rows = collectInterpRowsFromDom();
        const errors = [];
        const warnings = [];

        if (rows.length === 0) {
            errors.push('Add at least one interpretation range row.');
        }

        rows.forEach((r, idx) => {
            const num = idx + 1;
            if (!r.interpretation_label) errors.push(`Row #${num}: Interpretation label is required.`);
            if (r.normal_min === null && r.normal_max === null) errors.push(`Row #${num}: Specify at least a minimum or maximum value.`);
            if (r.normal_min !== null && r.normal_max !== null) {
                if (r.normal_min > r.normal_max) errors.push(`Row #${num}: Minimum value cannot exceed maximum value.`);
                else if (r.normal_min === r.normal_max && !(r.min_operator === '>=' && r.max_operator === '<=')) {
                    errors.push(`Row #${num}: Equal bounds require ≥ and ≤ operators.`);
                }
            }
        });

        if (errors.length === 0) {
            for (let i = 0; i < rows.length; i++) {
                for (let j = i + 1; j < rows.length; j++) {
                    if (interpIntervalsOverlapJs(rows[i], rows[j])) {
                        errors.push(`Overlapping intervals between Row #${i + 1} (${formatInterpLineJs(rows[i])}) and Row #${j + 1} (${formatInterpLineJs(rows[j])}).`);
                    }
                }
            }
        }

        if (errors.length === 0 && rows.length > 0) {
            const sorted = [...rows].sort((a, b) => {
                if (a.normal_min === null && b.normal_min === null) return 0;
                if (a.normal_min === null) return -1;
                if (b.normal_min === null) return 1;
                return a.normal_min - b.normal_min;
            });
            if (sorted[0].normal_min !== null) {
                warnings.push(`Uncovered lower interval: values ${sorted[0].min_operator === '>=' ? '< ' : '≤ '}${sorted[0].normal_min} have no interpretation.`);
            }
            for (let i = 0; i < sorted.length - 1; i++) {
                const c = sorted[i], n = sorted[i + 1];
                if (c.normal_max !== null && n.normal_min !== null) {
                    if (c.normal_max < n.normal_min) {
                        warnings.push(`Uncovered gap between ${c.normal_max} and ${n.normal_min}.`);
                    } else if (c.normal_max === n.normal_min && c.max_operator === '<' && n.min_operator === '>') {
                        warnings.push(`Uncovered boundary value: exact value ${c.normal_max} is not covered.`);
                    }
                }
            }
            const last = sorted[sorted.length - 1];
            if (last.normal_max !== null) {
                warnings.push(`Uncovered upper interval: values ${last.max_operator === '<=' ? '> ' : '≥ '}${last.normal_max} have no interpretation.`);
            }
        }

        const $vbox = $('#interp_validation_box');
        if (errors.length > 0) {
            $vbox.html('<div class="alert alert-danger py-1 px-2 mb-0 small"><ul class="mb-0 pl-3">' + errors.map(e => `<li>${$('<div>').text(e).html()}</li>`).join('') + '</ul></div>').show();
        } else if (warnings.length > 0) {
            $vbox.html('<div class="alert alert-warning py-1 px-2 mb-0 small"><ul class="mb-0 pl-3">' + warnings.map(w => `<li>${$('<div>').text(w).html()}</li>`).join('') + '</ul></div>').show();
        } else {
            $vbox.hide().empty();
        }

        // Live Report Preview
        const previewLines = rows.map(r => $('<div>').text(formatInterpLineJs(r)).html());
        $('#interp_pdf_preview').html(previewLines.length ? previewLines.join('<br>') : '—');

        // Numerical Result Simulator
        const simRaw = $('#interp_sim_input').val();
        const $simOut = $('#interp_sim_output');
        if (simRaw === '' || isNaN(simRaw)) {
            $simOut.html('<span class="text-muted">Enter a numeric value above to test interval matching.</span>');
        } else if (!$('#range_auto_interpretation').is(':checked')) {
            $simOut.html('<span class="text-secondary">Automatic interpretation is disabled for this test/parameter.</span>');
        } else {
            const val = parseFloat(simRaw);
            const matched = rows.filter(r => {
                if (r.normal_min !== null && !(r.min_operator === '>' ? val > r.normal_min : val >= r.normal_min)) return false;
                if (r.normal_max !== null && !(r.max_operator === '<' ? val < r.normal_max : val <= r.normal_max)) return false;
                return r.normal_min !== null || r.normal_max !== null;
            });
            if (matched.length === 0) {
                $simOut.html('<span class="text-warning font-weight-bold">No configured interpretation range matches this value.</span>');
            } else if (matched.length > 1) {
                $simOut.html('<span class="text-danger font-weight-bold">Conflict: Multiple ranges match (' + matched.map(m => $('<div>').text(m.interpretation_label).html()).join(', ') + ').</span>');
            } else {
                const m = matched[0];
                const flagNote = m.interpretation_flag ? ` <span class="badge badge-info ml-1">Flag: ${m.interpretation_flag}</span>` : '';
                $simOut.html('<span class="text-success font-weight-bold">Matched: ' + $('<div>').text(m.interpretation_label).html() + '</span>' + flagNote);
            }
        }
        return errors;
    }

    function openRangeModal(param) {
        window._activeRangeParam = param;
        document.getElementById('rangeModalTitle').innerText = 'Configure Reference Range: ' + param.parameter_name;
        let url = "{{ route('tests.save-range', ':paramId') }}".replace(':paramId', param.id);
        document.getElementById('rangeForm').action = url;

        // Reset fields
        document.getElementById('range_id').value = '';
        $('#interp_replace_ids_container').empty();
        document.getElementById('range_age_group_label').value = '';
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
        $('#range_auto_interpretation').prop('checked', param.auto_interpretation_enabled !== false);
        $('#interp_sim_unit').text(param.unit || 'Unit');
        $('#interp_sim_input').val('');
        $('#interp_rows_body').html(buildInterpRowHtml(0, { min_operator: '>=', max_operator: '<' }));

        // Trigger change to update visibility
        $('#range_ref_type').trigger('change');

        $('#rangeModal').modal('show');
    }

    function editRangeModal(param, range) {
        window._activeRangeParam = param;
        document.getElementById('rangeModalTitle').innerText = 'Edit Reference Range: ' + param.parameter_name;
        let url = "{{ route('tests.save-range', ':paramId') }}".replace(':paramId', param.id);
        document.getElementById('rangeForm').action = url;

        // Set values
        document.getElementById('range_id').value = range.id || '';
        $('#interp_replace_ids_container').empty();
        document.getElementById('range_gender').value = range.gender || 'all';
        document.getElementById('range_age_group_label').value = range.age_group_label || '';
        document.getElementById('range_age_min').value = (range.age_min !== null && range.age_min !== undefined) ? range.age_min : '';
        document.getElementById('range_age_max').value = (range.age_max !== null && range.age_max !== undefined) ? range.age_max : '';
        $('#range_auto_interpretation').prop('checked', param.auto_interpretation_enabled !== false);
        $('#interp_sim_unit').text(param.unit || 'Unit');
        $('#interp_sim_input').val('');

        const refType = range.reference_type || 'between';
        document.getElementById('range_ref_type').value = refType;

        if (refType === 'interpretation') {
            const allRanges = Array.isArray(param.ranges) ? param.ranges : [];
            const siblingRows = allRanges.filter(r =>
                r.reference_type === 'interpretation' &&
                (r.gender || 'all') === (range.gender || 'all') &&
                (r.age_min ?? null) === (range.age_min ?? null) &&
                (r.age_max ?? null) === (range.age_max ?? null) &&
                (r.age_group_label || '') === (range.age_group_label || '')
            );
            const rowsToRender = siblingRows.length ? siblingRows : [range];
            let html = '';
            let replaceHtml = '';
            rowsToRender.forEach((r, idx) => {
                html += buildInterpRowHtml(idx, r);
                if (r.id) {
                    replaceHtml += `<input type="hidden" name="replace_range_ids[]" value="${r.id}">`;
                }
            });
            $('#interp_rows_body').html(html);
            $('#interp_replace_ids_container').html(replaceHtml);
        } else {
            $('#interp_rows_body').html(buildInterpRowHtml(0, { min_operator: '>=', max_operator: '<' }));
        }
        
        document.getElementById('range_normal_min').value = (range.normal_min !== null && range.normal_min !== undefined) ? parseFloat(range.normal_min) : '';
        document.getElementById('range_normal_max').value = (range.normal_max !== null && range.normal_max !== undefined) ? parseFloat(range.normal_max) : '';
        
        if (refType === 'less_than' || refType === 'less_than_equal') {
            document.getElementById('range_single_value').value = (range.normal_max !== null && range.normal_max !== undefined) ? parseFloat(range.normal_max) : '';
        } else if (refType === 'greater_than' || refType === 'greater_than_equal') {
            document.getElementById('range_single_value').value = (range.normal_min !== null && range.normal_min !== undefined) ? parseFloat(range.normal_min) : '';
        } else {
            document.getElementById('range_single_value').value = '';
        }
        
        document.querySelector('#rangeForm input[name="critical_low"]').value = (range.critical_low !== null && range.critical_low !== undefined) ? parseFloat(range.critical_low) : '';
        document.querySelector('#rangeForm input[name="critical_high"]').value = (range.critical_high !== null && range.critical_high !== undefined) ? parseFloat(range.critical_high) : '';
        document.getElementById('range_text_reference').value = range.text_reference || '';

        // Trigger change to update visibility
        $('#range_ref_type').trigger('change');

        $('#rangeModal').modal('show');
    }

    // Implement Drag-and-Drop parameters sorting via SortableJS
    function initSortable() {
        document.querySelectorAll('.sortable-parameters').forEach(listBody => {
            if (listBody && listBody.children.length > 1) {
                new Sortable(listBody, {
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
        });
    }
    // ===== Matrix Column Modal =====
    function openAddColModal() {
        document.getElementById('matrixColModalTitle').innerText = 'Add Dilution Column';
        document.getElementById('matrixColForm').action = "{{ route('tests.add-matrix-column', $test->id) }}";
        document.getElementById('matrixColFormMethod').value = 'POST';
        document.getElementById('col_header_name').value = '';
        document.getElementById('col_display_order').value = '';
        $('#matrixColModal').modal('show');
    }

    function openEditColModal(col) {
        document.getElementById('matrixColModalTitle').innerText = 'Edit Dilution Column';
        let url = "{{ route('tests.update-matrix-column', ':id') }}".replace(':id', col.id);
        document.getElementById('matrixColForm').action = url;
        document.getElementById('matrixColFormMethod').value = 'PUT';
        document.getElementById('col_header_name').value = col.header_name;
        document.getElementById('col_display_order').value = col.display_order;
        $('#matrixColModal').modal('show');
    }

    function initMatrixColSortable() {
        const colsBody = document.getElementById('matrix-cols-body');
        if (colsBody && colsBody.children.length > 1) {
            new Sortable(colsBody, {
                handle: '.col-drag-handle',
                animation: 150,
                onEnd: function() {
                    let ids = [];
                    Array.from(colsBody.children).forEach(row => {
                        let id = row.getAttribute('data-id');
                        if (id) ids.push(id);
                    });
                    Array.from(colsBody.children).forEach((row, i) => {
                        row.querySelector('.col-index').innerText = i + 1;
                    });
                    fetch("{{ route('tests.reorder-matrix-columns') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ ids: ids })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 })
                                .fire({ icon: 'success', title: 'Column order updated.' });
                        }
                    })
                    .catch(err => console.error(err));
                }
            });
        }
    }

    function initSectionsSortable() {
        const sectionsBody = document.getElementById('sections-list-body');
        if (sectionsBody && sectionsBody.children.length > 1) {
            new Sortable(sectionsBody, {
                handle: '.section-drag-handle',
                animation: 150,
                onEnd: function() {
                    let ids = [];
                    Array.from(sectionsBody.children).forEach(row => {
                        let id = row.getAttribute('data-id');
                        if (id) ids.push(id);
                    });

                    Array.from(sectionsBody.children).forEach((row, i) => {
                        row.querySelector('.section-index').innerText = i + 1;
                    });

                    fetch("{{ route('tests.reorder-sections') }}", {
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
                            const Toast = Swal.mixin({
                                toast: true,
                                position: 'top-end',
                                showConfirmButton: false,
                                timer: 1500,
                                timerProgressBar: true
                            });
                            Toast.fire({
                                icon: 'success',
                                title: 'Sections order updated successfully.'
                            });
                        }
                    })
                    .catch(err => console.error(err));
                }
            });
        }
    }

    function initOptionsSortable() {
        const optionsBody = document.getElementById('test-options-list-body');
        if (optionsBody && optionsBody.children.length > 1) {
            new Sortable(optionsBody, {
                handle: '.option-drag-handle',
                animation: 150,
                onEnd: function() {
                    let ids = [];
                    Array.from(optionsBody.children).forEach(row => {
                        let id = row.getAttribute('data-id');
                        if (id) ids.push(id);
                    });

                    Array.from(optionsBody.children).forEach((row, i) => {
                        let idxEl = row.querySelector('.option-index');
                        if (idxEl) idxEl.innerText = i + 1;
                    });

                    fetch("{{ route('tests.options.reorder') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ ids: ids })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 1500 })
                                .fire({ icon: 'success', title: 'Option order updated.' });
                        }
                    })
                    .catch(err => console.error(err));
                }
            });
        }
    }

    window.openAddOptionModal = function(targetType, targetId) {
        document.getElementById('optionModalTitle').innerText = 'Add Predefined Result Option';
        if (targetType === 'test') {
            document.getElementById('optionForm').action = "{{ route('tests.options.store', ':id') }}".replace(':id', targetId);
            document.getElementById('option_test_id').value = targetId;
            document.getElementById('option_test_parameter_id').value = '';
        } else {
            document.getElementById('optionForm').action = "{{ route('tests.options.store', $test->id) }}";
            document.getElementById('option_test_id').value = '';
            document.getElementById('option_test_parameter_id').value = targetId;
        }
        document.getElementById('optionFormMethod').value = 'POST';
        document.getElementById('modal_result_option').value = '';
        document.getElementById('modal_option_sort_order').value = '';
        document.getElementById('modal_option_is_active').checked = true;
        $('#addEditOptionModal').modal('show');
    };

    window.openEditOptionModal = function(opt) {
        document.getElementById('optionModalTitle').innerText = 'Edit Predefined Result Option';
        let url = "{{ route('tests.options.update', ':id') }}".replace(':id', opt.id);
        document.getElementById('optionForm').action = url;
        document.getElementById('optionFormMethod').value = 'PUT';
        document.getElementById('option_test_id').value = opt.test_id || '';
        document.getElementById('option_test_parameter_id').value = opt.test_parameter_id || '';
        document.getElementById('modal_result_option').value = opt.result_option || opt.option_label || opt.option_value || '';
        document.getElementById('modal_option_sort_order').value = opt.sort_order;
        document.getElementById('modal_option_is_active').checked = !!opt.is_active;
        $('#addEditOptionModal').modal('show');
    };

    window.openParamOptionsModal = function(param, optionsList, inheritedList) {
        document.getElementById('paramOptionsModalSubtitle').innerText = param.parameter_name + ' (Result Type: Text)';
        
        let configUrl = "{{ route('tests.parameters.options.config', ':id') }}".replace(':id', param.id);
        document.getElementById('paramConfigForm').action = configUrl;
        document.getElementById('param_has_predefined').checked = !!param.has_predefined_options;
        document.getElementById('param_allow_custom').checked = param.allow_custom_text !== false && param.allow_custom_text !== 0;

        document.getElementById('paramAddOptionBtn').onclick = function() {
            openAddOptionModal('parameter', param.id);
        };

        const notice = document.getElementById('param_inherited_notice');
        const noticeText = document.getElementById('param_inherited_notice_text');
        const tbody = document.getElementById('param_options_table_body');
        tbody.innerHTML = '';

        if (optionsList && optionsList.length > 0) {
            notice.style.display = 'none';
            optionsList.forEach((opt, idx) => {
                let row = document.createElement('tr');
                row.innerHTML = `
                    <td class="font-weight-bold text-center">${idx + 1}</td>
                    <td><strong>${opt.result_option || opt.option_label || opt.option_value}</strong></td>
                    <td>
                        <span class="badge badge-pill badge-${opt.is_active ? 'success' : 'secondary'}-soft">
                            ${opt.is_active ? '● Active' : '○ Inactive'}
                        </span>
                    </td>
                    <td class="text-right">
                        <button type="button" class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick='openEditOptionModal(${JSON.stringify(opt)})'>
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <form action="{{ url('tests/result-options') }}/${opt.id}" method="POST" class="d-inline-block" onsubmit="return confirm('Delete this option?');">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn btn-sm btn-light btn-custom text-danger">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </td>
                `;
                tbody.appendChild(row);
            });
        } else if (inheritedList && inheritedList.length > 0) {
            notice.style.display = 'block';
            noticeText.innerText = 'This parameter currently inherits active options from its linked reusable test. Adding parameter-specific options below will override inherited options.';
            inheritedList.forEach((opt, idx) => {
                let row = document.createElement('tr');
                row.className = 'table-light text-muted';
                row.innerHTML = `
                    <td class="text-center">${idx + 1}</td>
                    <td><strong>${opt.result_option || opt.option_label || opt.option_value}</strong> <span class="badge badge-secondary ml-1">Inherited</span></td>
                    <td><span class="badge badge-pill badge-success-soft">● Active</span></td>
                    <td class="text-right text-muted small">Inherited from Test</td>
                `;
                tbody.appendChild(row);
            });
        } else {
            notice.style.display = 'none';
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">No predefined options configured yet for this parameter. Click "Add Parameter Option" to create one.</td></tr>';
        }

        $('#paramOptionsModal').modal('show');
    };

    document.addEventListener('DOMContentLoaded', function() {
        initSortable();
        initSectionsSortable();
        initMatrixColSortable();
        initOptionsSortable();

        // Overview edit test type toggle
        const editTestType = $('#edit_test_type');
        const editSingleFields = $('#edit_single_test_fields');
        const editResultType = $('#edit_result_type');

        function toggleEditOverviewFields() {
            if (editTestType.val() === 'single') {
                editSingleFields.show();
                editResultType.prop('required', true);
                if (editResultType.val() === 'text') {
                    $('#predefined_options_card').slideDown(150);
                } else {
                    $('#predefined_options_card').slideUp(150);
                }
            } else {
                editSingleFields.hide();
                editResultType.prop('required', false);
                $('#predefined_options_card').hide();
            }
        }
        if (editTestType.length) {
            editTestType.on('change', toggleEditOverviewFields);
            editResultType.on('change', toggleEditOverviewFields);
            toggleEditOverviewFields();
        }

        // Parameter source selection toggle
        $('#parameter_source').on('change', triggerParameterSourceChange);

        // AJAX search for reusable tests
        const testSearchInput = $('#existing_test_search');
        const testSearchResults = $('#test_search_results');
        
        let searchTimer;
        testSearchInput.on('keyup', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const firstResult = testSearchResults.find('.list-group-item-action').first();
                if (firstResult.length) {
                    firstResult.trigger('click');
                }
                return;
            }

            clearTimeout(searchTimer);
            const query = $(this).val().trim();
            if (query.length < 2) {
                testSearchResults.hide();
                return;
            }

            searchTimer = setTimeout(function() {
                $.ajax({
                    url: "{{ route('tests.search') }}",
                    type: 'GET',
                    data: { q: query },
                    dataType: 'json',
                    success: function(data) {
                        testSearchResults.empty().show();
                        // Filter out current profile test, manual_external tests, and already selected tests
                        const filtered = data.filter(function(t) {
                            if (t.id == "{{ $test->id }}") return false;
                            if (t.test_type === 'manual_external') return false;
                            if (selectedReusableTests.some(sel => sel.id == t.id)) return false;
                            return true;
                        });

                        if (filtered.length === 0) {
                            testSearchResults.append('<div class="list-group-item text-muted text-center py-2" style="font-size: 0.85rem; background: #1e293b;">No matching tests found</div>');
                        } else {
                            filtered.forEach(function(t) {
                                let deptName = t.department ? t.department.name : (t.department_name || '');
                                let item = $('<a href="#" class="list-group-item list-group-item-action text-white py-2 px-3 border-secondary" style="background: #1e293b; font-size: 0.85rem;"></a>');
                                item.html('<strong>' + t.test_name + '</strong> (' + t.test_code + ')<br><span class="text-muted small">' + (deptName ? deptName + ' | ' : '') + (t.result_type || 'numeric') + '</span>');
                                
                                item.on('click', function(e) {
                                    e.preventDefault();
                                    addSelectedReusableTest({
                                        id: t.id,
                                        test_name: t.test_name,
                                        test_code: t.test_code,
                                        dept_name: deptName
                                    });
                                    testSearchResults.hide();
                                    testSearchInput.val('').focus();
                                });

                                testSearchResults.append(item);
                            });
                        }
                    }
                });
            }, 250);
        });

        // Prevent enter key from triggering default form submission in search box
        testSearchInput.on('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });

        // Hide search results when clicking outside
        $(document).on('click', function(e) {
            if (!$(e.target).closest('#existing_test_group').length) {
                testSearchResults.hide();
            }
        });

        // Dynamically toggle reference range input fields visibility
        $('#range_ref_type').on('change', function() {
            const val = $(this).val();
            if (val === 'between') {
                $('#range_group_between').show();
                $('#range_group_single').hide();
                $('#range_group_text').hide();
                $('#range_group_interpretation').hide();
            } else if (val === 'text') {
                $('#range_group_between').hide();
                $('#range_group_single').hide();
                $('#range_group_text').show();
                $('#range_group_interpretation').hide();
            } else if (val === 'interpretation') {
                $('#range_group_between').hide();
                $('#range_group_single').hide();
                $('#range_group_text').hide();
                $('#range_group_interpretation').show();
                refreshInterpPreviewAndValidation();
            } else {
                $('#range_group_between').hide();
                $('#range_group_single').show();
                $('#range_group_text').hide();
                $('#range_group_interpretation').hide();

                if (val === 'less_than' || val === 'less_than_equal') {
                    $('#range_single_label').text('Normal Value (Ceiling)');
                } else {
                    $('#range_single_label').text('Normal Value (Floor)');
                }
            }
        });

        $('#btnAddInterpRow').on('click', function() {
            const nextIdx = $('#interp_rows_body tr.interp-row').length;
            $('#interp_rows_body').append(buildInterpRowHtml(nextIdx, { min_operator: '>=', max_operator: '<' }));
            reindexInterpRows();
            refreshInterpPreviewAndValidation();
        });

        $(document).on('click', '.btn-remove-interp', function() {
            if ($('#interp_rows_body tr.interp-row').length <= 1) {
                alert('At least one interpretation row is required.');
                return;
            }
            $(this).closest('tr.interp-row').remove();
            reindexInterpRows();
            refreshInterpPreviewAndValidation();
        });

        $(document).on('input change', '.interp-input, #interp_sim_input, #range_auto_interpretation', function() {
            if ($('#range_ref_type').val() === 'interpretation') {
                refreshInterpPreviewAndValidation();
            }
        });

        // Intercept range form submit to map single value field or validate interpretation rows before post
        $('#rangeForm').on('submit', function(e) {
            const type = $('#range_ref_type').val();
            if (type === 'interpretation') {
                reindexInterpRows();
                const errs = refreshInterpPreviewAndValidation();
                if (errs.length > 0) {
                    e.preventDefault();
                    return false;
                }
                return true;
            }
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

            const isReusableSource = $('#parameter_source').val() === 'test';
            if (isReusableSource && selectedReusableTests.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Test Selected',
                    text: 'Please search and select at least one test to add.'
                });
                $('#existing_test_search').focus();
                return;
            }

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
                        window.location.reload();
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

        // Intercept Calculator Form submission
        $('#calculatorForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const submitBtn = $('#calcDrawerSubmitBtn');
            const originalBtnText = submitBtn.text();

            submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Saving Calculator...');

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                success: function(res) {
                    submitBtn.prop('disabled', false).text(originalBtnText);
                    if (res.success) {
                        closeCalculatorDrawer();
                        Swal.fire({
                            icon: 'success',
                            title: 'Success',
                            text: res.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).text(originalBtnText);
                    let errMsg = 'Failed to save calculator.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Validation Failed',
                        text: errMsg
                    });
                }
            });
        });
    });

    // ==========================================
    // CALCULATOR BUILDER & FORMULA ENGINE SCRIPTS
    // ==========================================
    const testParametersMap = {
        @foreach($test->parameters as $p)
            {{ $p->id }}: { id: {{ $p->id }}, name: "{{ addslashes($p->parameter_name) }}", unit: "{{ addslashes($p->unit ?? '') }}" },
        @endforeach
    };

    let activeSimulationSources = [];

    function openAddCalculatorDrawer() {
        document.getElementById('calcDrawerTitle').innerHTML = '<i class="fas fa-calculator mr-2 text-primary"></i> Add Calculator';
        document.getElementById('calcDrawerSubmitBtn').innerText = 'Save Calculator';
        document.getElementById('calculatorForm').action = "{{ route('calculators.store', $test->id) }}";
        document.getElementById('calcFormMethod').value = 'POST';
        document.getElementById('calc_id').value = '';
        document.getElementById('calc_name').value = '';
        document.getElementById('calc_target_param').value = '';
        document.getElementById('calc_formula_expression').value = '';
        document.getElementById('calc_precision').value = 2;
        document.getElementById('calc_rounding').value = 'half_up';
        document.getElementById('calc_priority').value = 1;
        document.getElementById('calc_is_active').checked = true;
        document.getElementById('calc_description').value = '';
        document.getElementById('calc_change_summary_group').style.display = 'none';
        document.getElementById('calc_validation_alert').style.display = 'none';

        updateFormulaLivePreview();

        document.getElementById('calculatorDrawer').classList.add('open');
        document.getElementById('calcDrawerBackdrop').classList.add('open');
    }

    function openEditCalculatorDrawer(calc) {
        document.getElementById('calcDrawerTitle').innerHTML = '<i class="fas fa-calculator mr-2 text-primary"></i> Edit Calculator: ' + calc.name;
        document.getElementById('calcDrawerSubmitBtn').innerText = 'Update Calculator';
        document.getElementById('calculatorForm').action = "{{ url('tests/' . $test->id . '/calculators') }}/" + calc.id;
        document.getElementById('calcFormMethod').value = 'PUT';
        document.getElementById('calc_id').value = calc.id;
        document.getElementById('calc_name').value = calc.name;
        document.getElementById('calc_target_param').value = calc.target_parameter_id;
        document.getElementById('calc_formula_expression').value = calc.formula_expression;
        document.getElementById('calc_precision').value = calc.decimal_precision || 2;
        document.getElementById('calc_rounding').value = calc.rounding_mode || 'half_up';
        document.getElementById('calc_priority').value = calc.calculation_priority || 1;
        document.getElementById('calc_is_active').checked = Boolean(calc.is_active);
        document.getElementById('calc_description').value = calc.description || '';
        document.getElementById('calc_change_summary_group').style.display = 'block';
        document.getElementById('calc_change_summary').value = '';
        document.getElementById('calc_validation_alert').style.display = 'none';

        updateFormulaLivePreview();

        document.getElementById('calculatorDrawer').classList.add('open');
        document.getElementById('calcDrawerBackdrop').classList.add('open');
    }

    function closeCalculatorDrawer() {
        document.getElementById('calculatorDrawer').classList.remove('open');
        document.getElementById('calcDrawerBackdrop').classList.remove('open');
    }

    function insertFormulaToken(token, paramName, isFunction) {
        const textarea = document.getElementById('calc_formula_expression');
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const val = textarea.value;

        textarea.value = val.substring(0, start) + token + val.substring(end);
        textarea.focus();
        const nextPos = start + token.length;
        textarea.setSelectionRange(nextPos, nextPos);

        onFormulaInputChanged();
    }

    function clearFormulaExpression() {
        document.getElementById('calc_formula_expression').value = '';
        onFormulaInputChanged();
    }

    function onFormulaInputChanged() {
        updateFormulaLivePreview();
    }

    function onTargetParamChanged() {
        updateFormulaLivePreview();
    }

    function updateFormulaLivePreview() {
        const rawExpr = document.getElementById('calc_formula_expression').value;
        const previewEl = document.getElementById('calc_formula_preview');
        const alertEl = document.getElementById('calc_validation_alert');
        const targetId = parseInt(document.getElementById('calc_target_param').value, 10);

        if (!rawExpr.trim()) {
            previewEl.innerHTML = '<span class="text-muted font-italic font-weight-normal">Formula preview will appear here as you construct...</span>';
            alertEl.style.display = 'none';
            return;
        }

        let hasSelfReference = false;
        const rendered = rawExpr.replace(/\[(?:PARAM|P):(\d+)\]/gi, function(match, idStr) {
            const id = parseInt(idStr, 10);
            if (targetId && id === targetId) {
                hasSelfReference = true;
                return '<span class="badge badge-danger text-white py-1 px-2 mx-1"><i class="fas fa-exclamation-circle mr-1"></i> ' + (testParametersMap[id] ? testParametersMap[id].name : 'Param #' + id) + ' (SELF)</span>';
            }
            if (testParametersMap[id]) {
                return '<span class="badge badge-info text-white py-1 px-2 mx-1"><i class="fas fa-tag mr-1"></i> ' + testParametersMap[id].name + '</span>';
            }
            return '<span class="badge badge-warning text-dark py-1 px-2 mx-1">Param #' + id + '</span>';
        });

        previewEl.innerHTML = rendered;

        if (hasSelfReference) {
            alertEl.className = 'mt-2 text-xs alert alert-danger py-1 px-2';
            alertEl.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Self-reference error: Target parameter cannot reference itself in the formula.';
            alertEl.style.display = 'block';
        } else {
            alertEl.style.display = 'none';
        }
    }

    function testCurrentDrawerFormula() {
        const rawExpr = document.getElementById('calc_formula_expression').value;
        if (!rawExpr.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'No Formula Entered',
                text: 'Please define an expression before running simulation testing.'
            });
            return;
        }

        const targetSelect = document.getElementById('calc_target_param');
        const targetId = targetSelect.value;
        const targetName = targetSelect.options[targetSelect.selectedIndex]?.text || 'Target Parameter';
        const precision = document.getElementById('calc_precision').value || 2;
        const rounding = document.getElementById('calc_rounding').value || 'half_up';

        setupAndOpenTestModal(targetName, rawExpr, precision, rounding, targetId);
    }

    function openTestFormulaModal(calc) {
        setupAndOpenTestModal(
            calc.target_parameter?.parameter_name || ('Param #' + calc.target_parameter_id),
            calc.formula_expression,
            calc.decimal_precision || 2,
            calc.rounding_mode || 'half_up',
            calc.target_parameter_id
        );
    }

    function setupAndOpenTestModal(targetName, formulaExpr, precision, rounding, targetId) {
        document.getElementById('testModalTargetName').innerText = targetName;
        document.getElementById('testModalSettingsSummary').innerText = precision + ' Decimals (' + rounding.replace('_', ' ') + ')';

        // Extract source IDs from formulaExpr
        const sourceIds = [];
        const regex = /\[(?:PARAM|P):(\d+)\]/gi;
        let match;
        while ((match = regex.exec(formulaExpr)) !== null) {
            const id = parseInt(match[1], 10);
            if (!sourceIds.includes(id)) {
                sourceIds.push(id);
            }
        }

        // Render readable formula
        let readable = formulaExpr.replace(/\[(?:PARAM|P):(\d+)\]/gi, function(m, idStr) {
            const id = parseInt(idStr, 10);
            return testParametersMap[id] ? '[' + testParametersMap[id].name + ']' : m;
        });
        document.getElementById('testModalFormulaDisplay').innerText = readable;

        // Render input fields
        const container = document.getElementById('testFormulaInputsContainer');
        container.innerHTML = '';
        activeSimulationSources = sourceIds;

        if (sourceIds.length === 0) {
            container.innerHTML = '<div class="col-12 text-muted">No source parameters found in formula.</div>';
        } else {
            sourceIds.forEach(id => {
                const p = testParametersMap[id];
                const pName = p ? p.name : ('Param #' + id);
                const pUnit = p && p.unit ? p.unit : '';

                const col = document.createElement('div');
                col.className = 'col-md-6 mb-3';
                col.innerHTML = `
                    <label class="font-weight-bold text-dark text-xs mb-1">
                        ${pName} ${pUnit ? '<span class="text-muted">(' + pUnit + ')</span>' : ''}
                    </label>
                    <div class="input-group input-group-sm">
                        <input type="number" step="any" class="form-control simulation-param-input"
                               id="sim_param_${id}" data-param-id="${id}" placeholder="e.g. 1.5">
                        ${pUnit ? '<div class="input-group-append"><span class="input-group-text bg-light text-xs font-weight-bold">' + pUnit + '</span></div>' : ''}
                    </div>
                `;
                container.appendChild(col);
            });
        }

        // Store formula context in modal dataset
        const modal = document.getElementById('testFormulaModal');
        modal.dataset.formula = formulaExpr;
        modal.dataset.targetId = targetId || '';
        modal.dataset.precision = precision;
        modal.dataset.rounding = rounding;

        // Reset output box
        document.getElementById('testSimulationResultBox').style.display = 'none';
        document.getElementById('testResultErrorAlert').style.display = 'none';

        $('#testFormulaModal').modal('show');
    }

    function executeFormulaSimulation() {
        const modal = document.getElementById('testFormulaModal');
        const formula = modal.dataset.formula;
        const targetId = modal.dataset.targetId;
        const precision = modal.dataset.precision;
        const rounding = modal.dataset.rounding;

        const sampleValues = {};
        activeSimulationSources.forEach(id => {
            const input = document.getElementById('sim_param_' + id);
            if (input && input.value !== '') {
                sampleValues[id] = input.value;
            }
        });

        const btn = document.getElementById('btnExecuteSimulation');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Calculating...';

        $.ajax({
            url: "{{ route('calculators.test-formula', $test->id) }}",
            type: 'POST',
            data: {
                formula_expression: formula,
                target_parameter_id: targetId,
                decimal_precision: precision,
                rounding_mode: rounding,
                sample_values: sampleValues
            },
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function(res) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-play mr-1"></i> Run Calculation Test';
                renderSimulationResults(res);
            },
            error: function(xhr) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-play mr-1"></i> Run Calculation Test';
                const res = xhr.responseJSON || { success: false, status: 'error', error_message: 'Server calculation failure' };
                renderSimulationResults(res);
            }
        });
    }

    function renderSimulationResults(res) {
        const box = document.getElementById('testSimulationResultBox');
        const card = document.getElementById('testResultCard');
        const statusBadge = document.getElementById('testResultStatusBadge');
        const valueDisplay = document.getElementById('testResultValueDisplay');
        const unitDisplay = document.getElementById('testResultUnitDisplay');
        const errorAlert = document.getElementById('testResultErrorAlert');
        const detailsEl = document.getElementById('testResultDetails');

        box.style.display = 'block';

        if (res.status === 'calculated') {
            card.className = 'card border-success shadow-sm bg-light-green';
            statusBadge.className = 'badge badge-success px-2 py-1';
            statusBadge.innerText = 'CALCULATED SUCCESSFULLY';
            valueDisplay.className = 'display-4 font-weight-bold text-success mr-3';
            valueDisplay.innerText = res.formatted_value;
            unitDisplay.innerText = '';
            errorAlert.style.display = 'none';

            let usedSummary = [];
            if (res.inputs_used) {
                for (const [id, val] of Object.entries(res.inputs_used)) {
                    const pName = testParametersMap[id] ? testParametersMap[id].name : 'Param #' + id;
                    usedSummary.push(`<strong>${pName}</strong>: ${val}`);
                }
            }
            detailsEl.innerHTML = 'Inputs evaluated: ' + (usedSummary.length ? usedSummary.join(' &bull; ') : 'None') +
                ' &bull; Precision: ' + res.precision + ' decimals &bull; Rounding: ' + res.rounding_mode;
        } else if (res.status === 'pending') {
            card.className = 'card border-warning shadow-sm bg-light-yellow';
            statusBadge.className = 'badge badge-warning text-dark px-2 py-1';
            statusBadge.innerText = 'PENDING INPUTS';
            valueDisplay.className = 'display-4 font-weight-bold text-warning mr-3';
            valueDisplay.innerText = '—';
            errorAlert.className = 'alert alert-warning py-2 px-3 mt-2 text-sm';
            errorAlert.innerHTML = '<i class="fas fa-clock mr-1"></i> ' + (res.error_message || 'Waiting for required source inputs.');
            errorAlert.style.display = 'block';
            detailsEl.innerHTML = 'Missing parameter(s): #' + (res.missing_parameters ? res.missing_parameters.join(', #') : '');
        } else {
            card.className = 'card border-danger shadow-sm bg-light-red';
            statusBadge.className = 'badge badge-danger px-2 py-1';
            statusBadge.innerText = 'CALCULATION ERROR';
            valueDisplay.className = 'display-4 font-weight-bold text-danger mr-3';
            valueDisplay.innerText = 'ERR';
            errorAlert.className = 'alert alert-danger py-2 px-3 mt-2 text-sm';
            errorAlert.innerHTML = '<i class="fas fa-exclamation-triangle mr-1"></i> ' + (res.error_message || res.message || 'Syntax or numerical calculation error.');
            errorAlert.style.display = 'block';
            detailsEl.innerHTML = 'Check mathematical expression, parentheses, and division by zero.';
        }
    }

    function viewCalculatorDependencies(calcId) {
        $('#dependenciesModal').modal('show');
        const body = document.getElementById('dependenciesModalBody');
        body.innerHTML = '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2 mb-0">Loading dependency hierarchy...</p></div>';

        $.ajax({
            url: "{{ url('tests/' . $test->id . '/calculators') }}/" + calcId + "/dependencies",
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (!res.success) {
                    body.innerHTML = '<div class="alert alert-danger">Failed to load dependencies.</div>';
                    return;
                }

                let sourcesHtml = res.sources.map(s => `
                    <li class="list-group-item d-flex justify-content-between align-items-center py-2">
                        <span><i class="fas fa-arrow-right text-info mr-2"></i><strong>${s.name}</strong></span>
                        <span class="badge badge-light border">${s.unit || 'no unit'}</span>
                    </li>
                `).join('');

                let upstreamHtml = res.upstream_calculators.length ? res.upstream_calculators.map(c => `
                    <span class="badge badge-secondary p-2 mr-1 mb-1 font-weight-bold">
                        <i class="fas fa-calculator mr-1"></i>${c.name} (${c.target})
                    </span>
                `).join('') : '<span class="text-muted text-sm font-italic">No upstream calculators (all inputs are manually entered).</span>';

                let downstreamHtml = res.downstream_calculators.length ? res.downstream_calculators.map(c => `
                    <span class="badge badge-primary p-2 mr-1 mb-1 font-weight-bold">
                        <i class="fas fa-calculator mr-1"></i>${c.name} (${c.target})
                    </span>
                `).join('') : '<span class="text-muted text-sm font-italic">No downstream calculators depend on this parameter.</span>';

                body.innerHTML = `
                    <div class="mb-3 border-bottom pb-2">
                        <span class="text-muted text-xs text-uppercase font-weight-bold">Target Parameter</span>
                        <h5 class="font-weight-bold text-primary mt-1 mb-0">${res.calculator.target}</h5>
                        <code class="d-inline-block mt-1 font-weight-bold text-dark">${res.calculator.formula}</code>
                    </div>

                    <div class="mb-3">
                        <h6 class="font-weight-bold text-dark text-xs text-uppercase mb-2">Direct Source Parameters (Inputs)</h6>
                        <ul class="list-group shadow-none border">
                            ${sourcesHtml}
                        </ul>
                    </div>

                    <div class="mb-3">
                        <h6 class="font-weight-bold text-dark text-xs text-uppercase mb-1">Upstream Calculators Feeding This Formula</h6>
                        <div class="mt-2">${upstreamHtml}</div>
                    </div>

                    <div>
                        <h6 class="font-weight-bold text-dark text-xs text-uppercase mb-1">Downstream Calculators Depending on This Output</h6>
                        <div class="mt-2">${downstreamHtml}</div>
                    </div>
                `;
            },
            error: function() {
                body.innerHTML = '<div class="alert alert-danger">Error retrieving calculator dependencies.</div>';
            }
        });
    }

    function viewCalculatorHistory(calcId) {
        $('#formulaHistoryModal').modal('show');
        const body = document.getElementById('formulaHistoryModalBody');
        body.innerHTML = '<div class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin fa-2x"></i><p class="mt-2 mb-0">Loading formula version audit history...</p></div>';

        $.ajax({
            url: "{{ url('tests/' . $test->id . '/calculators') }}/" + calcId + "/history",
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (!res.success || !res.versions.length) {
                    body.innerHTML = '<div class="alert alert-info">No formula version records found.</div>';
                    return;
                }

                let rows = res.versions.map(v => `
                    <tr>
                        <td class="font-weight-bold text-center">v${v.version}</td>
                        <td>
                            <code class="text-primary font-weight-bold">${v.display_expression}</code>
                            ${v.change_summary ? '<div class="text-xs text-muted mt-1"><i class="fas fa-comment mr-1"></i>' + v.change_summary + '</div>' : ''}
                        </td>
                        <td>${v.decimal_precision} Decimals (${v.rounding_mode})</td>
                        <td>${v.created_by}</td>
                        <td class="text-muted text-sm">${v.created_at}</td>
                    </tr>
                `).join('');

                body.innerHTML = `
                    <div class="mb-3 pb-2 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted text-xs text-uppercase font-weight-bold">Calculator Name</span>
                            <h5 class="font-weight-bold text-dark mb-0">${res.calculator_name}</h5>
                        </div>
                        <span class="badge badge-info px-3 py-2 font-weight-bold">Current: v${res.current_version}</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover mb-0 text-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 70px;" class="text-center">Version</th>
                                    <th>Formula Snapshot</th>
                                    <th>Precision</th>
                                    <th>Changed By</th>
                                    <th>Date & Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rows}
                            </tbody>
                        </table>
                    </div>
                `;
            },
            error: function() {
                body.innerHTML = '<div class="alert alert-danger">Error retrieving formula history.</div>';
            }
        });
    }
</script>
@endsection
