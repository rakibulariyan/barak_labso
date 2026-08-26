@extends('layouts.app')

@section('title', 'Prefix ID Configuration')
@section('page-title', 'Prefix ID Configuration')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('settings.index') }}">Settings</a></li>
    <li class="breadcrumb-item active">Prefix ID Config</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <!-- Info Alert -->
        <div class="alert alert-info border-0 shadow-xs mb-3 d-flex align-items-center">
            <i class="fas fa-info-circle fa-2x mr-3 text-info"></i>
            <div>
                <strong class="d-block">Centralized Dynamic Identifier Configuration</strong>
                <span class="text-xs">
                    All system-generated human-readable identifiers are generated dynamically using these rules. Changing a prefix or format applies exclusively to <strong>future records</strong>; historical database records remain immutable.
                </span>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-hashtag mr-2 text-primary"></i>System Identifier Configurations
                </h5>
                <span class="badge badge-light border text-muted px-3 py-2 font-weight-bold">
                    {{ $configs->count() }} Configured Entity Types
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="bg-light text-muted small text-uppercase">
                            <tr>
                                <th style="width: 22%;">ID Type / Entity</th>
                                <th style="width: 10%;">Prefix</th>
                                <th style="width: 20%;">Format Pattern</th>
                                <th style="width: 8%;" class="text-center">Padding</th>
                                <th style="width: 10%;" class="text-center">Reset Period</th>
                                <th style="width: 18%;">Current & Next Preview</th>
                                <th style="width: 6%;" class="text-center">Status</th>
                                <th style="width: 6%;" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($configs as $cfg)
                                <tr>
                                    <td>
                                        <strong class="d-block text-dark font-weight-bold" style="font-size: 0.92rem;">
                                            {{ $cfg->display_name }}
                                        </strong>
                                        <small class="text-muted"><code>{{ $cfg->entity_key }}</code></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary px-2 py-1" style="font-size: 0.85rem;">
                                            {{ $cfg->prefix }}
                                        </span>
                                    </td>
                                    <td>
                                        <code class="bg-light border rounded px-2 py-1 text-dark" style="font-size: 0.85rem;">
                                            {{ $cfg->format }}
                                        </code>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-light border font-weight-bold">
                                            {{ $cfg->padding }} digits
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($cfg->reset_period === 'monthly')
                                            <span class="badge badge-info px-2 py-1">Monthly</span>
                                        @elseif($cfg->reset_period === 'yearly')
                                            <span class="badge badge-warning px-2 py-1 text-dark">Yearly</span>
                                        @elseif($cfg->reset_period === 'daily')
                                            <span class="badge badge-secondary px-2 py-1">Daily</span>
                                        @else
                                            <span class="badge badge-light border px-2 py-1">Never</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-xs text-muted">
                                            Current ({{ $cfg->period_key }}): <strong>{{ $cfg->current_id }}</strong>
                                        </div>
                                        <div class="text-xs text-success font-weight-bold">
                                            Next: <span class="badge badge-success-soft text-success px-2 py-0 border border-success">{{ $cfg->next_id }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        @if($cfg->is_active)
                                            <span class="badge badge-success px-2 py-1">Active</span>
                                        @else
                                            <span class="badge badge-danger px-2 py-1">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('settings.prefix_config.edit', $cfg->id) }}" class="btn btn-outline-primary" title="Edit Configuration">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-secondary btn-reset-seq" 
                                                    data-id="{{ $cfg->id }}"
                                                    data-name="{{ $cfg->display_name }}"
                                                    data-period="{{ $cfg->period_key }}"
                                                    data-current="{{ $cfg->current_number }}"
                                                    title="Reset Sequence">
                                                <i class="fas fa-redo-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        No prefix identifier configurations found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reset Sequence Modal -->
<div class="modal fade" id="resetSeqModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <form action="" method="POST" id="resetSeqForm">
                @csrf
                <div class="modal-header bg-warning py-3">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Reset Sequence Number
                    </h5>
                    <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-warning border-0 text-xs mb-3">
                        <i class="fas fa-shield-alt mr-1"></i>
                        Resetting the sequence changes the starting sequence for <strong>future records</strong> in the active period (<span id="modal-period" class="font-weight-bold"></span>). Existing database records remain untouched.
                    </div>
                    <p class="mb-2">Entity: <strong id="modal-entity-name" class="text-primary"></strong></p>
                    <p class="mb-3 text-muted text-xs">Current Sequence Value: <strong id="modal-current-val" class="text-dark"></strong></p>

                    <div class="form-group">
                        <label for="new_starting_number" class="font-weight-bold small text-uppercase text-muted">
                            New Sequence Counter Value <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="new_starting_number" id="new_starting_number" class="form-control form-control-lg" min="0" value="0" required>
                        <small class="text-muted d-block mt-1">
                            The next generated record will use: <code>Value + 1</code> (e.g. entering <code>0</code> causes the next ID to be <code>1</code>).
                        </small>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-secondary px-3" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning px-4 font-weight-bold text-dark">
                        <i class="fas fa-redo-alt mr-1"></i> Confirm Sequence Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.bg-success-soft {
    background-color: rgba(40, 167, 69, 0.1) !important;
}
.shadow-xs {
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    $('.btn-reset-seq').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const period = $(this).data('period');
        const current = $(this).data('current');

        $('#modal-entity-name').text(name);
        $('#modal-period').text(period);
        $('#modal-current-val').text(current);
        $('#new_starting_number').val(0);

        $('#resetSeqForm').attr('action', `/settings/prefix-config/${id}/reset`);
        $('#resetSeqModal').modal('show');
    });
});
</script>
@endpush
