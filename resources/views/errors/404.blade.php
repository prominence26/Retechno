@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4 fw-bold">404</h1>
        <p class="lead">We could not find that page. It may have been sold or removed.</p>
        <a href="{{ route('listings.index') }}" class="btn btn-primary">Browse the marketplace</a>
    </div>
@endsection
