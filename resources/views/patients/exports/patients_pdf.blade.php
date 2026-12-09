<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Management Directory</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; }
        .header { border-bottom: 2px solid #0066cc; padding-bottom: 7px; margin-bottom: 10px; }
        .header-title { font-size: 15px; font-weight: bold; color: #0f2942; margin: 0 0 3px 0; }
        .header-meta { font-size: 8.5px; color: #475569; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .kpi-cell { width: 25%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 4px; padding: 6px 8px; }
        .kpi-label { font-size: 7.5px; text-transform: uppercase; color: #64748b; font-weight: bold; margin-bottom: 2px; }
        .kpi-val { font-size: 12px; font-weight: bold; color: #0f2942; }
        table.data-table { width: 100%; border-collapse: collapse; }
        table.data-table th { background: #0066cc; color: #fff; font-weight: bold; text-align: left; padding: 5px 4px; border: 1px solid #0052a3; font-size: 8px; white-space: nowrap; }
        table.data-table td { padding: 4px; border: 1px solid #cbd5e1; vertical-align: middle; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center !important; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">{{ $labName }} — Patient Management Directory</div>
        <div class="header-meta">
            Generated: {{ $exportDate }}
            @if(!empty($filterSummary))
                &nbsp;|&nbsp; Active Filters: {{ $filterSummary }}
            @endif
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell"><div class="kpi-label">Total Patients</div><div class="kpi-val">{{ number_format($kpis['totalPatients']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">New Patients</div><div class="kpi-val">{{ number_format($kpis['newPatients']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Returning Patients</div><div class="kpi-val">{{ number_format($kpis['returningPatients']) }}</div></td>
            <td class="kpi-cell"><div class="kpi-label">Total Visits</div><div class="kpi-val">{{ number_format($kpis['totalVisits']) }}</div></td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Patient ID</th>
                <th>Full Name</th>
                <th>Gender</th>
                <th>Age</th>
                <th>Mobile</th>
                <th>City</th>
                <th class="text-center">Visits</th>
                <th>Last Visit</th>
                <th>Registered</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tz = \App\Services\PaymentService::getTimezone();
            @endphp
            @forelse($patients as $idx => $patient)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="nowrap"><strong>{{ $patient->patient_id }}</strong></td>
                    <td><strong>{{ $patient->name }}</strong></td>
                    <td>{{ ucfirst((string) $patient->gender) }}</td>
                    <td class="nowrap">{{ $patient->age_display }}</td>
                    <td class="nowrap">{{ $patient->mobile ?: '—' }}</td>
                    <td>{{ $patient->city ?: '—' }}</td>
                    <td class="text-center">{{ (int) ($patient->valid_visits_count ?? 0) }}</td>
                    <td class="nowrap">
                        {{ $patient->last_visit_at ? \Carbon\Carbon::parse($patient->last_visit_at)->timezone($tz)->format('d M Y') : '—' }}
                    </td>
                    <td class="nowrap">
                        {{ $patient->created_at ? $patient->created_at->copy()->timezone($tz)->format('d M Y') : '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 14px; color: #64748b;">No patient records match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
