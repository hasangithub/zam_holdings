@extends('layouts.app')

@section('title', 'Edit Purchase Dummy Invoice')

@section('content')
<div class="container-fluid">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Edit Purchase Dummy Invoice</h3>
        </div>

        <div class="card-body">
            <form action="{{ route('dummy-invoices.update', $dummyInvoice->id) }}"
                  method="POST">
                @csrf
                @method('PUT')

                @include('dummy-invoices._form', [
                    'dummyInvoice' => $dummyInvoice,
                    'transactionType' => 'purchase'
                ])

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save"></i> Update Dummy Invoice
                </button>

                <a href="{{ route('dummy-invoices.index') }}"
                   class="btn btn-secondary btn-sm">Back</a>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('dummy-invoices._form_scripts')
@endpush