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

    // Selecting an item fills its name
    $(document).on('change', '.item-select', function () {

        let selectedId = $(this).val();
        let selectedName = $(this).find('option:selected').text().trim();

        let row = $(this).closest('tr');

        row.find('.item-id').val(selectedId);
        row.find('.item-name').val(selectedId ? selectedName : '');
    });

    // Load real invoice items
    $('#invoice_id').on('change', function () {

        let invoiceId = $(this).val();

        if (!invoiceId) {
            $('#itemsBody').empty();
            $('#customer_id').val('');
            $('#customer_name').val('');
            calculateTotals();
            return;
        }

        $.get(window.dummyInvoiceItemsUrl.replace(':id', invoiceId))
            .done(function (response) {

                $('#itemsBody').empty();

                $('#customer_id').val(response.customer_id ?? '');
                $('#customer_name').val(response.customer_name ?? '');

                response.items.forEach(function (item) {
                    addRow(item);
                });

                calculateTotals();
            })
            .fail(function () {
                alert('Unable to load invoice details.');
            });
    });

    // Existing rows when editing or validation fails
    if (window.dummyInitialItems.length) {
        window.dummyInitialItems.forEach(function (item) {
            addRow(item);
        });
    }

    calculateTotals();
});
</script>