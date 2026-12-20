@extends('layouts.app')

@section('title', $listing->title)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('listings.index') }}">Marketplace</a></li>
            <li class="breadcrumb-item"><a href="{{ route('listings.index', ['category' => $listing->deviceModel->device_category_id]) }}">{{ $listing->deviceModel->category->name }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $listing->title }}</li>
        </ol>
    </nav>

    @if (! $isAvailable)
        <div class="alert alert-info">Buyers cannot see this listing. Status: {{ $listing->status }}.</div>
    @endif

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div id="photos" class="carousel slide carousel-dark" data-bs-interval="false">
                <div class="carousel-inner rounded border">
                    @foreach ($listing->images as $image)
                        <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                            <img src="{{ $image->url }}" class="d-block w-100 photo-card" alt="{{ $listing->title }}, photo {{ $loop->iteration }}">
                        </div>
                    @endforeach
                </div>
                @if ($listing->images->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#photos" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Previous photo</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#photos" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Next photo</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <span class="badge text-bg-success">Specs checked</span>
            <span class="badge text-bg-secondary">{{ App\Models\DeviceListing::CONDITIONS[$listing->condition] }}</span>
            <h1 class="h2 mt-2">{{ $listing->title }}</h1>
            <p class="h3 text-primary">Rp {{ number_format($listing->price, 0, ',', '.') }}</p>
            <p>
                Sold by <a href="{{ route('sellers.show', $listing->seller) }}">{{ $listing->seller->name }}</a>
                @if ($listing->seller->reviews->isNotEmpty())
                    <span class="text-muted">&middot; {{ number_format($listing->seller->reviews->avg('rating'), 1) }} / 5 from {{ $listing->seller->reviews->count() }} {{ Str::plural('review', $listing->seller->reviews->count()) }}</span>
                @endif
            </p>
            <p class="pre-line">{{ $listing->description }}</p>

            <div class="alert alert-success">
                Buying this used keeps about <strong>{{ number_format($listing->waste_kg, 2) }} kg</strong> out of e-waste
                and avoids about <strong>{{ number_format($listing->co2_kg, 2) }} kg CO₂e</strong>.
            </div>

            @if ($isOwner && $listing->status != 'sold')
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('listings.edit', $listing) }}" class="btn btn-primary">Edit</a>
                    <form action="{{ route('listings.destroy', $listing) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Delete this listing?')">Delete</button>
                    </form>
                </div>
            @elseif ($isAvailable && ! $isOwner)
                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('cart-items.store', $listing) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary">Add to cart</button>
                    </form>
                    <form action="{{ route('conversations.store', $listing) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary">Message seller</button>
                    </form>
                    @if ($isSaved)
                        <form action="{{ route('saved-listings.destroy', $listing) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-secondary">Remove from saved</button>
                        </form>
                    @else
                        <form action="{{ route('saved-listings.store', $listing) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary">Save</button>
                        </form>
                    @endif
                    @if ($isCompared)
                        <a href="{{ route('comparisons.index') }}" class="btn btn-outline-secondary">View comparison</a>
                    @else
                        <form action="{{ route('comparisons.store', $listing) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary">Compare</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">Specifications</div>
                <table class="table mb-0">
                    <tbody>
                        <tr><th scope="row">Brand</th><td>{{ $listing->deviceModel->brand }}</td></tr>
                        <tr><th scope="row">Model</th><td>{{ $listing->deviceModel->name }}</td></tr>
                        <tr><th scope="row">RAM</th><td>{{ $listing->ram }} GB</td></tr>
                        <tr><th scope="row">Storage</th><td>{{ $listing->storage }} GB</td></tr>
                        <tr><th scope="row">Architecture</th><td>{{ $listing->architecture }}</td></tr>
                        <tr><th scope="row">Battery health</th><td>{{ $listing->battery_health }}%</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        @auth
            @if (! $isOwner)
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">Report this listing</div>
                        <form action="{{ route('reports.store', $listing) }}" method="POST" class="card-body">
                            @csrf
                            <div class="mb-3">
                                <label for="reason" class="form-label">Reason</label>
                                <select id="reason" name="reason" class="form-select @error('reason') is-invalid @enderror">
                                    @foreach ($reportReasons as $value => $label)
                                        <option value="{{ $value }}" @selected(old('reason') == $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="details" class="form-label">Details</label>
                                <textarea id="details" name="details" rows="3" class="form-control @error('details') is-invalid @enderror">{{ old('details') }}</textarea>
                                @error('details')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-outline-danger">Send report</button>
                        </form>
                    </div>
                </div>
            @endif
        @endauth
    </div>
@endsection
