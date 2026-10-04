<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-server text-primary mr-2"></i>System Information & Health
            </h4>
            <p class="text-muted small mb-0">Runtime environment diagnostics, framework build parameters, database connectivity, and filesystem health checks.</p>
        </div>
        <div class="mt-2 mt-sm-0">
            <a href="{{ route('audit.logs') }}" class="btn btn-outline-secondary btn-sm px-3 font-weight-bold">
                <i class="fas fa-history mr-1"></i> View Audit Trail
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Server Diagnostics Card -->
    <div class="col-lg-6 mb-4">
        <div class="card settings-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-microchip text-secondary mr-2"></i>Runtime Engine & Framework
                </h6>
                <span class="badge badge-light border text-muted">Core Metrics</span>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0" style="font-size: 13px;">
                    <tbody>
                        <tr>
                            <td class="py-2 px-3 text-muted" style="width: 45%;">PHP Binary Version:</td>
                            <td class="py-2 px-3 font-weight-bold text-dark font-monospace">{{ $systemInfo['php_version'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Laravel Framework:</td>
                            <td class="py-2 px-3 font-weight-bold text-primary font-monospace">{{ $systemInfo['laravel_version'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Environment Target:</td>
                            <td class="py-2 px-3">
                                @if($systemInfo['environment'] === 'production')
                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-shield-alt mr-1"></i>Production</span>
                                @else
                                    <span class="badge badge-warning px-2 py-1">{{ ucfirst($systemInfo['environment']) }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Debug Stack (APP_DEBUG):</td>
                            <td class="py-2 px-3 font-weight-bold {{ str_contains($systemInfo['debug_mode'], 'Warning') ? 'text-warning' : 'text-success' }}">
                                {{ $systemInfo['debug_mode'] }}
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Application Root URL:</td>
                            <td class="py-2 px-3 font-monospace text-dark">{{ $systemInfo['app_url'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">System Timezone:</td>
                            <td class="py-2 px-3 font-monospace text-dark">{{ $systemInfo['timezone'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Storage & Database Integrity Card -->
    <div class="col-lg-6 mb-4">
        <div class="card settings-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-database text-secondary mr-2"></i>Database & Storage Connectivity
                </h6>
                <span class="badge badge-light border text-muted">Persistence Layer</span>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0" style="font-size: 13px;">
                    <tbody>
                        <tr>
                            <td class="py-2 px-3 text-muted" style="width: 45%;">Database Driver:</td>
                            <td class="py-2 px-3 font-weight-bold text-dark font-monospace text-uppercase">{{ $systemInfo['db_driver'] }} (MySQL / MariaDB)</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Public Storage Symlink:</td>
                            <td class="py-2 px-3">
                                @if(str_contains($systemInfo['storage_link'], 'Active'))
                                    <span class="badge badge-success px-2 py-1"><i class="fas fa-link mr-1"></i>{{ $systemInfo['storage_link'] }}</span>
                                @else
                                    <span class="badge badge-danger px-2 py-1"><i class="fas fa-unlink mr-1"></i>Unlinked</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">PDF Engine:</td>
                            <td class="py-2 px-3 font-weight-bold text-primary font-monospace">Barryvdh DomPDF + GD Driver</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Session Storage Engine:</td>
                            <td class="py-2 px-3 font-weight-bold text-dark font-monospace text-uppercase">{{ config('session.driver', 'file') }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">Cache Engine:</td>
                            <td class="py-2 px-3 font-weight-bold text-dark font-monospace text-uppercase">{{ config('cache.default', 'file') }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 px-3 text-muted">System Time:</td>
                            <td class="py-2 px-3 font-monospace text-dark">{{ now()->format('d M Y, h:i:s A') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
