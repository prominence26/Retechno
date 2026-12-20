@extends('layouts.app')

@section('title', 'Create listing')

@section('content')
    <h1 class="h3">Create listing</h1>
    <p class="text-muted">We compare the specs with the reference profile of the device model. If they do not match, you can correct them here.</p>

    <form action="{{ route('listings.store') }}" method="POST" enctype="multipart/form-data" class="card card-body">
        @csrf
        @include('listings.form-fields', ['listing' => new App\Models\DeviceListing])
        <div>
            <button type="submit" class="btn btn-primary">Check specs and publish</button>
            <a href="{{ route('listings.mine') }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
