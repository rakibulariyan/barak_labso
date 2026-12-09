<!doctype html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:9px;color:#172033} h1{font-size:16px;margin:0} .muted{color:#667085;margin:4px 0 14px} table{width:100%;border-collapse:collapse} th{background:#eef2f7;text-align:left;font-size:8px} th,td{padding:6px 4px;border-bottom:1px solid #d9e0ea} .right{text-align:right}
</style></head><body>
<h1>{{ $labName }} — Inventory Items</h1><div class="muted">Generated {{ $exportDate }}@if(array_filter($filters)) · Filtered directory export@endif</div>
<table><thead><tr><th>Code</th><th>Item</th><th>Category</th><th>Unit</th><th class="right">Available</th><th class="right">Min</th><th class="right">Max</th><th>Health</th><th>Status</th></tr></thead><tbody>
@foreach($items as $item) @php($stock = $item->stock) @php($health = $stock === 0 ? 'Out of Stock' : ($item->minimum_stock > 0 && $stock <= $item->minimum_stock ? 'Low Stock' : ($item->maximum_stock > 0 && $stock > $item->maximum_stock ? 'Overstock' : 'In Stock')))
<tr><td>{{ $item->item_code }}</td><td>{{ $item->name }}</td><td>{{ $item->category?->name }}</td><td>{{ $item->unit }}</td><td class="right">{{ $stock }}</td><td class="right">{{ $item->minimum_stock }}</td><td class="right">{{ $item->maximum_stock ?: 'Unlimited' }}</td><td>{{ $health }}</td><td>{{ $item->is_active ? 'Active' : 'Inactive' }}</td></tr>
@endforeach</tbody></table></body></html>
