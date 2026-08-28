<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Employee Verification — {{ $labName }}</title>
    <!-- Google Font: Inter / Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,600,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Source Sans Pro', sans-serif;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 10px;
        }
        .verify-card {
            max-width: 460px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .verify-header {
            background: #0f2942;
            color: #ffffff;
            padding: 24px 20px 20px 20px;
            text-align: center;
            border-bottom: 3px solid #0ea5e9;
        }
        .verify-body {
            padding: 24px;
        }
        .badge-verified {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
            font-size: 0.95rem;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 700;
            display: inline-block;
        }
        .badge-invalid {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
            font-size: 0.95rem;
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 700;
            display: inline-block;
        }
        .data-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 0.92rem;
        }
        .data-row:last-child {
            border-bottom: none;
        }
        .data-label {
            color: #64748b;
            font-weight: 600;
        }
        .data-value {
            color: #0f172a;
            font-weight: 700;
            text-align: right;
        }
    </style>
</head>
<body>
<div class="verify-card">
    <div class="verify-header">
        <h5 class="font-weight-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">{{ $labName }}</h5>
        <span class="text-xs text-info font-weight-bold text-uppercase">Diagnostic Laboratory HRMS</span>
    </div>

    <div class="verify-body">
        @if($card && $card->isActive() && $card->employee && $card->employee->user && $card->employee->user->status === 'active')
            <!-- Valid Active Employee -->
            <div class="text-center mb-4">
                <div class="badge-verified mb-2">
                    <i class="fas fa-check-circle mr-1"></i> Valid Staff Member
                </div>
                <h4 class="font-weight-bold text-dark mb-0 mt-2">{{ $card->employee->full_name }}</h4>
                <p class="text-muted text-sm mb-0">{{ $card->employee->designation->name ?? 'Staff' }}</p>
            </div>

            <div class="p-3 bg-light rounded border mb-3">
                <div class="data-row">
                    <span class="data-label">Employee ID</span>
                    <span class="data-value font-monospace text-primary">{{ $card->employee->user->employee_id }}</span>
                </div>
                <div class="data-row">
                    <span class="data-label">Department</span>
                    <span class="data-value">{{ $card->employee->department->name ?? 'Laboratory' }}</span>
                </div>
                <div class="data-row">
                    <span class="data-label">Employment</span>
                    <span class="data-value">{{ $card->employee->employment_type ? ucfirst(str_replace('_', ' ', $card->employee->employment_type)) : 'Full Time' }}</span>
                </div>
                <div class="data-row">
                    <span class="data-label">Card Status</span>
                    <span class="data-value text-success">
                        <i class="fas fa-circle mr-1" style="font-size: 0.55rem;"></i> Active
                    </span>
                </div>
                <div class="data-row">
                    <span class="data-label">Issue Date</span>
                    <span class="data-value">{{ $card->issue_date ? $card->issue_date->format('d-M-Y') : 'N/A' }}</span>
                </div>
                <div class="data-row">
                    <span class="data-label">Expiry Date</span>
                    <span class="data-value">{{ $card->expiry_date ? $card->expiry_date->format('d-M-Y') : 'N/A' }}</span>
                </div>
            </div>

            <div class="alert alert-info text-xs mb-0 text-center">
                <i class="fas fa-shield-alt mr-1"></i>
                Official digital verification record issued by <strong>{{ $labName }}</strong>.
            </div>
        @else
            <!-- Invalid / Replaced / Revoked / Expired Card -->
            <div class="text-center mb-4">
                <div class="badge-invalid mb-2">
                    <i class="fas fa-times-circle mr-1"></i> Card Not Valid
                </div>
                <h5 class="font-weight-bold text-dark mt-2 mb-1">Invalid or Inactive ID Card</h5>
                <p class="text-muted text-sm mb-0">
                    This ID card verification token is either expired, replaced, revoked, or non-existent in our laboratory registry.
                </p>
            </div>

            @if($card && $card->employee && $card->employee->user)
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="data-row">
                        <span class="data-label">Employee ID</span>
                        <span class="data-value font-monospace">{{ $card->employee->user->employee_id }}</span>
                    </div>
                    <div class="data-row">
                        <span class="data-label">Recorded Status</span>
                        <span class="data-value text-danger text-uppercase font-weight-bold">{{ $card->status }}</span>
                    </div>
                </div>
            @endif

            <div class="alert alert-warning text-xs mb-0 text-center">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                If you believe this is in error, please contact human resources at {{ $labName }}.
            </div>
        @endif
    </div>
</div>
</body>
</html>
