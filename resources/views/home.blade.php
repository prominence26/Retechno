@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h3 mb-4">Hello, {{ $user->name }}</h1>

    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Orders bought</span><span class="h3 mb-0">{{ $purchaseCount }}</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Orders sold</span><span class="h3 mb-0">{{ $saleCount }}</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">E-waste diverted</span><span class="h3 mb-0 text-success">{{ number_format($wasteKg, 2) }} kg</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">CO₂e avoided</span><span class="h3 mb-0 text-success">{{ number_format($co2Kg, 2) }} kg</span></div></div>
    </div>
    <p class="small text-muted">Impact counts devices from your completed orders, bought or sold. <a href="{{ route('impacts.index') }}">How is this calculated?</a></p>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card card-body h-100 align-items-start">
                <h2 class="h5">Buying</h2>
                <p>Find a device or spare part, or check on an order.</p>
                <div>
                    <a href="{{ route('listings.index') }}" class="btn btn-primary">Browse marketplace</a>
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-primary">My orders</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-body h-100 align-items-start">
                @if ($user->role == 'seller')
                    <h2 class="h5">Selling</h2>
                    <p>Manage your listings and ship what you sold.</p>
                    <div>
                        <a href="{{ route('listings.mine') }}" class="btn btn-primary">My listings</a>
                        <a href="{{ route('orders.sales') }}" class="btn btn-outline-primary">Sales orders</a>
                    </div>
                @elseif ($user->role == 'buyer')
                    <h2 class="h5">Have something to sell?</h2>
                    <p>Turn your account into a seller account. You can still buy.</p>
                    <form action="{{ route('sellers.store') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary">Become a seller</button>
                    </form>
                @else
                    <h2 class="h5">Administration</h2>
                    <p>Manage users, listings, categories and reference profiles.</p>
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">Open admin</a>
                @endif
            </div>
        </div>
    </div>
@endsection
