@extends('layouts.app')

@section('title', 'Stock Summary')

@section('content')

    <div class="container-fluid">

        {{-- ========================================================= --}}
        {{-- SUMMARY CARDS --}}
        {{-- ========================================================= --}}

        <div class="row mb-3">

            {{-- TOTAL PURCHASED --}}
            <div class="col-md-3 col-sm-6">

                <div class="small-box bg-info">

                    <div class="inner">

                        <h4>
                            {{ number_format($stocks->sum('purchased_qty'), 2) }}
                        </h4>

                        <p>Total Purchased Qty</p>

                    </div>

                    <div class="icon">
                        <i class="fas fa-boxes"></i>
                    </div>

                </div>

            </div>


            {{-- AVAILABLE STOCK --}}
            <div class="col-md-3 col-sm-6">

                <div class="small-box bg-success">

                    <div class="inner">

                        <h4>
                            {{ number_format($stocks->sum('stock_qty'), 2) }}
                        </h4>

                        <p>Available Stock</p>

                    </div>

                    <div class="icon">
                        <i class="fas fa-warehouse"></i>
                    </div>

                </div>

            </div>


            {{-- AVERAGE COST --}}
            <div class="col-md-3 col-sm-6">

                <div class="small-box bg-warning">

                    <div class="inner">

                        <h4>
                            {{ number_format($stocks->avg('avg_price'), 2) }}
                        </h4>

                        <p>Average Cost</p>

                    </div>

                    <div class="icon">
                        <i class="fas fa-coins"></i>
                    </div>

                </div>

            </div>


            {{-- STOCK VALUE --}}
            <div class="col-md-3 col-sm-6">

                <div class="small-box bg-danger">

                    <div class="inner">

                        <h4>
                            {{ number_format($stocks->sum('stock_value'), 2) }}
                        </h4>

                        <p>Total Stock Value</p>

                    </div>

                    <div class="icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- ========================================================= --}}
        {{-- STOCK TABLE --}}
        {{-- ========================================================= --}}

        <div class="card card-outline card-primary">

            <div class="card-header">

                <h3 class="card-title">

                    <i class="fas fa-warehouse mr-2"></i>

                    Stock Summary

                </h3>

            </div>


            <div class="card-body">

                <div class="table-responsive">

                    <table id="stockTable" class="table table-bordered table-striped table-hover table-erp">

                        <thead class="bg-light">

                            <tr>

                                <th>

                                </th>

                                <th>
                                    Item
                                </th>

                                <th class="text-right">
                                    Purchased Qty
                                </th>

                                <th class="text-right">
                                    Available Qty
                                </th>

                                <th class="text-right">
                                    Avg Cost
                                </th>

                                <th class="text-right">
                                    Stock Value
                                </th>

                                <th class="text-center">
                                    Status
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            @forelse($stocks as $stock)

                                                    <tr>
                                                        <td>
                                                            {{ $stock->item->item_code ?? '-' }}
                                                        </td>


                                                        {{-- ITEM --}}
                                                        <td class="text-left">
                                                            <a href="#" class="item-history-trigger text-primary"
                                                                data-item-id="{{ $stock->item_id ?? $stock->item->id }}"
                                                                data-item-name="{{ $stock->item->name ?? '-' }}"
                                                                data-item-code="{{ $stock->item->item_code ?? '' }}">
                                                                <i class="fas fa-cube mr-1"></i>
                                                                <strong>{{ $stock->item->name ?? '-' }}</strong>
                                                            </a>
                                                        </td>


                                                        {{-- PURCHASED QTY --}}
                                                        <td class="text-right">

                                                            {{ number_format(
                                    $stock->purchased_qty,
                                    2
                                ) }}

                                                        </td>


                                                        {{-- AVAILABLE QTY --}}
                                                        <td class="text-right">

                                                            <strong>

                                                                {{ number_format(
                                    $stock->stock_qty,
                                    2
                                ) }}

                                                            </strong>

                                                        </td>


                                                        {{-- AVERAGE COST --}}
                                                        <td class="text-right">

                                                            {{ number_format(
                                    $stock->avg_price,
                                    2
                                ) }}

                                                        </td>


                                                        {{-- STOCK VALUE --}}
                                                        <td class="text-right">

                                                            <strong>

                                                                {{ number_format(
                                    $stock->stock_value,
                                    2
                                ) }}

                                                            </strong>

                                                        </td>


                                                        {{-- STATUS --}}
                                                        <td class="text-center">

                                                            @if($stock->stock_qty <= 0)

                                                                <span class="badge badge-danger">
                                                                    Out
                                                                </span>

                                                            @elseif($stock->stock_qty < 10)

                                                                <span class="badge badge-warning">
                                                                    Low
                                                                </span>

                                                            @elseif($stock->stock_qty < 20)

                                                                <span class="badge badge-info">
                                                                    Medium
                                                                </span>

                                                            @else

                                                                <span class="badge badge-success">
                                                                    Good
                                                                </span>

                                                            @endif

                                                        </td>

                                                    </tr>

                            @empty

                                <tr>

                                    <td colspan="7" class="text-center text-muted">

                                        <i class="fas fa-box-open mr-1"></i>

                                        No Stock Found

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

    {{-- ========================================================= --}}
    {{-- PURCHASE HISTORY MODAL --}}
    {{-- ========================================================= --}}
    <div class="modal fade" id="purchaseHistoryModal" tabindex="-1" role="dialog"
        aria-labelledby="purchaseHistoryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="purchaseHistoryModalLabel">
                        <i class="fas fa-history mr-2"></i>
                        Purchase History - <span id="historyItemName">-</span>
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <div id="historyLoading" class="text-center py-4 d-none">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        <p class="mt-2 mb-0 text-muted">Loading purchase history...</p>
                    </div>

                    <div id="historyError" class="alert alert-danger d-none" role="alert"></div>

                    <div class="table-responsive" id="historyTableWrapper">
                        <table class="table table-bordered table-striped table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Ref / Invoice</th>
                                    <th>Supplier</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Unit Price</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody"></tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="3" class="text-right">Totals:</td>
                                    <td class="text-right" id="historyTotalQty">0.00</td>
                                    <td></td>
                                    <td class="text-right" id="historyTotalAmount">0.00</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                </div>

            </div>
        </div>
    </div>

@endsection


@push('scripts')
    <script>
        $(document).ready(function () {

            $('#stockTable').DataTable({
                responsive: true,
                pageLength: 10,
                autoWidth: false,
                ordering: true,
                searching: true,
                language: {
                    search: "Search Stock:",
                    emptyTable: "No stock available",
                    zeroRecords: "No matching stock found"
                }
            });

            const historyUrlTemplate = "{{ route('items.purchase-history', ['item' => '__ITEM_ID__']) }}";

            function formatNumber(value) {
                const num = parseFloat(value || 0);
                return num.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function escapeHtml(text) {
                return $('<div>').text(text ?? '').html();
            }

            $(document).on('click', '.item-history-trigger', function (e) {
                e.preventDefault();

                const itemId = $(this).data('item-id');
                const itemName = $(this).data('item-name') || '-';
                const itemCode = $(this).data('item-code');

                if (!itemId) {
                    return;
                }

                const titleLabel = itemCode ? `${itemName} (${itemCode})` : itemName;
                $('#historyItemName').text(titleLabel);

                $('#historyError').addClass('d-none').text('');
                $('#historyTableWrapper').addClass('d-none');
                $('#historyLoading').removeClass('d-none');
                $('#historyTableBody').empty();
                $('#historyTotalQty').text('0.00');
                $('#historyTotalAmount').text('0.00');

                $('#purchaseHistoryModal').modal('show');

                const url = historyUrlTemplate.replace('__ITEM_ID__', itemId);

                $.ajax({
                    url: url,
                    method: 'GET',
                    dataType: 'json',
                    success: function (response) {
                        // Support both [...] and { history: [...] } or { data: [...] }
                        const rows = Array.isArray(response)
                            ? response
                            : (response.history || response.data || []);

                        let totalQty = 0;
                        let totalAmount = 0;

                        if (rows.length === 0) {
                            $('#historyTableBody').html(`
                <tr>
                    <td colspan="6" class="text-center text-muted py-3">
                        No purchase history found for this item.
                    </td>
                </tr>
            `);
                        } else {
                            const html = rows.map(function (row) {
                                const purchase = row.purchase || {};
                                const supplier = purchase.supplier || {};

                                const qty = parseFloat(row.qty || 0);
                                const unitPrice = parseFloat(row.price ?? row.unit_price ?? 0);
                                const lineTotal = (row.subtotal !== null && row.subtotal !== undefined)
                                    ? parseFloat(row.subtotal)
                                    : ((row.total_price !== null && row.total_price !== undefined)
                                        ? parseFloat(row.total_price)
                                        : qty * unitPrice);

                                totalQty += qty;
                                totalAmount += lineTotal;

                                const purchaseDate = purchase.purchase_date || row.purchase_date || '-';
                                const ref = purchase.invoice_id || row.reference_no || `#${row.purchase_id}`;
                                const supplierName = supplier.name
                                    || supplier.company_name
                                    || purchase.supplier_name
                                    || row.supplier_name
                                    || 'N/A';

                                return `
                    <tr>
                        <td>${escapeHtml(purchaseDate)}</td>
                        <td>${escapeHtml(ref)}</td>
                        <td>${escapeHtml(supplierName)}</td>
                        <td class="text-right">${formatNumber(qty)}</td>
                        <td class="text-right">${formatNumber(unitPrice)}</td>
                        <td class="text-right">${formatNumber(lineTotal)}</td>
                    </tr>
                `;
                            }).join('');

                            $('#historyTableBody').html(html);
                        }

                        $('#historyTotalQty').text(formatNumber(totalQty));
                        $('#historyTotalAmount').text(formatNumber(totalAmount));

                        $('#historyLoading').addClass('d-none');
                        $('#historyTableWrapper').removeClass('d-none');
                    },
                    error: function (xhr) {
                        $('#historyLoading').addClass('d-none');
                        const message = xhr.responseJSON?.message || 'Failed to load purchase history.';
                        $('#historyError').text(message).removeClass('d-none');
                    }
                });
            });

        });
    </script>
@endpush