@php
    $payments = $paymentsSubset ?? ($inv->relationLoaded('completedPayments') ? $inv->completedPayments : ($inv->payments ?? collect())->where('status', 'completed'));
    $showTotalsAndQr = $showSummary ?? true;
    $displaySubtotal = (float) $inv->subtotal;
    $displayDiscount = max(0, min((float)$inv->discount_amount, $displaySubtotal));
    $displayTax = isset($inv->tax_amount) && $inv->tax_amount > 0 ? (float)$inv->tax_amount : 0;
    $displayTotal = max(0, (float)$inv->total);
    $displayPaid = (float) $inv->amount_paid;
    $displayDue = max(0, (float)$inv->amount_due);
@endphp

<table class="bottom-section">
    <tr>
        <!-- Left Column: Payment Transaction History + Minimal Report QR Code -->
        <td style="width: {{ $showTotalsAndQr ? '50%' : '100%' }}; vertical-align: top; padding-right: 4px;">
            @if($payments && $payments->isNotEmpty())
                <div style="font-size: 6.8pt; font-weight: bold; text-transform: uppercase; margin-bottom: 1.5px; color: #333;">
                    Payment Transactions
                </div>
                <table class="payments-table">
                    <thead>
                        <tr>
                            <th style="width: 27%;">Date</th>
                            <th style="width: 22%;">Mode</th>
                            <th style="width: 25%;">Ref / Txn</th>
                            <th style="width: 26%; text-align: right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $pay)
                            <tr>
                                <td>{{ $pay->payment_date ? ($pay->payment_date instanceof \Carbon\Carbon ? $pay->payment_date : \Carbon\Carbon::parse($pay->payment_date))->format('d-M-Y') : '-' }}</td>
                                <td style="font-weight: bold;">{{ strtoupper($pay->payment_method ?: 'CASH') }}</td>
                                <td>{{ $pay->reference_number ?: '-' }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ $currencySymbol }}{{ number_format($pay->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @elseif($showTotalsAndQr)
                <div style="font-size: 6.8pt; color: #777; border: 0.5px dashed #ccc; padding: 3px; border-radius: 2px;">
                    <strong>Payment Info:</strong> No recorded payments. Complete settlement at billing desk.
                </div>
            @endif

            @if($showTotalsAndQr && !empty($qrUrl))
                @php
                    $invQrData = \App\Services\QrCodeService::pngDataUri($qrUrl, 4, 2);
                @endphp
                <table style="width: auto; margin-top: 4px; border-collapse: collapse; border: none;">
                    <tr>
                        <td style="width: 21mm; vertical-align: middle; padding: 0 5px 0 0; border: none;">
                            <img src="{{ $invQrData }}" style="width: 20mm; height: 20mm; display: block;" alt="Scan for Report">
                        </td>
                        <td style="vertical-align: middle; text-align: left; padding: 0; border: none;">
                            <div style="font-size: 7pt; font-weight: bold; color: #000000; line-height: 1.2;">Scan for Report</div>
                            <div style="font-size: 6.2pt; color: #475569; line-height: 1.2; margin-top: 1px;">Check status &amp; download</div>
                        </td>
                    </tr>
                </table>
            @endif
        </td>

        @if($showTotalsAndQr)
            <!-- Right Column: Calculation Totals -->
            <td style="width: 50%; vertical-align: top; padding-left: 4px;">
                <table class="calculation-table">
                    <tr>
                        <td style="width: 55%; color: #444;">Subtotal:</td>
                        <td style="width: 45%; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displaySubtotal, 2) }}</td>
                    </tr>
                    @if($displayDiscount > 0)
                        <tr>
                            <td style="color: #444;">Discount:</td>
                            <td style="font-weight: bold; color: #c62828;">- {{ $currencySymbol }}{{ number_format($displayDiscount, 2) }}</td>
                        </tr>
                    @endif
                    @if($displayTax > 0)
                        <tr>
                            <td style="color: #444;">Tax:</td>
                            <td style="font-weight: bold;">+ {{ $currencySymbol }}{{ number_format($displayTax, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="grand-total-row">
                        <td>Grand Total:</td>
                        <td>{{ $currencySymbol }}{{ number_format($displayTotal, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="color: #444;">Amount Received:</td>
                        <td style="font-weight: bold; color: #2e7d32;">{{ $currencySymbol }}{{ number_format($displayPaid, 2) }}</td>
                    </tr>
                    <tr class="due-row">
                        <td>Outstanding Balance:</td>
                        <td style="color: {{ $displayDue > 0 ? '#b71c1c' : '#000' }}; font-weight: bold;">{{ $currencySymbol }}{{ number_format($displayDue, 2) }}</td>
                    </tr>
                </table>
            </td>
        @endif
    </tr>
</table>
