@php
    $prepared = $preparedRange ?? \App\Services\ReferenceRangeFormatter::prepare($res, $fallbackRange ?? null);
@endphp

@if($prepared['mode'] === 'plain')
    {{ $prepared['text'] }}
@else
    <table class="inline-range-table" style="width: 100%; border-collapse: collapse; border: none; margin: 0; padding: 0;">
        <tbody>
            @foreach($prepared['groups'] as $groupIndex => $group)
                @if($group['single_line'])
                    <tr>
                        <td style="border: none; padding: 1px 4px 1px 0; font-size: 9px; line-height: 1.25; font-weight: bold; color: #000000; text-align: left; vertical-align: top;">
                            {{ $group['heading'] }}
                        </td>
                        <td style="border: none; padding: 1px 0 1px 4px; font-size: 9px; line-height: 1.25; font-weight: bold; color: #000000; text-align: right; white-space: nowrap; vertical-align: top;">
                            {{ $group['entries'][0]['range'] }}
                        </td>
                    </tr>
                @else
                    <tr>
                        <td colspan="2" style="border: none; padding: {{ $groupIndex > 0 ? '3px' : '1px' }} 0 1px 0; font-size: 9px; line-height: 1.25; font-weight: bold; color: #000000; text-align: left;">
                            {{ $group['heading'] }}
                        </td>
                    </tr>
                    @foreach($group['entries'] as $entryIdx => $entry)
                        <tr style="background-color: {{ $entryIdx % 2 === 0 ? '#f7f7f7' : '#ffffff' }};">
                            <td style="border: none; padding: 1px 6px 1px 6px; font-size: 8.8px; line-height: 1.25; color: #222222; text-align: left; vertical-align: top;">
                                {{ $entry['label'] }}
                            </td>
                            <td style="border: none; padding: 1px 2px 1px 4px; font-size: 8.8px; line-height: 1.25; font-weight: bold; color: #000000; text-align: right; white-space: nowrap; vertical-align: top;">
                                {{ $entry['range'] }}
                            </td>
                        </tr>
                    @endforeach
                @endif
            @endforeach
        </tbody>
    </table>
@endif
