@extends('layouts.app')

@section('title', 'Second-hand electronics and spare parts')

@section('content')
    <section class="row align-items-center g-4 mb-5">
        <div class="col-lg-6">
            <h1 class="display-5 fw-bold">Good tech. Better second life.</h1>
            <p class="lead">Buy and sell second-hand devices and spare parts. Every listing's specs are checked against the real device model before it goes live.</p>
            <a href="{{ route('listings.index') }}" class="btn btn-primary btn-lg me-2 mb-2">Browse the marketplace</a>
            @guest
                <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg mb-2">Create an account</a>
            @endguest
        </div>
        <div class="col-lg-6">
            <img src="{{ asset('images/marketplace-hero.jpg') }}" class="img-fluid rounded" alt="">
        </div>
    </section>

    <section class="mb-5">
        <h2 class="h4 mb-3">Shop by category</h2>
        <div class="row row-cols-2 row-cols-md-4 g-3">
            @foreach ($categories as $category)
                <div class="col">
                    <a href="{{ route('listings.index', ['category' => $category->id]) }}" class="card card-body text-center text-decoration-none fw-bold h-100">{{ $category->name }}</a>
                </div>
            @endforeach
        </div>
    </section>

    <section>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-0">Latest listings</h2>
            <a href="{{ route('listings.index') }}">See all</a>
        </div>
        @include('components.listing-grid', ['emptyText' => 'No listings yet.'])
    </section>
@endsection
