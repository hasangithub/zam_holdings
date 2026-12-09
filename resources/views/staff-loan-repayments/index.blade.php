
@extends('layouts.app')

@section('title','Staff Loan Repayments')

@section('content')

<div class="container-fluid">

    <div class="row mb-3">
        <div class="col-md-6">
            <h4><i class="fas fa-money-bill-wave mr-1"></i> Staff Loan Repayments</h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loans.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-list"></i> Staff Loans
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="card card-outline card-primary">

        <div class="card-header">
            <form method="GET" class="form-inline">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Loan No / Employee / Reference"
                       value="{{ request('search') }}">

                <button class="btn btn-secondary btn-sm">
                    <i class="fas fa-search"></i> Search
                </button>

                <a href="{{ route('staff-loan-repayments.index') }}"
                   class="btn btn-default btn-sm ml-2">
                    Reset
                </a>

            </form>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table id="repaymentTable"
                       class="table table-bordered table-striped table-sm">

                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Loan No</th>
                            <th>Employee</th>
                            <th>Reference</th>
                            <th>Source</th>
                            <th class="text-right">Amount</th>
                            <th width="100">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($repayments as $repayment)

                            <tr>
                                <td>{{ $repayment->repayment_date->format('Y-m-d') }}</td>

                                <td>
                                    <a href="{{ route('staff-loans.show', $repayment->staffLoan->id) }}">
                                        {{ $repayment->staffLoan->loan_no }}
                                    </a>
                                </td>

                                <td>{{ $repayment->staffLoan->employee->name ?? '-' }}</td>

                                <td>{{ $repayment->reference ?? '-' }}</td>

                                <td>
                                    <span class="badge badge-{{ $repayment->source == 'payroll' ? 'info' : 'secondary' }}">
                                        {{ ucfirst($repayment->source) }}
                                    </span>
                                </td>

                                <td class="text-right">
                                    {{ number_format($repayment->amount, 2) }}
                                </td>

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
                                    No repayments found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>

            <div class="mt-3">
                {{ $repayments->links() }}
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
        searching: false,
        paging: false,
        info: false
    });

});
</script>
@endpush
