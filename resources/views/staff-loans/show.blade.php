
@extends('layouts.app')

@section('title','Staff Loan Details')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-file-invoice-dollar mr-1"></i> Staff Loan Details</h4>
        </div>

        <div class="col-md-6 text-right">

            @if($loan->status == 'active')
                <a href="{{ route('staff-loan-repayments.create', $loan->id) }}"
                   class="btn btn-success btn-sm">
                    <i class="fas fa-plus"></i> Add Repayment
                </a>
            @endif

            <a href="{{ route('staff-loans.index') }}"
               class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>

        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- LOAN DETAILS --}}
    <div class="card card-outline card-primary">

        <div class="card-header">
            <strong>{{ $loan->loan_no }}</strong>

            <span class="float-right">
                @if($loan->status == 'active')
                    <span class="badge badge-success">Active</span>
                @elseif($loan->status == 'closed')
                    <span class="badge badge-secondary">Closed</span>
                @else
                    <span class="badge badge-danger">Cancelled</span>
                @endif
            </span>
        </div>

        <div class="card-body">

            <div class="row">

                <div class="col-md-3">
                    <small class="text-muted">Employee</small>
                    <h6>{{ $loan->employee->name ?? '-' }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Loan Date</small>
                    <h6>{{ $loan->loan_date->format('Y-m-d') }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Loan Amount</small>
                    <h6>{{ number_format($loan->amount, 2) }}</h6>
                </div>

                <div class="col-md-3">
                    <small class="text-muted">Description</small>
                    <h6>{{ $loan->description ?? '-' }}</h6>
                </div>

            </div>

            <hr>

            <div class="row text-center">

                <div class="col-md-4">
                    <h6 class="text-muted">Original Loan</h6>
                    <h4>{{ number_format($loan->amount, 2) }}</h4>
                </div>

                <div class="col-md-4">
                    <h6 class="text-muted">Total Repaid</h6>
                    <h4 class="text-success">{{ number_format($totalRepaid, 2) }}</h4>
                </div>

                <div class="col-md-4">
                    <h6 class="text-muted">Outstanding</h6>
                    <h4 class="text-danger">{{ number_format($outstanding, 2) }}</h4>
                </div>

            </div>

        </div>
    </div>

    {{-- REPAYMENT HISTORY --}}
    <div class="card card-outline card-secondary">

        <div class="card-header">
            <strong>Repayment History</strong>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table id="repaymentTable"
                       class="table table-bordered table-striped table-sm">

                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Reference</th>
                            <th>Source</th>
                            <th>Notes</th>
                            <th width="100">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($loan->repayments as $repayment)

                            <tr>
                                <td>{{ $repayment->repayment_date->format('Y-m-d') }}</td>

                                <td class="text-right">
                                    {{ number_format($repayment->amount, 2) }}
                                </td>

                                <td>{{ $repayment->payment_method_id ?? '-' }}</td>

                                <td>{{ $repayment->reference ?? '-' }}</td>

                                <td>
                                    <span class="badge badge-{{ $repayment->source == 'payroll' ? 'info' : 'secondary' }}">
                                        {{ ucfirst($repayment->source) }}
                                    </span>
                                </td>

                                <td>{{ $repayment->notes ?? '-' }}</td>

                                <td>
                                    @if($repayment->source == 'manual')

                                        <a href="{{ route('staff-loan-repayments.edit', $repayment->id) }}"
                                           class="btn btn-warning btn-xs">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <form action="{{ route('staff-loan-repayments.destroy', $repayment->id) }}"
                                              method="POST"
                                              style="display:inline-block"
                                              onsubmit="return confirm('Delete this repayment?')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-danger btn-xs">
                                                <i class="fas fa-trash"></i>
                                            </button>

                                        </form>

                                    @endif
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="7" class="text-center">
                                    No repayments recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {

    $('#repaymentTable').DataTable({
        responsive: true,
        pageLength: 10,
        autoWidth: false,
        ordering: true,
        searching: true
    });

});
</script>
@endpush
