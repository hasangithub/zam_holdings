
@extends('layouts.app')

@section('title', isset($plan) ? 'Edit Shipment Plan' : 'Create Shipment Plan')

@section('content')

<div class="container-fluid">

    <form method="POST"
          action="{{ isset($plan)
                ? route('shipment-plans.update', $plan->id)
                : route('shipment-plans.store') }}">

        @csrf

        @if(isset($plan))
            @method('PUT')
        @endif

        <input type="hidden" name="step" value="2">

        <div class="card">

            <div class="card-header">
                <h3 class="card-title">
                    {{ isset($plan) ? 'Edit Shipment Plan' : 'Create Shipment Plan' }}
                </h3>

                @if(isset($plan))
                    <div class="card-tools">
                        <strong>{{ $plan->plan_no }}</strong>
                    </div>
                @endif
            </div>

            <div class="card-body">

                {{-- VALIDATION ERRORS --}}
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- HEADER DETAILS --}}
                <div class="row mb-3">

                    <div class="col-md-3">
                        <label>Shipment Date</label>

                        <input type="date"
                               name="shipment_date"
                               class="form-control form-control-sm"
                               value="{{ old('shipment_date', isset($plan) ? \Carbon\Carbon::parse($plan->shipment_date)->format('Y-m-d') : date('Y-m-d')) }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label>Remarks</label>

                        <input type="text"
                               name="remarks"
                               class="form-control form-control-sm"
                               value="{{ old('remarks', $plan->remarks ?? '') }}"
                               placeholder="Remarks">
                    </div>

                    <div class="col-md-3 text-right">
                        <label class="d-block">&nbsp;</label>

                        <button type="button"
                                class="btn btn-success btn-sm"
                                id="addCustomCustomer">

                            <i class="fas fa-plus"></i>
                            Add Custom Customer

                        </button>
                    </div>

                </div>

                {{-- SHIPMENT ITEMS TABLE --}}
                <div class="table-responsive">

                    <table class="table table-bordered table-sm table-erp"
                           id="shipmentTable">

                        <thead class="thead-light">

                            <tr>

                                <th rowspan="2" style="min-width:180px">
                                    Item
                                </th>

                                <th rowspan="2" style="min-width:110px">
                                    Available Stock
                                </th>

                                <th rowspan="2" style="min-width:130px">
                                    Actual Weight
                                </th>

                                {{-- EXISTING CUSTOMERS --}}
                                @foreach($customers as $customer)

                                    <th class="customer-column text-center"
                                        data-customer-name="{{ $customer->name }}"
                                        style="min-width:150px">

                                        {{ $customer->name }}

                                    </th>

                                @endforeach

                                {{-- EXISTING CUSTOM CUSTOMERS --}}
                                @foreach($customCustomers as $customCustomer)

                                    <th class="customer-column custom-column text-center"
                                        data-customer-name="{{ $customCustomer }}"
                                        style="min-width:150px">

                                        {{ $customCustomer }}

                                        <small class="d-block text-success">
                                            Custom Customer
                                        </small>

                                    </th>

                                @endforeach

                                {{-- FIXED SUMMARY COLUMNS --}}
                                <th rowspan="2"
                                    style="min-width:120px"
                                    class="text-right allocated-header">

                                    Allocated

                                </th>

                                <th rowspan="2"
                                    style="min-width:120px"
                                    class="text-right balance-header">

                                    Balance

                                </th>

                            </tr>

                            <tr>

                                @foreach($customers as $customer)

                                    <th class="customer-column text-center text-primary">
                                        Planned Weight
                                    </th>

                                @endforeach

                                @foreach($customCustomers as $customCustomer)

                                    <th class="customer-column custom-column text-center text-primary">
                                        Planned Weight
                                    </th>

                                @endforeach

                            </tr>

                        </thead>

                        <tbody>

                            @foreach($items as $index => $item)

                                @php
                                    $itemAllocations = $item->customerAllocations ?? collect();

                                    $allocated = $itemAllocations->sum('planned_weight');
                                @endphp

                                <tr class="item-row"
                                    data-index="{{ $index }}">

                                    {{-- ITEM --}}
                                    <td>

                                        <strong>{{ $item->name }}</strong>

                                        <input type="hidden"
                                               name="allocations[{{ $index }}][item_id]"
                                               value="{{ $item->id }}">

                                    </td>

                                    {{-- AVAILABLE STOCK --}}
                                    <td class="text-right">

                                        {{ number_format($item->stock_qty ?? 0, 3) }}

                                    </td>

                                    {{-- ACTUAL WEIGHT --}}
                                    <td>

                                        <input type="number"
                                               step="0.001"
                                               min="0"
                                               name="allocations[{{ $index }}][actual_weight]"
                                               class="form-control form-control-sm actual-weight"
                                               value="{{ old("allocations.$index.actual_weight", $item->actual_weight ?? '') }}"
                                               placeholder="0.000">

                                    </td>

                                    {{-- EXISTING CUSTOMERS --}}
                                    @foreach($customers as $customer)

                                        @php
                                            $allocation = $itemAllocations->firstWhere(
                                                'customer_id',
                                                $customer->id
                                            );
                                        @endphp

                                        <td class="customer-column">

                                            <input type="hidden"
                                                   name="allocations[{{ $index }}][customers][customer_{{ $customer->id }}][customer_id]"
                                                   value="{{ $customer->id }}">

                                            <input type="number"
                                                   step="0.001"
                                                   min="0"
                                                   name="allocations[{{ $index }}][customers][customer_{{ $customer->id }}][planned_weight]"
                                                   class="form-control form-control-sm planned-weight"
                                                   value="{{ old("allocations.$index.customers.customer_{$customer->id}.planned_weight", $allocation->planned_weight ?? '') }}"
                                                   placeholder="0.000">

                                        </td>

                                    @endforeach

                                    {{-- EXISTING CUSTOM CUSTOMERS --}}
                                    @foreach($customCustomers as $customIndex => $customCustomer)

                                        @php
                                            $allocation = $itemAllocations->first(
                                                fn($a) => $a->customer_id === null
                                                    && $a->custom_customer_name === $customCustomer
                                            );
                                        @endphp

                                        <td class="customer-column custom-column">

                                            <input type="hidden"
                                                   name="allocations[{{ $index }}][customers][custom_{{ $customIndex }}][custom_customer_name]"
                                                   value="{{ $customCustomer }}">

                                            <input type="number"
                                                   step="0.001"
                                                   min="0"
                                                   name="allocations[{{ $index }}][customers][custom_{{ $customIndex }}][planned_weight]"
                                                   class="form-control form-control-sm planned-weight"
                                                   value="{{ old("allocations.$index.customers.custom_{$customIndex}.planned_weight", $allocation->planned_weight ?? '') }}"
                                                   placeholder="0.000">

                                        </td>

                                    @endforeach

                                    {{-- ALLOCATED TOTAL --}}
                                    <td class="text-right font-weight-bold allocated-weight">
                                        {{ number_format($allocated, 3) }}
                                    </td>

                                    {{-- BALANCE --}}
                                    <td class="text-right font-weight-bold balance-weight">
                                        0.000
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                        {{-- FOOTER --}}
                        <tfoot class="bg-light">

                            <tr>

                                <th colspan="2" class="text-right">
                                    Total
                                </th>

                                <th class="text-right" id="totalActualWeight">
                                    0.000
                                </th>

                                <th colspan="{{ $customers->count() + $customCustomers->count() }}"
                                    id="customerTotalColumns">
                                </th>

                                <th class="text-right" id="grandAllocated">
                                    0.000
                                </th>

                                <th class="text-right" id="grandBalance">
                                    0.000
                                </th>

                            </tr>

                        </tfoot>

                    </table>

                </div>

                {{-- BUTTONS --}}
                <div class="mt-3 text-right">

                    <a href="{{ route('shipment-plans.index') }}"
                       class="btn btn-secondary btn-sm">

                        <i class="fas fa-times"></i>
                        Cancel

                    </a>

                    <button type="submit"
                            class="btn btn-primary btn-sm">

                        <i class="fas fa-save"></i>

                        {{ isset($plan) ? 'Update Shipment Plan' : 'Save Shipment Plan' }}

                    </button>

                </div>

            </div>

        </div>

    </form>

</div>

@endsection


@push('scripts')

<script>

$(document).ready(function () {

    let customIndex = {{ $customCustomers->count() }};

    const table = $('#shipmentTable');


    /*
    |--------------------------------------------------------------------------
    | Calculate Allocated / Balance / Grand Totals
    |--------------------------------------------------------------------------
    */

    function calculateTotals() {

        let totalActual = 0;
        let grandAllocated = 0;
        let grandBalance = 0;

        table.find('tbody tr.item-row').each(function () {

            let row = $(this);

            let actualWeight =
                parseFloat(row.find('.actual-weight').val()) || 0;

            let allocated = 0;

            row.find('.planned-weight').each(function () {

                allocated += parseFloat($(this).val()) || 0;

            });

            // Balance = Actual Weight - Allocated Weight
            let balance = actualWeight - allocated;

            row.find('.allocated-weight').text(
                allocated.toFixed(3)
            );

            row.find('.balance-weight')
                .text(balance.toFixed(3))
                .removeClass('text-danger text-success')
                .addClass(balance < 0 ? 'text-danger' : 'text-success');

            totalActual += actualWeight;
            grandAllocated += allocated;
            grandBalance += balance;

        });

        $('#totalActualWeight').text(totalActual.toFixed(3));

        $('#grandAllocated').text(grandAllocated.toFixed(3));

        $('#grandBalance')
            .text(grandBalance.toFixed(3))
            .removeClass('text-danger text-success')
            .addClass(grandBalance < 0 ? 'text-danger' : 'text-success');

    }


    /*
    |--------------------------------------------------------------------------
    | Live Calculation
    |--------------------------------------------------------------------------
    */

    $(document).on(
        'input',
        '.planned-weight, .actual-weight',
        calculateTotals
    );


    /*
    |--------------------------------------------------------------------------
    | Add Custom Customer
    |--------------------------------------------------------------------------
    */

    $('#addCustomCustomer').on('click', function () {

        let customerName = prompt('Enter custom customer name');

        if (!customerName || !customerName.trim()) {
            return;
        }

        customerName = customerName.trim();

        // Prevent duplicate customer names
        let duplicate = false;

        table.find('thead tr:first th.customer-column').each(function () {

            let existingName = String(
                $(this).attr('data-customer-name') || $(this).text()
            ).trim();

            if (existingName.toLowerCase() === customerName.toLowerCase()) {
                duplicate = true;
                return false;
            }

        });

        if (duplicate) {
            alert('This customer already exists.');
            return;
        }

        let key = 'custom_' + customIndex;

        /*
        |--------------------------------------------------------------------------
        | Add Customer Heading
        |--------------------------------------------------------------------------
        | Always insert before Allocated.
        */

        let heading = $('<th>', {
            class: 'customer-column custom-column text-center',
            style: 'min-width:150px',
            'data-customer-name': customerName
        });

        heading.append(
            $('<strong>').text(customerName)
        );

        heading.append(
            $('<small>', {
                class: 'd-block text-success',
                text: 'Custom Customer'
            })
        );

        heading.insertBefore(
            table.find('thead tr:first .allocated-header')
        );


        /*
        |--------------------------------------------------------------------------
        | Add Planned Weight Subheading
        |--------------------------------------------------------------------------
        */

        let subHeading = $('<th>', {
            class: 'customer-column custom-column text-center text-primary',
            text: 'Planned Weight'
        });

        table.find('thead tr:nth-child(2)').append(subHeading);


        /*
        |--------------------------------------------------------------------------
        | Add Customer Input To Each Item Row
        |--------------------------------------------------------------------------
        */

        table.find('tbody tr.item-row').each(function () {

            let row = $(this);

            let itemIndex = row.attr('data-index');

            let cell = $('<td>', {
                class: 'customer-column custom-column'
            });

            cell.append(
                $('<input>', {
                    type: 'hidden',
                    name: 'allocations[' + itemIndex + '][customers][' + key + '][custom_customer_name]',
                    value: customerName
                })
            );

            cell.append(
                $('<input>', {
                    type: 'number',
                    step: '0.001',
                    min: '0',
                    name: 'allocations[' + itemIndex + '][customers][' + key + '][planned_weight]',
                    class: 'form-control form-control-sm planned-weight',
                    placeholder: '0.000'
                })
            );

            // Always insert before Allocated
            cell.insertBefore(
                row.find('.allocated-weight')
            );

        });


        /*
        |--------------------------------------------------------------------------
        | Update Footer Colspan
        |--------------------------------------------------------------------------
        */

        let footer = $('#customerTotalColumns');

        let currentColspan = parseInt(footer.attr('colspan')) || 0;

        footer.attr('colspan', currentColspan + 1);

        customIndex++;

        calculateTotals();

    });


    /*
    |--------------------------------------------------------------------------
    | Initial Calculation
    |--------------------------------------------------------------------------
    */

    calculateTotals();

});

</script>

@endpush
