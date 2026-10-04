<div class="settings-pane-header mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-bell text-primary mr-2"></i>Notification Channels
            </h4>
            <p class="text-muted small mb-0">Overview and configuration of internal alert badges, transactional email dispatches, and clinical SMS gateways.</p>
        </div>
    </div>
</div>

<div class="row">
    <!-- Channel 1: In-App System Alerts -->
    <div class="col-lg-4 mb-4">
        <div class="card settings-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-desktop text-primary mr-2"></i>In-App Alerts
                    </h6>
                    <span class="text-muted small">Real-time alerts on dashboard navbar</span>
                </div>
                <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i>Active</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Internal notifications triggered when critical laboratory milestones occur:</p>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-2 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success mr-2"></i>
                        <span>Technician Result Submission</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success mr-2"></i>
                        <span>Pathologist Medical Sign-off</span>
                    </li>
                    <li class="mb-2 d-flex align-items-center">
                        <i class="fas fa-check-circle text-success mr-2"></i>
                        <span>Low Reagent Stock Thresholds</span>
                    </li>
                    <li class="d-flex align-items-center">
                        <i class="fas fa-check-circle text-success mr-2"></i>
                        <span>Employee Leave Approvals</span>
                    </li>
                </ul>
            </div>
            <div class="card-footer bg-light py-2 text-muted small border-top">
                <i class="fas fa-info-circle text-info mr-1"></i> Governed by database notification queue.
            </div>
        </div>
    </div>

    <!-- Channel 2: Transactional Email Gateway -->
    <div class="col-lg-4 mb-4">
        <div class="card settings-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-envelope text-info mr-2"></i>Email Gateway
                    </h6>
                    <span class="text-muted small">Transactional SMTP server dispatch</span>
                </div>
                @php $mailer = config('mail.default', 'log'); @endphp
                @if($mailer === 'smtp')
                    <span class="badge badge-success px-2 py-1"><i class="fas fa-check mr-1"></i>SMTP Active</span>
                @else
                    <span class="badge badge-warning px-2 py-1">Log Driver</span>
                @endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-borderless small mb-2">
                        <tbody>
                            <tr>
                                <td class="text-muted">Transport:</td>
                                <td class="font-weight-bold text-dark font-monospace">{{ strtoupper(config('mail.default')) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Host Server:</td>
                                <td class="font-weight-bold text-dark font-monospace">{{ config('mail.mailers.smtp.host') ?: 'smtp.hostinger.com' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Port / TLS:</td>
                                <td class="font-weight-bold text-dark font-monospace">{{ config('mail.mailers.smtp.port', 587) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Sender Email:</td>
                                <td class="font-weight-bold text-primary font-monospace">{{ config('mail.from.address', 'noreply@baraklab.com') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-light border small text-muted p-2 mb-0">
                    <i class="fas fa-cog mr-1 text-primary"></i> SMTP credentials are encrypted and stored in environment configuration (<code>.env</code>).
                </div>
            </div>
            <div class="card-footer bg-light py-2 text-muted small border-top">
                <i class="fas fa-shield-alt text-success mr-1"></i> SSL/TLS encrypted transmission.
            </div>
        </div>
    </div>

    <!-- Channel 3: SMS & WhatsApp Dispatch Gateway -->
    <div class="col-lg-4 mb-4">
        <div class="card settings-card h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-comment-dots text-success mr-2"></i>SMS & Messaging
                    </h6>
                    <span class="text-muted small">Transactional SMS & WhatsApp dispatch</span>
                </div>
                <span class="badge badge-light border text-muted">Ready for Hook</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">Modular gateway adapter architecture for patient SMS dispatch:</p>
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="font-weight-bold small text-dark">Sample Ready SMS</span>
                        <span class="badge badge-secondary px-2">Template</span>
                    </div>
                    <p class="text-muted font-italic mb-0" style="font-size: 11px;">
                        "Dear {PATIENT}, your pathology report for order {ORDER_ID} is ready for download: {VERIFY_URL} — Barak PathLab"
                    </p>
                </div>
                <small class="text-muted d-block">Supports standard HTTP REST SMS APIs (Fast2SMS, Twilio, Gupshup, Msg91).</small>
            </div>
            <div class="card-footer bg-light py-2 text-muted small border-top">
                <i class="fas fa-plug text-secondary mr-1"></i> Direct API endpoint hookable via service providers.
            </div>
        </div>
    </div>
</div>
