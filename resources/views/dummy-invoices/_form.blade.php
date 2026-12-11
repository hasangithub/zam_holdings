@php
    $initialItems = old('items');

    if ($initialItems === null) {
        $initialItems = $dummyInvoice
            ? $dummyInvoice->items->map(function ($item) {
                return [
                    'source_sale_item_id' => $item->source_sale_item_id,
                    'source_purchase_item_id' => $item->source_purchase_item_id,
                    'item_id' => $item->item_id,
                    'item_name' => $item->item_name,
                    'description' => $item->description,
                    'qty' => $item->qty,
                    'unit_price' => $item->unit_price,
                ];
            })->values()
            : [];
    }

    $isSales = $transactionType === 'sales';
    $isEdit = $dummyInvoice !== null;
@endphp

<input type="hidden" name="transaction_type"
       id="transaction_type" value="{{ $transactionType }}">

<input type="hidden" name="sales_type" id="sales_type"
       value="{{ old('sales_type', $dummyInvoice->sales_type ?? '') }}">

<input type="hidden" name="currency" id="currency"
       value="{{ old('currency', $dummyInvoice->currency ?? ($isSales ? 'LKR' : 'LKR')) }}">

<div class="row">

    <div class="col-md-4">
        <div class="form-group">
            <label>
                Original {{ $isSales ? 'Sales' : 'Purchase' }} Invoice
                <span class="text-danger">*</span>
            </label>

            <select name="invoice_id" id="invoice_id"
                    class="form-control" required>
                <option value="">Select Invoice</option>

                @foreach($invoices as $invoice)
                    <option value="{{ $invoice->id }}"
                        {{ old('invoice_id', $dummyInvoice->invoice_id ?? '') == $invoice->id ? 'selected' : '' }}>
                        {{ $isSales ? $invoice->invoice_id : $invoice->invoice_id }}
                    </option>
                @endforeach
            </select>

            @error('invoice_id')
                <small class="text-danger">{{ $message }}</small>
            @enderror
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Dummy Invoice Date <span class="text-danger">*</span></label>

            <input type="date" name="invoice_date"
                   class="form-control"
                   value="{{ old('invoice_date', $dummyInvoice->invoice_date ?? date('Y-m-d')) }}"
                   required>
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>{{ $isSales ? 'Customer' : 'Supplier' }} Name</label>

            <input type="text"
                   name="{{ $isSales ? 'customer_name' : 'supplier_name' }}"
                   id="{{ $isSales ? 'customer_name' : 'supplier_name' }}"
                   class="form-control"
                   value="{{ old($isSales ? 'customer_name' : 'supplier_name', $isSales ? ($dummyInvoice->customer_name ?? '') : ($dummyInvoice->supplier_name ?? '')) }}">

            <input type="hidden"
                   name="{{ $isSales ? 'customer_id' : 'supplier_id' }}"
                   id="{{ $isSales ? 'customer_id' : 'supplier_id' }}"
                   value="{{ old($isSales ? 'customer_id' : 'supplier_id', $isSales ? ($dummyInvoice->customer_id ?? '') : ($dummyInvoice->supplier_id ?? '')) }}">
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group">
            <label>Currency</label>
            <input type="text" id="currency_display"
                   class="form-control"
                   value="{{ old('currency', $dummyInvoice->currency ?? 'LKR') }}"
                   readonly>
        </div>
    </div>

    @if($isSales)
        <div class="col-md-4">
            <div class="form-group">
                <label>Sales Type</label>
                <input type="text" id="sales_type_display"
                       class="form-control"
                       value="{{ ucfirst(old('sales_type', $dummyInvoice->sales_type ?? '')) }}"
                       readonly>
            </div>
        </div>
    @endif

</div>

<hr>

<div class="d-flex justify-content-between mb-2">
    <h5>Invoice Items</h5>

    <button type="button" class="btn btn-success btn-sm" id="addItem">
        <i class="fas fa-plus"></i> Add Item
    </button>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-sm" id="itemsTable">
        <thead class="thead-light">
            <tr>
                <th width="22%">Item</th>
                <th>Description</th>
                <th width="12%">Qty</th>
                <th width="15%">Unit Price</th>
                <th width="15%">Total</th>
                <th width="50">Action</th>
            </tr>
        </thead>
        <tbody id="itemsBody"></tbody>
    </table>
</div>

<div class="row justify-content-end">
    <div class="col-md-4">

        <div class="form-group">
            <label>Subtotal</label>
            <input type="text" id="subtotal"
                   class="form-control text-right" readonly value="0.00">
        </div>

        <div class="form-group">
            <label>Discount</label>
            <input type="number" step="0.01" min="0"
                   name="discount" id="discount"
                   class="form-control text-right"
                   value="{{ old('discount', $dummyInvoice->discount ?? 0) }}">
        </div>

        <div class="form-group">
            <label>Total</label>
            <input type="text" id="grandTotal"
                   class="form-control text-right font-weight-bold"
                   readonly value="0.00">
        </div>

    </div>
</div>

<div class="form-group">
    <label>Note</label>
    <textarea name="note" class="form-control"
              rows="2">{{ old('note', $dummyInvoice->note ?? '') }}</textarea>
</div>

<script>
    window.dummyTransactionType = @json($transactionType);
    window.dummyInitialItems = @json($initialItems);

    window.dummyInvoiceItemsUrl = @json(
        $isSales
            ? route('dummy-invoices.get-sale', ':id')
            : route('dummy-invoices.get-purchase', ':id')
    );

    window.dummyItemOptions = @json(
        $items->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name
            ];
        })->values()
    );
</script>