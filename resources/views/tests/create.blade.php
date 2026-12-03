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

        @include('tests.partials.create_fields', ['departments' => $departments])

        <!-- Submission Buttons -->
        <div class="d-flex justify-content-end align-items-center flex-wrap mt-4 mb-5">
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
