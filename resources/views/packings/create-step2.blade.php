@extends('layouts.app')

@section('title', 'Create Packing')

@section('content')
<div class="container-fluid">
    <div class="card card-success card-outline">

        <div class="card-header">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-weight mr-1"></i> Step 2: Packing Weight Allocation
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

            <form method="POST" action="{{ route('packings.store') }}" id="packingForm">
                @csrf

                <div class="row mb-3">
                    <div class="col-md-3">
                        <label>Packing Date</label>
                        <input type="date" name="shipment_date" value="{{ old('shipment_date', date('Y-m-d')) }}"
                            class="form-control form-control-sm" required>
                    </div>

                    <div class="col-md-6">
                        <label>Remarks</label>
                        <input type="text" name="remarks" value="{{ old('remarks') }}"
                            class="form-control form-control-sm" placeholder="Remarks">
                    </div>

                    <div class="col-md-3 text-right">
                        <label class="d-block">&nbsp;</label>
                        <button type="button" class="btn btn-success btn-sm" id="addCustomCustomer">
                            <i class="fas fa-plus"></i> Add Custom Customer
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-erp" id="packingTable">
                        <thead class="thead-light">
                            <tr>
                                <th style="min-width:200px">Item</th>
                                <th style="min-width:110px">Available Stock</th>
                                <th style="min-width:120px">Actual Weight</th>

                                @foreach($customers as $customer)
                                    <th class="customer-column text-center" data-customer-name="{{ $customer->name }}" style="min-width:140px">
                                        {{ $customer->name }}
                                        <small class="d-block text-primary">Packed Weight</small>
                                    </th>
                                @endforeach

                                <th class="customer-total-header text-right" style="min-width:110px">Customer Total</th>
                                <th style="min-width:100px">Reject</th>
                                <th style="min-width:100px">Market</th>
                                <th style="min-width:100px">Stock</th>
                                <th class="text-right" style="min-width:120px">Total Allocated</th>
                                <th class="text-right" style="min-width:120px">Difference</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($categories as $category)
                                @foreach($category->items as $item)
                                    <tr class="item-row" data-category="{{ $category->id }}" data-index="{{ $item->id }}">

                                        <td>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <strong class="item-name">{{ $item->name }}</strong>
                                                <button type="button" class="btn btn-danger btn-xs ml-2 remove-item" title="Remove item">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            <input type="hidden" name="items[{{ $item->id }}][item_id]" value="{{ $item->id }}">
                                        </td>

                                        <td class="text-right">
                                            <span class="available-stock">{{ number_format($item->stock_qty, 3) }}</span>
                                            <input type="hidden" class="available-value" value="{{ $item->stock_qty }}">
                                        </td>

                                        <td>
                                            <input type="number" step="0.001" min="0" name="items[{{ $item->id }}][actual_weight]"
                                                class="form-control form-control-sm actual-weight" value="{{ $item->stock_qty }}" required>
                                        </td>

                                        @foreach($customers as $customer)
                                            <td class="customer-column">
                                                <input type="hidden" name="items[{{ $item->id }}][customers][customer_{{ $customer->id }}][customer_id]" value="{{ $customer->id }}">
                                                <input type="number" step="0.001" min="0"
                                                    name="items[{{ $item->id }}][customers][customer_{{ $customer->id }}][packed_weight]"
                                                    class="form-control form-control-sm qty-input customer-input" placeholder="0.000">
                                            </td>
                                        @endforeach

                                        <td class="text-right font-weight-bold customer-total-cell">0.000</td>

                                        <td>
                                            <input type="number" step="0.001" min="0" name="items[{{ $item->id }}][reject]"
                                                class="form-control form-control-sm qty-input reject-input" placeholder="0.000">
                                        </td>

                                        <td>
                                            <input type="number" step="0.001" min="0" name="items[{{ $item->id }}][market]"
                                                class="form-control form-control-sm qty-input market-input" placeholder="0.000">
                                        </td>

                                        <td>
                                            <input type="number" step="0.001" min="0" name="items[{{ $item->id }}][stock]"
                                                class="form-control form-control-sm qty-input stock-input" placeholder="0.000">
                                        </td>

                                        <td class="text-right font-weight-bold allocated-cell">0.000</td>
                                        <td class="text-right font-weight-bold difference-cell text-success">0.000</td>
                                    </tr>
                                @endforeach

                                @if($category->items->isNotEmpty())
                                    <tr class="table-warning category-total" data-category="{{ $category->id }}">
                                        <th colspan="{{ 8 + $customers->count() }}" class="text-right">
                                            Total Difference - {{ $category->name }}
                                        </th>
                                        <th class="text-right category-difference">0.000</th>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-right mt-3">
                    <a href="{{ route('packings.create') }}" class="btn btn-secondary btn-sm">Cancel</a>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fas fa-save"></i> Save Packing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {

    const table = $('#packingTable');
    let customIndex = 0;

    const value = (row, selector) => parseFloat(row.find(selector).val()) || 0;

    function calculateRow(row) {
        const actual = value(row, '.actual-weight');
        const available = value(row, '.available-value');
        let customerTotal = 0;

        row.find('.customer-input').each(function () {
            customerTotal += parseFloat($(this).val()) || 0;
        });

        const allocated = customerTotal
            + value(row, '.reject-input')
            + value(row, '.market-input')
            + value(row, '.stock-input');

        const difference = actual - allocated;
        const over = difference < -0.000001;

        row.find('.customer-total-cell').text(customerTotal.toFixed(3));
        row.find('.allocated-cell').text(allocated.toFixed(3));
        row.find('.difference-cell')
            .text(difference.toFixed(3))
            .toggleClass('text-danger', over)
            .toggleClass('text-success', !over);

        row.toggleClass('table-danger', over || actual > available + 0.000001);
    }

    function calculateCategory(categoryId) {
        let total = 0;

        table.find('tr.item-row[data-category="' + categoryId + '"]').each(function () {
            total += parseFloat($(this).find('.difference-cell').text()) || 0;
        });

        table.find('.category-total[data-category="' + categoryId + '"] .category-difference')
            .text(total.toFixed(3));
    }

    function calculateAll() {
        table.find('tr.item-row').each(function () {
            calculateRow($(this));
        });

        table.find('tr.category-total').each(function () {
            calculateCategory($(this).data('category'));
        });
    }

    table.on('input', '.qty-input, .actual-weight', function () {
        const row = $(this).closest('tr');

        calculateRow(row);
        calculateCategory(row.data('category'));
    });

    // Remove item row
    table.on('click', '.remove-item', function () {
        const row = $(this).closest('tr');
        const categoryId = row.data('category');

        if (!confirm('Remove ' + row.find('.item-name').text() + '?')) {
            return;
        }

        row.remove();

        if (!table.find('tr.item-row[data-category="' + categoryId + '"]').length) {
            table.find('.category-total[data-category="' + categoryId + '"]').remove();
        } else {
            calculateCategory(categoryId);
        }
    });

    $('#addCustomCustomer').on('click', function () {
        const name = (prompt('Enter custom customer name') || '').trim();

        if (!name) {
            return;
        }

        const duplicate = table.find('thead .customer-column').toArray().some(function (th) {
            return String($(th).attr('data-customer-name')).trim().toLowerCase() === name.toLowerCase();
        });

        if (duplicate) {
            alert('This customer already exists.');
            return;
        }

        const key = 'custom_' + customIndex++;

        $('<th>', { class: 'customer-column custom-column text-center' })
            .css('min-width', '140px')
            .attr('data-customer-name', name)
            .append($('<strong>').text(name))
            .append($('<small>', { class: 'd-block text-success', text: 'Custom Customer' }))
            .append($('<small>', { class: 'd-block text-primary', text: 'Packed Weight' }))
            .insertBefore(table.find('.customer-total-header'));

        table.find('tr.item-row').each(function () {
            const row = $(this);
            const prefix = 'items[' + row.data('index') + '][customers][' + key + ']';

            $('<td>', { class: 'customer-column custom-column' })
                .append($('<input>', { type: 'hidden', name: prefix + '[custom_customer_name]', value: name }))
                .append($('<input>', {
                    type: 'number',
                    step: '0.001',
                    min: '0',
                    name: prefix + '[packed_weight]',
                    class: 'form-control form-control-sm qty-input customer-input',
                    placeholder: '0.000'
                }))
                .insertBefore(row.find('.customer-total-cell'));
        });

        table.find('.category-total th:first-child').each(function () {
            $(this).attr('colspan', Number($(this).attr('colspan')) + 1);
        });
    });

    $('#packingForm').on('submit', function (e) {
        const rows = table.find('tr.item-row');

        if (!rows.length) {
            e.preventDefault();
            alert('Please keep at least one item.');
            return;
        }

        calculateAll();

        if (rows.filter('.table-danger').length) {
            e.preventDefault();
            alert('Check the red rows: allocation exceeds actual weight, or actual weight exceeds stock.');
        }
    });

    calculateAll();
});
</script>
@endpush