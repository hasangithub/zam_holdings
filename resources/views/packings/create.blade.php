
@extends('layouts.app')

@section('title', 'Create Packing')

    @section('content')

        <div class="container-fluid">

            <div class="card card-outline card-primary shadow-sm">

                <div class="card-header py-2">
                    <h3 class="card-title font-weight-bold">
                        <i class="fas fa-boxes mr-1"></i>
                        Step 1: Select Items and Customers
                    </h3>
                </div>

                <div class="card-body">

                    @if($errors->any())
                        <div class="alert alert-danger">
                            @foreach($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('packings.store') }}">
                        @csrf

                        <input type="hidden" name="step" value="1">

                        <div class="row">

                            <div class="col-md-6">

                                <div class="form-group">
                                    <label>
                                        Select Items <span class="text-danger">*</span>
                                    </label>

                                    @include('partials.item-picker', [
                                        'id' => 'itemPicker',
                                        'items' => $items,
                                        'name' => 'selected_items',
                                        'selected' => old('selected_items', []),
                                    ])
                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="form-group">
                                    <label>Select Customers</label>

                                    <select name="selected_customers[]" class="form-control tom-select" multiple>

                                        @foreach($customers as $customer)
                                                                                    <option value="{{ $customer->id }}" {{ in_array(
                                                $customer->id,
                                                old('selected_customers', [])
                                            ) ? 'selected' : '' }}>

                                                                                        {{ $customer->name }}

                                                                                    </option>
                                        @endforeach

                                    </select>
                                </div>

                            </div>

                        </div>

                        <hr>

                        <div class="text-right">

                            <button type="submit" class="btn btn-primary btn-sm">
                                Next Step <i class="fas fa-arrow-right ml-1"></i>
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    @endsection

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                document.querySelectorAll('.tom-select').forEach(function (element) {

                    new TomSelect(element, {
                        plugins: ['remove_button'],
                        placeholder: 'Select...',
                        searchField: ['text', 'search']
                    });

                });

            });
        </script>
    @endpush
