@extends('layouts.app')

@section('title', 'Add Test | Test Master')

@section('content')
<div class="test-registration-container px-lg-2">
    <!-- Page Header -->
    <div class="mb-4">
        <a href="{{ route('tests.index') }}" class="text-muted font-weight-500 d-inline-flex align-items-center mb-2">
            <i class="fas fa-arrow-left mr-2"></i> Back to Test List
        </a>
        <h1 class="h3 mb-1 text-gray-800 font-weight-bold">New Test Registration</h1>
        <p class="text-muted mb-0">Register a new laboratory test, set initial pricing, and map parameters.</p>
    </div>

    <form action="{{ route('tests.store') }}" method="POST" id="createTestForm">
        @csrf

        <!-- Section 1: Basic Information -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                    <i class="fas fa-info-circle mr-2"></i> Section 1 — Basic Information
                </h6>
            </div>
            <div class="card-body p-4">
                <!-- Row 1: Test Code & Test Name -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="test_code" class="font-weight-bold text-dark">Test Code <span class="text-danger">*</span></label>
                            <input type="text" name="test_code" id="test_code" class="form-control @error('test_code') is-invalid @enderror" placeholder="e.g. CBC" value="{{ old('test_code') }}" style="text-transform: uppercase;" required>
                            @error('test_code')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                            @enderror
                            <small class="form-text text-muted">A unique uppercase identifier code.</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="test_name" class="font-weight-bold text-dark">Test Name <span class="text-danger">*</span></label>
                            <input type="text" name="test_name" id="test_name" class="form-control @error('test_name') is-invalid @enderror" placeholder="e.g. Complete Blood Count" value="{{ old('test_name') }}" required>
                            @error('test_name')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                            @enderror
                            <small class="form-text text-muted">Full test title as displayed on final reports.</small>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Test Type & Department -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="test_type" class="font-weight-bold text-dark">Test Type <span class="text-danger">*</span></label>
                            <select name="test_type" id="test_type" class="form-control" required>
                                <option value="single" {{ old('test_type') == 'single' ? 'selected' : '' }}>Single / Standalone Test</option>
                                <option value="parameterized" {{ old('test_type') == 'parameterized' ? 'selected' : '' }}>Parameterized / Profile Test</option>
                                <option value="manual_external" {{ old('test_type') == 'manual_external' ? 'selected' : '' }}>Manual / External Test</option>
                            </select>
                            <small class="form-text text-muted">Standalone tests have direct results; profiles contain multiple tests; manual/external tests represent radiology, imaging, biopsy, or externally performed tests.</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="test_department_id" class="font-weight-bold text-dark">Department <span class="text-danger">*</span></label>
                            <select name="test_department_id" id="test_department_id" class="form-control" required>
                                <option value="">Select Department</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('test_department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Laboratory department performing this test.</small>
                        </div>
                    </div>
                </div>

                <!-- Row 3: Report Type & Method -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="report_type" class="font-weight-bold text-dark">Report Type</label>
                            <select name="report_type" id="report_type" class="form-control">
                                <option value="standard" {{ old('report_type', 'standard') == 'standard' ? 'selected' : '' }}>Standard (CBC, LFT, etc.)</option>
                                <option value="grouped" {{ old('report_type') == 'grouped' ? 'selected' : '' }}>Grouped (Urine R/E, etc.)</option>
                                <option value="matrix" {{ old('report_type') == 'matrix' ? 'selected' : '' }}>Matrix / Agglutination (Widal, etc.)</option>
                            </select>
                            <small class="form-text text-muted">Determines result-entry and report layout style.</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="method" class="font-weight-bold text-dark">Method <small class="font-weight-normal text-muted">(optional)</small></label>
                            <input type="text" name="method" id="method" class="form-control" placeholder="e.g. Slide Method, Automated" value="{{ old('method') }}">
                            <small class="form-text text-muted">Laboratory method used to perform the test.</small>
                        </div>
                    </div>
                </div>

                <!-- Row 4: Result Type & Unit (Conditional for single test) -->
                <div class="row" id="single_test_fields">
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="result_type" class="font-weight-bold text-dark">Result Type <span class="text-danger">*</span></label>
                            <select name="result_type" id="result_type" class="form-control">
                                <option value="numeric" {{ old('result_type') == 'numeric' ? 'selected' : '' }}>Numeric</option>
                                <option value="text" {{ old('result_type') == 'text' ? 'selected' : '' }}>Text / Qualitative</option>
                            </select>
                            <small class="form-text text-muted">Expected data type of the result.</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group mb-0">
                            <label for="unit" class="font-weight-bold text-dark">Unit</label>
                            <input type="text" name="unit" id="unit" class="form-control" placeholder="e.g. mg/dL, g/dL, or %" value="{{ old('unit') }}">
                            <small class="form-text text-muted">Measurement unit (leave blank if none).</small>
                        </div>
                    </div>
                </div>

                <!-- Row 5: Sample Type -->
                <div class="row">
                    <div class="col-md-6 mb-0">
                        <div class="form-group mb-0">
                            <label for="sample_type" class="font-weight-bold text-dark">Sample Type <span class="text-danger">*</span></label>
                            <select name="sample_type" id="sample_type" class="form-control" required>
                                <option value="Blood" {{ old('sample_type', 'Blood') == 'Blood' ? 'selected' : '' }}>Blood</option>
                                <option value="Urine" {{ old('sample_type', 'Urine') == 'Urine' ? 'selected' : '' }}>Urine</option>
                                <option value="Saliva" {{ old('sample_type', 'Saliva') == 'Saliva' ? 'selected' : '' }}>Saliva</option>
                                <option value="Sputum" {{ old('sample_type', 'Sputum') == 'Sputum' ? 'selected' : '' }}>Sputum</option>
                                <option value="Swab" {{ old('sample_type', 'Swab') == 'Swab' ? 'selected' : '' }}>Swab</option>
                                <option value="Stool" {{ old('sample_type', 'Stool') == 'Stool' ? 'selected' : '' }}>Stool</option>
                                <option value="Other" {{ old('sample_type', 'Other') == 'Other' ? 'selected' : '' }}>Other</option>
                            </select>
                            <small class="form-text text-muted">Specimen required for this test.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Pricing -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 8px;">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="m-0 font-weight-bold text-primary text-uppercase" style="letter-spacing: 0.5px;">
                    <i class="fas fa-calculator mr-2"></i> Section 2 — Initial Pricing
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="form-group mb-0">
                            <label for="price" class="font-weight-bold text-dark">Current Price <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text font-weight-bold">
                                        {{ \App\Models\Setting::get('currency_symbol', '₹') }}
                                    </span>
                                </div>
                                <input type="number" step="0.01" name="price" id="price" class="form-control @error('price') is-invalid @enderror" placeholder="0.00" value="{{ old('price') }}" required>
                                @error('price')
                                    <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                                @enderror
                            </div>
                            <small class="form-text text-muted">Standard charge applied to lab invoices.</small>
                        </div>
                    </div>
                    <div class="col-md-6 mb-0">
                        <div class="form-group mb-0">
                            <label for="effective_from" class="font-weight-bold text-dark">Effective From <span class="text-danger">*</span></label>
                            <input type="date" name="effective_from" id="effective_from" class="form-control @error('effective_from') is-invalid @enderror" value="{{ old('effective_from', date('Y-m-d')) }}" required>
                            @error('effective_from')
                                <span class="invalid-feedback"><strong>{{ $message }}</strong></span>
                            @enderror
                            <small class="form-text text-muted">The starting date of the pricing validity.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submission Buttons -->
        <div class="d-flex justify-content-end align-items-center flex-wrap mb-5">
            <a href="{{ route('tests.index') }}" class="btn btn-outline-secondary font-weight-bold px-4 mr-2 mb-2 mb-sm-0" style="border-radius: 6px;">
                Cancel
            </a>
            <button type="submit" class="btn btn-primary font-weight-bold px-4 mb-2 mb-sm-0 shadow-sm" style="border-radius: 6px;">
                <i class="fas fa-save mr-2"></i> Save Test
            </button>
        </div>
    </form>
</div>

<script>
    document.getElementById('test_code').addEventListener('input', function() {
        this.value = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
    });

    const testTypeSelect = document.getElementById('test_type');
    const singleTestFields = document.getElementById('single_test_fields');
    const resultTypeField = document.getElementById('result_type');

    function toggleFields() {
        if (testTypeSelect.value === 'single') {
            singleTestFields.style.display = 'flex';
            resultTypeField.setAttribute('required', 'required');
        } else {
            singleTestFields.style.display = 'none';
            resultTypeField.removeAttribute('required');
        }
    }

    testTypeSelect.addEventListener('change', toggleFields);
    document.addEventListener('DOMContentLoaded', toggleFields);
</script>
@endsection
