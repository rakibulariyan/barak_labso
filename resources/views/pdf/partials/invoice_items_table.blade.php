@if($useTwoColumn)
    <table class="two-col-test-wrapper">
        <tr>
            <!-- Left Column -->
            <td class="two-col-cell">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 8%; text-align: center;">#</th>
                            <th style="width: 66%;">Investigation / Test Description</th>
                            <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leftItems as $item)
                            <tr>
                                <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td class="two-col-gap"></td>
            <!-- Right Column -->
            <td class="two-col-cell">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 8%; text-align: center;">#</th>
                            <th style="width: 66%;">Investigation / Test Description</th>
                            <th style="width: 26%; text-align: right;">Amount ({{ $currencySymbol }})</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rightItems as $item)
                            <tr>
                                <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                                <td style="font-weight: bold;">{{ $item['name'] }}</td>
                                <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>
@else
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">#</th>
                <th style="width: 70%;">Investigation / Test Description</th>
                <th style="width: 25%; text-align: right;">Amount ({{ $currencySymbol }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($singleItems as $item)
                <tr>
                    <td style="text-align: center; color: #555;">{{ $item['number'] }}</td>
                    <td style="font-weight: bold;">{{ $item['name'] }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($item['amount'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
