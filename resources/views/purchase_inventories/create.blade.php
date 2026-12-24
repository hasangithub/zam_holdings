@extends('layouts.app')

@section('title', 'Create Purchase')

@section('content')

@include('partials.alerts')

    <div class="container-fluid">

        <div class="card">

            <div class="card-header bg-dark">
                <h3 class="card-title text-white">
                    <i class="fas fa-shopping-cart mr-1"></i>
                    Create Purchase
                </h3>
            </div>

            <form method="POST" action="{{ route('purchase-inventories.store') }}">

                @csrf

                <div class="card-body">

                    {{-- PURCHASE INFORMATION --}}
                    <div class="row">

                        <div class="col-md-6">

                            <div class="form-group">
                                <label for="supplier_id">
                                    Supplier <span class="text-danger">*</span>
                                </label>

                                <select name="supplier_id" id="supplier_id" class="form-control form-control-sm" required>

                                    <option value="">Select or type new supplier</option>

                                    @foreach($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}" {{ (string) old('supplier_id') === (string) $supplier->id ? 'selected' : '' }}>
                                            {{ $supplier->name }}
                                        </option>
                                    @endforeach

                                </select>

                                <input type="hidden" name="new_supplier_name" id="new_supplier_name"
                                    value="{{ old('new_supplier_name') }}">
                            </div>

                        </div>


                        <div class="col-md-3">

                            <div class="form-group">

                                <label>
                                    Purchase Date
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="date" name="purchase_date" class="form-control form-control-sm"
                                    value="{{ old('purchase_date', date('Y-m-d')) }}" required>

                            </div>

                        </div>
                    </div>

                    <hr>


                    {{-- ITEMS --}}
                    <div class="table-responsive">

                        <table class="table table-bordered table-sm table-hover" id="itemsTable">

                            <thead class="bg-dark text-white">

                                <tr>

                                    <th style="width:45%">
                                        Item
                                    </th>

                                    <th style="width:15%">
                                        Qty
                                    </th>

                                    <th style="width:20%">
                                        Purchase Price
                                    </th>

                                    <th style="width:15%">
                                        Subtotal
                                    </th>

                                    <th style="width:5%" class="text-center">

                                        Action

                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <tr>

                                    <td>

                                        <select name="item_id[]" class="form-control form-control-sm" required>

                                            <option value="">
                                                Select Item
                                            </option>

                                            @foreach($items as $item)

                                                <option value="{{ $item->id }}">

                                                    {{ $item->name }}

                                                </option>

                                            @endforeach

                                        </select>

                                    </td>


                                    <td>

                                        <input type="number" name="qty[]" class="form-control form-control-sm qty"
                                            min="0.001" step="0.001" placeholder="0.000" required>

                                    </td>


                                    <td>

                                        <input type="number" name="price[]" class="form-control form-control-sm price"
                                            min="0" step="0.01" placeholder="0.00" required>

                                    </td>


                                    <td>

                                        <input type="text" name="subtotal[]" class="form-control form-control-sm subtotal"
                                            value="0.00" readonly>

                                    </td>


                                    <td class="text-center">

                                        <button type="button" class="btn btn-danger btn-sm removeRow">

                                            <i class="fas fa-times"></i>

                                        </button>

                                    </td>

                                </tr>

                            </tbody>

                        </table>

                    </div>


                    {{-- ADD ITEM --}}
                    <button type="button" class="btn btn-primary btn-sm" id="addRow">

                        <i class="fas fa-plus"></i>
                        Add Item

                    </button>


                    <hr>


                    {{-- TOTAL --}}
                    <div class="row justify-content-end">

                        <div class="col-md-4">

                            <div class="form-group row">

                                <label class="col-sm-5 col-form-label text-right">

                                    Total

                                </label>

                                <div class="col-sm-7">

                                    <input type="text" name="total" id="total"
                                        class="form-control form-control-sm font-weight-bold" value="0.00" readonly>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- FOOTER --}}
                <div class="card-footer">

                    <button type="submit" class="btn btn-success">

                        <i class="fas fa-save"></i>
                        Save Purchase

                    </button>

                    <a href="{{ route('purchase-inventories.index') }}" class="btn btn-secondary">

                        Cancel

                    </a>

                </div>

            </form>

        </div>

    </div>

@endsection


@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
    <script>

        let itemOptions = `
            <option value="">Select Item</option>

            @foreach($items as $item)

                <option value="{{ $item->id }}">
                    {{ $item->name }}
                </option>

            @endforeach
        `;


        /*
        |--------------------------------------------------------------------------
        | Add Row
        |--------------------------------------------------------------------------
        */

        $('#addRow').click(function () {

            $('#itemsTable tbody').append(`

                <tr>

                    <td>

                        <select
                            name="item_id[]"
                            class="form-control form-control-sm"
                            required>

                            ${itemOptions}

                        </select>

                    </td>


                    <td>

                        <input
                            type="number"
                            name="qty[]"
                            class="form-control form-control-sm qty"
                            min="0.001"
                            step="0.001"
                            placeholder="0.000"
                            required>

                    </td>


                    <td>

                        <input
                            type="number"
                            name="price[]"
                            class="form-control form-control-sm price"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            required>

                    </td>


                    <td>

                        <input
                            type="text"
                            name="subtotal[]"
                            class="form-control form-control-sm subtotal"
                            value="0.00"
                            readonly>

                    </td>


                    <td class="text-center">

                        <button
                            type="button"
                            class="btn btn-danger btn-sm removeRow">

                            <i class="fas fa-times"></i>

                        </button>

                    </td>

                </tr>

            `);

        });


        /*
        |--------------------------------------------------------------------------
        | Remove Row
        |--------------------------------------------------------------------------
        */

        $(document).on('click', '.removeRow', function () {

            let rows = $('#itemsTable tbody tr');

            if (rows.length <= 1) {

                alert('At least one item is required.');

                return;

            }

            $(this)
                .closest('tr')
                .remove();

            calculateTotal();

        });


        /*
        |--------------------------------------------------------------------------
        | Calculate Subtotal
        |--------------------------------------------------------------------------
        */

        $(document).on(
            'input',
            '.qty, .price',
            function () {

                let row =
                    $(this).closest('tr');

                let qty =
                    parseFloat(
                        row.find('.qty').val()
                    ) || 0;

                let price =
                    parseFloat(
                        row.find('.price').val()
                    ) || 0;

                let subtotal =
                    qty * price;

                row.find('.subtotal')
                    .val(subtotal.toFixed(2));

                calculateTotal();

            }
        );


        /*
        |--------------------------------------------------------------------------
        | Calculate Total
        |--------------------------------------------------------------------------
        */

        function calculateTotal() {
            let total = 0;

            $('.subtotal').each(function () {

                total +=
                    parseFloat($(this).val()) || 0;

            });

            $('#total')
                .val(total.toFixed(2));
        }

    </script>

    <script>
        $(document).ready(function () {

            const supplierSelect = document.getElementById('supplier_id');
            const newSupplierInput = document.getElementById('new_supplier_name');

            // Keep existing supplier IDs separately
            const existingSupplierIds = new Set(
                Array.from(supplierSelect.options)
                    .map(option => option.value)
                    .filter(value => value !== '')
            );

            // Supplier TomSelect - same pattern as Sales Create
            const supplierTomSelect = new TomSelect(supplierSelect, {
                create: true,
                createOnBlur: true,
                persist: false,
                maxOptions: 1000,
                placeholder: 'Search or type new supplier...',
                dropdownParent: 'body',

                createFilter: function (input) {
                    return input.trim().length > 0;
                },

                onChange: function (value) {

                    if (value && !existingSupplierIds.has(value)) {
                        newSupplierInput.value = value.trim();
                    } else {
                        newSupplierInput.value = '';
                    }

                    console.log('Selected supplier:', value);
                    console.log('New supplier:', newSupplierInput.value);
                }
            });

        });
    </script>

@endpush