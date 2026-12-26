@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Add Entry</h3>
        </div>

        <form action="{{ route('bank-others.store-entry') }}"
              method="POST">
            @csrf

            <div class="card-body">

                <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Bank / Other</label>

                            <select name="bank_other_type_id"
                                    class="form-control"
                                    required>
                                <option value="">Select</option>

                                @foreach($types as $type)
                                    <option value="{{ $type->id }}"
                                        {{ old('bank_other_type_id') == $type->id ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Date</label>

                            <input type="date"
                                   name="date"
                                   class="form-control"
                                   value="{{ old('date', date('Y-m-d')) }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Receiving Cash / Bank</label>

                            <select name="payment_sub_ledger_id"
                                    class="form-control"
                                    required>
                                <option value="">Select</option>

                                @foreach($paymentSubLedgers as $subLedger)
                                    <option value="{{ $subLedger->id }}">
                                        {{ $subLedger->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Amount</label>

                            <input type="number"
                                   step="0.01"
                                   min="0.01"
                                   name="amount"
                                   class="form-control"
                                   value="{{ old('amount') }}"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Reference No</label>

                            <input type="text"
                                   name="reference_no"
                                   class="form-control">
                        </div>
                    </div>

                    <div class="col-md-12">
                        <div class="form-group">
                            <label>Description</label>

                            <textarea name="description"
                                      class="form-control"
                                      rows="3"></textarea>
                        </div>
                    </div>

                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    Save Entry
                </button>

                <a href="{{ route('bank-others.entries') }}"
                   class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>
    </div>
</div>
@endsection