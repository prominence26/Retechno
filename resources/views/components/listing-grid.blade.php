@if ($listings->isEmpty())
    <div class="card card-body text-center text-muted py-5">{{ $emptyText }}</div>
@else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        @foreach ($listings as $listing)
            @include('components.listing-card')
        @endforeach
    </div>
@endif
