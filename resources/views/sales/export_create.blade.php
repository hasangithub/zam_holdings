@extends('layouts.app')

@section('title', 'Create Export Sale')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
<style>
    .ts-dropdown { z-index: 99999 !important; }
    .ts-control { min-height: 31px; padding: 4px 8px; font-size: 14px; }
</style>

@include('partials.alerts')

<div class="container-fluid">
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="fas fa-cash-register"></i> Export POS Terminal (USD)</h3>
        </div>

        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Please correct the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span>&times;</span></button>
                </div>
            @endif

            <form method="POST" action="{{ route('export-sales.store') }}" id="exportSaleForm" novalidate>
                @csrf

                {{-- STEP 1 --}}
                <div id="wizardStep1">
                    <h5 class="mb-3"><span class="badge badge-primary">Step 1</span> Export Sale Details</h5>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label for="sale_date">Sale Date</label>
                            <input type="date" id="sale_date" name="sale_date" class="form-control form-control-sm"
                                value="{{ old('sale_date', now()->toDateString()) }}" required>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="status">Sale Status</label>
                            <select name="status" id="status" class="form-control form-control-sm" required>
                                <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Save as Draft</option>
                                <option value="completed" {{ old('status', 'completed') === 'completed' ? 'selected' : '' }}>Confirm Sale</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="customer_id">Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-control form-control-sm" required>
                                <option value="">Select or type new customer</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="new_customer_name" id="new_customer_name" value="{{ old('new_customer_name') }}">
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Exchange Rate</label>
                            <input type="number" step="0.0001" name="exchange_rate" class="form-control form-control-sm"
                                value="{{ old('exchange_rate') }}" required>
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Internal Invoice ID</label>
                            <input type="text" name="internal_invoice_id" class="form-control form-control-sm"
                                value="{{ old('internal_invoice_id') }}" placeholder="Enter internal invoice ID">
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Airway Bill No</label>
                            <input type="text" name="airway_no" class="form-control form-control-sm" value="{{ old('airway_no') }}">
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Flight No</label>
                            <input type="text" name="flight_no" class="form-control form-control-sm" value="{{ old('flight_no') }}">
                        </div>

                        @foreach([
                            ['port_of_loading', 'Port of Loading', $portOfLoadings],
                            ['country_of_origin', 'Country of Origin', $countriesOfOrigin],
                            ['mode_of_payment', 'Mode of Payment', $modesOfPayment],
                            ['mode_of_shipping', 'Mode of Shipping', $modesOfShipping],
                        ] as [$field, $label, $options])
                            <div class="col-md-4 form-group">
                                <label>{{ $label }}</label>
                                <select name="{{ $field }}" class="form-control form-control-sm lookup-select">
                                    <option value="">Select or Add New</option>
                                    @foreach($options as $option)
                                        <option value="{{ $option->name }}" {{ old($field) == $option->name ? 'selected' : '' }}>{{ $option->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach

                        <div class="col-md-4 form-group">
                            <label>Consignor</label>
                            <select name="consignor_id" class="form-control form-control-sm">
                                <option value="">Select Consignor</option>
                                @foreach($consignors as $consignor)
                                    <option value="{{ $consignor->id }}" {{ old('consignor_id', $sale->consignor_id ?? '') == $consignor->id ? 'selected' : '' }}>{{ $consignor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <hr>

                    <div class="form-group">
                        <label for="wizardItemPicker">Select Items</label>
                        <select id="wizardItemPicker" class="form-control form-control-sm" multiple>
                            @foreach($stocks as $s)
                                <option value="{{ $s->item_id }}" data-name="{{ $s->item_name }}" data-stock="{{ $s->total_qty }}"
                                    data-item-code="{{ $s->item_code }}" data-cost="{{ $s->average_cost }}">
                                    {{ $s->item_name }} | Average Cost: {{ number_format($s->average_cost, 2) }} | Stock: {{ $s->total_qty }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="text-right">
                        <button type="button" class="btn btn-primary btn-sm" id="nextStep">
                            Next: Select Items <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>

                {{-- STEP 2 --}}
                <div id="wizardStep2" style="display:none;">
                    <h5 class="mb-3"><span class="badge badge-primary">Step 2</span> Enter quantity and sale price (USD)</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover" id="salesTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="width:45%">Item</th>
                                    <th style="width:20%">Qty</th>
                                    <th style="width:25%">Sale Price USD</th>
                                    <th style="width:10%" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <button type="button" id="addRow" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add More Items
                    </button>

                    <div class="d-flex justify-content-between mt-3">
                        <button type="button" class="btn btn-default btn-sm" id="backStep"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save"></i> Save Export Sale</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@include('partials.calculator')
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const byId = id => document.getElementById(id);
    const step1 = byId('wizardStep1');
    const step2 = byId('wizardStep2');
    const form = byId('exportSaleForm');
    const picker = byId('wizardItemPicker');
    const tbody = document.querySelector('#salesTable tbody');
    const savedValues = new Map(); // keeps qty/price across Back and Next

    const items = {};
    Array.from(picker.options).forEach(function (o) {
        if (!o.value) return;
        items[o.value] = {
            code: (o.dataset.itemCode || '').trim(),
            name: o.dataset.name,
            stock: Number(o.dataset.stock || 0),
            cost: Number(o.dataset.cost || 0)
        };
    });

    function sortIds(ids) {
        return [...ids].sort(function (a, b) {
            const x = items[a], y = items[b];
            if (!x.code !== !y.code) return x.code ? -1 : 1;
            return x.code.localeCompare(y.code, undefined, { numeric: true, sensitivity: 'base' })
                || x.name.localeCompare(y.name);
        });
    }

    const itemSelect = new TomSelect(picker, {
        plugins: ['remove_button'],
        maxItems: null,
        maxOptions: null,
        hideSelected: true,
        closeAfterSelect: false,
        placeholder: 'Search and select items...',
        dropdownParent: 'body',
        onInitialize: function () {
            const self = this;
            const all = document.createElement('div');
            all.style.cssText = 'padding:8px 10px;cursor:pointer;';
            all.innerHTML = '<strong><i class="fas fa-check-double mr-1"></i> Select All Items</strong>';
            all.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                self.setValue(sortIds(Object.keys(items)), true);
                self.close();
            });
            self.dropdown.insertBefore(all, self.dropdown.firstChild);
        }
    });

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[c]));
    }

    function saveValues() {
        tbody.querySelectorAll('tr').forEach(function (row) {
            savedValues.set(row.dataset.itemId, {
                qty: row.querySelector('.qty-input').value,
                price: row.querySelector('.price-input').value
            });
        });
    }

    function buildTable() {
        saveValues();
        const ids = sortIds(itemSelect.items);
        itemSelect.setValue(ids, true); // tags in item_code order

        tbody.innerHTML = ids.map(function (id, i) {
            const item = items[id];
            const old = savedValues.get(id) || {};
            const qty = old.qty || item.stock.toFixed(3);

            return `
                <tr data-item-id="${escapeHtml(id)}">
                    <td>
                        <input type="hidden" name="items[${i}][item_id]" value="${escapeHtml(id)}">
                        <strong>${escapeHtml(item.name)}</strong>
                        <small class="d-block text-muted">Item Code: ${escapeHtml(item.code || '-')} | Average Cost: ${item.cost.toFixed(2)} | Stock: ${item.stock.toFixed(3)}</small>
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" name="items[${i}][qty]" class="form-control qty-input"
                                min="0.001" step="0.001" max="${item.stock}" value="${escapeHtml(qty)}" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary calc-btn" title="Calculator">
                                    <i class="fas fa-calculator"></i>
                                </button>
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="number" name="items[${i}][sale_price_foreign]" class="form-control form-control-sm price-input"
                            min="0" step="0.01" value="${escapeHtml(old.price || '')}" placeholder="Enter USD price" required>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm removeRow"><i class="fas fa-times"></i></button>
                    </td>
                </tr>`;
        }).join('');
    }

    function showStep(n) {
        step1.style.display = n === 1 ? 'block' : 'none';
        step2.style.display = n === 2 ? 'block' : 'none';
    }

    byId('nextStep').addEventListener('click', function () {
        const empty = Array.from(step1.querySelectorAll('input[required], select[required]'))
            .find(field => !field.value);

        if (empty || !itemSelect.items.length) {
            if (empty) empty.classList.add('is-invalid');
            alert('Please complete the required details and select at least one item.');
            return;
        }

        step1.querySelectorAll('.is-invalid').forEach(f => f.classList.remove('is-invalid'));
        buildTable();
        showStep(2);
    });

    byId('backStep').addEventListener('click', () => showStep(1));

    byId('addRow').addEventListener('click', function () {
        showStep(1);
        itemSelect.focus();
    });

    tbody.addEventListener('click', function (e) {
        const button = e.target.closest('.removeRow');
        if (!button) return;
        const row = button.closest('tr');
        itemSelect.removeItem(row.dataset.itemId, true);
        savedValues.delete(row.dataset.itemId);
        row.remove();
    });

    tbody.addEventListener('input', function (e) {
        if (!e.target.matches('.qty-input')) return;
        const max = Number(e.target.max);
        if (Number(e.target.value) > max) {
            alert('Quantity cannot exceed stock: ' + max);
            e.target.value = max;
        }
    });

    form.addEventListener('submit', function (e) {
        if (step2.style.display === 'none') {
            e.preventDefault();
            byId('nextStep').click();
            return;
        }

        if (!tbody.querySelector('tr') || tbody.querySelector('input:invalid')) {
            e.preventDefault();
            alert('Please enter a valid quantity within stock and a USD sale price for every item.');
        }
    });

    document.querySelectorAll('.lookup-select').forEach(function (element) {
        new TomSelect(element, {
            create: true,
            createOnBlur: true,
            persist: false,
            maxOptions: 1000,
            placeholder: 'Select or type a new value...',
            dropdownParent: 'body'
        });
    });

    const customerSelect = byId('customer_id');
    const existing = new Set(Array.from(customerSelect.options, o => o.value).filter(Boolean));

    new TomSelect(customerSelect, {
        create: true,
        createOnBlur: true,
        persist: false,
        maxOptions: 1000,
        placeholder: 'Search or type new customer...',
        dropdownParent: 'body',
        onChange: function (value) {
            byId('new_customer_name').value = value && !existing.has(value) ? value.trim() : '';
        }
    });
});
</script>
@endpush