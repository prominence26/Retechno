@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <h1 class="h3 mb-3">Checkout</h1>

    <div class="row g-4">
        <div class="col-lg-6">
            @foreach ($listingsBySeller as $sellerListings)
                <div class="card mb-3">
                    <div class="card-header">Order from {{ $sellerListings->first()->seller->name }}</div>
                    <ul class="list-group list-group-flush">
                        @foreach ($sellerListings as $listing)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $listing->title }}</span>
                                <span class="text-nowrap">Rp {{ number_format($listing->price, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
            <p class="h5">Total: Rp {{ number_format($total, 0, ',', '.') }}</p>
        </div>

        <div class="col-lg-6">
            <form action="{{ route('orders.store') }}" method="POST" class="card card-body">
                @csrf
                <div class="mb-3">
                    <label for="address" class="form-label">Shipping address</label>
                    <textarea id="address" name="address" rows="4" class="form-control @error('address') is-invalid @enderror" placeholder="Street, city, province, postcode">{{ old('address') }}</textarea>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="alert alert-info">This is a simulated payment. No real money is charged.</div>
                <button type="submit" class="btn btn-primary">Pay (simulated) and place order</button>
            </form>
        </div>
    </div>
@endsection
