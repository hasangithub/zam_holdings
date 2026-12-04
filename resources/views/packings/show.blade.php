
@extends('layouts.app')

@section('title', 'View Shipment Plan')

@section('content')

<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">

            <h3 class="card-title">
                <i class="fas fa-list mr-1"></i>
                Shipment Weight #{{ $packing->packing_no }}
            </h3>

            <div class="card-tools">

                <a href="{{ route('packings.pdf', $packing->id) }}"
                   target="_blank"
                   class="btn btn-sm btn-danger">

                    <i class="fas fa-file-pdf"></i> PDF

                </a>

            </div>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-sm table-striped table-erp">

                    <thead class="thead-dark">

                        <tr>

                            <th>Item</th>

                            <th class="text-right">Actual Weight</th>

                            {{-- EXISTING CUSTOMERS --}}
                            @foreach($customers as $customer)

                                <th class="text-right">
                                    {{ $customer->name }}
                                </th>

                            @endforeach

                            {{-- CUSTOM CUSTOMERS --}}
                            @foreach($customCustomers as $customCustomer)

                                <th class="text-right">
                                    {{ $customCustomer }}
                                </th>

                            @endforeach

                            <th class="text-right">Customer Total</th>
                            <th class="text-right">Reject</th>
                            <th class="text-right">Market</th>
                            <th class="text-right">Stock</th>
                            <th class="text-right">Total Allocated</th>
                            <th class="text-right">Difference</th>

                        </tr>

                    </thead>

                    <tbody>

                        @php

                            $currentCategory = null;

                            $catActual = 0;
                            $catCustomer = 0;
                            $catReject = 0;
                            $catMarket = 0;
                            $catStock = 0;
                            $catAllocated = 0;
                            $catDifference = 0;

                        @endphp

                        @forelse($packing->items as $packingItem)

                            @php

                                $categoryId = optional($packingItem->item)->category_id ?? 'uncategorized';

                                $categoryName = optional(optional($packingItem->item)->category)->name
                                    ?? 'Uncategorized';

                                // Customer total includes existing and custom customers
                                $customerTotal = $packingItem->customers
                                    ->sum('packed_weight');

                                $actualWeight = (float) ($packingItem->actual_weight ?? 0);

                                $reject = (float) ($packingItem->reject ?? 0);
                                $market = (float) ($packingItem->market ?? 0);
                                $stock = (float) ($packingItem->stock ?? 0);

                                $totalAllocated =
                                    $customerTotal +
                                    $reject +
                                    $market +
                                    $stock;

                                $difference = $actualWeight - $totalAllocated;

                            @endphp

                            {{-- CATEGORY CHANGE --}}
                            @if($currentCategory !== $categoryId)

                                {{-- PREVIOUS CATEGORY TOTAL --}}
                                @if($currentCategory !== null)

                                    <tr class="table-warning font-weight-bold">

                                        <td class="text-right">
                                            Category Total
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catActual, 2) }}
                                        </td>

                                        @foreach($customers as $customer)
                                            <td></td>
                                        @endforeach

                                        @foreach($customCustomers as $customCustomer)
                                            <td></td>
                                        @endforeach

                                        <td class="text-right">
                                            {{ number_format($catCustomer, 2) }}
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catReject, 2) }}
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catMarket, 2) }}
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catStock, 2) }}
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catAllocated, 2) }}
                                        </td>

                                        <td class="text-right">
                                            {{ number_format($catDifference, 2) }}
                                        </td>

                                    </tr>

                                @endif

                                {{-- RESET CATEGORY TOTALS --}}
                                @php

                                    $currentCategory = $categoryId;

                                    $catActual = 0;
                                    $catCustomer = 0;
                                    $catReject = 0;
                                    $catMarket = 0;
                                    $catStock = 0;
                                    $catAllocated = 0;
                                    $catDifference = 0;

                                @endphp

                                {{-- CATEGORY HEADING --}}
                                <tr class="bg-primary text-white">

                                    <td colspan="{{ 8 + $customers->count() + $customCustomers->count() }}">

                                        <i class="fas fa-folder"></i>
                                        {{ $categoryName }}

                                    </td>

                                </tr>

                            @endif

                            {{-- ADD TO CATEGORY TOTALS --}}
                            @php

                                $catActual += $actualWeight;
                                $catCustomer += $customerTotal;
                                $catReject += $reject;
                                $catMarket += $market;
                                $catStock += $stock;
                                $catAllocated += $totalAllocated;
                                $catDifference += $difference;

                            @endphp

                            {{-- ITEM ROW --}}
                            <tr>

                                <td>
                                    <strong>
                                        {{ optional($packingItem->item)->name ?? 'Unknown Item' }}
                                    </strong>
                                </td>

                                <td class="text-right">
                                    {{ number_format($actualWeight, 2) }}
                                </td>

                                {{-- EXISTING CUSTOMER WEIGHTS --}}
                                @foreach($customers as $customer)

                                    @php

                                        $weight = $packingItem->customers
                                            ->where('customer_id', $customer->id)
                                            ->sum('packed_weight');

                                    @endphp

                                    <td class="text-right">

                                        {{ $weight > 0 ? number_format($weight, 2) : '-' }}

                                    </td>

                                @endforeach

                                {{-- CUSTOM CUSTOMER WEIGHTS --}}
                                @foreach($customCustomers as $customCustomer)

                                    @php

                                        $weight = $packingItem->customers
                                            ->where('custom_customer_name', $customCustomer)
                                            ->sum('packed_weight');

                                    @endphp

                                    <td class="text-right">

                                        {{ $weight > 0 ? number_format($weight, 2) : '-' }}

                                    </td>

                                @endforeach

                                <td class="text-right font-weight-bold">
                                    {{ number_format($customerTotal, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($reject, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($market, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($stock, 2) }}
                                </td>

                                <td class="text-right font-weight-bold">
                                    {{ number_format($totalAllocated, 2) }}
                                </td>

                                <td class="text-right font-weight-bold
                                    {{ abs($difference) < 0.000001 ? 'text-success' : 'text-danger' }}">

                                    {{ number_format($difference, 2) }}

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="{{ 8 + $customers->count() + $customCustomers->count() }}"
                                    class="text-center">

                                    No packing items found.

                                </td>
                            </tr>

                        @endforelse

                        {{-- LAST CATEGORY TOTAL --}}
                        @if($currentCategory !== null)

                            <tr class="table-warning font-weight-bold">

                                <td class="text-right">
                                    Category Total
                                </td>

                                <td class="text-right">
                                    {{ number_format($catActual, 2) }}
                                </td>

                                @foreach($customers as $customer)
                                    <td></td>
                                @endforeach

                                @foreach($customCustomers as $customCustomer)
                                    <td></td>
                                @endforeach

                                <td class="text-right">
                                    {{ number_format($catCustomer, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($catReject, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($catMarket, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($catStock, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($catAllocated, 2) }}
                                </td>

                                <td class="text-right">
                                    {{ number_format($catDifference, 2) }}
                                </td>

                            </tr>

                        @endif

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

@endsection
