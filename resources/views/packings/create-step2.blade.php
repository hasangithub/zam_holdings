@extends('layouts.app')

@section('title', 'Create Packing')

@section('content')

<div class="container-fluid">

    <div class="card card-success card-outline">

        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-weight mr-1"></i>
                Step 2: Packing Weight Allocation
            </h3>
        </div>

        <div class="card-body">

            @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif

            <form method="POST" action="{{ route('packings.store') }}"
                id="packingForm">

                @csrf

                <div class="row mb-3">

                    <div class="col-md-3">
                        <label>Packing Date</label>

                        <input type="date"
                            name="shipment_date"
                            value="{{ old('shipment_date', date('Y-m-d')) }}"
                            class="form-control form-control-sm"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label>Remarks</label>

                        <input type="text"
                            name="remarks"
                            value="{{ old('remarks') }}"
                            class="form-control form-control-sm"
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

                <div class="table-responsive">

                    <table class="table table-bordered table-sm table-erp"
                        id="packingTable">

                        <thead class="thead-light">

                            <tr>

                                <th style="min-width:170px">
                                    Item
                                </th>

                                <th style="min-width:110px">
                                    Available Stock
                                </th>

                                <th style="min-width:120px">
                                    Actual Weight
                                </th>

                                {{-- SELECTED CUSTOMERS --}}

                                @foreach($customers as $customer)

                                <th class="customer-column text-center"
                                    data-customer-name="{{ $customer->name }}"
                                    style="min-width:140px">

                                    {{ $customer->name }}

                                    <small class="d-block text-primary">
                                        Packed Weight
                                    </small>

                                </th>

                                @endforeach

                                {{-- SUMMARY --}}

                                <th class="customer-total-header text-right"
                                    style="min-width:110px">
                                    Customer Total
                                </th>

                                <th style="min-width:100px">
                                    Reject
                                </th>

                                <th style="min-width:100px">
                                    Market
                                </th>

                                <th style="min-width:100px">
                                    Stock
                                </th>

                                <th class="text-right"
                                    style="min-width:120px">
                                    Total Allocated
                                </th>

                                <th class="text-right"
                                    style="min-width:120px">
                                    Difference
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            @foreach($categories as $category)

                            @foreach($category->items as $item)

                            <tr class="item-row"
                                data-category="{{ $category->id }}"
                                data-index="{{ $item->id }}">

                                {{-- ITEM --}}

                                <td>
                                    <strong>{{ $item->name }}</strong>

                                    <input type="hidden"
                                        name="items[{{ $item->id }}][item_id]"
                                        value="{{ $item->id }}">
                                </td>

                                {{-- AVAILABLE STOCK --}}

                                <td class="text-right">

                                    <span class="available-stock">
                                        {{ number_format($item->stock_qty, 3) }}
                                    </span>

                                    <input type="hidden"
                                        class="available-value"
                                        value="{{ $item->stock_qty }}">

                                </td>

                                {{-- EDITABLE ACTUAL WEIGHT --}}

                                <td>

                                    <input type="number"
                                        step="0.001"
                                        min="0"
                                        name="items[{{ $item->id }}][actual_weight]"
                                        class="form-control form-control-sm actual-weight"
                                        value="{{ $item->stock_qty }}"
                                        required>

                                </td>

                                {{-- EXISTING CUSTOMERS --}}

                                @foreach($customers as $customer)

                                <td class="customer-column">

                                    <input type="hidden"
                                        name="items[{{ $item->id }}][customers][customer_{{ $customer->id }}][customer_id]"
                                        value="{{ $customer->id }}">

                                    <input type="number"
                                        step="0.001"
                                        min="0"
                                        name="items[{{ $item->id }}][customers][customer_{{ $customer->id }}][packed_weight]"
                                        class="form-control form-control-sm qty-input customer-input"
                                        placeholder="0.000">

                                </td>

                                @endforeach

                                {{-- CUSTOMER TOTAL --}}

                                <td class="text-right font-weight-bold customer-total-cell">
                                    0.000
                                </td>

                                {{-- REJECT --}}

                                <td>
                                    <input type="number"
                                        step="0.001"
                                        min="0"
                                        name="items[{{ $item->id }}][reject]"
                                        class="form-control form-control-sm qty-input reject-input"
                                        placeholder="0.000">
                                </td>

                                {{-- MARKET --}}

                                <td>
                                    <input type="number"
                                        step="0.001"
                                        min="0"
                                        name="items[{{ $item->id }}][market]"
                                        class="form-control form-control-sm qty-input market-input"
                                        placeholder="0.000">
                                </td>

                                {{-- STOCK ALLOCATION --}}

                                <td>
                                    <input type="number"
                                        step="0.001"
                                        min="0"
                                        name="items[{{ $item->id }}][stock]"
                                        class="form-control form-control-sm qty-input stock-input"
                                        placeholder="0.000">
                                </td>

                                {{-- TOTAL ALLOCATED --}}

                                <td class="text-right font-weight-bold allocated-cell">
                                    0.000
                                </td>

                                {{-- DIFFERENCE --}}

                                <td class="text-right font-weight-bold difference-cell text-success">
                                    0.000
                                </td>

                            </tr>

                            @endforeach

                            {{-- CATEGORY TOTAL --}}

                            <tr class="table-warning category-total"
                                data-category="{{ $category->id }}">

                                <th colspan="{{ 8 + $customers->count() }}"
                                    class="text-right">

                                    Total Difference - {{ $category->name }}

                                </th>

                                <th class="text-right category-difference">
                                    0.000
                                </th>

                            </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                <div class="text-right mt-3">

                    <a href="{{ route('packings.create') }}"
                        class="btn btn-secondary btn-sm">

                        Cancel

                    </a>

                    <button type="submit"
                        class="btn btn-success btn-sm">

                        <i class="fas fa-save"></i>
                        Save Packing

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection


@push('scripts')
<script>
    $(document).ready(function() {

        const table = $('#packingTable');

        let customIndex = 0;

        // Calculate individual item
        function calculateRow(row) {

            let actualWeight = parseFloat(
                row.find('.actual-weight').val()
            ) || 0;

            let availableStock = parseFloat(
                row.find('.available-value').val()
            ) || 0;

            let customerTotal = 0;

            row.find('.customer-input').each(function() {
                customerTotal += parseFloat($(this).val()) || 0;
            });

            let reject = parseFloat(row.find('.reject-input').val()) || 0;
            let market = parseFloat(row.find('.market-input').val()) || 0;
            let stock = parseFloat(row.find('.stock-input').val()) || 0;

            let allocated = customerTotal + reject + market + stock;

            let difference = actualWeight - allocated;

            row.find('.customer-total-cell').text(
                customerTotal.toFixed(3)
            );

            row.find('.allocated-cell').text(
                allocated.toFixed(3)
            );

            row.find('.difference-cell')
                .text(difference.toFixed(3))
                .removeClass('text-danger text-success')
                .addClass(difference < -0.000001 ? 'text-danger' : 'text-success');

            row.toggleClass(
                'table-danger',
                difference < -0.000001 || actualWeight > availableStock + 0.000001
            );

        }


        // Calculate category difference
        function calculateCategory(categoryId) {

            let totalDifference = 0;

            table.find(
                'tbody tr.item-row[data-category="' + categoryId + '"]'
            ).each(function() {

                let difference = parseFloat(
                    $(this).find('.difference-cell').text()
                ) || 0;

                totalDifference += difference;

            });

            table.find(
                '.category-total[data-category="' + categoryId + '"] .category-difference'
            ).text(totalDifference.toFixed(3));

        }


        // Calculate everything
        function calculateAll() {

            table.find('tbody tr.item-row').each(function() {

                let row = $(this);

                calculateRow(row);

                calculateCategory(row.data('category'));

            });

        }


        // Live calculation
        $(document).on(
            'input',
            '.qty-input, .actual-weight',
            function() {

                let row = $(this).closest('tr');

                calculateRow(row);

                calculateCategory(row.data('category'));

            }
        );


        // Add custom customer
        $('#addCustomCustomer').on('click', function() {

            let customerName = prompt('Enter custom customer name');

            if (!customerName || !customerName.trim()) {
                return;
            }

            customerName = customerName.trim();

            // Check duplicate customer names
            let duplicate = false;

            table.find('thead .customer-column').each(function() {

                let existingName = String(
                    $(this).attr('data-customer-name') || ''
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

            // Add heading
            let heading = $('<th>', {
                class: 'customer-column custom-column text-center',
                style: 'min-width:140px'
            });

            heading.attr('data-customer-name', customerName);

            heading.append(
                $('<strong>').text(customerName)
            );

            heading.append(
                $('<small>', {
                    class: 'd-block text-success',
                    text: 'Custom Customer'
                })
            );

            heading.append(
                $('<small>', {
                    class: 'd-block text-primary',
                    text: 'Packed Weight'
                })
            );

            heading.insertBefore(
                table.find('.customer-total-header')
            );


            // Add input to every item row
            table.find('tbody tr.item-row').each(function() {

                let row = $(this);

                let itemId = row.data('index');

                let cell = $('<td>', {
                    class: 'customer-column custom-column'
                });

                cell.append(
                    $('<input>', {
                        type: 'hidden',
                        name: 'items[' + itemId + '][customers][' + key + '][custom_customer_name]',
                        value: customerName
                    })
                );

                cell.append(
                    $('<input>', {
                        type: 'number',
                        step: '0.001',
                        min: '0',
                        name: 'items[' + itemId + '][customers][' + key + '][packed_weight]',
                        class: 'form-control form-control-sm qty-input customer-input',
                        placeholder: '0.000'
                    })
                );

                cell.insertBefore(
                    row.find('.customer-total-cell')
                );

            });


            // Update category footer colspan
            table.find('.category-total').each(function() {

                let colspan = parseInt($(this).find('th:first').attr('colspan')) || 0;

                $(this).find('th:first').attr('colspan', colspan + 1);

            });

            customIndex++;

            calculateAll();

        });


        // Validate before saving
        $('#packingForm').on('submit', function(e) {

            let valid = true;

            table.find('tbody tr.item-row').each(function() {

                let row = $(this);

                let actual = parseFloat(
                    row.find('.actual-weight').val()
                ) || 0;

                let allocated = parseFloat(
                    row.find('.allocated-cell').text()
                ) || 0;
            });

            if (!valid) {
                e.preventDefault();
            }

        });


        // Initial calculation
        calculateAll();

    });
</script>
@endpush