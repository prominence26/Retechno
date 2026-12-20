@extends('layouts.app')

@section('title', 'Messages')

@section('content')
    <h1 class="h3 mb-3">Messages</h1>

    <div class="list-group">
        @forelse ($conversations as $conversation)
            <a href="{{ route('conversations.show', $conversation) }}" class="list-group-item list-group-item-action">
                <div class="d-flex justify-content-between">
                    <strong>{{ $conversation->buyer_id == Auth::id() ? $conversation->seller->name : $conversation->buyer->name }}</strong>
                    <span class="small text-muted">{{ $conversation->updated_at->diffForHumans() }}</span>
                </div>
                {{ $conversation->listing->title }}
            </a>
        @empty
            <div class="list-group-item text-center text-muted py-5">No messages yet. Open a listing and choose Message seller.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $conversations->links() }}</div>
@endsection
