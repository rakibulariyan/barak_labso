<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Purchase Record - {{ $purchase->purchase_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm 15mm; }
        body { font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif; font-size: 9.5px; color: #1e293b; line-height: 1.4; margin: 0; padding: 0; }
        .header-table { width: 100%; border-bottom: 2px solid #0f2942; padding-bottom: 8px; margin-bottom: 12px; }
        .lab-name { font-size: 16px; font-weight: bold; color: #0f2942; text-transform: uppercase; }
        .lab-meta { font-size: 8.5px; color: #475569; text-align: right; }
        .title-banner { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 7px 12px; margin-bottom: 12px; display: table; width: 100%; box-sizing: border-box; }
        .title-left { display: table-cell; font-size: 12px; font-weight: bold; color: #0f2942; text-transform: uppercase; }
        .title-right { display: table-cell; text-align: right; font-size: 10px; font-weight: bold; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td { padding: 5px 8px; border: 1px solid #e2e8f0; font-size: 9px; }
        .info-table td.lbl { width: 18%; background: #f8fafc; font-weight: bold; color: #475569; }
        .info-table td.val { width: 32%; color: #0f172a; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items-table th { background: #0066cc; color: #fff; font-size: 8.5px; text-transform: uppercase; padding: 6px; border: 1px solid #0052a3; text-align: left; }
        .items-table td { padding: 5px 6px; border: 1px solid #cbd5e1; font-size: 8.5px; }
        .items-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .total-box { width: 42%; margin-left: auto; border: 1.5px solid #0f2942; border-collapse: collapse; }
        .total-box td { padding: 6px 10px; font-size: 10px; background: #eef2f7; font-weight: bold; color: #0f2942; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <div class="lab-name">{{ \App\Models\Setting::get('lab_name', 'BARAK PATHOLOGY LABORATORY') }}</div>
                <div style="font-size: 8.5px; color: #475569;">{{ \App\Models\Setting::get('lab_address', '') }}</div>
            </td>
            <td class="lab-meta">
                @if(\App\Models\Setting::get('lab_phone'))
                    Phone: {{ \App\Models\Setting::get('lab_phone') }}<br>
                @endif
                @if(\App\Models\Setting::get('lab_email'))
                    Email: {{ \App\Models\Setting::get('lab_email') }}
                @endif
            </td>
        </tr>
    </table>

    <div class="title-banner">
        <div class="title-left">Purchase Receipt &amp; Stock Inward Record</div>
        <div class="title-right">{{ $purchase->purchase_number }}</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="lbl">Supplier</td>
            <td class="val"><strong>{{ $purchase->supplier?->name ?? '—' }}</strong></td>
            <td class="lbl">Received Date</td>
            <td class="val">{{ $purchase->purchase_date?->format('d M Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Invoice No.</td>
            <td class="val">{{ $purchase->invoice_number ?: '—' }}</td>
            <td class="lbl">Recorded By</td>
            <td class="val">{{ $purchase->creator?->name ?? 'System' }}</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center">#</th>
                <th>Item</th>
                <th>Batch No.</th>
                <th>Expiry Date</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Cost (₹)</th>
                <th class="text-right">Line Total (₹)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($purchase->items as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->inventoryItem?->name ?? '—' }}</strong>
                        @if($item->inventoryItem?->item_code)
                            <br><span style="color:#64748b;">{{ $item->inventoryItem->item_code }}</span>
                        @endif
                    </td>
                    <td>{{ $item->batch_number }}</td>
                    <td>{{ $item->expiry_date?->format('d M Y') ?? '—' }}</td>
                    <td class="text-right">{{ $item->quantity }} {{ $item->inventoryItem?->unit ?? '' }}</td>
                    <td class="text-right">₹{{ number_format((float)$item->unit_cost, 2) }}</td>
                    <td class="text-right"><strong>₹{{ number_format((float)$item->total_cost, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="total-box">
        <tr>
            <td>Grand Purchase Total</td>
            <td class="text-right">₹{{ number_format((float)$purchase->total_cost, 2) }}</td>
        </tr>
    </table>
</body>
</html>
