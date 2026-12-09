<!doctype html>
<html><head><meta charset="utf-8"><style>body{font:9px DejaVu Sans,sans-serif;color:#243246}table{width:100%;border-collapse:collapse}td,th{padding:5px;border-bottom:1px solid #ddd;text-align:left}th{background:#eef2f6}</style></head><body>
<h1>Stock Status</h1><p>{{ ucfirst($tab) }} · Current balances · Generated {{ now()->format('d M Y H:i') }}</p>
<table><thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)
<tr>@foreach($row as $cell)<td>{{ $cell ?? 'Unknown' }}</td>@endforeach</tr>
@empty
<tr><td colspan="{{ count($headings) }}">No matching records.</td></tr>
@endforelse
</tbody></table></body></html>
