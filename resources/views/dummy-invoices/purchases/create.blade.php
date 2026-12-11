@extends('layouts.app')

@section('title', 'Create Purchase Dummy Invoice')

@section('content')
<div class="container-fluid">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Create Purchase Dummy Invoice</h3>
        </div>

        <div class="card-body">
            <form action="{{ route('dummy-invoices.store') }}" method="POST">
                @csrf

                @include('dummy-invoices._form', [
                    'dummyInvoice' => null,
                    'transactionType' => 'purchase'
                ])

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-save"></i> Save Dummy Invoice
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