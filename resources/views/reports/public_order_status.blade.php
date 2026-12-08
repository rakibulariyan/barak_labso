<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Test Status | {{ $branding['name'] ?? 'Laboratory' }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <style>
        body { background: #f3f6fb; color: #1e293b; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .status-card { max-width: 500px; width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08); overflow: hidden; background: #fff; }
        .status-header { background: linear-gradient(135deg, #0f4c81, #1d6fa5); color: #fff; padding: 20px 24px; }
        @media (prefers-color-scheme: dark) {
            body { background: #0f172a; color: #e2e8f0; }
            .status-card { background: #1e293b; border-color: #334155; }
            .bg-soft { background: #0f172a !important; border-color: #334155 !important; }
            .text-muted { color: #94a3b8 !important; }
            .table { color: #e2e8f0; }
        }
    </style>
</head>
<body>
<div class="status-card">
    <div class="status-header d-flex align-items-center justify-content-between">
        <div>
            <h5 class="mb-1 font-weight-bold">{{ $branding['name'] ?? 'Laboratory' }}</h5>
            <div class="small" style="opacity: 0.9;">Investigation &amp; Report Status</div>
        </div>
        <i class="fas fa-flask fa-2x" style="opacity: 0.85;"></i>
    </div>
    <div class="p-4">
        <div class="bg-soft p-3 rounded border mb-3" style="background: #f8fafc;">
            <div class="small text-muted">Test Request ID</div>
            <div class="font-weight-bold">{{ $order->order_number }}</div>
            <div class="small text-muted mt-1">Patient: <strong class="text-body">{{ $maskedName }}</strong></div>
        </div>

        <div class="alert alert-info small py-2 mb-3">
            <i class="fas fa-clock mr-1"></i>
            Your laboratory report is currently being processed. Once verified and released, you can scan this same QR code to verify your identity and download the report.
        </div>

        <table class="table table-sm small mb-3">
            <thead>
                <tr>
                    <th>Investigation</th>
                    <th class="text-right">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($testsStatus as $t)
                    <tr>
                        <td>{{ $t['name'] }}</td>
                        <td class="text-right">
                            <span class="badge badge-{{ $t['status'] === 'Verified' ? 'success' : ($t['status'] === 'Awaiting Verification' ? 'warning' : 'secondary') }}">
                                {{ $t['status'] }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="text-center small text-muted border-top pt-3">
            @if(!empty($branding['phone']))
                For assistance, call {{ $branding['phone'] }}
            @endif
        </div>
    </div>
</div>
</body>
</html>
