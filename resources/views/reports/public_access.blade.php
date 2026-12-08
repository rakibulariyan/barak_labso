<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verified Laboratory Report | {{ $branding['name'] ?? 'Laboratory' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <style>
        body { background: #f3f6fb; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .access-card { max-width: 520px; width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); overflow: hidden; background: #fff; }
        .access-header { background: linear-gradient(135deg, #0f4c81, #1d6fa5); color: #fff; padding: 22px 24px; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .access-card { background: #1e293b; border-color: #334155; }
            .bg-soft { background: #0f172a !important; border-color: #334155 !important; }
            .text-muted { color: #94a3b8 !important; }
        }
    </style>
</head>
<body>
<div class="access-card">
    <div class="access-header d-flex align-items-center justify-content-between">
        <div>
            <h5 class="mb-1 font-weight-bold">{{ $branding['name'] ?? 'Laboratory' }}</h5>
            <div class="small" style="opacity: 0.9;">Identity Verified &mdash; Report Ready</div>
        </div>
        <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i>Verified</span>
    </div>

    <div class="p-4">
        <div class="bg-soft p-3 rounded border mb-4" style="background: #f8fafc;">
            <div class="row small">
                <div class="col-6 mb-2">
                    <div class="text-muted">Patient Name</div>
                    <div class="font-weight-bold">{{ $share->labOrder->patient->name ?? 'Patient' }}</div>
                </div>
                <div class="col-6 mb-2">
                    <div class="text-muted">Test Request ID</div>
                    <div class="font-weight-bold">{{ $share->labOrder->order_number }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted">Report Version</div>
                    <div class="font-weight-bold">Version {{ $share->report_version }}</div>
                </div>
                <div class="col-6">
                    <div class="text-muted">Link Expires</div>
                    <div class="font-weight-bold">{{ $share->expires_at->format('d M Y, h:i A') }}</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column">
            <a href="{{ route('shared-reports.pdf', ['token' => $token]) }}" target="_blank" class="btn btn-primary btn-block font-weight-bold mb-2">
                <i class="fas fa-eye mr-2"></i> View Report PDF
            </a>
            @if($canDownloadPdf ?? true)
                <a href="{{ route('shared-reports.pdf', ['token' => $token, 'download' => 1]) }}" class="btn btn-outline-primary btn-block font-weight-bold">
                    <i class="fas fa-download mr-2"></i> Download Report PDF
                </a>
            @endif
        </div>

        <div class="text-center mt-4 pt-3 border-top small text-muted">
            Confidential medical communication &bull; {{ $branding['name'] ?? 'Laboratory' }}
            @if(!empty($branding['phone']))
                &bull; {{ $branding['phone'] }}
            @endif
        </div>
    </div>
</div>
</body>
</html>
