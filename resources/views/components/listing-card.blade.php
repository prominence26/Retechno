<div class="col">
    <div class="card h-100">
        <img src="{{ $listing->images->first()?->url }}" class="card-img-top photo-card" alt="{{ $listing->title }}" loading="lazy">
        <div class="card-body d-flex flex-column">
            <h3 class="h6 card-title">
                <a href="{{ route('listings.show', $listing) }}" class="stretched-link text-decoration-none text-body">{{ $listing->title }}</a>
            </h3>
            <p class="fw-bold mb-1">Rp {{ number_format($listing->price, 0, ',', '.') }}</p>
            <p class="small text-muted mb-2">{{ App\Models\DeviceListing::CONDITIONS[$listing->condition] }} &middot; {{ $listing->seller->name }}</p>
            <p class="small text-success mt-auto mb-0">Avoids {{ number_format($listing->co2_kg, 2) }} kg CO₂e</p>
        </div>
    </div>
</div>
