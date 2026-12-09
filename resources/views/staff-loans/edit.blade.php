
@extends('layouts.app')

@section('title','Edit Staff Loan')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-edit mr-1"></i> Edit Staff Loan</h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loans.index') }}"
               class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="card card-outline card-warning">

        <div class="card-header">
            <strong>{{ $loan->loan_no }}</strong>
        </div>

        <form action="{{ route('staff-loans.update', $loan->id) }}"
              method="POST">
            @csrf
            @method('PUT')

            <div class="card-body">

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Employee</label>

                            <select name="employee_id"
                                    class="form-control select2"
                                    required>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}"
                                        @selected(old('employee_id', $loan->employee_id) == $employee->id)>
                                        {{ $employee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Loan Date</label>

                            <input type="date"
                                   name="loan_date"
                                   class="form-control"
                                   value="{{ old('loan_date', $loan->loan_date->format('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Loan Amount</label>

                            <input type="number"
                                   name="amount"
                                   class="form-control"
                                   step="0.01"
                                   min="0.01"
                                   value="{{ old('amount', $loan->amount) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Description</label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="3">{{ old('description', $loan->description) }}</textarea>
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
                    <i class="fas fa-save"></i> Update Loan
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
