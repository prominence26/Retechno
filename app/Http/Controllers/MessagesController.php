<?php
namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\DeviceListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MessagesController
{
    public function open(Request $request, int $listing)
    {
        $product = DeviceListing::publiclyAvailable()->findOrFail($listing);
        abort_if($product->seller_id === $request->user()->id, 403);
        $conversation = Conversation::firstOrCreate(['device_listing_id' => $listing, 'buyer_id' => $request->user()->id], ['seller_id' => $product->seller_id]);
        return redirect('/messages/'.$conversation->id);
    }

    public function index(Request $request, ?Conversation $conversation = null)
    {
        $viewer = $request->user();
        if ($conversation?->exists) Gate::authorize('view', $conversation);
        else $conversation = null;
        $conversations = Conversation::where(fn ($q) => $q->where('buyer_id', $viewer->id)->orWhere('seller_id', $viewer->id))
            ->with(['buyer:id,name', 'seller:id,name', 'listing:id,title', 'latestMessage'])
            ->withCount(['messages as unread' => fn ($q) => $q->where('sender_id', '!=', $viewer->id)->whereNull('read_at')])
            ->latest('updated_at')->limit(80)->get()->map(fn ($row) => [
                'id' => $row->id, 'title' => $row->listing->title, 'status' => $row->status, 'unread' => $row->unread,
                'person' => $row->buyer_id === $viewer->id ? $row->seller->name : $row->buyer->name, 'preview' => $row->latestMessage?->body,
            ]);
        return Inertia::render('Messages', ['threads' => $conversations, 'current' => $conversation ? [
            'id' => $conversation->id, 'title' => $conversation->listing->title, 'status' => $conversation->status,
            'person' => $conversation->buyer_id === $viewer->id ? $conversation->seller->name : $conversation->buyer->name,
        ] : null]);
    }

    public function poll(Request $request, Conversation $conversation)
    {
        Gate::authorize('view', $conversation);
        $id = $request->user()->id;
        $before = $request->integer('before');
        $messages = $conversation->messages()->when($before > 0, fn ($q) => $q->where('id', '<', $before))->latest('id')->limit(51)->get();
        if ($before <= 0) {
            $conversation->messages()->whereIn('id', $messages->pluck('id'))->where('sender_id', '!=', $id)
                ->whereNull('read_at')->update(['read_at' => now()]);
        }
        return response()->json(['status' => $conversation->status, 'older' => $messages->count() > 50,
            'messages' => $messages->take(50)->reverse()->values()->map(fn ($message) => [
                'id' => $message->id, 'body' => $message->body, 'mine' => $message->sender_id === $id,
                'sent_at' => $message->created_at->toIso8601String(),
            ])]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        Gate::authorize('view', $conversation);
        $data = $request->validate(['body' => 'required|string|max:4000']);
        DB::transaction(function () use ($request, $conversation, $data) {
            $thread = Conversation::lockForUpdate()->findOrFail($conversation->id);
            if ($thread->status === 'closed') throw ValidationException::withMessages(['body' => 'This conversation is closed.']);
            $thread->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
            $recipient = $thread->buyer_id === $request->user()->id ? $thread->seller : $thread->buyer;
            $recipient->notify(new \App\Notifications\MarketplaceActivity('New marketplace message', '/messages/'.$thread->id));
            if ($thread->status === 'open') $thread->update(['status' => 'in_progress']);
            else $thread->touch();
        });
        return back();
    }

    public function status(Request $request, Conversation $conversation)
    {
        Gate::authorize('view', $conversation);
        $data = $request->validate(['status' => 'required|in:open,in_progress,closed']);
        $conversation->update($data);
        return back()->with('success', 'Conversation status saved.');
    }
}
