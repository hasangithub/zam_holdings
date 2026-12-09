
@extends('layouts.app')

@section('title','Add Loan Repayment')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-plus-circle mr-1"></i> Add Loan Repayment</h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loans.show', $loan->id) }}"
               class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    {{-- LOAN SUMMARY --}}
    <div class="card card-outline card-info">
        <div class="card-body">
            <div class="row">

                <div class="col-md-3">
                    <small class="text-muted">Loan No</small>
                    <h6>{{ $loan->loan_no }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Employee</small>
                    <h6>{{ $loan->employee->name }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Original Amount</small>
                    <h6>{{ number_format($loan->amount, 2) }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Outstanding</small>
                    <h6 class="text-danger font-weight-bold">
                        {{ number_format($outstanding, 2) }}
                    </h6>
                </div>

            </div>
        </div>
    </div>

    <div class="card card-outline card-primary">

        <form action="{{ route('staff-loan-repayments.store', $loan->id) }}"
              method="POST">

            @csrf

            <div class="card-body">

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Repayment Date <span class="text-danger">*</span></label>

                            <input type="date"
                                   name="repayment_date"
                                   class="form-control"
                                   value="{{ old('repayment_date', date('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Repayment Amount <span class="text-danger">*</span></label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   step="0.01"
                                   min="0.01"
                                   max="{{ $outstanding }}"
                                   value="{{ old('amount') }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Payment Method ID</label>

                            <input type="number"
                                   name="payment_method_id"
                                   class="form-control"
                                   value="{{ old('payment_method_id') }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Reference</label>

                            <input type="text"
                                   name="reference"
                                   class="form-control"
                                   value="{{ old('reference') }}">
                        </div>
                    </div>

                    {{-- CASH / BANK --}}
                    <div class="col-md-4">

                        <div class="form-group">

                            <label>Receive Into</label>

                            <select name="payment_sub_ledger_id"
                                    class="form-control"
                                    required>

                                <option value="">
                                    Select Cash / Bank
                                </option>

                                @foreach($paymentAccounts as $account)

                                    <option value="{{ $account->id }}"
                                        {{ old(
                                            'payment_sub_ledger_id'
                                        ) == $account->id
                                            ? 'selected'
                                            : '' }}>

                                        {{ $account->name }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Notes</label>

                            <textarea name="notes"
                                      class="form-control"
                                      rows="3">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                </div>

            </div>

            <div class="card-footer text-right">

                <a href="{{ route('staff-loans.show', $loan->id) }}"
                   class="btn btn-secondary btn-sm">
                    Cancel
                </a>

                <button type="submit" class="btn btn-success btn-sm">
                    <i class="fas fa-save"></i> Save Repayment
                </button>

            </div>

        </form>

    </div>

</div>

@endsection
