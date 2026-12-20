@extends('layouts.app')

@section('title', 'Compare listings')

@section('content')
    <h1 class="h3">Compare listings</h1>
    <p class="text-muted">Compare up to {{ $maxListings }} listings side by side.</p>

    @if ($listings->isEmpty())
        <div class="card card-body text-center text-muted py-5">Open a listing in the <a href="{{ route('listings.index') }}">marketplace</a> and choose Compare.</div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <tbody>
                        <tr>
                            <td></td>
                            @foreach ($listings as $listing)
                                <td>
                                    <img src="{{ $listing->images->first()?->url }}" class="photo-thumb rounded d-block mb-2" alt="">
                                    <a href="{{ route('listings.show', $listing) }}" class="fw-bold">{{ $listing->title }}</a>
                                </td>
                            @endforeach
                        </tr>
                        <tr><th scope="row">Price</th>@foreach ($listings as $listing)<td class="text-nowrap">Rp {{ number_format($listing->price, 0, ',', '.') }}</td>@endforeach</tr>
                        <tr><th scope="row">Condition</th>@foreach ($listings as $listing)<td>{{ App\Models\DeviceListing::CONDITIONS[$listing->condition] }}</td>@endforeach</tr>
                        <tr><th scope="row">RAM</th>@foreach ($listings as $listing)<td>{{ $listing->ram }} GB</td>@endforeach</tr>
                        <tr><th scope="row">Storage</th>@foreach ($listings as $listing)<td>{{ $listing->storage }} GB</td>@endforeach</tr>
                        <tr><th scope="row">Architecture</th>@foreach ($listings as $listing)<td>{{ $listing->architecture }}</td>@endforeach</tr>
                        <tr><th scope="row">Battery health</th>@foreach ($listings as $listing)<td>{{ $listing->battery_health }}%</td>@endforeach</tr>
                        <tr><th scope="row">E-waste diverted</th>@foreach ($listings as $listing)<td>{{ number_format($listing->waste_kg, 2) }} kg</td>@endforeach</tr>
                        <tr><th scope="row">CO₂e avoided</th>@foreach ($listings as $listing)<td>{{ number_format($listing->co2_kg, 2) }} kg</td>@endforeach</tr>
                        <tr>
                            <td></td>
                            @foreach ($listings as $listing)
                                <td>
                                    <form action="{{ route('comparisons.destroy', $listing) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
