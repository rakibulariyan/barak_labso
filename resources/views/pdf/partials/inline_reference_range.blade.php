@php
    $prepared = $preparedRange ?? \App\Services\ReferenceRangeFormatter::prepare($res, $fallbackRange ?? null);
    $lines = $prepared['lines'] ?? [$prepared['text'] ?? '—'];
    $needsUnicodeFont = preg_match('/[^\x00-\xFF\x{2013}\x{2014}]/u', implode('', $lines)) === 1;
@endphp
<div style="{{ $needsUnicodeFont ? "font-family: 'DejaVu Sans', sans-serif; " : '' }}font-weight: normal; font-size: 9.5px; line-height: 1.28; text-align: left; color: #000000;">@foreach($lines as $idx => $line)@if($idx > 0)<br>@endif{{ $line }}@endforeach</div>
