<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-hashtag text-primary mr-2"></i>Document Numbering & Sequences
            </h4>
            <p class="text-muted small mb-0">Centralized document identifier tokens, prefix nomenclature, and sequential counter tracking.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <a href="{{ route('settings.prefix_config.index') }}" class="btn btn-primary btn-sm px-3 shadow-sm font-weight-bold">
                <i class="fas fa-sliders-h mr-1"></i> Manage Prefix Configurations
            </a>
        </div>
    </div>
</div>

<div class="card settings-card mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-list-ol text-secondary mr-2"></i>Active Sequence Counters & Nomenclature
            </h6>
            <span class="text-muted small">Sequential numbering registers used across clinical and financial modules</span>
        </div>
        <span class="badge badge-light border text-muted">Protected System Registry</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                <thead class="bg-light">
                    <tr class="text-muted text-uppercase" style="font-size: 11px;">
                        <th class="py-3 px-4">Document / Entity</th>
                        <th class="py-3">Prefix</th>
                        <th class="py-3">Format Mask</th>
                        <th class="py-3">Reset Cycle</th>
                        <th class="py-3">Next Identifier</th>
                        <th class="py-3 text-center">Status</th>
                        <th class="py-3 text-right pr-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prefixConfigs as $cfg)
                        <tr class="border-bottom">
                            <td class="py-3 px-4">
                                <span class="font-weight-bold text-dark d-block">{{ $cfg->display_name }}</span>
                                <small class="text-muted font-monospace">{{ $cfg->entity_key }}</small>
                            </td>
                            <td class="py-3 font-weight-bold text-primary font-monospace">
                                <span class="badge badge-light border px-2 py-1 font-monospace" style="font-size: 12px;">{{ $cfg->prefix }}</span>
                            </td>
                            <td class="py-3 font-monospace text-muted small">
                                <code>{{ $cfg->format }}</code>
                            </td>
                            <td class="py-3">
                                <span class="badge badge-light border text-dark text-capitalize px-2 py-1">
                                    <i class="fas fa-history text-muted mr-1"></i>{{ $cfg->reset_period }}
                                </span>
                            </td>
                            <td class="py-3 font-weight-bold text-dark font-monospace">
                                <span class="badge badge-info-subtle border text-info px-2 py-1" style="background: #eff6ff; border-color: #bfdbfe !important;">
                                    {{ $cfg->next_id ?: ($cfg->prefix . '/2026/000001') }}
                                </span>
                            </td>
                            <td class="py-3 text-center">
                                @if($cfg->is_active)
                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i>Active</span>
                                @else
                                    <span class="badge badge-secondary px-2 py-1">Disabled</span>
                                @endif
                            </td>
                            <td class="py-3 text-right pr-4">
                                @can('settings.edit')
                                    <a href="{{ route('settings.prefix_config.edit', $cfg->id) }}" class="btn btn-xs btn-outline-secondary px-2" title="Edit sequence format">
                                        <i class="fas fa-pencil-alt mr-1"></i> Configure
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-hashtag fa-2x mb-2 text-secondary opacity-50 d-block"></i>
                                No sequence configurations found. Access the dedicated prefix manager to initialize sequence keys.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-light py-3 border-top">
        <div class="d-flex align-items-center justify-content-between flex-wrap text-muted small">
            <div>
                <i class="fas fa-shield-alt text-success mr-1"></i>
                <strong>Security Guard:</strong> Sequence modification is restricted to authorized administrators and audited in system activity trail to maintain accounting compliance.
            </div>
            <a href="{{ route('settings.prefix_config.index') }}" class="font-weight-bold text-primary">
                Open Full Sequence Engine <i class="fas fa-arrow-right ml-1"></i>
            </a>
        </div>
    </div>
</div>
