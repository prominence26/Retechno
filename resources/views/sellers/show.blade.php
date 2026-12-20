@extends('layouts.app')

@section('title', $seller->name)

@section('content')
    <h1 class="h3 mb-1">{{ $seller->name }}</h1>
    <p class="text-muted">
        {{ '@'.$seller->username }} &middot; joined {{ $seller->created_at->format('F Y') }}
        @if ($reviews->isNotEmpty())
            &middot; {{ number_format($reviews->avg('rating'), 1) }} / 5 from {{ $reviews->count() }} {{ Str::plural('review', $reviews->count()) }}
        @endif
    </p>

    <h2 class="h5 mt-4">Active listings</h2>
    @include('components.listing-grid', ['emptyText' => 'This seller has no active listings.'])
    <div class="mt-4">{{ $listings->links() }}</div>

    <h2 class="h5 mt-4">Reviews</h2>
    <ul class="list-group">
        @forelse ($reviews as $review)
            <li class="list-group-item">
                <strong>{{ $review->rating }} / 5</strong> by {{ $review->buyer->name }}
                <span class="text-muted small">{{ $review->created_at->format('d M Y') }}</span>
                <p class="mb-0">{{ $review->body }}</p>
            </li>
        @empty
            <li class="list-group-item text-muted">No reviews yet.</li>
        @endforelse
    </ul>
@endsection
