@extends('layouts.app')

@section('title', 'Dummy Invoices')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Dummy Invoices</h3>

            <div class="card-tools">
                <a href="{{ route('dummy-invoices.create') }}"
                   class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Create Dummy Invoice
                </a>
            </div>
        </div>

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm" id="dummyInvoicesTable">
                    <thead>
                        <tr>
                            <th>Dummy Invoice</th>
                            <th>Original Invoice</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th class="text-right">Total</th>
                            <th>Status</th>
                            <th width="150">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dummyInvoices as $dummy)
                            <tr>
                                <td>{{ $dummy->dummy_invoice_no }}</td>
                                <td>{{ $dummy->invoice->invoice_id ?? '-' }}</td>
                                <td>{{ $dummy->invoice_date }}</td>
                                <td>{{ $dummy->customer_name }}</td>
                                <td class="text-right">
                                    {{ number_format($dummy->total, 2) }}
                                </td>
                                <td>{{ $dummy->status }}</td>
                                <td>
                                    <a href="{{ route('dummy-invoices.show', $dummy->id) }}"
                                       class="btn btn-info btn-xs">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <a href="{{ route('dummy-invoices.edit', $dummy->id) }}"
                                       class="btn btn-warning btn-xs">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <form action="{{ route('dummy-invoices.destroy', $dummy->id) }}"
                                          method="POST"
                                          class="d-inline delete-form">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-danger btn-xs">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#dummyInvoicesTable').DataTable({
            order: []
        });

        $('.delete-form').on('submit', function(e) {
            if (!confirm('Are you sure you want to delete this dummy invoice?')) {
                e.preventDefault();
            }
        });
    });
</script>
@endpush