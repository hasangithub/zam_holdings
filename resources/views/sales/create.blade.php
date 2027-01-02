@extends('layouts.app')

@section('title', 'Create Sale')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
<style>
    .sale-wizard-step { display: none; }
    .sale-wizard-step.active { display: block; }
    .wizard-progress { display: flex; gap: 10px; margin-bottom: 20px; }
    .wizard-progress-item { flex: 1; padding: 12px; border: 1px solid #dee2e6; border-radius: 4px; background: #f8f9fa; color: #6c757d; }
    .wizard-progress-item.active { background: #007bff; color: #fff; border-color: #007bff; }
    .wizard-progress-item.completed { background: #e8f5e9; color: #218838; border-color: #28a745; }
    .ts-dropdown { z-index: 99999 !important; }
    .ts-control { min-height: 38px; padding: 7px 10px; font-size: 14px; }
    #selectedItemsTable th, #selectedItemsTable td { vertical-align: middle; }
    #selectedItemsTable input { min-width: 100px; }
</style>

@include('partials.alerts')

<div class="container-fluid">
    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Create Sale</h3>
        </div>

        <div class="card-body">
            <form method="POST" action="{{ route('sales.store') }}" id="saleForm" novalidate>
                @csrf

                <div class="wizard-progress">
                    <div class="wizard-progress-item active" id="progressStep1"><strong>Step 1</strong></div>
                    <div class="wizard-progress-item" id="progressStep2"><strong>Step 2</strong></div>
                </div>

                {{-- STEP 1 --}}
                <div id="wizardStep1" class="sale-wizard-step active">
                    <div class="row">
                        <div class="col-md-4 form-group mb-2">
                            <label for="customer_id">Customer <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-control form-control-sm" required>
                                <option value="">Select or type new customer</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ (string) old('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="new_customer_name" id="new_customer_name" value="{{ old('new_customer_name') }}">
                        </div>

                        <div class="col-md-4 form-group mb-2">
                            <label for="sale_date">Sale Date <span class="text-danger">*</span></label>
                            <input type="date" name="sale_date" id="sale_date" class="form-control form-control-sm"
                                value="{{ old('sale_date', now()->toDateString()) }}" required>
                        </div>

                        <div class="col-md-4 form-group mb-2">
                            <label for="status">Sale Status</label>
                            <select name="status" id="status" class="form-control form-control-sm" required>
                                <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Save as Draft</option>
                                <option value="completed" {{ old('status', 'completed') === 'completed' ? 'selected' : '' }}>Confirm Sale</option>
                            </select>
                            @error('status')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <hr>

                    <div class="form-group mb-3">
                        <label for="itemPicker">Select Items <span class="text-danger">*</span></label>
                        <select id="itemPicker" class="form-control" multiple placeholder="Search and select items...">
                            
                            @foreach($stocks as $s)
                                <option value="{{ $s->item_id }}" data-item-name="{{ $s->item_name }}"
                                    data-cost="{{ $s->average_cost }}" data-stock="{{ $s->total_qty }}"
                                    data-item-code="{{ $s->item_code }}">
                                    {{ $s->item_name }} | Average Cost: {{ number_format($s->average_cost, 2) }} | Stock: {{ number_format($s->total_qty, 3) }}
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">
                            Search by item name and select all items required for this sale.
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

                {{-- STEP 2 --}}
                <div id="wizardStep2" class="sale-wizard-step">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-1">Sale Items</h5>
                        <span class="badge badge-primary p-2" id="itemCount">0 items</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-sm table-erp" id="selectedItemsTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="min-width:250px;">Item / Cost / Stock</th>
                                    <th style="width:170px;">Qty</th>
                                    <th style="width:150px;">Sale Price</th>
                                    <th style="width:150px;" class="text-right">Amount</th>
                                    <th style="width:80px;" class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="selectedItemsBody"></tbody>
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
                            <i class="fas fa-arrow-left mr-1"></i> Back
                        </button>
                        <button type="submit" class="btn btn-success" id="saveSale">
                            <i class="fas fa-save mr-1"></i> Create Sale
                        </button>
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
    'use strict';

    const byId = id => document.getElementById(id);
    const form = byId('saleForm');
    const picker = byId('itemPicker');
    const itemsBody = byId('selectedItemsBody');
    const saleDate = byId('sale_date');
    const customerSelect = byId('customer_id');
    const newCustomer = byId('new_customer_name');
    let currentStep = 1;
    let isSubmitting = false;

    // Read item data before TomSelect takes over
    const itemMeta = {};
    Array.from(picker.options).forEach(function (o) {
        if (!o.value) return;
        itemMeta[o.value] = {
            code: (o.dataset.itemCode || '').trim(),
            name: o.dataset.itemName,
            cost: parseFloat(o.dataset.cost) || 0,
            stock: parseFloat(o.dataset.stock) || 0
        };
    });

    function sortIds(ids) {
        return [...ids].sort(function (a, b) {
            const x = itemMeta[a], y = itemMeta[b];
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
        dropdownParent: 'body',
        onInitialize: function () {
            const self = this;
            const all = document.createElement('div');
            all.style.cssText = 'padding:8px 10px;cursor:pointer;font-weight:600;border-bottom:1px solid #ddd;background:#f8f9fa;';
            all.innerHTML = '<i class="fas fa-check-double mr-1"></i> Select All Items';
            all.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                self.setValue(sortIds(Object.keys(itemMeta)));
                self.close();
            });
            self.dropdown.insertBefore(all, self.dropdown.firstChild);
        }
    });

    const existingCustomers = new Set(Array.from(customerSelect.options, o => o.value).filter(Boolean));

    new TomSelect(customerSelect, {
        create: true,
        createOnBlur: true,
        persist: false,
        maxOptions: 1000,
        placeholder: 'Search or type new customer...',
        dropdownParent: 'body',
        onChange: function (value) {
            newCustomer.value = value && !existingCustomers.has(value) ? value.trim() : '';
        }
    });

    function showStep(n) {
        currentStep = n;
        byId('wizardStep1').classList.toggle('active', n === 1);
        byId('wizardStep2').classList.toggle('active', n === 2);
        byId('progressStep1').classList.toggle('active', n === 1);
        byId('progressStep1').classList.toggle('completed', n === 2);
        byId('progressStep2').classList.toggle('active', n === 2);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function escapeHtml(v) {
        const div = document.createElement('div');
        div.textContent = v;
        return div.innerHTML.replace(/"/g, '&quot;');
    }

    function renderRows() {
        const previous = {};
        itemsBody.querySelectorAll('tr').forEach(function (row) {
            previous[row.dataset.key] = {
                qty: row.querySelector('.qty-input').value,
                price: row.querySelector('.price-input').value
            };
        });

        const ids = sortIds(itemSelect.items);

        itemsBody.innerHTML = ids.map(function (id, i) {
            const item = itemMeta[id];
            const old = previous[id] || {};
            const qty = old.qty || item.stock.toFixed(3);
            const price = old.price || '0.00';

            return `
                <tr data-key="${escapeHtml(id)}">
                    <td>
                        <div class="font-weight-bold">${escapeHtml(item.name)}</div>
                        <small class="text-muted d-block">Code: ${escapeHtml(item.code || '-')} | Cost: ${item.cost.toFixed(2)} | Stock: ${item.stock.toFixed(3)}</small>
                        <input type="hidden" name="items[${i}][item_id]" value="${escapeHtml(id)}">
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" name="items[${i}][qty]" class="form-control qty-input"
                                step="0.001" min="0.001" max="${item.stock}" value="${escapeHtml(qty)}" aria-label="Quantity" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-primary calc-btn" title="Calculator">
                                    <i class="fas fa-calculator"></i>
                                </button>
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="number" name="items[${i}][sale_price]" class="form-control form-control-sm price-input"
                            step="0.01" min="0" value="${escapeHtml(price)}" aria-label="Sale price" required>
                    </td>
                    <td class="text-right font-weight-bold amount-cell">0.00</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm remove-item" title="Remove item">
                            <i class="fas fa-times"></i>
                        </button>
                    </td>
                </tr>`;
        }).join('');

        byId('itemCount').textContent = ids.length + (ids.length === 1 ? ' item' : ' items');
        byId('noItemsMessage').style.display = ids.length ? 'none' : 'block';
        calculateTotal();
    }

    function calculateTotal() {
        let total = 0;
        itemsBody.querySelectorAll('tr').forEach(function (row) {
            const amount = (parseFloat(row.querySelector('.qty-input').value) || 0)
                * (parseFloat(row.querySelector('.price-input').value) || 0);
            row.querySelector('.amount-cell').textContent = amount.toFixed(2);
            total += amount;
        });
        byId('grandTotal').textContent = total.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    byId('nextStep').addEventListener('click', function () {
        if (!customerSelect.value) return alert('Please select a customer.');
        if (!saleDate.value) return alert('Please select the sale date.');
        if (!itemSelect.items.length) return alert('Please select at least one item.');
        renderRows();
        showStep(2);
    });

    byId('backStep').addEventListener('click', () => showStep(1));

    itemsBody.addEventListener('click', function (e) {
        const button = e.target.closest('.remove-item');
        if (!button) return;
        itemSelect.removeItem(button.closest('tr').dataset.key, true);
        renderRows();
    });

    itemsBody.addEventListener('input', calculateTotal);

    form.addEventListener('submit', function (e) {
        const invalid = itemsBody.querySelector('input:invalid');

        if (isSubmitting || currentStep !== 2 || !itemSelect.items.length || invalid) {
            e.preventDefault();
            if (invalid) invalid.reportValidity();
            return;
        }

        isSubmitting = true;
        byId('saveSale').disabled = true;
        byId('saveSale').innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Creating Sale...';
    });
});
</script>
@endpush