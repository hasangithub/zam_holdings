@extends('layouts.app')

@section('title', 'Dummy Invoices')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Dummy Invoices</h3>

            <div class="card-tools">
                <div class="btn-group">
                    <button type="button"
                            class="btn btn-primary btn-sm dropdown-toggle"
                            data-toggle="dropdown">
                        <i class="fas fa-plus"></i> Create Dummy Invoice
                    </button>

                    <div class="dropdown-menu dropdown-menu-right">
                        <a href="{{ route('dummy-invoices.sales.create') }}"
                           class="dropdown-item">
                            <i class="fas fa-file-invoice text-success"></i>
                            Sales Dummy Invoice
                        </a>

                        <a href="{{ route('dummy-invoices.purchases.create') }}"
                           class="dropdown-item">
                            <i class="fas fa-shopping-cart text-info"></i>
                            Purchase Dummy Invoice
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body table-responsive">

            <table class="table table-bordered table-hover table-sm">
                <thead class="thead-light">
                    <tr>
                        <th>Dummy Invoice No</th>
                        <th>Type</th>
                        <th>Original Invoice</th>
                        <th>Customer / Supplier</th>
                        <th>Date</th>
                        <th>Currency</th>
                        <th class="text-right">Total</th>
                        <th width="120">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->dummy_invoice_no }}</td>

                            <td>
                                @if($invoice->transaction_type === 'sales')
                                    <span class="badge badge-success">Sales</span>
                                    <small>{{ ucfirst($invoice->sales_type) }}</small>
                                @else
                                    <span class="badge badge-info">Purchase</span>
                                @endif
                            </td>

                            <td>{{ $invoice->invoice_id }}</td>

                            <td>
                                {{ $invoice->transaction_type === 'sales'
                                    ? $invoice->customer_name
                                    : $invoice->supplier_name }}
                            </td>

                            <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('Y-m-d') }}</td>

                            <td>{{ $invoice->currency }}</td>

                            <td class="text-right">
                                {{ number_format($invoice->total, 2) }}
                            </td>

                            <td>
                                <a href="{{ route('dummy-invoices.edit', $invoice->id) }}"
                                   class="btn btn-primary btn-xs">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <form action="{{ route('dummy-invoices.destroy', $invoice->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Delete this dummy invoice?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-danger btn-xs">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">
                                No dummy invoices found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $invoices->links() }}

        </div>
    </div>
</div>
@endsection