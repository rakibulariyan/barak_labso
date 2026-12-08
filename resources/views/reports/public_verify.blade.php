<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Identity | {{ $branding['name'] ?? 'Laboratory' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <style>
        body { background: #f3f6fb; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .verify-card { max-width: 480px; width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); overflow: hidden; background: #fff; }
        .verify-header { background: linear-gradient(135deg, #0f4c81, #1d6fa5); color: #fff; padding: 22px 24px; }
        .otp-input { letter-spacing: 0.4em; font-size: 1.35rem; font-weight: 700; text-align: center; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .verify-card { background: #1e293b; border-color: #334155; }
            .bg-soft { background: #0f172a !important; border-color: #334155 !important; color: #e2e8f0 !important; }
            .form-control { background: #0f172a; border-color: #334155; color: #f8fafc; }
            .text-muted { color: #94a3b8 !important; }
        }
    </style>
</head>
<body>
<div class="verify-card">
    <div class="verify-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-1 font-weight-bold">{{ $branding['name'] ?? 'Laboratory' }}</h5>
                <div class="small" style="opacity: 0.9;">Secure Pathology Report Access</div>
            </div>
            <i class="fas fa-shield-alt fa-2x" style="opacity: 0.85;"></i>
        </div>
    </div>

    <div class="p-4">
        <div class="bg-soft p-3 rounded border mb-3" style="background: #f8fafc;">
            <div class="small text-muted">Test Request ID</div>
            <div class="font-weight-bold">{{ $share->labOrder->order_number }} &middot; Version {{ $share->report_version }}</div>
            <div class="small text-muted mt-1">Patient: <strong class="text-body">{{ $maskedName }}</strong></div>
        </div>

        @if(session('success'))
            <div class="alert alert-success small py-2">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger small py-2">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small py-2 mb-3">{{ $errors->first() }}</div>
        @endif

        @if($hasEmailForOtp)
            <p class="small text-muted mb-3">
                For patient confidentiality, please verify your identity with a one-time verification code (OTP) before viewing your report.
            </p>

            <form action="{{ route('shared-reports.otp', ['token' => $token]) }}" method="POST" class="mb-3">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-block btn-sm font-weight-bold">
                    <i class="fas fa-paper-plane mr-1"></i>
                    {{ $otpSent ? 'Resend Verification Code (OTP)' : 'Send 6-Digit Verification Code (OTP)' }}
                </button>
            </form>

            <form action="{{ route('shared-reports.verify', ['token' => $token]) }}" method="POST">
                @csrf
                <input type="hidden" name="verification_mode" value="otp">
                <div class="form-group">
                    <label for="otp" class="small font-weight-bold">Enter 6-Digit OTP</label>
                    <input type="text" id="otp" name="otp" maxlength="6" pattern="\d{6}" inputmode="numeric" class="form-control otp-input" placeholder="000000" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block font-weight-bold">
                    <i class="fas fa-unlock-alt mr-1"></i> Verify &amp; Open Report
                </button>
            </form>
        @endif

        <div class="{{ $hasEmailForOtp ? 'mt-4 pt-3 border-top' : '' }}">
            <p class="small text-muted mb-2">
                {{ $hasEmailForOtp ? 'Or verify using your registered Patient ID & mobile number:' : 'Verify your identity using your registered Patient ID and the last 4 digits of your registered mobile number:' }}
            </p>
            <form action="{{ route('shared-reports.verify', ['token' => $token]) }}" method="POST">
                @csrf
                <input type="hidden" name="verification_mode" value="identity">
                <div class="form-group mb-2">
                    <label class="small font-weight-bold mb-1">Patient ID</label>
                    <input type="text" name="patient_id_input" class="form-control form-control-sm" placeholder="e.g. PAT-0001" required>
                </div>
                <div class="form-group mb-3">
                    <label class="small font-weight-bold mb-1">Last 4 Digits of Registered Mobile</label>
                    <input type="text" name="mobile_last4" maxlength="4" pattern="\d{4}" inputmode="numeric" class="form-control form-control-sm" placeholder="e.g. 3210" required>
                </div>
                <button type="submit" class="btn btn-{{ $hasEmailForOtp ? 'secondary' : 'primary' }} btn-block btn-sm font-weight-bold">
                    <i class="fas fa-user-check mr-1"></i> Verify Identity
                </button>
            </form>
        </div>

        <div class="text-center mt-3 pt-2 border-top small text-muted">
            @if(!empty($branding['phone']))
                Need help? Call {{ $branding['phone'] }}
            @endif
        </div>
    </div>
</div>
</body>
</html>
