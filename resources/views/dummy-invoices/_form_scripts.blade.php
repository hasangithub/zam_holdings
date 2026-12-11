<script>
$(function () {

    let rowIndex = 0;

    function escapeHtml(value) {
        return $('<div>').text(value ?? '').html();
    }

    function addRow(item = {}) {

        let index = rowIndex++;

        let itemOptions = '<option value="">Select item</option>';

        window.dummyItemOptions.forEach(function (product) {
            itemOptions += `
                <option value="${product.id}"
                    ${item.item_id == product.id ? 'selected' : ''}>
                    ${escapeHtml(product.name)}
                </option>
            `;
        });

        let html = `
            <tr>
                <td>
                    <select class="form-control form-control-sm item-select">
                        ${itemOptions}
                    </select>

                    <input type="hidden"
                           name="items[${index}][item_id]"
                           class="item-id"
                           value="${item.item_id ?? ''}">

                    <input type="hidden"
                           name="items[${index}][source_sale_item_id]"
                           value="${item.source_sale_item_id ?? ''}">

                    <input type="hidden"
                           name="items[${index}][source_purchase_item_id]"
                           value="${item.source_purchase_item_id ?? ''}">
                </td>

                <td>
                    <input type="text"
                           name="items[${index}][description]"
                           class="form-control form-control-sm"
                           value="${escapeHtml(item.description)}">
                </td>

                <td>
                    <input type="number" step="0.01" min="0.01"
                           name="items[${index}][qty]"
                           class="form-control form-control-sm qty text-right"
                           value="${item.qty ?? 1}" required>
                </td>

                <td>
                    <input type="number" step="0.01" min="0"
                           name="items[${index}][unit_price]"
                           class="form-control form-control-sm price text-right"
                           value="${item.unit_price ?? 0}" required>
                </td>

                <td>
                    <input type="text"
                           class="form-control form-control-sm row-total text-right"
                           readonly value="0.00">
                </td>

                <td class="text-center">
                    <button type="button"
                            class="btn btn-danger btn-xs remove-item">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `;

        $('#itemsBody').append(html);

        calculateTotals();
    }

    function calculateTotals() {

        let subtotal = 0;

        $('#itemsBody tr').each(function () {

            let qty = parseFloat($(this).find('.qty').val()) || 0;
            let price = parseFloat($(this).find('.price').val()) || 0;

            let total = qty * price;

            $(this).find('.row-total').val(total.toFixed(2));

            subtotal += total;
        });

        let discount = parseFloat($('#discount').val()) || 0;
        let grandTotal = Math.max(0, subtotal - discount);

        $('#subtotal').val(subtotal.toFixed(2));
        $('#grandTotal').val(grandTotal.toFixed(2));
    }

    $('#addItem').on('click', function () {
        addRow();
    });

    $(document).on('click', '.remove-item', function () {
        $(this).closest('tr').remove();
        calculateTotals();
    });

    $(document).on('input', '.qty, .price, #discount', function () {
        calculateTotals();
    });

    $(document).on('change', '.item-select', function () {

        let selectedId = $(this).val();
        let row = $(this).closest('tr');

        row.find('.item-id').val(selectedId);

        // A manually selected item is no longer tied to the source invoice item.
        row.find('input[name$="[source_sale_item_id]"]').val('');
        row.find('input[name$="[source_purchase_item_id]"]').val('');
    });

    $('#invoice_id').on('change', function () {

        let invoiceId = $(this).val();

        if (!invoiceId) {
            $('#itemsBody').empty();

            $('#customer_id, #customer_name, #supplier_id, #supplier_name').val('');

            calculateTotals();
            return;
        }

        let url = window.dummyInvoiceItemsUrl.replace(':id', invoiceId);

        $.get(url)
            .done(function (response) {

                $('#itemsBody').empty();

                $('#transaction_type').val(response.transaction_type);
                $('#sales_type').val(response.sales_type ?? '');
                $('#currency').val(response.currency);

                $('#currency_display').val(response.currency);

                if (response.transaction_type === 'sales') {

                    $('#customer_id').val(response.customer_id ?? '');
                    $('#customer_name').val(response.customer_name ?? '');

                    $('#sales_type_display').val(
                        response.sales_type
                            ? response.sales_type.charAt(0).toUpperCase() + response.sales_type.slice(1)
                            : ''
                    );

                } else {

                    $('#supplier_id').val(response.supplier_id ?? '');
                    $('#supplier_name').val(response.supplier_name ?? '');
                }

                response.items.forEach(function (item) {
                    addRow(item);
                });

                calculateTotals();
            })
            .fail(function (xhr) {
                alert(xhr.responseJSON?.message ?? 'Unable to load invoice details.');
            });
    });

    // Load existing rows on edit or after validation errors.
    if (window.dummyInitialItems && window.dummyInitialItems.length) {
        window.dummyInitialItems.forEach(function (item) {
            addRow(item);
        });
    }

    calculateTotals();
});
</script>