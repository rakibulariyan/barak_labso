@if($headerMode === 'letterhead')
    <div style="height: 22mm;"></div>
@elseif($headerMode !== 'none' && $headerMode !== 'without_header' && $headerMode !== 'no_header')
    <table class="header-table">
        <tr>
            @if($hasLogo)
                <td style="width: 45px; vertical-align: middle; padding-right: 5px;">
                    <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 35px; max-width: 45px; object-fit: contain;">
                </td>
            @endif
            <td class="lab-name" style="vertical-align: middle; width: {{ $hasLogo ? '45%' : '48%' }};">
                {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
            </td>
            <td class="lab-details" style="vertical-align: middle; width: {{ $hasLogo ? 'auto' : '52%' }};">
                {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} &bull; Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
            </td>
        </tr>
    </table>
@endif
