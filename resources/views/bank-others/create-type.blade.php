@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="card card-outline card-primary">

        <div class="card-header">
            <h3 class="card-title">Add Bank / Other Type</h3>
        </div>

        <form action="{{ route('bank-others.store-type') }}"
              method="POST">
            @csrf

            <div class="card-body">

                <div class="form-group">
                    <label>Name</label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           placeholder="Enter bank or other name"
                           value="{{ old('name') }}"
                           required>

                    @error('name')
                        <small class="text-danger">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    Save
                </button>

                <a href="{{ route('bank-others.index') }}"
                   class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    </div>
</div>
@endsection