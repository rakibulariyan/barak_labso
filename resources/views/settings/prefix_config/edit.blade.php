@extends('layouts.app')

@section('title', 'Edit ' . $config->display_name . ' ID Configuration')
@section('page-title', 'Edit Prefix ID Configuration')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item"><a href="{{ route('settings.prefix_config.index') }}">Prefix ID Config</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-hashtag mr-2 text-primary"></i>Edit {{ $config->display_name }} Configuration
                </h5>
                <span class="badge badge-light border text-muted px-3 py-2 font-weight-bold">
                    Entity Key: <code>{{ $config->entity_key }}</code>
                </span>
            </div>

            <form action="{{ route('settings.prefix_config.update', $config->id) }}" method="POST" id="editPrefixForm">
                @csrf
                @method('PUT')

                <div class="card-body p-4">
                    <!-- Row 1: Entity Display & Prefix -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label class="font-weight-bold small text-uppercase text-muted">Entity / ID Type</label>
                                <input type="text" class="form-control bg-light" value="{{ $config->display_name }}" readonly>
                                <small class="text-muted d-block mt-1">System identifier module identifier</small>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="prefix" class="font-weight-bold small text-uppercase text-muted">
                                    Prefix <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="prefix" id="prefix" class="form-control text-uppercase @error('prefix') is-invalid @enderror" value="{{ old('prefix', $config->prefix) }}" placeholder="e.g. BLS, INV, PT" required>
                                @error('prefix')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted d-block mt-1">Leading alphanumeric code (letters, numbers, hyphens, slashes)</small>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Format Pattern & Token Insert Toolbar -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="format" class="font-weight-bold small text-uppercase text-muted">
                                    Format Pattern <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="format" id="format" class="form-control font-weight-bold @error('format') is-invalid @enderror" value="{{ old('format', $config->format) }}" placeholder="{PREFIX}/{YY}/{MM}/{SEQ}" required>
                                @error('format')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <!-- Token Insert Buttons -->
                                <div class="d-flex flex-wrap align-items-center mt-2" style="gap: 6px;">
                                    <span class="text-xs text-muted mr-1 font-weight-bold">Insert Token:</span>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-token" data-token="{PREFIX}">{PREFIX}</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-token" data-token="{YYYY}">{YYYY} (2026)</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-token" data-token="{YY}">{YY} (26)</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-token" data-token="{MM}">{MM} (08)</button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary btn-token" data-token="{DD}">{DD} (26)</button>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-token font-weight-bold" data-token="{SEQ}">{SEQ} (Required)</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Padding & Reset Option -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="padding" class="font-weight-bold small text-uppercase text-muted">
                                    Sequence Padding (Digits) <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="padding" id="padding" min="1" max="12" class="form-control @error('padding') is-invalid @enderror" value="{{ old('padding', $config->padding) }}" required>
                                @error('padding')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted d-block mt-1">E.g. 5 digits renders <code>00015</code></small>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="reset_period" class="font-weight-bold small text-uppercase text-muted">
                                    Sequence Reset Option <span class="text-danger">*</span>
                                </label>
                                <select name="reset_period" id="reset_period" class="form-control @error('reset_period') is-invalid @enderror" required>
                                    <option value="never" {{ old('reset_period', $config->reset_period) === 'never' ? 'selected' : '' }}>Never (Continuous numbering across all years)</option>
                                    <option value="yearly" {{ old('reset_period', $config->reset_period) === 'yearly' ? 'selected' : '' }}>Yearly (Resets automatically every January 1st)</option>
                                    <option value="monthly" {{ old('reset_period', $config->reset_period) === 'monthly' ? 'selected' : '' }}>Monthly (Resets automatically on 1st of each month)</option>
                                    <option value="daily" {{ old('reset_period', $config->reset_period) === 'daily' ? 'selected' : '' }}>Daily (Resets automatically every midnight)</option>
                                </select>
                                @error('reset_period')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Starting Number & Status -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="starting_number" class="font-weight-bold small text-uppercase text-muted">
                                    Default Starting Number <span class="text-danger">*</span>
                                </label>
                                <input type="number" name="starting_number" id="starting_number" min="1" class="form-control @error('starting_number') is-invalid @enderror" value="{{ old('starting_number', $config->starting_number) }}" required>
                                @error('starting_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted d-block mt-1">Initial sequence number for a fresh period (usually 1)</small>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="is_active" class="font-weight-bold small text-uppercase text-muted">
                                    Configuration Status <span class="text-danger">*</span>
                                </label>
                                <select name="is_active" id="is_active" class="form-control @error('is_active') is-invalid @enderror" required>
                                    <option value="1" {{ old('is_active', $config->is_active) ? 'selected' : '' }}>Active (Enabled for new records)</option>
                                    <option value="0" {{ !old('is_active', $config->is_active) ? 'selected' : '' }}>Inactive (Disabled)</option>
                                </select>
                                @error('is_active')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 5: Description -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="description" class="font-weight-bold small text-uppercase text-muted">Description / Notes</label>
                                <input type="text" name="description" id="description" class="form-control @error('description') is-invalid @enderror" value="{{ old('description', $config->description) }}" placeholder="Optional notes for this identifier format">
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 6: Real-time Live Preview Card -->
                    <div class="row mt-2">
                        <div class="col-12">
                            <div class="card border border-primary bg-light-50 shadow-none">
                                <div class="card-header bg-primary-soft py-2 px-3">
                                    <h6 class="m-0 font-weight-bold text-primary" style="font-size: 0.88rem;">
                                        <i class="fas fa-eye mr-1"></i> Live Identifier Preview (Real-Time Simulation)
                                    </h6>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row text-center align-items-center">
                                        <div class="col-md-4 mb-2 mb-md-0 border-right">
                                            <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Active Period</span>
                                            <span class="h6 font-weight-bold text-dark mb-0">{{ $currentNext['period_key'] }}</span>
                                        </div>
                                        <div class="col-md-4 mb-2 mb-md-0 border-right">
                                            <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Current Sequence Value</span>
                                            <span class="h6 font-weight-bold text-secondary mb-0">{{ $currentNext['current_number'] }}</span>
                                        </div>
                                        <div class="col-md-4">
                                            <span class="text-muted d-block text-xs text-uppercase font-weight-bold">Next Generated Identifier</span>
                                            <span class="h5 font-weight-bold text-success mb-0" id="live-next-preview">{{ $currentNext['next_id'] }}</span>
                                        </div>
                                    </div>
                                    <div id="token-validation-msg" class="text-xs text-center mt-2" style="display: none;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <a href="{{ route('settings.prefix_config.index') }}" class="btn btn-light border px-4 font-weight-bold">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm" id="btn-save-config">
                        <i class="fas fa-save mr-2"></i> Save Configuration
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.bg-light-50 {
    background-color: #f8fafc !important;
}
.bg-primary-soft {
    background-color: rgba(0, 123, 255, 0.08) !important;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    const nextSeqNum = {{ $currentNext['next_number'] }};
    const now = new Date();
    const yyyy = now.getFullYear();
    const yy = String(yyyy).slice(-2);
    const mm = String(now.getMonth() + 1).padStart(2, '0');
    const dd = String(now.getDate()).padStart(2, '0');

    function updateLivePreview() {
        const prefix = $('#prefix').val().trim().toUpperCase();
        let format = $('#format').val().trim();
        const padding = parseInt($('#padding').val(), 10) || 5;

        if (!format) {
            $('#live-next-preview').text('—');
            $('#token-validation-msg').html('<span class="text-danger"><i class="fas fa-times-circle"></i> Format pattern is required.</span>').show();
            return;
        }

        if (!format.includes('{SEQ}')) {
            $('#token-validation-msg').html('<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Format must include <code>{SEQ}</code> token.</span>').show();
        } else {
            $('#token-validation-msg').html('<span class="text-success"><i class="fas fa-check-circle"></i> Format syntax valid.</span>').show();
        }

        const paddedSeq = String(nextSeqNum).padStart(Math.max(1, padding), '0');

        let previewStr = format
            .replace(/\{PREFIX\}/g, prefix)
            .replace(/\{YYYY\}/g, yyyy)
            .replace(/\{YY\}/g, yy)
            .replace(/\{MM\}/g, mm)
            .replace(/\{DD\}/g, dd)
            .replace(/\{SEQ\}/g, paddedSeq);

        $('#live-next-preview').text(previewStr);
    }

    // Insert token helper buttons
    $('.btn-token').on('click', function() {
        const token = $(this).data('token');
        const input = document.getElementById('format');
        const start = input.selectionStart;
        const end = input.selectionEnd;
        const text = input.value;
        input.value = text.substring(0, start) + token + text.substring(end);
        input.selectionStart = input.selectionEnd = start + token.length;
        input.focus();
        updateLivePreview();
    });

    $('#prefix, #format, #padding, #starting_number').on('input change', updateLivePreview);

    // Initial render
    updateLivePreview();
});
</script>
@endpush
