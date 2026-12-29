@extends('layouts.app')

@section('title', 'Create Sale')


<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">

<style>
    /* Keep wizard steps hidden unless active */
    .sale-wizard-step {
        display: none !important;
    }

    .sale-wizard-step.active {
        display: block !important;
    }

    .wizard-progress {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .wizard-progress-item {
        flex: 1;
        padding: 12px;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        background: #f8f9fa;
        color: #6c757d;
    }

    .wizard-progress-item.active {
        background: #007bff;
        color: #fff;
        border-color: #007bff;
    }

    .wizard-progress-item.completed {
        background: #e8f5e9;
        color: #218838;
        border-color: #28a745;
    }

    .ts-dropdown {
        z-index: 99999 !important;
    }

    .ts-control {
        min-height: 38px;
        padding: 7px 10px;
        font-size: 14px;
    }

    #selectedItemsTable th,
    #selectedItemsTable td {
        vertical-align: middle;
    }

    #selectedItemsTable input {
        min-width: 100px;
    }

    .sale-total-row {
        border-top: 2px solid #dee2e6;
        padding-top: 15px;
    }
</style>


@section('content')

    @include('partials.alerts')

    <div class="container-fluid">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-shopping-cart mr-1"></i>
                    Create Sale
                </h3>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('sales.store') }}" id="saleForm" novalidate>
                    @csrf

                    {{-- WIZARD PROGRESS --}}
                    <div class="wizard-progress">
                        <div class="wizard-progress-item active" id="progressStep1">
                            <strong>Step 1</strong>
                        </div>

                        <div class="wizard-progress-item" id="progressStep2">
                            <strong>Step 2</strong>
                        </div>
                    </div>

                    {{-- STEP 1: CUSTOMER, SALE DATE AND ITEMS --}}

                    {{-- STEP 1: CUSTOMER, SALE DATE AND ITEMS --}}
                    <div id="wizardStep1" class="sale-wizard-step active">

                        <div class="row">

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

                            <div class="col-md-4 form-group mb-2">
                                <label for="sale_date">
                                    Sale Date <span class="text-danger">*</span>
                                </label>

                                <input type="date" name="sale_date" id="sale_date" class="form-control form-control-sm"
                                    value="{{ old('sale_date', now()->toDateString()) }}" required>
                            </div>

                            <div class="col-md-4 form-group mb-2">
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
                        </div>

                        <hr>

                        <div class="form-group mb-3">
                            <label for="itemPicker">
                                Select Items <span class="text-danger">*</span>
                            </label>

                            <select id="itemPicker" class="form-control" multiple placeholder="Search and select items...">

                                @foreach($stocks as $s)
                                    <option value="{{ $s->item_id }}" data-item-name="{{ $s->item_name }}"
                                        data-cost="{{ $s->average_cost }}" data-stock="{{ $s->total_qty }}"
                                        data-item-code="{{ $s->item_code }}">

                                        {{ $s->item_name }}
                                        | Average Cost: {{ number_format($s->average_cost, 2) }}
                                        | Stock: {{ number_format($s->total_qty, 3) }}

                                    </option>
                                @endforeach
                            </select>

                            <small class="form-text text-muted">
                                Search by item name and select all items required for this sale.
                                Each item appears once, with stock and average cost for your branch.
                            </small>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <a href="{{ route('sales.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left mr-1"></i> Cancel
                            </a>

                            <button type="button" class="btn btn-primary btn-sm" id="nextStep">
                                Next <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                        </div>

                    </div>


                    {{-- STEP 2: SELECTED ITEMS --}}
                    <div id="wizardStep2" class="sale-wizard-step">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <h5 class="mb-1">Sale Items</h5>
                            </div>

                            <span class="badge badge-primary p-2" id="itemCount">
                                0 items
                            </span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-sm table-erp" id="selectedItemsTable">
                                <thead class="bg-dark text-white">
                                    <tr>
                                        <th style="min-width:250px;">Item / Cost / Stock</th>
                                        <th style="width:150px;">Qty</th>
                                        <th style="width:170px;">Sale Price</th>
                                        <th style="width:150px;" class="text-right">Amount</th>
                                        <th style="width:80px;" class="text-center">Action</th>
                                    </tr>
                                </thead>

                                <tbody id="selectedItemsBody">
                                    {{-- Selected items are added here by JavaScript --}}
                                </tbody>

                                <tfoot>
                                    <tr class="bg-light font-weight-bold">
                                        <td colspan="3" class="text-right">Total Amount</td>
                                        <td class="text-right" id="grandTotal">0.00</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div id="noItemsMessage" class="alert alert-warning" style="display:none;">
                            No items selected. Go back and select at least one item.
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <button type="button" class="btn btn-secondary" id="backStep">
                                <i class="fas fa-arrow-left mr-1"></i>
                                Back
                            </button>

                            <button type="submit" class="btn btn-success" id="saveSale">
                                <i class="fas fa-save mr-1"></i>
                                Create Sale
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="saleCalculatorModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">

                <div class="modal-header bg-primary">
                    <h5 class="modal-title text-white">
                        <i class="fas fa-calculator mr-1"></i>
                        Sale Price Calculator
                    </h5>

                    <button type="button" class="close text-white" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <label>Enter calculation</label>

                    <input type="text" id="saleCalculatorInput" class="form-control" placeholder="100 + 25"
                        autocomplete="off">

                    <div class="mt-3">
                        <label>Calculated Amount</label>

                        <input type="text" id="saleCalculatorResult" class="form-control" value="0.00" readonly>
                    </div>

                    <small class="text-muted d-block mt-2">
                        Supported: +, -, *, / and brackets.
                    </small>

                    <div id="saleCalculatorError" class="text-danger small mt-2"></div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                        Cancel
                    </button>

                    <button type="button" class="btn btn-success btn-sm" id="useSaleCalculator">
                        <i class="fas fa-check mr-1"></i>
                        Insert Price
                    </button>
                </div>

            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>

    <script>
        (function () {
            'use strict';

            function initializeSaleWizard() {
                const form = document.getElementById('saleForm');

                if (!form || form.dataset.initialized === '1') {
                    return;
                }

                form.dataset.initialized = '1';

                const customerSelect = document.getElementById('customer_id');
                const itemPickerElement = document.getElementById('itemPicker');
                const saleDateInput = document.getElementById('sale_date');
                const defaultQtyInput = '0';
                const defaultPriceInput = '0.00';

                const step1 = document.getElementById('wizardStep1');
                const step2 = document.getElementById('wizardStep2');

                const progress1 = document.getElementById('progressStep1');
                const progress2 = document.getElementById('progressStep2');

                const itemsBody = document.getElementById('selectedItemsBody');
                const itemCount = document.getElementById('itemCount');
                const grandTotal = document.getElementById('grandTotal');
                const noItemsMessage = document.getElementById('noItemsMessage');
                const saveButton = document.getElementById('saveSale');

                let currentStep = 1;
                let itemTomSelect = null;
                let isSubmitting = false;

                // Keep the original option metadata separately from Tom Select.
                // This avoids relying on Tom Select to copy custom data-* attributes.
                const itemMeta = {};

                Array.from(itemPickerElement.options).forEach(function (element) {
                    if (!element.value) return;

                    itemMeta[String(element.value)] = {
                        item_code: String(element.dataset.itemCode || '').trim(),
                        item_name: element.dataset.itemName || element.textContent.trim(),
                        cost: parseFloat(element.dataset.cost) || 0,
                        stock: parseFloat(element.dataset.stock) || 0
                    };
                });

                console.log('[SALE DEBUG] Original item options loaded:', Object.keys(itemMeta).length);
                console.log('[SALE DEBUG] Original item metadata:', itemMeta);

                if (typeof TomSelect !== 'undefined') {
                    itemTomSelect = new TomSelect(itemPickerElement, {
                        plugins: ['remove_button'],
                        create: false,
                        maxItems: null,
                        hideSelected: true,
                        closeAfterSelect: false,
                        placeholder: 'Search and select items...',
                        dropdownParent: 'body',

                        onInitialize: function () {
                            const self = this;

                            console.log('[SALE DEBUG] Tom Select initialized. Option count:', Object.keys(self.options).length);

                            const selectAll = document.createElement('div');
                            selectAll.className = 'select-all-items';
                            selectAll.style.cssText = 'padding:8px 10px; cursor:pointer; font-weight:600; border-bottom:1px solid #ddd; background:#f8f9fa;';
                            selectAll.innerHTML = '<i class="fas fa-check-double mr-1"></i> Select All Items';

                            selectAll.addEventListener('click', function (event) {
                                event.preventDefault();
                                event.stopPropagation();

                                const allItemIds = Object.keys(itemMeta);
                                console.log('[SALE DEBUG] Select All clicked. IDs:', allItemIds);

                                self.setValue(allItemIds);
                                self.close();

                                console.log('[SALE DEBUG] Selected IDs after Select All:', self.items);
                            });

                            self.dropdown.insertBefore(selectAll, self.dropdown.firstChild);
                        }
                    });

                    console.log('[SALE DEBUG] Tom Select instance:', itemTomSelect);
                } else {
                    console.error('[SALE DEBUG] Tom Select failed to load.');
                    alert('The item selector could not load. Please refresh the page.');
                    return;
                }

                function showStep(stepNumber) {
                    currentStep = stepNumber;

                    step1.classList.toggle('active', stepNumber === 1);
                    step2.classList.toggle('active', stepNumber === 2);

                    progress1.classList.toggle('active', stepNumber === 1);
                    progress1.classList.toggle('completed', stepNumber === 2);
                    progress2.classList.toggle('active', stepNumber === 2);

                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }

                function getSelectedItems() {
                    console.log('[SALE DEBUG] getSelectedItems() called. Selected IDs:', itemTomSelect.items);

                    const selectedItems = itemTomSelect.items
                        .map(function (value) {
                            const meta = itemMeta[String(value)];
                            const tsOption = itemTomSelect.options[String(value)];

                            if (!meta) {
                                console.warn('[SALE DEBUG] Metadata not found for selected item:', value, tsOption);
                                return null;
                            }

                            return {
                                key: String(value),
                                name: meta.item_name || (tsOption && tsOption.text) || '',
                                item_code: String(meta.item_code || '').trim(),
                                cost: Number(meta.cost) || 0,
                                stock: Number(meta.stock) || 0
                            };
                        })
                        .filter(Boolean)
                        .sort(function (a, b) {
                            // Items without item_code are placed at the end.
                            if (!a.item_code && !b.item_code) return a.name.localeCompare(b.name);
                            if (!a.item_code) return 1;
                            if (!b.item_code) return -1;

                            const codeCompare = a.item_code.localeCompare(b.item_code, undefined, {
                                numeric: true,
                                sensitivity: 'base'
                            });

                            return codeCompare !== 0 ? codeCompare : a.name.localeCompare(b.name);
                        });

                    console.log('[SALE DEBUG] Selected items sorted by item_code:', selectedItems);
                    console.log('[SALE DEBUG] Sorted item codes:', selectedItems.map(function (item) {
                        return item.item_code;
                    }));

                    return selectedItems;
                }

                function getExistingRowValues() {
                    const values = {};

                    itemsBody.querySelectorAll('tr[data-group-key]').forEach(function (row) {
                        const key = row.dataset.groupKey;

                        values[key] = {
                            qty: row.querySelector('[name$="[qty]"]').value,
                            salePrice: row.querySelector('[name$="[sale_price]"]').value
                        };
                    });

                    return values;
                }

                function renderSelectedItems() {
                    const previousValues = getExistingRowValues();
                    const selectedItems = getSelectedItems();

                    itemsBody.innerHTML = '';

                    selectedItems.forEach(function (item, index) {
                        const previous = previousValues[item.key] || {};
                        const row = document.createElement('tr');
                        row.dataset.groupKey = item.key;

                        const itemCell = document.createElement('td');

                        const itemName = document.createElement('div');
                        itemName.className = 'font-weight-bold';
                        itemName.textContent = item.name.split('|')[0].trim();

                        const itemInfo = document.createElement('small');
                        itemInfo.className = 'text-muted d-block';
                        itemInfo.textContent =
                            'Code: ' + (item.item_code || '-') +
                            ' | Cost: ' + item.cost.toFixed(2) +
                            ' | Stock: ' + item.stock.toFixed(3);

                        itemCell.appendChild(itemName);
                        itemCell.appendChild(itemInfo);

                        const groupKeyInput = document.createElement('input');
                        groupKeyInput.type = 'hidden';
                        groupKeyInput.name = 'items[' + index + '][item_id]';
                        groupKeyInput.value = item.key;
                        itemCell.appendChild(groupKeyInput);

                        const qtyCell = document.createElement('td');
                        const qtyInput = document.createElement('input');

                        qtyInput.type = 'number';
                        qtyInput.name = 'items[' + index + '][qty]';
                        qtyInput.className = 'form-control form-control-sm qty-input';
                        qtyInput.step = '0.001';
                        qtyInput.min = '0.001';
                        qtyInput.max = item.stock;
                        qtyInput.required = true;
                        qtyInput.placeholder = 'Quantity';
                        qtyInput.value = previous.qty !== undefined && previous.qty !== '' ?
                            previous.qty :
                            item.stock.toFixed(3);
                        qtyInput.setAttribute('aria-label', 'Quantity');

                        qtyCell.appendChild(qtyInput);

                        const priceCell = document.createElement('td');

                        const priceGroup = document.createElement('div');
                        priceGroup.className = 'input-group input-group-sm';

                        const priceInput = document.createElement('input');

                        priceInput.type = 'number';
                        priceInput.name = 'items[' + index + '][sale_price]';
                        priceInput.className = 'form-control price-input';
                        priceInput.step = '0.01';
                        priceInput.min = '0';
                        priceInput.required = true;
                        priceInput.placeholder = 'Sale price';

                        priceInput.value = previous.salePrice !== undefined && previous.salePrice !== '' ?
                            previous.salePrice :
                            defaultPriceInput;

                        priceInput.setAttribute('aria-label', 'Sale price');

                        const calculatorButton = document.createElement('div');
                        calculatorButton.className = 'input-group-append';

                        const calculatorIcon = document.createElement('button');
                        calculatorIcon.type = 'button';
                        calculatorIcon.className = 'btn btn-outline-primary sale-calculator-btn';
                        calculatorIcon.title = 'Open calculator';
                        calculatorIcon.innerHTML = '<i class="fas fa-calculator"></i>';

                        calculatorButton.appendChild(calculatorIcon);

                        priceGroup.appendChild(priceInput);
                        priceGroup.appendChild(calculatorButton);

                        priceCell.appendChild(priceGroup);

                        const amountCell = document.createElement('td');
                        amountCell.className = 'text-right font-weight-bold amount-cell';
                        amountCell.textContent = '0.00';

                        const actionCell = document.createElement('td');
                        actionCell.className = 'text-center';

                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'btn btn-danger btn-sm remove-item';
                        removeButton.title = 'Remove item';
                        removeButton.innerHTML = '<i class="fas fa-times"></i>';

                        actionCell.appendChild(removeButton);

                        row.appendChild(itemCell);
                        row.appendChild(qtyCell);
                        row.appendChild(priceCell);
                        row.appendChild(amountCell);
                        row.appendChild(actionCell);

                        itemsBody.appendChild(row);
                    });

                    itemCount.textContent =
                        selectedItems.length + (selectedItems.length === 1 ? ' item' : ' items');

                    noItemsMessage.style.display = selectedItems.length === 0 ? 'block' : 'none';

                    calculateTotal();

                    // ========================================
                    // SALE PRICE CALCULATOR
                    // ========================================

                    let activePriceInput = null;

                    const calculatorModal = $('#saleCalculatorModal');

                    const calculatorInput = document.getElementById('saleCalculatorInput');
                    const calculatorResult = document.getElementById('saleCalculatorResult');
                    const calculatorError = document.getElementById('saleCalculatorError');

                    // Open calculator for the selected item's price field
                    itemsBody.addEventListener('click', function (event) {

                        const button = event.target.closest('.sale-calculator-btn');

                        if (!button) {
                            return;
                        }

                        const row = button.closest('tr');

                        activePriceInput = row.querySelector('.price-input');

                        calculatorInput.value = activePriceInput.value || '';
                        calculatorResult.value = '0.00';
                        calculatorError.textContent = '';

                        calculatorModal.modal('show');

                        setTimeout(function () {
                            calculatorInput.focus();
                        }, 300);

                    });

                    // Safe arithmetic evaluator - does not use eval()
                    function evaluateSaleExpression(expression) {

                        const tokens = expression.match(
                            /\d+(?:\.\d+)?|[()+*/-]/g
                        );

                        if (!tokens || tokens.join('') !== expression.replace(/\s+/g, '')) {
                            throw new Error('Invalid calculation');
                        }

                        let position = 0;

                        function parseExpression() {

                            let value = parseTerm();

                            while (tokens[position] === '+' || tokens[position] === '-') {

                                const operator = tokens[position++];

                                const right = parseTerm();

                                value = operator === '+' ? value + right : value - right;
                            }

                            return value;
                        }

                        function parseTerm() {

                            let value = parseFactor();

                            while (tokens[position] === '*' || tokens[position] === '/') {

                                const operator = tokens[position++];

                                const right = parseFactor();

                                if (operator === '/' && right === 0) {
                                    throw new Error('Cannot divide by zero');
                                }

                                value = operator === '*' ? value * right : value / right;
                            }

                            return value;
                        }

                        function parseFactor() {

                            const token = tokens[position];

                            if (token === '+' || token === '-') {

                                position++;

                                const value = parseFactor();

                                return token === '-' ? -value : value;
                            }

                            if (token === '(') {

                                position++;

                                const value = parseExpression();

                                if (tokens[position] !== ')') {
                                    throw new Error('Missing closing bracket');
                                }

                                position++;

                                return value;
                            }

                            if (token && /^\d+(?:\.\d+)?$/.test(token)) {

                                position++;

                                return Number(token);
                            }

                            throw new Error('Invalid calculation');
                        }

                        const result = parseExpression();

                        if (position !== tokens.length || !Number.isFinite(result)) {
                            throw new Error('Invalid calculation');
                        }

                        return result;
                    }

                    // Calculate whenever expression changes
                    calculatorInput.addEventListener('input', function () {

                        calculatorError.textContent = '';

                        try {

                            const expression = calculatorInput.value.trim();

                            if (!expression) {
                                calculatorResult.value = '0.00';
                                return;
                            }

                            const result = evaluateSaleExpression(expression);

                            calculatorResult.value = result.toFixed(2);

                        } catch (error) {

                            calculatorResult.value = '0.00';

                            calculatorError.textContent = error.message;
                        }

                    });

                    // Insert calculated amount into the correct item's price field
                    document.getElementById('useSaleCalculator').addEventListener('click', function () {

                        try {

                            const result = evaluateSaleExpression(calculatorInput.value);

                            if (!Number.isFinite(result) || result < 0) {
                                throw new Error('Price cannot be negative');
                            }

                            if (!activePriceInput) {
                                return;
                            }

                            activePriceInput.value = result.toFixed(2);

                            // Update amount and grand total
                            calculateTotal();

                            calculatorModal.modal('hide');

                            activePriceInput.focus();

                        } catch (error) {

                            calculatorError.textContent = error.message;
                        }

                    });
                }

                function calculateTotal() {
                    let total = 0;

                    itemsBody.querySelectorAll('tr').forEach(function (row) {
                        const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
                        const price = parseFloat(row.querySelector('.price-input').value) || 0;
                        const amount = qty * price;

                        row.querySelector('.amount-cell').textContent = amount.toFixed(2);
                        total += amount;
                    });

                    grandTotal.textContent = total.toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                document.getElementById('nextStep').addEventListener('click', function () {
                    if (!customerSelect.value) {
                        alert('Please select a customer.');
                        customerSelect.focus();
                        return;
                    }

                    if (!saleDateInput.value) {
                        alert('Please select the sale date.');
                        saleDateInput.focus();
                        return;
                    }


                    if (itemTomSelect.items.length === 0) {
                        alert('Please select at least one item.');
                        itemTomSelect.focus();
                        return;
                    }

                    console.log('[SALE DEBUG] Next clicked. Selected IDs before rendering:', itemTomSelect.items);
                    renderSelectedItems();
                    console.log('[SALE DEBUG] Step 2 rows rendered:', itemsBody.querySelectorAll('tr').length);
                    showStep(2);
                });

                document.getElementById('backStep').addEventListener('click', function () {
                    showStep(1);
                });

                itemTomSelect.on('change', function (value) {
                    console.log('[SALE DEBUG] Tom Select change event. Value:', value, 'All selected IDs:', itemTomSelect.items);
                    if (currentStep === 2) {
                        renderSelectedItems();
                    }
                });

                itemsBody.addEventListener('click', function (event) {
                    const button = event.target.closest('.remove-item');

                    if (!button) {
                        return;
                    }

                    const row = button.closest('tr');
                    const key = row.dataset.groupKey;

                    itemTomSelect.removeItem(key);
                    renderSelectedItems();
                });

                itemsBody.addEventListener('input', function (event) {
                    if (event.target.matches('.qty-input, .price-input')) {
                        calculateTotal();
                    }
                });

                form.addEventListener('submit', function (event) {
                    if (isSubmitting) {
                        event.preventDefault();
                        return;
                    }

                    if (currentStep !== 2) {
                        event.preventDefault();
                        return;
                    }

                    if (!saleDateInput.value) {
                        event.preventDefault();
                        showStep(1);
                        alert('Please select the sale date.');
                        saleDateInput.focus();
                        return;
                    }

                    if (itemTomSelect.items.length === 0) {
                        event.preventDefault();
                        showStep(1);
                        alert('Please select at least one item.');
                        itemTomSelect.focus();
                        return;
                    }

                    let valid = true;

                    itemsBody.querySelectorAll('tr').forEach(function (row) {
                        const qtyInput = row.querySelector('.qty-input');
                        const priceInput = row.querySelector('.price-input');

                        const qty = parseFloat(qtyInput.value);
                        const price = parseFloat(priceInput.value);
                        const stock = parseFloat(qtyInput.max);

                        if (!qtyInput.value ||
                            !Number.isFinite(qty) ||
                            qty <= 0 ||
                            qty > stock) {
                            valid = false;
                            qtyInput.reportValidity();
                        }

                        if (!priceInput.value ||
                            !Number.isFinite(price) ||
                            price < 0) {
                            valid = false;
                            priceInput.reportValidity();
                        }
                    });

                    if (!valid) {
                        event.preventDefault();
                        return;
                    }

                    isSubmitting = true;
                    saveButton.disabled = true;
                    saveButton.innerHTML =
                        '<i class="fas fa-spinner fa-spin mr-1"></i> Creating Sale...';
                });

                showStep(1);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeSaleWizard);
            } else {
                initializeSaleWizard();
            }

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
        })();
    </script>
@endpush