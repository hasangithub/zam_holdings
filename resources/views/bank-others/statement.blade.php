@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">
                {{ $type->name }} - Statement
            </h3>

            <div class="card-tools">
                <button type="button"
                        class="btn btn-danger btn-sm"
                        data-toggle="modal"
                        data-target="#paymentModal">
                    <i class="fas fa-minus-circle"></i> Make Payment
                </button>

                <a href="{{ route('bank-others.index') }}"
                   class="btn btn-secondary btn-sm">
                    Back
                </a>
            </div>
        </div>

        <div class="card-body">

            <div class="row mb-3">

                <div class="col-md-4">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h4>{{ number_format($totalEntries, 2) }}</h4>
                            <p>Total Added</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h4>{{ number_format($totalPayments, 2) }}</h4>
                            <p>Total Paid</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h4>{{ number_format($balance, 2) }}</h4>
                            <p>Outstanding Balance</p>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Date filter --}}
            <form method="GET"
                  action="{{ route('bank-others.statement', $type->id) }}"
                  class="mb-3">

                <div class="row">

                    <div class="col-md-3">
                        <label>From Date</label>
                        <input type="date"
                               name="from"
                               class="form-control"
                               value="{{ request('from') }}">
                    </div>

                    <div class="col-md-3">
                        <label>To Date</label>
                        <input type="date"
                               name="to"
                               class="form-control"
                               value="{{ request('to') }}">
                    </div>

                    <div class="col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary mr-2">
                            Filter
                        </button>

                        <a href="{{ route('bank-others.statement', $type->id) }}"
                           class="btn btn-secondary">
                            Reset
                        </a>
                    </div>

                </div>
            </form>

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Reference</th>
                        <th>Added</th>
                        <th>Payment</th>
                        <th>Balance</th>
                    </tr>
                </thead>

                <tbody>
                    @php $runningBalance = 0; @endphp

                    @foreach($entries as $entry)

                        @php
                            if ($entry->type == 'entry') {
                                $runningBalance += $entry->amount;
                            } else {
                                $runningBalance -= $entry->amount;
                            }
                        @endphp

                        <tr>
                            <td>{{ $entry->date->format('Y-m-d') }}</td>

                            <td>{{ $entry->description }}</td>

                            <td>{{ $entry->reference_no }}</td>

                            <td class="text-success">
                                {{ $entry->type == 'entry'
                                    ? number_format($entry->amount, 2)
                                    : '-' }}
                            </td>

                            <td class="text-danger">
                                {{ $entry->type == 'payment'
                                    ? number_format($entry->amount, 2)
                                    : '-' }}
                            </td>

                            <td>
                                <strong>
                                    {{ number_format($runningBalance, 2) }}
                                </strong>
                            </td>
                        </tr>

                    @endforeach

                    @if($entries->isEmpty())
                        <tr>
                            <td colspan="6" class="text-center">
                                No transactions found.
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>

        </div>
    </div>
</div>


{{-- Payment Modal --}}
<div class="modal fade" id="paymentModal">

    <div class="modal-dialog">

        <form method="POST"
              action="{{ route('bank-others.payment', $type->id) }}">

            @csrf

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Payment - {{ $type->name }}
                    </h5>

                    <button type="button"
                            class="close"
                            data-dismiss="modal">
                        &times;
                    </button>
                </div>

                <div class="modal-body">

                    <div class="form-group">
                        <label>Payment Date</label>

                        <input type="date"
                               name="date"
                               class="form-control"
                               value="{{ date('Y-m-d') }}"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Pay From Cash / Bank</label>

                        <select name="payment_sub_ledger_id"
                                class="form-control"
                                required>
                            <option value="">Select Account</option>

                            @foreach($paymentSubLedgers as $subLedger)
                                <option value="{{ $subLedger->id }}">
                                    {{ $subLedger->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Payment Amount</label>

                        <input type="number"
                               name="amount"
                               step="0.01"
                               min="0.01"
                               max="{{ $balance }}"
                               class="form-control"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Reference No</label>

                        <input type="text"
                               name="reference_no"
                               class="form-control">
                    </div>

                    <div class="form-group">
                        <label>Description</label>

                        <textarea name="description"
                                  class="form-control"
                                  rows="2"></textarea>
                    </div>

                    <div class="alert alert-info">
                        Available Balance:
                        <strong>{{ number_format($balance, 2) }}</strong>
                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit"
                            class="btn btn-danger">
                        Save Payment
                    </button>

                </div>

            </div>

        </form>
    </div>
</div>

@endsection