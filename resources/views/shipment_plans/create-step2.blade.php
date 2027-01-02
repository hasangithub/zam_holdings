@extends('layouts.app')

@section('title', isset($plan) ? 'Edit Shipment Plan' : 'Create Shipment Plan')

@section('content')
<div class="container-fluid">

    <form method="POST" id="shipmentForm"
        action="{{ isset($plan) ? route('shipment-plans.update', $plan->id) : route('shipment-plans.store') }}">
        @csrf
        @if(isset($plan))
            @method('PUT')
        @endif
        <input type="hidden" name="step" value="2">

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ isset($plan) ? 'Edit Shipment Plan' : 'Create Shipment Plan' }}</h3>
                @if(isset($plan))
                    <div class="card-tools"><strong>{{ $plan->plan_no }}</strong></div>
                @endif
            </div>

            <div class="card-body">

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row mb-3">
                    <div class="col-md-3">
                        <label>Shipment Date</label>
                        <input type="date" name="shipment_date" class="form-control form-control-sm"
                            value="{{ old('shipment_date', isset($plan) ? \Carbon\Carbon::parse($plan->shipment_date)->format('Y-m-d') : date('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label>Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm"
                            value="{{ old('remarks', $plan->remarks ?? '') }}" placeholder="Remarks">
                    </div>
                    <div class="col-md-3 text-right">
                        <label class="d-block">&nbsp;</label>
                        <button type="button" class="btn btn-success btn-sm" id="addCustomCustomer">
                            <i class="fas fa-plus"></i> Add Custom Customer
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm table-erp" id="shipmentTable">
                        <thead class="thead-light">
                            <tr>
                                <th rowspan="2" style="min-width:200px">Item</th>
                                <th rowspan="2" style="min-width:110px">Available Stock</th>
                                <th rowspan="2" style="min-width:130px">Actual Weight</th>

                                @foreach($customers as $customer)
                                    <th class="customer-column text-center" data-customer-name="{{ $customer->name }}" style="min-width:150px">
                                        {{ $customer->name }}
                                    </th>
                                @endforeach

                                @foreach($customCustomers as $customCustomer)
                                    <th class="customer-column custom-column text-center" data-customer-name="{{ $customCustomer }}" style="min-width:150px">
                                        {{ $customCustomer }}
                                        <small class="d-block text-success">Custom Customer</small>
                                    </th>
                                @endforeach

                                <th rowspan="2" style="min-width:120px" class="text-right allocated-header">Allocated</th>
                                <th rowspan="2" style="min-width:120px" class="text-right">Balance</th>
                            </tr>
                            <tr>
                                @foreach($customers as $customer)
                                    <th class="customer-column text-center text-primary">Planned Weight</th>
                                @endforeach
                                @foreach($customCustomers as $customCustomer)
                                    <th class="customer-column custom-column text-center text-primary">Planned Weight</th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($items as $index => $item)
                                @php($itemAllocations = $item->customerAllocations ?? collect())

                                <tr class="item-row" data-index="{{ $index }}">
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong class="item-name">{{ $item->name }}</strong>
                                            <button type="button" class="btn btn-danger btn-xs ml-2 remove-item" title="Remove item">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                        <input type="hidden" name="allocations[{{ $index }}][item_id]" value="{{ $item->id }}">
                                    </td>

                                    <td class="text-right">{{ number_format($item->stock_qty ?? 0, 3) }}</td>

                                    <td>
                                        <input type="number" step="0.001" min="0" name="allocations[{{ $index }}][actual_weight]"
                                            class="form-control form-control-sm actual-weight"
                                            value="{{ old("allocations.$index.actual_weight", $item->actual_weight ?? '') }}" placeholder="0.000">
                                    </td>

                                    @foreach($customers as $customer)
                                        @php($allocation = $itemAllocations->firstWhere('customer_id', $customer->id))
                                        <td class="customer-column">
                                            <input type="hidden" name="allocations[{{ $index }}][customers][customer_{{ $customer->id }}][customer_id]" value="{{ $customer->id }}">
                                            <input type="number" step="0.001" min="0"
                                                name="allocations[{{ $index }}][customers][customer_{{ $customer->id }}][planned_weight]"
                                                class="form-control form-control-sm planned-weight"
                                                value="{{ old("allocations.$index.customers.customer_{$customer->id}.planned_weight", $allocation->planned_weight ?? '') }}"
                                                placeholder="0.000">
                                        </td>
                                    @endforeach

                                    @foreach($customCustomers as $customIndex => $customCustomer)
                                        @php($allocation = $itemAllocations->first(fn($a) => $a->customer_id === null && $a->custom_customer_name === $customCustomer))
                                        <td class="customer-column custom-column">
                                            <input type="hidden" name="allocations[{{ $index }}][customers][custom_{{ $customIndex }}][custom_customer_name]" value="{{ $customCustomer }}">
                                            <input type="number" step="0.001" min="0"
                                                name="allocations[{{ $index }}][customers][custom_{{ $customIndex }}][planned_weight]"
                                                class="form-control form-control-sm planned-weight"
                                                value="{{ old("allocations.$index.customers.custom_{$customIndex}.planned_weight", $allocation->planned_weight ?? '') }}"
                                                placeholder="0.000">
                                        </td>
                                    @endforeach

                                    <td class="text-right font-weight-bold allocated-weight">0.000</td>
                                    <td class="text-right font-weight-bold balance-weight">0.000</td>
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot class="bg-light">
                            <tr>
                                <th colspan="2" class="text-right">Total</th>
                                <th class="text-right" id="totalActualWeight">0.000</th>
                                @php($customerCount = $customers->count() + $customCustomers->count())
                                <th id="customerTotalColumns" colspan="{{ max($customerCount, 1) }}"
                                    @if(!$customerCount) style="display:none" @endif></th>
                                <th class="text-right" id="grandAllocated">0.000</th>
                                <th class="text-right" id="grandBalance">0.000</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-3 text-right">
                    <a href="{{ route('shipment-plans.index') }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-save"></i> {{ isset($plan) ? 'Update Shipment Plan' : 'Save Shipment Plan' }}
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
    let customerCount = {{ $customers->count() + $customCustomers->count() }};
    const table = $('#shipmentTable');

    function showAmount(cell, amount) {
        const negative = amount < -0.000001;

        cell.text(amount.toFixed(3))
            .toggleClass('text-danger', negative)
            .toggleClass('text-success', !negative);
    }

    function calculateTotals() {
        let totalActual = 0;
        let totalAllocated = 0;

        table.find('tbody tr.item-row').each(function () {
            const row = $(this);
            const actual = parseFloat(row.find('.actual-weight').val()) || 0;
            let allocated = 0;

            row.find('.planned-weight').each(function () {
                allocated += parseFloat($(this).val()) || 0;
            });

            row.find('.allocated-weight').text(allocated.toFixed(3));
            showAmount(row.find('.balance-weight'), actual - allocated);

            totalActual += actual;
            totalAllocated += allocated;
        });

        $('#totalActualWeight').text(totalActual.toFixed(3));
        $('#grandAllocated').text(totalAllocated.toFixed(3));
        showAmount($('#grandBalance'), totalActual - totalAllocated);
    }

    table.on('input', '.planned-weight, .actual-weight', calculateTotals);

    // Remove item row
    table.on('click', '.remove-item', function () {
        const row = $(this).closest('tr');

        if (!confirm('Remove ' + row.find('.item-name').text() + '?')) {
            return;
        }

        row.remove();
        calculateTotals();
    });

    $('#addCustomCustomer').on('click', function () {
        const name = (prompt('Enter custom customer name') || '').trim();

        if (!name) {
            return;
        }

        const duplicate = table.find('thead th[data-customer-name]').toArray().some(function (th) {
            return String($(th).attr('data-customer-name')).trim().toLowerCase() === name.toLowerCase();
        });

        if (duplicate) {
            alert('This customer already exists.');
            return;
        }

        const key = 'custom_' + customIndex++;

        $('<th>', { class: 'customer-column custom-column text-center' })
            .css('min-width', '150px')
            .attr('data-customer-name', name)
            .append($('<strong>').text(name))
            .append($('<small>', { class: 'd-block text-success', text: 'Custom Customer' }))
            .insertBefore(table.find('.allocated-header'));

        table.find('thead tr:nth-child(2)').append(
            $('<th>', { class: 'customer-column custom-column text-center text-primary', text: 'Planned Weight' })
        );

        table.find('tbody tr.item-row').each(function () {
            const row = $(this);
            const prefix = 'allocations[' + row.attr('data-index') + '][customers][' + key + ']';

            $('<td>', { class: 'customer-column custom-column' })
                .append($('<input>', { type: 'hidden', name: prefix + '[custom_customer_name]', value: name }))
                .append($('<input>', {
                    type: 'number',
                    step: '0.001',
                    min: '0',
                    name: prefix + '[planned_weight]',
                    class: 'form-control form-control-sm planned-weight',
                    placeholder: '0.000'
                }))
                .insertBefore(row.find('.allocated-weight'));
        });

        $('#customerTotalColumns').attr('colspan', ++customerCount).show();
        calculateTotals();
    });

    $('#shipmentForm').on('submit', function (e) {
        if (!table.find('tbody tr.item-row').length) {
            e.preventDefault();
            alert('Please keep at least one item.');
        }
    });

    calculateTotals();
});
</script>
@endpush