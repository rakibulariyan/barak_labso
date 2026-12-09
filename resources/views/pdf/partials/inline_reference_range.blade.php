@php
    $prepared = $preparedRange ?? \App\Services\ReferenceRangeFormatter::prepare($res, $fallbackRange ?? null);
    $lines = $prepared['lines'] ?? [$prepared['text'] ?? '—'];
@endphp
<div style="font-weight: normal; font-size: 9.5px; line-height: 1.28; text-align: left; color: #000000;">@foreach($lines as $idx => $line)@if($idx > 0)<br>@endif{{ $line }}@endforeach</div>
