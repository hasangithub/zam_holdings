@extends('layouts.app')

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">

<style>
    .ts-dropdown {

        z-index: 99999 !important;

    }



    .ts-control {

        min-height: 31px;

        padding: 4px 8px;

        font-size: 14px;

    }
</style>





@section('title','Create Export Sale')



@section('content')

@include('partials.alerts')

<div class="container-fluid">



    <div class="row">



        {{-- LEFT PANEL --}}

        <div class="col-md-12">



            <div class="card card-primary card-outline">



                <div class="card-header d-flex justify-content-between align-items-center">

                    <h3 class="card-title mb-0">

                        <i class="fas fa-cash-register"></i> Export POS Terminal (USD)

                    </h3>

                </div>



                <div class="card-body">



                    @if($errors->any())



                    <div class="alert alert-danger alert-dismissible fade show" role="alert">



                        <strong>

                            Please correct the following errors:

                        </strong>



                        <ul class="mb-0 mt-2">



                            @foreach($errors->all() as $error)



                            <li>

                                {{ $error }}

                            </li>



                            @endforeach



                        </ul>



                        <button type="button"

                            class="close"

                            data-dismiss="alert"

                            aria-label="Close">



                            <span aria-hidden="true">&times;</span>



                        </button>



                    </div>



                    @endif



                    <form method="POST" action="{{ route('export-sales.store') }}" id="exportSaleForm" novalidate>

                        @csrf



                        {{-- WIZARD STEP 1: COMMON DETAILS --}}

                        <div id="wizardStep1">

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <span class="badge badge-primary">Step 1</span>
                                    Export Sale Details
                                </h5>
                                <small class="text-muted">Common information</small>
                            </div>

                            <div class="row">

                                <div class="col-md-4 form-group">
                                    <label for="sale_date">Sale Date</label>
                                    <input type="date" id="sale_date" name="sale_date"
                                        class="form-control form-control-sm"
                                        value="{{ old('sale_date', now()->toDateString()) }}" required>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label for="status">Sale Status</label>
                                    <select name="status" id="status" class="form-control form-control-sm" required>
                                        <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>
                                            Save as Draft
                                        </option>
                                        <option value="completed" {{ old('status', 'completed') === 'completed' ? 'selected' : '' }}>
                                            Confirm Sale
                                        </option>
                                    </select>
                                    @error('status')
                                    <span class="text-danger">{{ $message }}</span>
                                    @enderror
                                </div>

                                  <div class="col-md-4 form-group mb-2">
                                <label for="customer_id">
                                    Customer <span class="text-danger">*</span>
                                </label>

                                <select name="customer_id" id="customer_id" class="form-control form-control-sm" required>

                                    <option value="">Select or type new customer</option>

                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}
                                        </option>
                                    @endforeach

                                </select>

                                <input type="hidden" name="new_customer_name" id="new_customer_name"
                                    value="{{ old('new_customer_name') }}">
                            </div>
                                <div class="col-md-4 form-group">
                                    <label>Exchange Rate</label>
                                    <input type="number" step="0.0001" name="exchange_rate"
                                        class="form-control form-control-sm"
                                        value="{{ old('exchange_rate') }}" required>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label>Internal Invoice ID</label>
                                    <input type="text" name="internal_invoice_id"
                                        class="form-control form-control-sm"
                                        value="{{ old('internal_invoice_id') }}"
                                        placeholder="Enter internal invoice ID">
                                </div>

                                <div class="col-md-4 form-group">
                                    <label for="airway_no">Airway Bill No</label>
                                    <input type="text" name="airway_no" id="airway_no"
                                        class="form-control form-control-sm"
                                        value="{{ old('airway_no') }}">
                                </div>

                                <div class="col-md-4 form-group">
                                    <label>Flight No</label>
                                    <input type="text" name="flight_no"
                                        class="form-control form-control-sm"
                                        value="{{ old('flight_no') }}">
                                </div>

                                {{-- PORT OF LOADING --}}
                                <div class="col-md-4 form-group">
                                    <label>Port of Loading</label>
                                    <select name="port_of_loading"
                                        class="form-control form-control-sm lookup-select">
                                        <option value="">Select or Add New</option>

                                        @foreach($portOfLoadings as $item)
                                        <option value="{{ $item->name }}"
                                            {{ old('port_of_loading') == $item->name ? 'selected' : '' }}>
                                            {{ $item->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- COUNTRY OF ORIGIN --}}
                                <div class="col-md-4 form-group">
                                    <label>Country of Origin</label>
                                    <select name="country_of_origin"
                                        class="form-control form-control-sm lookup-select">
                                        <option value="">Select or Add New</option>

                                        @foreach($countriesOfOrigin as $item)
                                        <option value="{{ $item->name }}"
                                            {{ old('country_of_origin') == $item->name ? 'selected' : '' }}>
                                            {{ $item->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- MODE OF PAYMENT --}}
                                <div class="col-md-4 form-group">
                                    <label>Mode of Payment</label>
                                    <select name="mode_of_payment"
                                        class="form-control form-control-sm lookup-select">
                                        <option value="">Select or Add New</option>

                                        @foreach($modesOfPayment as $item)
                                        <option value="{{ $item->name }}"
                                            {{ old('mode_of_payment') == $item->name ? 'selected' : '' }}>
                                            {{ $item->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- MODE OF SHIPPING --}}
                                <div class="col-md-4 form-group">
                                    <label>Mode of Shipping</label>
                                    <select name="mode_of_shipping"
                                        class="form-control form-control-sm lookup-select">
                                        <option value="">Select or Add New</option>

                                        @foreach($modesOfShipping as $item)
                                        <option value="{{ $item->name }}"
                                            {{ old('mode_of_shipping') == $item->name ? 'selected' : '' }}>
                                            {{ $item->name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-4 form-group">
                                    <label>Consignor</label>

                                    <select name="consignor_id"
                                        id="consignor_id"
                                        class="form-control form-control-sm">

                                        <option value="">Select Consignor</option>

                                        @foreach($consignors as $consignor)
                                        <option value="{{ $consignor->id }}"
                                            {{ old('consignor_id', $sale->consignor_id ?? '') == $consignor->id ? 'selected' : '' }}>
                                            {{ $consignor->name }}
                                        </option>
                                        @endforeach

                                    </select>
                                </div>
                            </div>

                            <hr>

                            <div class="form-group mb-3">
                                <label for="wizardItemPicker">Select Items</label>
                                <select id="wizardItemPicker" class="form-control form-control-sm" multiple>
                                    @foreach($stocks as $s)
                                    <option value="{{ $s->item_id }}"
                                        data-name="{{ $s->item_name }}"
                                        data-stock="{{ $s->total_qty }}"
                                        data-item-code="{{ $s->item_code }}"
                                        data-cost="{{ $s->average_cost }}">
                                        {{ $s->item_name }} |
                                        Average Cost: {{ number_format($s->average_cost, 2) }} |
                                        Stock: {{ $s->total_qty }}
                                    </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">
                                    Search and select items. Selected items remain inside this field.
                                </small>
                            </div>

                            <div class="text-right mt-3 mb-2">
                                <button type="button" class="btn btn-primary btn-sm" id="nextStep">
                                    Next: Select Items
                                    <i class="fas fa-arrow-right ml-1"></i>
                                </button>
                            </div>

                        </div>

                        {{-- /wizardStep1 --}}

                        {{-- WIZARD STEP 2: ITEMS --}}
                        <div id="wizardStep2" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0"><span class="badge badge-primary">Step 2</span> Select Items</h5>
                                <small class="text-muted">Enter quantity and sale price in USD</small>
                            </div>

                            {{-- ITEMS TABLE --}}

                            <div class="table-responsive">



                                <table class="table table-bordered table-sm table-hover" id="salesTable">



                                    <thead class="bg-dark text-white">

                                        <tr>

                                            <th style="width:45%">Item</th>

                                            <th style="width:15%">Qty</th>

                                            <th style="width:25%">Sale Price USD</th>

                                            <th style="width:10%" class="text-center">Action</th>

                                        </tr>

                                    </thead>



                                    <tbody></tbody>



                                </table>



                            </div>



                            {{-- ACTION BUTTONS --}}

                            <div class="mt-3">



                                <button type="button"

                                    id="addRow"

                                    class="btn btn-primary btn-sm">

                                    <i class="fas fa-plus"></i> Add More Items

                                </button>



                            </div>



                            <div class="d-flex justify-content-between mt-3 mb-2">
                                <button type="button" class="btn btn-default btn-sm" id="backStep"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                                <button type="submit" class="btn btn-success btn-sm" id="saveExportSale"><i class="fas fa-save"></i> Save Export Sale</button>
                            </div>
                        </div> {{-- /wizardStep2 --}}
                    </form>



                </div>

            </div>



        </div>



    </div>



</div>


<div class="modal fade" id="priceCalculatorModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">

            <div class="modal-header bg-primary">
                <h5 class="modal-title">
                    <i class="fas fa-calculator mr-1"></i>
                    Price Calculator
                </h5>

                <button type="button" class="close text-white"
                    data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <label>Calculation</label>

                <input type="text"
                    id="calculatorExpression"
                    class="form-control text-right font-weight-bold"
                    placeholder="Example: 10 + 5"
                    autocomplete="off">

                <div class="text-muted small mt-2">
                    Use +, -, *, / and parentheses.
                </div>

                <div class="mt-3">
                    <label>Calculated Price (USD)</label>
                    <input type="text"
                        id="calculatorResult"
                        class="form-control text-right font-weight-bold"
                        readonly>
                </div>

               <div class="mt-3">
    <button type="button"
        class="btn btn-success btn-block"
        id="applyCalculatedPrice">
        <i class="fas fa-check mr-1"></i> Insert Amount
    </button>
</div>

            </div>
        </div>
    </div>
</div>
@endsection





@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>

document.addEventListener('DOMContentLoaded', function() {
    let activePriceInput = null;

document.addEventListener('click', function(event) {

    const button = event.target.closest('.open-price-calculator');

    if (!button) return;

    const row = button.closest('tr');

    activePriceInput = row.querySelector('.price-input');

    const currentPrice = activePriceInput.value || '';

    document.getElementById('calculatorExpression').value = currentPrice;
    document.getElementById('calculatorResult').value = '';

    $('#priceCalculatorModal').modal('show');

    setTimeout(function() {
        document.getElementById('calculatorExpression').focus();
    }, 300);
});


const calculatorExpression = document.getElementById('calculatorExpression');
const calculatorResult = document.getElementById('calculatorResult');

calculatorExpression.addEventListener('input', function() {

    const expression = this.value.trim();

    if (!expression) {
        calculatorResult.value = '';
        return;
    }

    if (!/^[0-9+\-*/().\s]+$/.test(expression)) {
        calculatorResult.value = '';
        return;
    }

    try {
        const result = Function('"use strict"; return (' + expression + ')')();

        calculatorResult.value =
            Number.isFinite(result) && result >= 0
                ? result.toFixed(2)
                : '';

    } catch (error) {
        calculatorResult.value = '';
    }
});


document.getElementById('applyCalculatedPrice').addEventListener('click', function() {

    if (!activePriceInput) return;

    const result = document.getElementById('calculatorResult').value;

    if (result === '' || !Number.isFinite(Number(result))) {
        alert('Please enter a valid calculation.');
        return;
    }

    // Insert into the exact price field that opened the calculator.
    activePriceInput.value = Number(result).toFixed(2);

    // Trigger live calculations or other listeners.
    activePriceInput.dispatchEvent(new Event('input', {
        bubbles: true
    }));

    activePriceInput.dispatchEvent(new Event('change', {
        bubbles: true
    }));

    $('#priceCalculatorModal').modal('hide');

});
    const step1 = document.getElementById('wizardStep1');
    const step2 = document.getElementById('wizardStep2');
    const form = document.getElementById('exportSaleForm');
    const picker = document.getElementById('wizardItemPicker');
    const tbody = document.querySelector('#salesTable tbody');

    const selectedItems = new Map();
    let rowIndex = 0;

    console.log('[EXPORT SALE] Initializing item selector');

    // Read item information directly from original HTML options
    const itemMetadata = {};

    Array.from(picker.options).forEach(function(option) {
        if (!option.value) return;

        itemMetadata[String(option.value)] = {
            id: String(option.value),
            item_code: String(option.dataset.itemCode || '').trim(),
            name: option.dataset.name || option.textContent.trim(),
            stock: Number(option.dataset.stock || 0),
            cost: Number(option.dataset.cost || 0)
        };
    });

    console.log('[EXPORT SALE] Original item metadata:', itemMetadata);
    console.log('[EXPORT SALE] Total available items:', Object.keys(itemMetadata).length);

    const itemSelect = new TomSelect(picker, {
        plugins: ['remove_button'],
        create: false,
        maxItems: null,
        hideSelected: true,
        placeholder: 'Search and select items...',
        dropdownParent: 'body',
        closeAfterSelect: false,

        onInitialize: function() {
            const self = this;

            console.log('[EXPORT SALE] Tom Select initialized');
            console.log('[EXPORT SALE] Tom Select option IDs:', Object.keys(self.options));

            const selectAllOption = document.createElement('div');
            selectAllOption.className = 'option select-all-option';

            selectAllOption.innerHTML =
                '<strong><i class="fas fa-check-double mr-1"></i> Select All Items</strong>';

            selectAllOption.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const allItems = Object.keys(self.options);

                console.log('[EXPORT SALE] Select All clicked');
                console.log('[EXPORT SALE] Selecting item IDs:', allItems);

                self.setValue(allItems, true);
                self.close();
            });

            self.dropdown.insertBefore(selectAllOption, self.dropdown.firstChild);
        }
    });

    // Synchronize selected items and sort by item_code
    function syncSelectedItems() {
        selectedItems.clear();

        console.log('[EXPORT SALE] Syncing selected items');
        console.log('[EXPORT SALE] Selected IDs:', itemSelect.items);

        itemSelect.items.forEach(function(value) {
            const id = String(value);
            const item = itemMetadata[id];

            if (!item) {
                console.warn('[EXPORT SALE] Item metadata not found:', id);
                return;
            }

            selectedItems.set(id, item);

            console.log('[EXPORT SALE] Selected item:', {
                item_id: item.id,
                item_code: item.item_code,
                item_name: item.name
            });
        });

        console.log('[EXPORT SALE] Selected items before sorting:',
            Array.from(selectedItems.values())
        );
    }

    itemSelect.on('item_add', function(value) {
        console.log('[EXPORT SALE] Item added:', value);
        syncSelectedItems();
    });

    itemSelect.on('item_remove', function(value) {
        console.log('[EXPORT SALE] Item removed:', value);
        syncSelectedItems();
    });

    function makeItemRow(item) {
        const tr = document.createElement('tr');
        tr.dataset.itemId = item.id;

        tr.innerHTML = `
            <td>
                <input type="hidden" name="items[${rowIndex}][item_id]" value="${item.id}">
                <strong>${escapeHtml(item.name)}</strong>
                <small class="d-block text-muted">
                    Item Code: ${escapeHtml(item.item_code || '-')}
                    | Average Cost: ${Number(item.cost).toFixed(2)}
                    | Stock: ${Number(item.stock).toFixed(3)}
                </small>
            </td>

            <td>
                <input type="number"
                    name="items[${rowIndex}][qty]"
                    class="form-control form-control-sm qty-input"
                    min="0.001"
                    step="0.001"
                    max="${item.stock}"
                    value="${Number(item.stock).toFixed(3)}"
                    required
                    placeholder="Enter quantity">
            </td>

            <td>
    <div class="input-group input-group-sm">
        <input type="number"
            name="items[${rowIndex}][sale_price_foreign]"
            class="form-control price-input"
            min="0"
            step="0.01"
            value=""
            required
            placeholder="Enter USD price">

        <div class="input-group-append">
            <button type="button"
                class="btn btn-outline-secondary open-price-calculator"
                title="Open price calculator">
                <i class="fas fa-calculator"></i>
            </button>
        </div>
    </div>
</td>

            <td class="text-center">
                <button type="button" class="btn btn-danger btn-sm removeRow">
                    <i class="fas fa-times"></i>
                </button>
            </td>
        `;

        rowIndex++;
        return tr;
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function(ch) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[ch];
        });
    }

    function buildItemsTable() {
        syncSelectedItems();

        // Sort by item_code (numeric-aware)
        const sortedItems = Array.from(selectedItems.values()).sort(function(a, b) {
            const codeA = String(a.item_code || '').trim();
            const codeB = String(b.item_code || '').trim();

            if (!codeA && !codeB) {
                return a.name.localeCompare(b.name);
            }

            if (!codeA) return 1;
            if (!codeB) return -1;

            return codeA.localeCompare(codeB, undefined, {
                numeric: true,
                sensitivity: 'base'
            });
        });

        console.log('======================================');
        console.log('[EXPORT SALE] SORTED ITEMS BY ITEM CODE');
        console.log('======================================');

        console.log('[EXPORT SALE] Sorted item details:', sortedItems);

        sortedItems.forEach(function(item, index) {
            console.log(
                '[EXPORT SALE] Position:', index + 1,
                '| Item ID:', item.id,
                '| Item Code:', item.item_code,
                '| Item Name:', item.name
            );
        });

        tbody.innerHTML = '';
        rowIndex = 0;

        sortedItems.forEach(function(item) {
            tbody.appendChild(makeItemRow(item));
        });

        console.log('[EXPORT SALE] Step 2 table built. Total items:', sortedItems.length);
    }

    function validateStep1() {
        const fields = step1.querySelectorAll(
            'input[required], select[required], textarea[required]'
        );

        for (const field of fields) {
            if (!field.value) {
                field.classList.add('is-invalid');
                field.focus();
                return false;
            }

            field.classList.remove('is-invalid');
        }

        syncSelectedItems();

        if (selectedItems.size === 0) {
            alert('Please select at least one item before continuing.');
            itemSelect.focus();
            return false;
        }

        return true;
    }

    document.getElementById('nextStep').addEventListener('click', function() {
        console.log('[EXPORT SALE] Next button clicked');

        if (!validateStep1()) {
            alert('Please complete the required export sale details and select at least one item.');
            return;
        }

        buildItemsTable();

        step1.style.display = 'none';
        step2.style.display = 'block';
    });

    document.getElementById('backStep').addEventListener('click', function() {
        step2.style.display = 'none';
        step1.style.display = 'block';
    });

    document.getElementById('addRow').addEventListener('click', function() {
        step2.style.display = 'none';
        step1.style.display = 'block';
        itemSelect.focus();
    });

    document.addEventListener('click', function(event) {
        const button = event.target.closest('.removeRow');
        if (!button) return;

        const row = button.closest('tr');
        const id = String(row.dataset.itemId || '');

        console.log('[EXPORT SALE] Removing row:', id);

        if (selectedItems.has(id)) {
            itemSelect.removeItem(id);
        }

        row.remove();
    });

    document.addEventListener('input', function(event) {
        if (event.target.matches('.qty-input')) {
            const max = Number(event.target.max || 0);

            if (Number(event.target.value) > max) {
                alert('Quantity cannot exceed stock: ' + max);
                event.target.value = max;
            }
        }
    });

    form.addEventListener('submit', function(event) {
        if (step2.style.display === 'none') {
            event.preventDefault();
            document.getElementById('nextStep').click();
            return;
        }

        let valid = tbody.querySelectorAll('tr').length > 0;

        tbody.querySelectorAll('tr').forEach(function(row) {
            const qty = row.querySelector('.qty-input');
            const price = row.querySelector('.price-input');

            if (
                !qty ||
                Number(qty.value) <= 0 ||
                qty.value === '' ||
                Number(qty.value) > Number(qty.max) ||
                !price ||
                price.value === '' ||
                Number(price.value) < 0
            ) {
                valid = false;
            }
        });

        if (!valid) {
            event.preventDefault();
            alert('Please enter a valid quantity within stock and a sale price in USD for every item.');
        }
    });

    document.querySelectorAll('.lookup-select').forEach(function(element) {
        new TomSelect(element, {
            create: true,
            createOnBlur: true,
            persist: false,
            maxOptions: 1000,
            placeholder: 'Select or type a new value...',
            dropdownParent: 'body',
            createFilter: function(input) {
                return input.trim().length > 0;
            }
        });
    });

    console.log('[EXPORT SALE] Initialization completed');

     const customerSelect = document.getElementById('customer_id');
            const newCustomerInput = document.getElementById('new_customer_name');

            // Keep existing customer IDs separately
            const existingCustomerIds = new Set(
                Array.from(customerSelect.options)
                    .map(option => option.value)
                    .filter(value => value !== '')
            );

            // Customer TomSelect
            const customerTomSelect = new TomSelect(customerSelect, {
                create: true,
                createOnBlur: true,
                persist: false,
                maxOptions: 1000,
                placeholder: 'Search or type new customer...',
                dropdownParent: 'body',

                createFilter: function (input) {
                    return input.trim().length > 0;
                },

                onChange: function (value) {
                    if (value && !existingCustomerIds.has(value)) {
                        newCustomerInput.value = value.trim();
                    } else {
                        newCustomerInput.value = '';
                    }

                    console.log('Selected customer:', value);
                    console.log('New customer:', newCustomerInput.value);
                }
            });
});

</script>
@endpush