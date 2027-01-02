@extends('layouts.app')

@section('title', 'Create Purchase')

@section('content')
<style>
    .ts-dropdown { z-index: 99999 !important; }
    .wizard-step { display: none; }
    .wizard-step.active { display: block; }
    .wizard-progress { display: flex; gap: 10px; margin-bottom: 25px; }
    .wizard-progress .step { flex: 1; padding: 12px; text-align: center; border-radius: 4px; background: #e9ecef; color: #495057; font-weight: 600; }
    .wizard-progress .step.active { background: #343a40; color: #fff; }
    .wizard-progress .step.completed { background: #28a745; color: #fff; }
    .wizard-actions { display: flex; justify-content: space-between; margin-top: 20px; }
    .payment-fields { display: none; }
    .payment-fields.active { display: block; }
</style>

<div class="container-fluid">

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please correct the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header bg-dark">
            <h3 class="card-title text-white"><i class="fas fa-shopping-cart mr-1"></i> Create Purchase</h3>
        </div>

        <form action="{{ route('purchases.store') }}" method="POST" id="purchaseForm">
            @csrf
            <input type="hidden" name="request_token" value="{{ old('request_token', (string) \Illuminate\Support\Str::uuid()) }}">

            <div class="card-body">

                <div class="wizard-progress">
                    <div class="step active" data-step-label="1">1. Supplier & Items</div>
                    <div class="step" data-step-label="2">2. Purchase Details</div>
                    <div class="step" data-step-label="3">3. Payment</div>
                </div>

                {{-- STEP 1 --}}
                <div class="wizard-step active" data-step="1">
                    <h5 class="mb-3">Supplier Information</h5>

                    <div class="form-group">
                        <label>Supplier Type</label>
                        <div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="existingSupplier" name="is_new_supplier" value="0" class="custom-control-input" checked>
                                <label class="custom-control-label" for="existingSupplier">Existing Supplier</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="newSupplier" name="is_new_supplier" value="1" class="custom-control-input" {{ old('is_new_supplier') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="newSupplier">Create New Supplier</label>
                            </div>
                        </div>
                    </div>

                    <div id="existingSupplierFields">
                        <div class="form-group">
                            <label>Select Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="form-control" required>
                                <option value="">Search supplier...</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="newSupplierFields" style="display:none;">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Supplier Name <span class="text-danger">*</span></label>
                                <input type="text" name="new_supplier_name" id="new_supplier_name" class="form-control" maxlength="255" value="{{ old('new_supplier_name') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label>Phone</label>
                                <input type="text" name="new_supplier_phone" id="new_supplier_phone" class="form-control" maxlength="30" value="{{ old('new_supplier_phone') }}">
                            </div>
                        </div>
                        <small class="text-muted">The new supplier will be saved as Trading Goods.</small>
                    </div>

                    <hr>

                    <div class="form-group">
                        <label>Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" id="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group">
                        <label>Select Items <span class="text-danger">*</span></label>
                        <select id="selected_item_ids" class="form-control" multiple required>
                            @foreach($items as $item)
                                <option value="{{ $item->id }}" data-name="{{ $item->name }}" data-item-code="{{ $item->item_code ?? '' }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Search and select all items for this purchase.</small>
                    </div>

                    <div class="wizard-actions justify-content-end">
                        <button type="button" class="btn btn-primary" id="toStep2">
                            Next: Enter Quantities & Prices <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                    </div>
                </div>

                {{-- STEP 2 --}}
                <div class="wizard-step" data-step="2">
                    <h5 class="mb-3">Purchase Item Details</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-erp" id="purchaseTable">
                            <thead class="bg-dark text-white">
                                <tr>
                                    <th style="width:35%">Item</th>
                                    <th style="width:20%">Quantity</th>
                                    <th style="width:15%">Purchase Price</th>
                                    <th style="width:15%">Subtotal</th>
                                    <th style="width:15%">Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="row justify-content-end">
                        <div class="col-md-4">
                            <div class="form-group row">
                                <label class="col-sm-5 col-form-label text-right">Total</label>
                                <div class="col-sm-7">
                                    <input type="text" id="total" class="form-control font-weight-bold" value="0.00" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="wizard-actions">
                        <button type="button" class="btn btn-secondary" data-prev="1"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                        <button type="button" class="btn btn-primary" id="toStep3">Next: Payment <i class="fas fa-arrow-right ml-1"></i></button>
                    </div>
                </div>

                {{-- STEP 3 --}}
                <div class="wizard-step" data-step="3">
                    <h5 class="mb-3">Payment Information</h5>

                    <div class="alert alert-light border">
                        <div class="d-flex justify-content-between">
                            <span>Purchase Total</span>
                            <strong id="paymentTotal">0.00</strong>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Has this purchase been paid?</label>
                        <div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="paidYes" name="is_paid" value="1" class="custom-control-input" {{ old('is_paid', '0') == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="paidYes">Yes, paid</label>
                            </div>
                            <div class="custom-control custom-radio custom-control-inline">
                                <input type="radio" id="paidNo" name="is_paid" value="0" class="custom-control-input" {{ old('is_paid', '0') == '0' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="paidNo">No, pay later</label>
                            </div>
                        </div>
                    </div>

                    <div id="paymentFields" class="payment-fields">
                        <div class="form-group">
                            <label>Cash / Bank Account <span class="text-danger">*</span></label>
                            <select name="sub_ledger_id" id="sub_ledger_id" class="form-control">
                                <option value="">Select cash/bank account...</option>
                                @foreach($cashSubLedgers as $subLedger)
                                    <option value="{{ $subLedger->id }}" {{ old('sub_ledger_id') == $subLedger->id ? 'selected' : '' }}>{{ $subLedger->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Amount Paid <span class="text-danger">*</span></label>
                            <input type="number" name="payment_amount" id="payment_amount" class="form-control" min="0.01" step="0.01" value="{{ old('payment_amount') }}">
                            <small class="form-text text-muted">You may enter a partial payment. The remaining amount will stay as the supplier balance.</small>
                        </div>
                    </div>

                    <div class="wizard-actions">
                        <button type="button" class="btn btn-secondary" data-prev="2"><i class="fas fa-arrow-left mr-1"></i> Back</button>
                        <div>
                            <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-success" id="savePurchase"><i class="fas fa-save mr-1"></i> Save Purchase</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

@include('partials.calculator')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const byId = id => document.getElementById(id);
    const form = byId('purchaseForm');
    const steps = document.querySelectorAll('.wizard-step');
    const stepLabels = document.querySelectorAll('.wizard-progress .step');
    const supplierSelect = byId('supplier_id');
    const newSupplierName = byId('new_supplier_name');
    const pickerElement = byId('selected_item_ids');
    const tbody = document.querySelector('#purchaseTable tbody');
    const itemValues = new Map(); // keeps qty/price across Back, Next and Remove
    let currentStep = 1;

    const itemCodeMap = new Map(
        Array.from(pickerElement.options, o => [o.value, o.dataset.itemCode || ''])
    );

    function sortByItemCode(ids) {
        return [...ids].sort(function (a, b) {
            const x = itemCodeMap.get(String(a)) || '';
            const y = itemCodeMap.get(String(b)) || '';
            if (!x || !y) return x ? -1 : (y ? 1 : 0); // no code goes last
            return x.localeCompare(y, undefined, { numeric: true, sensitivity: 'base' });
        });
    }

    // Put options in item_code order before TomSelect reads them
    sortByItemCode(Array.from(pickerElement.options, o => o.value)).forEach(function (id) {
        pickerElement.appendChild(Array.from(pickerElement.options).find(o => o.value === id));
    });

    const itemPicker = new TomSelect(pickerElement, {
        plugins: ['remove_button'],
        create: false,
        maxItems: null,
        maxOptions: null,
        placeholder: 'Search and select items...',
        dropdownParent: 'body',
        sortField: [{ field: '$order' }, { field: '$score' }]
    });

    // Keep selected tags in item_code order
    itemPicker.on('change', function () {
        setTimeout(function () {
            itemPicker.setValue(sortByItemCode(itemPicker.getValue()), true);
        }, 0);
    });

    const supplierPicker = new TomSelect(supplierSelect, {
        create: false,
        maxItems: 1,
        allowEmptyOption: true,
        placeholder: 'Search supplier...',
        dropdownParent: 'body'
    });

    function showStep(n) {
        currentStep = n;
        steps.forEach(s => s.classList.toggle('active', Number(s.dataset.step) === n));
        stepLabels.forEach(function (label) {
            const number = Number(label.dataset.stepLabel);
            label.classList.toggle('active', number === n);
            label.classList.toggle('completed', number < n);
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function updateSupplierFields() {
        const isNew = byId('newSupplier').checked;
        byId('existingSupplierFields').style.display = isNew ? 'none' : 'block';
        byId('newSupplierFields').style.display = isNew ? 'block' : 'none';
        supplierSelect.required = !isNew;
        newSupplierName.required = isNew;
        if (isNew) supplierPicker.clear();
        else newSupplierName.value = '';
    }

    document.querySelectorAll('[name="is_new_supplier"]').forEach(r => r.addEventListener('change', updateSupplierFields));
    updateSupplierFields();

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        }[c]));
    }

    function saveValues() {
        tbody.querySelectorAll('tr').forEach(function (row) {
            itemValues.set(row.dataset.itemId, {
                qty: row.querySelector('.qty').value,
                price: row.querySelector('.price').value
            });
        });
    }

    function buildItemRows() {
        saveValues();
        const ids = sortByItemCode(itemPicker.getValue());
        tbody.innerHTML = '';

        if (!ids.length) {
            calculateTotal();
            alert('Please select at least one item.');
            return false;
        }

        itemPicker.setValue(ids, true);

        tbody.innerHTML = ids.map(function (id, i) {
            const saved = itemValues.get(id) || { qty: '', price: '' };

            return `
                <tr data-item-id="${escapeHtml(id)}">
                    <td>
                        ${escapeHtml(itemPicker.options[id].text)}
                        <small class="d-block text-muted">${escapeHtml(itemCodeMap.get(id) || '')}</small>
                        <input type="hidden" name="items[${i}][item_id]" value="${escapeHtml(id)}">
                    </td>
                    <td>
                        <div class="input-group input-group-sm">
                            <input type="number" name="items[${i}][qty]" class="form-control qty"
                                min="0.001" step="0.001" value="${escapeHtml(saved.qty)}" required>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-primary calc-btn" title="Calculator">
                                    <i class="fas fa-calculator"></i>
                                </button>
                            </div>
                        </div>
                    </td>
                    <td>
                        <input type="number" name="items[${i}][price]" class="form-control form-control-sm price"
                            min="0" step="0.01" value="${escapeHtml(saved.price)}" required>
                    </td>
                    <td><input type="text" class="form-control form-control-sm subtotal" value="0.00" readonly></td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm remove-purchase-item">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </td>
                </tr>`;
        }).join('');

        calculateTotal();
        return true;
    }

    tbody.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-purchase-item');
        if (!button) return;

        const row = button.closest('tr');
        const itemId = row.dataset.itemId;

        saveValues();
        itemValues.delete(itemId);
        row.remove();

        const remaining = itemPicker.getValue().filter(id => id !== itemId);
        itemPicker.setValue(remaining, true);

        if (!remaining.length) {
            calculateTotal();
            showStep(1);
            return;
        }

        buildItemRows();
    });

    function calculateTotal() {
        let total = 0;

        tbody.querySelectorAll('tr').forEach(function (row) {
            const amount = (parseFloat(row.querySelector('.qty').value) || 0)
                * (parseFloat(row.querySelector('.price').value) || 0);
            row.querySelector('.subtotal').value = amount.toFixed(2);
            total += amount;
        });

        byId('total').value = total.toFixed(2);
        byId('paymentTotal').textContent = total.toFixed(2);

        const paymentAmount = byId('payment_amount');
        paymentAmount.max = total.toFixed(2);

        if (byId('paidYes').checked && (!paymentAmount.value || Number(paymentAmount.value) > total)) {
            paymentAmount.value = total > 0 ? total.toFixed(2) : '';
        }
    }

    tbody.addEventListener('input', calculateTotal);

    byId('toStep2').addEventListener('click', function () {
        const isNew = byId('newSupplier').checked;

        if (!byId('purchase_date').reportValidity()) return;
        if (isNew && !newSupplierName.reportValidity()) return;
        if (!isNew && !supplierSelect.value) return alert('Please select a supplier.');

        if (buildItemRows()) showStep(2);
    });

    byId('toStep3').addEventListener('click', function () {
        const rows = tbody.querySelectorAll('tr');

        if (!rows.length) {
            alert('Please select at least one item.');
            showStep(1);
            return;
        }

        for (const row of rows) {
            if (!row.querySelector('.qty').reportValidity() || !row.querySelector('.price').reportValidity()) return;
        }

        calculateTotal();
        const total = Number(byId('total').value);

        if (total <= 0) return alert('Purchase total must be greater than zero.');

        byId('payment_amount').value = byId('paidYes').checked ? total.toFixed(2) : '';
        updatePaymentFields();
        showStep(3);
    });

    document.querySelectorAll('[data-prev]').forEach(function (button) {
        button.addEventListener('click', () => showStep(Number(button.dataset.prev)));
    });

    function updatePaymentFields() {
        const isPaid = byId('paidYes').checked;
        const account = byId('sub_ledger_id');
        const amount = byId('payment_amount');

        byId('paymentFields').classList.toggle('active', isPaid);
        account.required = amount.required = isPaid;
        account.disabled = amount.disabled = !isPaid;
        if (!isPaid) amount.value = '';
    }

    byId('paidYes').addEventListener('change', function () {
        updatePaymentFields();
        byId('payment_amount').value = Number(byId('total').value).toFixed(2);
    });

    byId('paidNo').addEventListener('change', updatePaymentFields);

    form.addEventListener('submit', function (event) {
        calculateTotal();

        if (currentStep !== 3) {
            event.preventDefault();
            alert('Please complete all wizard steps before saving.');
            return;
        }

        const total = Number(byId('total').value);
        const amount = Number(byId('payment_amount').value);

        if (byId('paidYes').checked && (!amount || amount <= 0 || amount > total)) {
            event.preventDefault();
            alert('Payment amount must be greater than zero and cannot exceed the purchase total.');
            return;
        }

        byId('savePurchase').disabled = true;
        byId('savePurchase').innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Saving...';
    });

    updatePaymentFields();
});
</script>
@endpush