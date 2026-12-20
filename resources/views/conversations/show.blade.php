@extends('layouts.app')

@section('title', 'Conversation')

@section('content')
    <a href="{{ route('conversations.index') }}">Back to messages</a>
    <h1 class="h3 mt-2">{{ $conversation->buyer_id == Auth::id() ? $conversation->seller->name : $conversation->buyer->name }}</h1>
    <p class="text-muted">About {{ $conversation->listing->title }}</p>

    <div class="card mb-3">
        <div class="card-body">
            @forelse ($messages as $message)
                <div class="d-flex mb-3 {{ $message->sender_id == Auth::id() ? 'justify-content-end' : '' }}">
                    <div class="rounded p-2 px-3 {{ $message->sender_id == Auth::id() ? 'bg-primary text-white' : 'bg-light border' }}">
                        <div class="pre-line text-break">{{ $message->body }}</div>
                        <div class="small opacity-75">{{ $message->sender->name }}, {{ $message->created_at->format('d M H:i') }}</div>
                    </div>
                </div>
            @empty
                <p class="text-center text-muted mb-0">Write the first message about this listing.</p>
            @endforelse
        </div>
    </div>

    <form action="{{ route('messages.store', $conversation) }}" method="POST">
        @csrf
        <label for="body" class="form-label">Your message</label>
        <textarea id="body" name="body" rows="3" class="form-control mb-2 @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
        @error('body')<div class="invalid-feedback mb-2">{{ $message }}</div>@enderror
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
@endsection
