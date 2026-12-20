@extends('layouts.app')

@section('title', 'Marketplace')

@section('content')
    <h1 class="h3 mb-3">Marketplace</h1>

    <form action="{{ route('listings.index') }}" method="GET" class="card card-body mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-12 col-lg-4">
                <label for="q" class="form-label">Search</label>
                <input type="search" id="q" name="q" class="form-control @error('q') is-invalid @enderror" value="{{ old('q', request('q')) }}" placeholder="Laptop, battery, brand">
                @error('q')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-lg-2">
                <label for="category" class="form-label">Category</label>
                <select id="category" name="category" class="form-select">
                    <option value="">All</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="condition" class="form-label">Condition</label>
                <select id="condition" name="condition" class="form-select">
                    <option value="">Any</option>
                    @foreach ($conditions as $value => $label)
                        <option value="{{ $value }}" @selected(request('condition') == $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="min_price" class="form-label">Min price (Rp)</label>
                <input type="number" id="min_price" name="min_price" min="0" class="form-control @error('min_price') is-invalid @enderror" value="{{ old('min_price', request('min_price')) }}">
                @error('min_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-lg-2">
                <label for="max_price" class="form-label">Max price (Rp)</label>
                <input type="number" id="max_price" name="max_price" min="0" class="form-control @error('max_price') is-invalid @enderror" value="{{ old('max_price', request('max_price')) }}">
                @error('max_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="{{ route('listings.index') }}" class="btn btn-link">Clear filters</a>
            </div>
        </div>
    </form>

    <p class="text-muted">{{ $listings->total() }} {{ Str::plural('listing', $listings->total()) }} found</p>
    @include('components.listing-grid', ['emptyText' => 'No listings match your search. Try fewer filters.'])
    <div class="mt-4">{{ $listings->links() }}</div>
@endsection
