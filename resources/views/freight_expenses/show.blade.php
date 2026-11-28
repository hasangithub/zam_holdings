
@extends('layouts.app')

@section('title', 'Freight Details')

@section('content')

<div class="container-fluid">

    <div class="card card-outline card-primary shadow-sm">

        {{-- HEADER --}}
        <div class="card-header py-2">
            <h3 class="card-title font-weight-bold">
                <i class="fas fa-shipping-fast mr-1"></i>
                Freight Details
                <span class="text-muted ml-1">#{{ $freight->id }}</span>
            </h3>

            <div class="card-tools">
                <a href="{{ route('freights.index') }}"
                   class="btn btn-default btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </a>
            </div>
        </div>

        <div class="card-body p-3">

            {{-- FREIGHT DETAILS --}}
            <div class="section-heading mb-3">
                <i class="fas fa-info-circle text-primary mr-1"></i>
                Freight Information
            </div>

            <div class="border rounded p-3 mb-3">

                <div class="row">

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Invoice</small>
                        <strong>{{ $freight->invoice_id }}</strong>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Airway No.</small>
                        <strong>{{ $freight->sale->airway_number ?? '-' }}</strong>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Consignor</small>
                        <strong>{{ $freight->sale->consignor->name ?? '-' }}</strong>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Service</small>
                        <strong>{{ $freight->service->name }}</strong>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Date</small>
                        <strong>{{ $freight->date }}</strong>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-3">
                        <small class="text-muted d-block">Exchange Rate</small>
                        <strong>{{ number_format($freight->exchange_rate, 4) }}</strong>
                    </div>

                </div>

            </div>


            {{-- AMOUNT SUMMARY --}}
            <div class="section-heading mb-3">
                <i class="fas fa-calculator text-primary mr-1"></i>
                Amount Summary
            </div>

            <div class="row mb-3">

                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="summary-box">
                        <small class="text-muted d-block">Amount USD</small>
                        <h5 class="font-weight-bold mb-0">
                            $ {{ number_format($freight->amount_usd, 2) }}
                        </h5>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="summary-box">
                        <small class="text-muted d-block">Total LKR</small>
                        <h5 class="font-weight-bold mb-0">
                            {{ number_format($freight->amount_lkr, 2) }}
                        </h5>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="summary-box">
                        <small class="text-muted d-block">Paid</small>
                        <h5 class="font-weight-bold text-success mb-0">
                            {{ number_format($freight->total_paid, 2) }}
                        </h5>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="summary-box">
                        <small class="text-muted d-block">Balance</small>
                        <h5 class="font-weight-bold mb-0 {{ $freight->balance_amount > 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($freight->balance_amount, 2) }}
                        </h5>
                    </div>
                </div>

            </div>


            {{-- PAYMENTS --}}
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">

                <div class="section-heading mb-0">
                    <i class="fas fa-money-bill-wave text-primary mr-1"></i>
                    Payments
                </div>

                @if($freight->status == 'active')
                    <span class="badge badge-{{ $freight->balance_amount > 0 ? 'warning' : 'success' }} px-2 py-1">
                        {{ $freight->balance_amount > 0 ? 'Pending' : 'Paid' }}
                    </span>
                @else
                    <span class="badge badge-secondary px-2 py-1">
                        {{ ucfirst($freight->status) }}
                    </span>
                @endif

            </div>

            <div class="table-responsive">

                <table class="table table-sm table-bordered table-erp mb-0">

                    <thead class="bg-light">
                        <tr>
                            <th width="15%">Date</th>
                            <th width="25%">Account</th>
                            <th>Reference</th>
                            <th width="20%" class="text-right">Amount</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($freight->payments as $payment)

                            <tr>

                                <td>
                                    {{ $payment->payment_date }}
                                </td>

                                <td>
                                    {{ optional($payment->ledger)->name }}
                                </td>

                                <td>
                                    {{ $payment->reference ?? $payment->note }}
                                </td>

                                <td class="text-right font-weight-bold">
                                    {{ number_format($payment->amount, 2) }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    No payments yet.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    @if($freight->payments->isNotEmpty())
                        <tfoot>
                            <tr class="bg-light font-weight-bold">
                                <td colspan="3" class="text-right">
                                    Total Payments
                                </td>
                                <td class="text-right text-success">
                                    {{ number_format($freight->total_paid, 2) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif

                </table>

            </div>

        </div>


        {{-- FOOTER ACTIONS --}}
        @if($freight->status == 'active' && $freight->total_paid == 0)

            <div class="card-footer py-2">

                <form method="POST"
                      action="{{ route('freights.cancel', $freight->id) }}"
                      class="d-inline">

                    @csrf

                    <button type="submit"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Cancel this freight?')">

                        <i class="fas fa-times mr-1"></i>
                        Cancel Freight

                    </button>

                </form>

            </div>

        @endif

    </div>

</div>

@endsection

@push('styles')
<style>

    .section-heading {
        font-size: 13px;
        font-weight: 700;
        color: #343a40;
    }

    .summary-box {
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 12px 14px;
        background: #fff;
        min-height: 76px;
    }

    .summary-box small {
        font-size: 11px;
        margin-bottom: 6px;
    }

    .summary-box h5 {
        font-size: 17px;
    }

    .table-erp {
        font-size: 12px;
    }

    .table-erp thead th {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        white-space: nowrap;
        vertical-align: middle;
        padding: 8px 10px;
    }

    .table-erp tbody td,
    .table-erp tfoot td {
        padding: 7px 10px;
        vertical-align: middle;
    }

    .table-erp tbody tr:hover {
        background-color: #f8f9fa;
    }

    @media print {

        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        .main-header,
        .main-sidebar,
        .main-footer,
        .card-tools,
        .card-footer {
            display: none !important;
        }

        .content-wrapper {
            margin-left: 0 !important;
        }

        .card {
            box-shadow: none !important;
            border: none !important;
        }

    }

</style>
@endpush
