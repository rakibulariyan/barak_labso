@if($headerMode === 'letterhead')
    <div style="height: 22mm;"></div>
@elseif($headerMode !== 'none' && $headerMode !== 'without_header' && $headerMode !== 'no_header')
    <table class="header-table" style="width: 100%; table-layout: fixed;">
        <tr>
            <td style="width: 55%; vertical-align: middle; text-align: left;">
                @if($hasLogo)
                    <table style="width: auto; table-layout: auto; border-collapse: collapse;">
                        <tr>
                            <td style="vertical-align: middle; padding-right: 6px;">
                                <img src="{{ public_path('storage/' . $reportLogo) }}" alt="Logo" style="max-height: 35px; max-width: 45px; object-fit: contain;">
                            </td>
                            <td class="lab-name" style="vertical-align: middle; text-align: left;">
                                {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                            </td>
                        </tr>
                    </table>
                @else
                    <div class="lab-name" style="text-align: left;">
                        {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                    </div>
                @endif
            </td>
            <td class="lab-details" style="vertical-align: middle; width: 45%; text-align: right;">
                {{ \App\Models\Setting::get('lab_address', '123 Medical Blvd, Delhi') }}<br>
                Phone: {{ \App\Models\Setting::get('lab_phone', '+91 98765 43210') }} &bull; Email: {{ \App\Models\Setting::get('lab_email', 'contact@baraklab.com') }}
            </td>
        </tr>
    </table>
@endif
