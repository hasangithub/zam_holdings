
@extends('layouts.app')

@section('title','Create Staff Loan')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-plus-circle mr-1"></i> Create Staff Loan</h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loans.index') }}"
               class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="card card-outline card-primary">

        <form action="{{ route('staff-loans.store') }}" method="POST">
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
                            <label>Employee <span class="text-danger">*</span></label>

                            <select name="employee_id"
                                    class="form-control select2"
                                    required>
                                <option value="">Select Employee</option>

                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}"
                                        @selected(old('employee_id') == $employee->id)>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach

                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Loan Date <span class="text-danger">*</span></label>

                            <input type="date"
                                   name="loan_date"
                                   class="form-control"
                                   value="{{ old('loan_date', date('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Loan Amount <span class="text-danger">*</span></label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   step="0.01"
                                   min="0.01"
                                   value="{{ old('amount') }}"
                                   placeholder="Enter loan amount"
                                   required>
                        </div>
                    </div>

                       {{-- PAYMENT ACCOUNT --}}
                    <div class="col-md-5">

                        <div class="form-group">

                            <label>Pay From</label>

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
                            <label>Description</label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Loan description">{{ old('description') }}</textarea>
                        </div>
                    </div>

                </div>

            </div>

            <div class="card-footer text-right">

                <a href="{{ route('staff-loans.index') }}"
                   class="btn btn-secondary btn-sm">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save"></i> Save Loan
                </button>

            </div>

        </form>

    </div>

</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('.select2').select2({
        width: '100%',
        theme: 'bootstrap4'
    });
});
</script>
@endpush
