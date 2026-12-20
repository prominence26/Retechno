@extends('layouts.app')

@section('title', 'Cart')

@section('content')
    <h1 class="h3 mb-3">Cart</h1>

    <ul class="list-group mb-3">
        @forelse ($listings as $listing)
            <li class="list-group-item d-flex flex-wrap align-items-center gap-3">
                <img src="{{ $listing->images->first()?->url }}" class="photo-thumb rounded" alt="">
                <div class="flex-grow-1">
                    @if ($availableIds->contains($listing->id))
                        <a href="{{ route('listings.show', $listing) }}" class="fw-bold">{{ $listing->title }}</a>
                    @else
                        <span class="fw-bold">{{ $listing->title }}</span>
                        <span class="badge text-bg-warning">No longer available</span>
                    @endif
                    <div class="small text-muted">{{ $listing->seller->name }}</div>
                </div>
                <span class="text-nowrap">Rp {{ number_format($listing->price, 0, ',', '.') }}</span>
                <form action="{{ route('cart-items.destroy', $listing) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                </form>
            </li>
        @empty
            <li class="list-group-item text-center text-muted py-5">Your cart is empty. <a href="{{ route('listings.index') }}">Browse the marketplace</a></li>
        @endforelse
    </ul>

    @if ($listings->isNotEmpty())
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="h5 mb-0">Total: Rp {{ number_format($total, 0, ',', '.') }}</span>
            <a href="{{ route('orders.create') }}" class="btn btn-primary">Check out</a>
        </div>
    @endif
@endsection
