
@extends('layouts.app')

@section('title', 'Shipment Plan Details')

@section('content')

@php
    // Collect all custom customer names used in this shipment plan
    $customCustomers = $shipmentPlan->items
        ->flatMap(function ($planItem) {
            return $planItem->customers
                ->whereNull('customer_id')
                ->pluck('custom_customer_name');
        })
        ->filter()
        ->unique()
        ->values();

    $totalActualWeight = 0;
    $grandAllocated = 0;
    $grandBalance = 0;

    $customerTotals = [];
    $customCustomerTotals = [];

    foreach ($customers as $customer) {
        $customerTotals[$customer->id] = 0;
    }

    foreach ($customCustomers as $customCustomer) {
        $customCustomerTotals[$customCustomer] = 0;
    }
@endphp

<div class="container-fluid">

    <div class="card">

        <div class="card-header">

            <h3 class="card-title">
                Shipment Plan Details
            </h3>

            <div class="card-tools">

                <a href="{{ route('shipment-plans.index') }}"
                   class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Back
                </a>

                <a href="{{ route('shipment-plans.pdf', $shipmentPlan->id) }}"
                target="_blank"
                class="btn btn-danger btn-sm">
                    <i class="fas fa-file-pdf"></i> PDF
                </a>

                <a href="{{ route('shipment-plans.edit', $shipmentPlan->id) }}"
                   class="btn btn-warning btn-sm">
                    <i class="fas fa-edit"></i> Edit
                </a>

            </div>

        </div>

        <div class="card-body">

            {{-- SHIPMENT PLAN DETAILS --}}
            <div class="row mb-3">

                <div class="col-md-3">
                    <strong>Plan No:</strong>
                    {{ $shipmentPlan->plan_no ?? '-' }}
                </div>

                <div class="col-md-3">
                    <strong>Shipment Date:</strong>
                    {{ $shipmentPlan->shipment_date
                        ? \Carbon\Carbon::parse($shipmentPlan->shipment_date)->format('d-m-Y')
                        : '-' }}
                </div>

                <div class="col-md-6">
                    <strong>Remarks:</strong>
                    {{ $shipmentPlan->remarks ?? '-' }}
                </div>

            </div>

            <hr>

            {{-- ITEM ALLOCATION TABLE --}}
            <div class="table-responsive">

                <table class="table table-bordered table-sm table-erp">

                    <thead class="thead-light">

                        <tr>

                            <th rowspan="2" style="min-width:180px">
                                Item
                            </th>

                            <th rowspan="2" style="min-width:60px">
                                 Stock
                            </th>

                            <th rowspan="2" style="min-width:60px">
                                 Weight
                            </th>

                            {{-- EXISTING CUSTOMERS --}}
                            @foreach($customers as $customer)

                                <th class="text-center" style="min-width:140px">
                                    {{ $customer->name }}
                                </th>

                            @endforeach

                            {{-- CUSTOM CUSTOMERS --}}
                            @foreach($customCustomers as $customCustomer)

                                <th class="text-center" style="min-width:140px">

                                    {{ $customCustomer }}

                                    <small class="d-block text-success">
                                        Custom Customer
                                    </small>

                                </th>

                            @endforeach

                            <th rowspan="2"
                                class="text-right"
                                style="min-width:120px">
                                Allocated
                            </th>

                            <th rowspan="2"
                                class="text-right"
                                style="min-width:120px">
                                Balance
                            </th>

                        </tr>

                        <tr>

                            @foreach($customers as $customer)
                                <th class="text-center text-primary">
                                    Planned Weight
                                </th>
                            @endforeach

                            @foreach($customCustomers as $customCustomer)
                                <th class="text-center text-primary">
                                    Planned Weight
                                </th>
                            @endforeach

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($shipmentPlan->items as $planItem)

                            @php
                                $item = $planItem->item;

                                $actualWeight = (float) ($planItem->actual_weight ?? 0);

                                $itemAllocations = $planItem->customers;

                                $allocated = (float) $itemAllocations->sum('planned_weight');

                                // Correct calculation:
                                // Actual Weight - Total Allocated Weight
                                $balance = $actualWeight - $allocated;

                                $totalActualWeight += $actualWeight;
                                $grandAllocated += $allocated;
                                $grandBalance += $balance;
                            @endphp

                            <tr>

                                {{-- ITEM --}}
                                <td>
                                    {{ $item->name ?? '-' }}
                                </td>

                                {{-- AVAILABLE STOCK --}}
                                <td class="text-right">
                                    {{ number_format((float) ($item->stock_qty ?? 0), 3) }}
                                </td>

                                {{-- ACTUAL WEIGHT --}}
                                <td class="text-right font-weight-bold">
                                    {{ number_format($actualWeight, 3) }}
                                </td>

                                {{-- EXISTING CUSTOMER ALLOCATIONS --}}
                                @foreach($customers as $customer)

                                    @php
                                        $allocation = $itemAllocations->firstWhere(
                                            'customer_id',
                                            $customer->id
                                        );

                                        $weight = (float) ($allocation->planned_weight ?? 0);

                                        $customerTotals[$customer->id] += $weight;
                                    @endphp

                                    <td class="text-right">
                                        {{ number_format($weight, 3) }}
                                    </td>

                                @endforeach

                                {{-- CUSTOM CUSTOMER ALLOCATIONS --}}
                                @foreach($customCustomers as $customCustomer)

                                    @php
                                        $allocation = $itemAllocations->first(
                                            function ($allocation) use ($customCustomer) {
                                                return $allocation->customer_id === null
                                                    && $allocation->custom_customer_name === $customCustomer;
                                            }
                                        );

                                        $weight = (float) ($allocation->planned_weight ?? 0);

                                        $customCustomerTotals[$customCustomer] += $weight;
                                    @endphp

                                    <td class="text-right">
                                        {{ number_format($weight, 3) }}
                                    </td>

                                @endforeach

                                {{-- ALLOCATED --}}
                                <td class="text-right font-weight-bold">
                                    {{ number_format($allocated, 3) }}
                                </td>

                                {{-- BALANCE --}}
                                <td class="text-right font-weight-bold {{ $balance < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($balance, 3) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="{{ 5 + $customers->count() + $customCustomers->count() }}"
                                    class="text-center text-muted">
                                    No shipment items found.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    {{-- TOTALS --}}
                    <tfoot class="bg-light">

                        <tr>

                            <th colspan="2" class="text-right">
                                Total
                            </th>

                            <th class="text-right">
                                {{ number_format($totalActualWeight, 3) }}
                            </th>

                            {{-- EXISTING CUSTOMER TOTALS --}}
                            @foreach($customers as $customer)

                                <th class="text-right">
                                    {{ number_format($customerTotals[$customer->id], 3) }}
                                </th>

                            @endforeach

                            {{-- CUSTOM CUSTOMER TOTALS --}}
                            @foreach($customCustomers as $customCustomer)

                                <th class="text-right">
                                    {{ number_format($customCustomerTotals[$customCustomer], 3) }}
                                </th>

                            @endforeach

                            <th class="text-right">
                                {{ number_format($grandAllocated, 3) }}
                            </th>

                            <th class="text-right {{ $grandBalance < 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($grandBalance, 3) }}
                            </th>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>

    </div>

</div>

@endsection
