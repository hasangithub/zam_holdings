
@extends('layouts.app')

@section('title', 'Supplier Advance Management')

@section('content')

<div class="container-fluid">

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the following errors:</strong>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Add Transaction --}}
    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-hand-holding-usd mr-1"></i>
                Supplier Advance Transaction
            </h3>
        </div>

        <form action="{{ route('supplier-advances.store') }}"
              method="POST">

            @csrf

            <div class="card-body">

                <div class="row">

                    {{-- Supplier --}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Supplier <span class="text-danger">*</span></label>

                            <select name="supplier_id"
                                    id="supplier_id"
                                    class="form-control"
                                    required>

                                <option value="">Select Supplier</option>

                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}"
                                        {{ old('supplier_id', $selectedSupplier?->id) == $supplier->id ? 'selected' : '' }}>

                                        {{ $supplier->name }}

                                    </option>
                                @endforeach

                            </select>
                        </div>
                    </div>

                    {{-- Date --}}
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>Date <span class="text-danger">*</span></label>

                            <input type="date"
                                   name="date"
                                   class="form-control"
                                   value="{{ old('date', date('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    {{-- Type --}}
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Transaction Type <span class="text-danger">*</span></label>

                            <select name="type"
                                    id="transaction_type"
                                    class="form-control"
                                    required>

                                <option value="">Select Type</option>

                                <option value="advance_payment"
                                    {{ old('type') == 'advance_payment' ? 'selected' : '' }}>
                                    Advance Payment
                                </option>

                                <option value="payment_return"
                                    {{ old('type') == 'payment_return' ? 'selected' : '' }}>
                                    Payment Return
                                </option>

                                <option value="invoice_deduction"
                                    {{ old('type') == 'invoice_deduction' ? 'selected' : '' }}>
                                    Invoice Deduction
                                </option>

                            </select>
                        </div>
                    </div>

                    {{-- Amount --}}
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Amount <span class="text-danger">*</span></label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   step="0.01"
                                   min="0.01"
                                   value="{{ old('amount') }}"
                                   placeholder="Enter amount"
                                   required>
                        </div>
                    </div>

                </div>

                 <div class="form-group mb-2"
                     id="cash_bank_box">

                    <label class="mb-1">Cash / Bank Account</label>

                    <select name="payment_sub_ledger_id"
                            id="payment_sub_ledger_id"
                            class="form-control">

                        <option value="">Select Cash / Bank Account</option>

                        @foreach($cashBankSubLedgers as $subLedger)
                            <option value="{{ $subLedger->id }}">
                                {{ $subLedger->name }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <div class="row">

                    {{-- Reference --}}
                    <div class="col-md-4">

                        <div class="form-group">
                            <label>Reference Number</label>

                            <input type="text"
                                   name="reference_no"
                                   class="form-control"
                                   value="{{ old('reference_no') }}"
                                   placeholder="Cheque / Bank reference">
                        </div>

                    </div>

                    {{-- Description --}}
                    <div class="col-md-8">

                        <div class="form-group">
                            <label>Description</label>

                            <input type="text"
                                   name="description"
                                   class="form-control"
                                   value="{{ old('description') }}"
                                   placeholder="Enter description">
                        </div>

                    </div>

                </div>

            </div>

            <div class="card-footer">

                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save mr-1"></i>
                    Save Transaction
                </button>

                <a href="{{ route('supplier-advances.index') }}"
                   class="btn btn-secondary">
                    Reset
                </a>

            </div>

        </form>

    </div>


    {{-- Statement Filter --}}
    <div class="card card-outline card-secondary">

        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-filter mr-1"></i>
                Supplier Statement Filter
            </h3>
        </div>

        <div class="card-body">

            <form action="{{ route('supplier-advances.index') }}"
                  method="GET">

                <div class="row">

                    <div class="col-md-4">

                        <div class="form-group">
                            <label>Supplier</label>

                            <select name="supplier_id"
                                    class="form-control"
                                    required>

                                <option value="">Select Supplier</option>

                                @foreach($suppliers as $supplier)

                                    <option value="{{ $supplier->id }}"
                                        {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>

                                        {{ $supplier->name }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                    </div>

                    <div class="col-md-3">

                        <div class="form-group">
                            <label>From Date</label>

                            <input type="date"
                                   name="from_date"
                                   class="form-control"
                                   value="{{ request('from_date') }}">

                        </div>

                    </div>

                    <div class="col-md-3">

                        <div class="form-group">
                            <label>To Date</label>

                            <input type="date"
                                   name="to_date"
                                   class="form-control"
                                   value="{{ request('to_date') }}">

                        </div>

                    </div>

                    <div class="col-md-2">

                        <div class="form-group">
                            <label>&nbsp;</label>

                            <button type="submit"
                                    class="btn btn-primary btn-block">

                                <i class="fas fa-search"></i>
                                Search

                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>


    @if($selectedSupplier)

        {{-- Summary Cards --}}
        <div class="row">

            <div class="col-lg-3 col-6">

                <div class="small-box bg-info">

                    <div class="inner">
                        <h4>{{ number_format($openingBalance, 2) }}</h4>
                        <p>Opening Balance</p>
                    </div>

                    <div class="icon">
                        <i class="fas fa-wallet"></i>
                    </div>

                </div>

            </div>

            <div class="col-lg-3 col-6">

                <div class="small-box bg-success">

                    <div class="inner">
                        <h4>{{ number_format($totalAdvance, 2) }}</h4>
                        <p>Advance Payments</p>
                    </div>

                    <div class="icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>

                </div>

            </div>

            <div class="col-lg-3 col-6">

                <div class="small-box bg-warning">

                    <div class="inner">
                        <h4>{{ number_format($totalReturn + $totalDeduction, 2) }}</h4>
                        <p>Total Settlements</p>
                    </div>

                    <div class="icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>

                </div>

            </div>

            <div class="col-lg-3 col-6">

                <div class="small-box bg-primary">

                    <div class="inner">
                        <h4>{{ number_format($balance, 2) }}</h4>
                        <p>Available Advance Balance</p>
                    </div>

                    <div class="icon">
                        <i class="fas fa-balance-scale"></i>
                    </div>

                </div>

            </div>

        </div>


        {{-- Supplier Statement --}}
        <div class="card card-outline card-primary">

            <div class="card-header">

                <h3 class="card-title">
                    Supplier Advance Statement -
                    <strong>{{ $selectedSupplier->name }}</strong>
                </h3>

                <div class="card-tools">

                    <span class="badge badge-primary">
                        {{ $transactions->count() }} Transactions
                    </span>

                </div>

            </div>

            <div class="card-body table-responsive p-0">

                <table class="table table-bordered table-hover table-sm mb-0">

                    <thead class="thead-light">

                        <tr>
                            <th style="width:50px;">#</th>
                            <th>Date</th>
                            <th>Transaction Type</th>
                            <th>Reference</th>
                            <th>Description / Payment Record</th>
                            <th class="text-right">Debit</th>
                            <th class="text-right">Credit</th>
                            <th class="text-right">Balance</th>
                        </tr>

                    </thead>

                    <tbody>

                        {{-- Opening Balance --}}
                        <tr class="bg-light font-weight-bold">

                            <td colspan="7" class="text-right">
                                Opening Balance
                            </td>

                            <td class="text-right">
                                {{ number_format($openingBalance, 2) }}
                            </td>

                        </tr>

                        @forelse($transactions as $key => $transaction)

                            @php

                                $debit = $transaction->type === 'advance_payment'
                                    ? $transaction->amount
                                    : 0;

                                $credit = $transaction->type !== 'advance_payment'
                                    ? $transaction->amount
                                    : 0;

                            @endphp

                            <tr>

                                <td>{{ $key + 1 }}</td>

                                <td>
                                    {{ $transaction->date->format('Y-m-d') }}
                                </td>

                                <td>

                                    @if($transaction->type === 'advance_payment')

                                        <span class="badge badge-success">
                                            Advance Payment
                                        </span>

                                    @elseif($transaction->type === 'payment_return')

                                        <span class="badge badge-info">
                                            Payment Return
                                        </span>

                                    @elseif($transaction->type === 'invoice_deduction')

                                        <span class="badge badge-warning">
                                            Invoice Deduction
                                        </span>

                                    @endif

                                </td>

                                <td>
                                    {{ $transaction->reference_no ?? '-' }}
                                </td>

                                <td>

                                    {{ $transaction->description ?? '-' }}

                                    @if($transaction->purchasePayment)

                                        <br>

                                        <small class="text-primary">

                                            Payment #{{ $transaction->purchasePayment->id }}

                                            | Date:
                                            {{ $transaction->purchasePayment->payment_date }}

                                        </small>

                                    @endif

                                </td>

                                <td class="text-right text-success">

                                    {{ $debit > 0
                                        ? number_format($debit, 2)
                                        : '-' }}

                                </td>

                                <td class="text-right text-danger">

                                    {{ $credit > 0
                                        ? number_format($credit, 2)
                                        : '-' }}

                                </td>

                                <td class="text-right font-weight-bold">

                                    {{ number_format($transaction->running_balance, 2) }}

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="8" class="text-center text-muted p-3">
                                    No transactions found for this supplier.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                    <tfoot class="font-weight-bold bg-light">

                        <tr>

                            <td colspan="5" class="text-right">
                                Statement Total
                            </td>

                            <td class="text-right">
                                {{ number_format($totalAdvance, 2) }}
                            </td>

                            <td class="text-right">
                                {{ number_format($totalReturn + $totalDeduction, 2) }}
                            </td>

                            <td class="text-right">
                                {{ number_format($balance, 2) }}
                            </td>

                        </tr>

                    </tfoot>

                </table>

            </div>

        </div>

    @else

        <div class="alert alert-info">
            <i class="fas fa-info-circle mr-1"></i>
            Select a supplier and click Search to view the supplier advance statement.
        </div>

    @endif

</div>

@endsection


@section('scripts')

<script>

$(document).ready(function () {

    function togglePurchasePayment() {

        let type = $('#transaction_type').val();

        if (type === 'invoice_deduction') {

            $('#purchase_payment_section').show();

            $('#purchase_payment_id').prop('required', true);

        } else {

            $('#purchase_payment_section').hide();

            $('#purchase_payment_id')
                .prop('required', false)
                .val('');

        }
    }

    $('#transaction_type').on('change', function () {
        togglePurchasePayment();
    });

    // Restore section after validation error
    togglePurchasePayment();

});

</script>

@endsection
