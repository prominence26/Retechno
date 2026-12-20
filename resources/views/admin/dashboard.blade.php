@extends('layouts.app')

@section('title', 'Admin dashboard')

@section('content')
    @include('admin.menu')
    <h1 class="h3 mb-3">Admin dashboard</h1>

    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Users</span><span class="h3 mb-0">{{ $userCount }}</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Listings</span><span class="h3 mb-0">{{ $listingCount }}</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Order value (simulated)</span><span class="h5 mb-0">Rp {{ number_format($orderTotal, 0, ',', '.') }}</span></div></div>
        <div class="col"><div class="card card-body h-100"><span class="text-muted small">Open reports</span><span class="h3 mb-0">{{ $openReportCount }}</span></div></div>
    </div>

    <div class="row row-cols-1 row-cols-md-2 g-3">
        @foreach (['Users by role' => $usersByRole, 'Listings by status' => $listingsByStatus, 'Listings by category' => $listingsByCategory, 'Orders by status' => $ordersByStatus] as $heading => $counts)
            <div class="col">
                <div class="card h-100">
                    <div class="card-header">{{ $heading }}</div>
                    <ul class="list-group list-group-flush">
                        @forelse ($counts as $name => $count)
                            <li class="list-group-item d-flex justify-content-between">{{ ucfirst($name) }} <span class="badge text-bg-primary">{{ $count }}</span></li>
                        @empty
                            <li class="list-group-item text-muted">Nothing yet.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endforeach
    </div>
@endsection
