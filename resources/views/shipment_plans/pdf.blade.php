
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">

    <title>Shipment Plan</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 15px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8px;
            color: #222;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }

        .header h2 {
            margin: 0 0 4px;
            font-size: 15px;
        }

        .header p {
            margin: 2px 0;
            font-size: 9px;
        }

        .details {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .details td {
            padding: 5px;
            border: 1px solid #bbb;
            font-size: 8px;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.report th,
        table.report td {
            border: 1px solid #777;
            padding: 3px 2px;
            vertical-align: middle;
            word-wrap: break-word;
            font-size: 7px;
            text-align: center;
        }

        table.report td:first-child {
            text-align: left;
            font-weight: bold;
        }

        table.report tfoot td {
            background: #e9ecef;
            font-weight: bold;
        }

        .negative {
            color: red;
        }

        .footer {
            margin-top: 12px;
            text-align: right;
            font-size: 7px;
            color: #666;
        }
    </style>
</head>

<body>

    @php

        // Get all custom customer names used in this shipment plan
        $customCustomers = $shipmentPlan->items
            ->flatMap(function ($planItem) {
                return $planItem->customers
                    ->whereNull('customer_id')
                    ->pluck('custom_customer_name');
            })
            ->filter()
            ->unique()
            ->values();

        // Grand totals
        $grandStock = 0;
        $grandActual = 0;
        $grandTotal = 0;
        $grandBalance = 0;

        // Customer-wise totals
        $customerTotals = [];

        foreach ($customers as $customer) {
            $customerTotals[$customer->id] = 0;
        }

        // Custom customer totals
        $customCustomerTotals = [];

        foreach ($customCustomers as $customCustomer) {
            $customCustomerTotals[$customCustomer] = 0;
        }

    @endphp

    <div class="header">

        <h2>SHIPMENT PLAN</h2>

        <p>Shipment Plan #{{ $shipmentPlan->id }}</p>

    </div>

    <table class="details">

        <tr>

            <td>
                <strong>Shipment Plan No:</strong>
                {{ $shipmentPlan->id }}
            </td>

            <td>
                <strong>Date:</strong>
                {{ $shipmentPlan->shipment_date
                    ? \Carbon\Carbon::parse($shipmentPlan->shipment_date)->format('Y-m-d')
                    : '-' }}
            </td>

        </tr>

        @if(!empty($shipmentPlan->remarks))

            <tr>
                <td colspan="2">
                    <strong>Remarks:</strong>
                    {{ $shipmentPlan->remarks }}
                </td>
            </tr>

        @endif

    </table>

    <table class="report">

        <thead>

            <tr>

                <th style="width:12%;">
                    Item
                </th>

                <th style="width:9%;">
                    Stock
                </th>

                <th style="width:9%;">
                    Actual Weight
                </th>

                {{-- EXISTING CUSTOMERS --}}
                @foreach($customers as $customer)

                    <th>
                        {{ $customer->name }}
                    </th>

                @endforeach

                {{-- CUSTOM CUSTOMERS --}}
                @foreach($customCustomers as $customCustomer)

                    <th>
                        {{ $customCustomer }}
                    </th>

                @endforeach

                <th style="width:9%;">
                    Total
                </th>

                <th style="width:9%;">
                    Balance
                </th>

            </tr>

        </thead>

        <tbody>

            @forelse($shipmentPlan->items as $planItem)

                @php

                    $item = $planItem->item;

                    $stock = (float) ($item->stock_qty ?? 0);

                    $actualWeight = (float) ($planItem->actual_weight ?? 0);

                    $itemCustomers = $planItem->customers;

                    // Total allocated weight for this item
                    $total = (float) $itemCustomers->sum('planned_weight');

                    // Correct balance calculation
                    $balance = $actualWeight - $total;

                    // Grand totals
                    $grandStock += $stock;
                    $grandActual += $actualWeight;
                    $grandTotal += $total;
                    $grandBalance += $balance;

                @endphp

                <tr>

                    {{-- ITEM --}}
                    <td>
                        {{ $item->name ?? '' }}
                    </td>

                    {{-- AVAILABLE STOCK --}}
                    <td>
                        {{ number_format($stock, 3) }}
                    </td>

                    {{-- ACTUAL WEIGHT --}}
                    <td>
                        {{ number_format($actualWeight, 3) }}
                    </td>

                    {{-- EXISTING CUSTOMER ALLOCATIONS --}}
                    @foreach($customers as $customer)

                        @php

                            $record = $itemCustomers->firstWhere(
                                'customer_id',
                                $customer->id
                            );

                            $weight = (float) ($record->planned_weight ?? 0);

                            $customerTotals[$customer->id] += $weight;

                        @endphp

                        <td>
                            {{ $weight > 0 ? number_format($weight, 3) : '' }}
                        </td>

                    @endforeach

                    {{-- CUSTOM CUSTOMER ALLOCATIONS --}}
                    @foreach($customCustomers as $customCustomer)

                        @php

                            $record = $itemCustomers
                                ->whereNull('customer_id')
                                ->firstWhere(
                                    'custom_customer_name',
                                    $customCustomer
                                );

                            $weight = (float) ($record->planned_weight ?? 0);

                            $customCustomerTotals[$customCustomer] += $weight;

                        @endphp

                        <td>
                            {{ $weight > 0 ? number_format($weight, 3) : '' }}
                        </td>

                    @endforeach

                    {{-- TOTAL ALLOCATED --}}
                    <td>
                        {{ number_format($total, 3) }}
                    </td>

                    {{-- BALANCE: ACTUAL WEIGHT - ALLOCATED --}}
                    <td class="{{ $balance < 0 ? 'negative' : '' }}">
                        {{ number_format($balance, 3) }}
                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="{{ $customers->count() + $customCustomers->count() + 5 }}"
                        style="text-align:center;">

                        No shipment items found

                    </td>

                </tr>

            @endforelse

        </tbody>

        {{-- GRAND TOTAL --}}
        @if($shipmentPlan->items->count())

            <tfoot>

                <tr>

                    <td>
                        Grand Total
                    </td>

                    {{-- STOCK TOTAL --}}
                    <td>
                        {{ number_format($grandStock, 3) }}
                    </td>

                    {{-- ACTUAL WEIGHT TOTAL --}}
                    <td>
                        {{ number_format($grandActual, 3) }}
                    </td>

                    {{-- EXISTING CUSTOMER TOTALS --}}
                    @foreach($customers as $customer)

                        <td>
                            {{ number_format($customerTotals[$customer->id], 3) }}
                        </td>

                    @endforeach

                    {{-- CUSTOM CUSTOMER TOTALS --}}
                    @foreach($customCustomers as $customCustomer)

                        <td>
                            {{ number_format($customCustomerTotals[$customCustomer], 3) }}
                        </td>

                    @endforeach

                    {{-- TOTAL ALLOCATED --}}
                    <td>
                        {{ number_format($grandTotal, 3) }}
                    </td>

                    {{-- GRAND BALANCE --}}
                    <td class="{{ $grandBalance < 0 ? 'negative' : '' }}">
                        {{ number_format($grandBalance, 3) }}
                    </td>

                </tr>

            </tfoot>

        @endif

    </table>

    <div class="footer">

        Generated on {{ now()->format('Y-m-d H:i') }}

    </div>

</body>

</html>
