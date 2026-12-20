@extends('layouts.app')

@section('title', 'Edit listing')

@section('content')
    <h1 class="h3 mb-3">Edit listing</h1>

    <form action="{{ route('listings.update', $listing) }}" method="POST" enctype="multipart/form-data" class="card card-body">
        @csrf
        @method('PUT')
        @include('listings.form-fields')
        <div>
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('listings.show', $listing) }}" class="btn btn-link">Cancel</a>
        </div>
    </form>
@endsection
