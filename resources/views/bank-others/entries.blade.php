@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Bank & Others Entries</h3>

            <div class="card-tools">
                <a href="{{ route('bank-others.create-entry') }}"
                   class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add Entry
                </a>
            </div>
        </div>

        <div class="card-body">

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Transaction</th>
                        <th>Amount</th>
                        <th>Reference</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->date->format('Y-m-d') }}</td>

                            <td>
                                <a href="{{ route('bank-others.statement', $entry->bank_other_type_id) }}">
                                    {{ $entry->bankOtherType->name }}
                                </a>
                            </td>

                            <td>{{ $entry->description }}</td>

                            <td>
                                @if($entry->type == 'entry')
                                    <span class="badge badge-success">Entry</span>
                                @else
                                    <span class="badge badge-danger">Payment</span>
                                @endif
                            </td>

                            <td>{{ number_format($entry->amount, 2) }}</td>

                            <td>{{ $entry->reference_no }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">
                                No entries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $entries->links() }}

        </div>
    </div>
</div>
@endsection