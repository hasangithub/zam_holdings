@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Banks & Others</h3>

            <div class="card-tools">
                <a href="{{ route('bank-others.create-type') }}"
                   class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add Type
                </a>
            </div>
        </div>

        <div class="card-body">

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Total Added</th>
                        <th>Total Paid</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($types as $key => $type)
                        @php
                            $added = $type->total_entries ?? 0;
                            $paid = $type->total_payments ?? 0;
                        @endphp

                        <tr>
                            <td>{{ $key + 1 }}</td>

                            <td>{{ $type->name }}</td>

                            <td class="text-success">
                                {{ number_format($added, 2) }}
                            </td>

                            <td class="text-danger">
                                {{ number_format($paid, 2) }}
                            </td>

                            <td>
                                <strong>
                                    {{ number_format($added - $paid, 2) }}
                                </strong>
                            </td>

                            <td>
                                @if($type->status)
                                    <span class="badge badge-success">Active</span>
                                @else
                                    <span class="badge badge-secondary">Inactive</span>
                                @endif
                            </td>

                            <td>
                                <a href="{{ route('bank-others.statement', $type->id) }}"
                                   class="btn btn-info btn-sm">
                                    <i class="fas fa-file-alt"></i> Statement
                                </a>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="7" class="text-center">
                                No records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

        </div>
    </div>
</div>
@endsection