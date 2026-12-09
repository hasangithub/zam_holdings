
@extends('layouts.app')

@section('title','Staff Loans')

@section('content')

<div class="container-fluid">

    {{-- HEADER --}}
    <div class="row mb-3">
        <div class="col-md-6">
            <h4 class="mb-0">
                <i class="fas fa-hand-holding-usd mr-1"></i> Staff Loans
            </h4>
        </div>

        <div class="col-md-6 text-right">
            <a href="{{ route('staff-loan-repayments.index') }}"
               class="btn btn-info btn-sm">
                <i class="fas fa-money-bill-wave"></i> Repayments
            </a>

            <a href="{{ route('staff-loans.create') }}"
               class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Staff Loan
            </a>
        </div>
    </div>

    {{-- ALERTS --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    {{-- SUMMARY --}}
    <div class="row mb-3">

        <div class="col-md-4">
            <div class="small-box bg-info">
                <div class="inner">
                    <h4>{{ number_format($totalLoans, 2) }}</h4>
                    <p>Total Loans</p>
                </div>
                <div class="icon">
                    <i class="fas fa-hand-holding-usd"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="small-box bg-success">
                <div class="inner">
                    <h4>{{ number_format($totalRepaid, 2) }}</h4>
                    <p>Total Repaid</p>
                </div>
                <div class="icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h4>{{ number_format($totalLoans - $totalRepaid, 2) }}</h4>
                    <p>Outstanding</p>
                </div>
                <div class="icon">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </div>

    </div>

    {{-- TABLE CARD --}}
    <div class="card card-outline card-primary">

        <div class="card-header">
            <form method="GET" class="form-inline">

                <input type="text"
                       name="search"
                       class="form-control form-control-sm mr-2"
                       placeholder="Loan No / Employee"
                       value="{{ request('search') }}">

                <select name="status" class="form-control form-control-sm mr-2">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(request('status') == 'active')>Active</option>
                    <option value="closed" @selected(request('status') == 'closed')>Closed</option>
                    <option value="cancelled" @selected(request('status') == 'cancelled')>Cancelled</option>
                </select>

                <button class="btn btn-secondary btn-sm">
                    <i class="fas fa-search"></i> Filter
                </button>

                <a href="{{ route('staff-loans.index') }}"
                   class="btn btn-default btn-sm ml-2">
                    Reset
                </a>

            </form>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table id="staffLoanTable"
                       class="table table-bordered table-striped table-sm">

                    <thead class="bg-light">
                        <tr>
                            <th>Loan No</th>
                            <th>Date</th>
                            <th>Employee</th>
                            <th class="text-right">Loan Amount</th>
                            <th class="text-right">Repaid</th>
                            <th class="text-right">Outstanding</th>
                            <th>Status</th>
                            <th width="160">Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($loans as $loan)

                            @php
                                $repaid = (float) ($loan->repayments_sum_amount ?? 0);
                                $outstanding = max(0, (float)$loan->amount - $repaid);
                            @endphp

                            <tr>
                                <td>
                                    <strong>{{ $loan->loan_no }}</strong>
                                </td>

                                <td>{{ $loan->loan_date->format('Y-m-d') }}</td>

                                <td>{{ $loan->employee->name ?? '-' }}</td>

                                <td class="text-right">
                                    {{ number_format($loan->amount, 2) }}
                                </td>

                                <td class="text-right text-success">
                                    {{ number_format($repaid, 2) }}
                                </td>

                                <td class="text-right font-weight-bold">
                                    {{ number_format($outstanding, 2) }}
                                </td>

                                <td>
                                    @if($loan->status == 'active')
                                        <span class="badge badge-success">Active</span>
                                    @elseif($loan->status == 'closed')
                                        <span class="badge badge-secondary">Closed</span>
                                    @else
                                        <span class="badge badge-danger">Cancelled</span>
                                    @endif
                                </td>

                                <td>

                                    <a href="{{ route('staff-loans.show', $loan->id) }}"
                                       class="btn btn-info btn-xs"
                                       title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if($loan->status == 'active')
                                        <a href="{{ route('staff-loan-repayments.create', $loan->id) }}"
                                           class="btn btn-success btn-xs"
                                           title="Add Repayment">
                                            <i class="fas fa-money-bill"></i>
                                        </a>
                                    @endif

                                    @if($loan->status != 'cancelled' && $repaid == 0)

                                        <a href="{{ route('staff-loans.edit', $loan->id) }}"
                                           class="btn btn-warning btn-xs"
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <form action="{{ route('staff-loans.destroy', $loan->id) }}"
                                              method="POST"
                                              style="display:inline-block"
                                              onsubmit="return confirm('Cancel this loan?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-danger btn-xs"
                                                    title="Cancel">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>

                                    @endif

                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    No staff loans found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>

            </div>

            <div class="mt-3">
                {{ $loans->links() }}
            </div>

        </div>
    </div>

</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {

    $('#staffLoanTable').DataTable({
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
