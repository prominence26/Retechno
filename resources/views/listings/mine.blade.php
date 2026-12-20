@extends('layouts.app')

@section('title', 'My listings')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">My listings</h1>
        <a href="{{ route('listings.create') }}" class="btn btn-primary">Create listing</a>
    </div>

    <p>
        @foreach ($countByStatus as $status => $count)
            <span class="badge text-bg-secondary">{{ ucfirst($status) }}: {{ $count }}</span>
        @endforeach
    </p>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Listing</th><th>Price</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($listings as $listing)
                        <tr>
                            <td>
                                <img src="{{ $listing->images->first()?->url }}" class="photo-thumb rounded me-2" alt="">
                                <a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a>
                            </td>
                            <td class="text-nowrap">Rp {{ number_format($listing->price, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($listing->status) }}</td>
                            <td class="text-nowrap text-end">
                                @if ($listing->status != 'sold')
                                    <a href="{{ route('listings.edit', $listing) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    <form action="{{ route('listings.destroy', $listing) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this listing?')">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">You have no listings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
