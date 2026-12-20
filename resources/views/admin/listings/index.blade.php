@extends('layouts.app')

@section('title', 'Moderate listings')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Listings</h1>

    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Listing</th><th>Seller</th><th>Price</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @forelse ($listings as $listing)
                        <tr>
                            <td><a href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a></td>
                            <td>{{ $listing->seller->name }}</td>
                            <td class="text-nowrap">Rp {{ number_format($listing->price, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($listing->status) }}</td>
                            <td class="text-nowrap text-end">
                                @if ($listing->status != 'sold')
                                    <form action="{{ route('admin.listings.update', $listing) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $listing->status == 'hidden' ? 'Show' : 'Hide' }}</button>
                                    </form>
                                    <form action="{{ route('admin.listings.destroy', $listing) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this listing?')">Remove</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No listings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $listings->links() }}</div>
@endsection
