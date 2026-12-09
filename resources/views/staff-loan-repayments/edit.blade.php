
@extends('layouts.app')

@section('title','Edit Loan Repayment')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-edit mr-1"></i> Edit Loan Repayment</h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loans.show', $repayment->staff_loan_id) }}"
               class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="card card-outline card-info">
        <div class="card-body">

            <div class="row">
                <div class="col-md-6">
                    <small class="text-muted">Loan Number</small>
                    <h6>{{ $repayment->staffLoan->loan_no }}</h6>
                </div>

                <div class="col-md-6">
                    <small class="text-muted">Employee</small>
                    <h6>{{ $repayment->staffLoan->employee->name }}</h6>
                </div>
            </div>

        </div>
    </div>

    <div class="card card-outline card-primary">

        <form action="{{ route('staff-loan-repayments.update', $repayment->id) }}"
              method="POST">

            @csrf
            @method('PUT')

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
                            <label>Repayment Date</label>

                            <input type="date"
                                   name="repayment_date"
                                   class="form-control"
                                   value="{{ old('repayment_date', $repayment->repayment_date->format('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Repayment Amount</label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   step="0.01"
                                   min="0.01"
                                   value="{{ old('amount', $repayment->amount) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Payment Method ID</label>

                            <input type="number"
                                   name="payment_method_id"
                                   class="form-control"
                                   value="{{ old('payment_method_id', $repayment->payment_method_id) }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Reference</label>

                            <input type="text"
                                   name="reference"
                                   class="form-control"
                                   value="{{ old('reference', $repayment->reference) }}">
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Notes</label>

                            <textarea name="notes"
                                      class="form-control"
                                      rows="3">{{ old('notes', $repayment->notes) }}</textarea>
                        </div>
                    </div>

                </div>

            </div>

            <div class="card-footer text-right">

                <a href="{{ route('staff-loans.show', $repayment->staff_loan_id) }}"
                   class="btn btn-secondary btn-sm">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save"></i> Update Repayment
                </button>

            </div>

        </form>

    </div>

</div>

@endsection
