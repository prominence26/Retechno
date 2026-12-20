@extends('layouts.app')

@section('title', 'Order #'.$order->id)

@section('content')
    <a href="{{ route($isBuyer ? 'orders.index' : 'orders.sales') }}">Back to orders</a>
    <h1 class="h3 mt-2">Order #{{ $order->id }} <span class="badge text-bg-primary">{{ ucfirst($order->status) }}</span></h1>
    <p class="text-muted">Placed {{ $order->created_at->format('d M Y, H:i') }}. Paid with a simulated payment.</p>

    <div class="row g-4">
        <div class="col-lg-7">
            <ul class="list-group mb-3">
                @foreach ($order->items as $item)
                    <li class="list-group-item d-flex align-items-center gap-3">
                        <img src="{{ $item->listing->images->first()?->url }}" class="photo-thumb rounded" alt="">
                        <span class="flex-grow-1">{{ $item->listing->title }}</span>
                        <span class="text-nowrap">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                    </li>
                @endforeach
                <li class="list-group-item d-flex justify-content-between fw-bold"><span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></li>
            </ul>
        </div>

        <div class="col-lg-5">
            <div class="card card-body mb-3">
                <p class="mb-1"><strong>Buyer:</strong> {{ $order->buyer->name }}</p>
                <p class="mb-1"><strong>Seller:</strong> {{ $order->seller->name }}</p>
                <p class="mb-1"><strong>Ship to:</strong></p>
                <p class="pre-line mb-1">{{ $order->address }}</p>
                @if ($order->courier)
                    <p class="mb-0"><strong>Shipment:</strong> {{ $order->courier }}, {{ $order->tracking_number }}</p>
                @endif
            </div>

            @if (! $isBuyer && $order->status == 'paid')
                <form action="{{ route('orders.ship', $order) }}" method="POST" class="card card-body">
                    @csrf
                    @method('PUT')
                    <h2 class="h5">Ship this order</h2>
                    <div class="mb-3">
                        <label for="courier" class="form-label">Courier</label>
                        <input type="text" id="courier" name="courier" class="form-control @error('courier') is-invalid @enderror" value="{{ old('courier') }}">
                        @error('courier')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="tracking_number" class="form-label">Tracking number</label>
                        <input type="text" id="tracking_number" name="tracking_number" class="form-control @error('tracking_number') is-invalid @enderror" value="{{ old('tracking_number') }}">
                        @error('tracking_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Mark as shipped</button>
                </form>
            @endif

            @if ($isBuyer && $order->status == 'paid')
                <p class="text-muted">Waiting for the seller to ship.</p>
            @endif

            @if ($isBuyer && $order->status == 'shipped')
                <form action="{{ route('orders.complete', $order) }}" method="POST" class="card card-body">
                    @csrf
                    @method('PUT')
                    <p>Did your order arrive?</p>
                    <button type="submit" class="btn btn-primary">Yes, complete the order</button>
                </form>
            @endif

            @if ($order->review)
                <div class="card card-body">
                    <h2 class="h5">Review</h2>
                    <p class="mb-0"><strong>{{ $order->review->rating }} / 5</strong> {{ $order->review->body }}</p>
                </div>
            @elseif ($isBuyer && $order->status == 'completed')
                <form action="{{ route('reviews.store', $order) }}" method="POST" class="card card-body">
                    @csrf
                    <h2 class="h5">Review the seller</h2>
                    <div class="mb-3">
                        <label for="rating" class="form-label">Rating</label>
                        <select id="rating" name="rating" class="form-select @error('rating') is-invalid @enderror">
                            @foreach ([5, 4, 3, 2, 1] as $rating)
                                <option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} / 5</option>
                            @endforeach
                        </select>
                        @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="body" class="form-label">Review</label>
                        <textarea id="body" name="body" rows="3" class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary">Send review</button>
                </form>
            @endif
        </div>
    </div>
@endsection
