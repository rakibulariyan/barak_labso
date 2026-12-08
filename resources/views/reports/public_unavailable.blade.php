<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report Link Unavailable | {{ $branding['name'] ?? 'Laboratory' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <style>
        body { background: #f3f6fb; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .unavail-card { max-width: 460px; width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); background: #fff; padding: 32px 28px; text-align: center; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .unavail-card { background: #1e293b; border-color: #334155; }
            .text-muted { color: #94a3b8 !important; }
        }
    </style>
</head>
<body>
<div class="unavail-card">
    <div class="mb-3 text-warning">
        <i class="fas fa-lock fa-3x"></i>
    </div>
    <h5 class="font-weight-bold mb-2">Report Link Unavailable</h5>
    <p class="small text-muted mb-3">
        @if(!empty($disabledReason))
            {{ $disabledReason }}
        @elseif(!$share)
            This report access link is invalid or does not exist.
        @elseif($share->isRevoked())
            This report access link has been revoked{{ $share->revoke_reason ? ' (' . $share->revoke_reason . ')' : '' }}.
        @elseif($share->isExpired())
            This report access link has expired for your privacy and security.
        @else
            This report has been amended or superseded by a newer version. Please request an updated link from the laboratory.
        @endif
    </p>
    <div class="small text-muted border-top pt-3">
        <strong>{{ $branding['name'] ?? 'Laboratory' }}</strong>
        @if(!empty($branding['phone']))
            <br>Contact: {{ $branding['phone'] }}
        @endif
        @if(!empty($branding['email']))
            <br>{{ $branding['email'] }}
        @endif
    </div>
</div>
</body>
</html>
