@extends('layouts.app')

@section('title', 'Environmental impact')

@section('content')
    <h1 class="h3">Environmental impact</h1>
    <p class="text-muted">Estimated from {{ $deviceCount }} devices in completed orders.</p>

    <div class="row g-3 mb-4">
        <div class="col-sm-6"><div class="card card-body"><span class="text-muted small">E-waste diverted</span><span class="h2 mb-0 text-success">{{ number_format($wasteKg, 2) }} kg</span></div></div>
        <div class="col-sm-6"><div class="card card-body"><span class="text-muted small">CO₂e avoided</span><span class="h2 mb-0 text-success">{{ number_format($co2Kg, 2) }} kg</span></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Impact by category</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Category</th><th class="text-end">Devices</th><th class="text-end">E-waste (kg)</th><th class="text-end">CO₂e (kg)</th></tr></thead>
                <tbody>
                    @forelse ($listingsByCategory as $category => $listings)
                        <tr>
                            <td>{{ $category }}</td>
                            <td class="text-end">{{ $listings->count() }}</td>
                            <td class="text-end">{{ number_format($listings->sum('waste_kg'), 2) }}</td>
                            <td class="text-end">{{ number_format($listings->sum('co2_kg'), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No completed orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-body">
        <h2 class="h5">How the estimate works</h2>
        <p><strong>E-waste diverted</strong> = device mass × {{ $diversionFactor }}. Most of the device stays in use instead of being thrown away.</p>
        <p class="mb-0"><strong>CO₂e avoided</strong> = footprint of making the device × {{ $carbonFactor }} × battery health. A reused device replaces part of a new one, and a weaker battery means a shorter second life.</p>
    </div>
@endsection
