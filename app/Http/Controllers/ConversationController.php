<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\DeviceListing;
use Illuminate\Support\Facades\Auth;

class ConversationController extends Controller
{
    public function index()
    {
        return view('conversations.index', [
            'conversations' => Conversation::where('buyer_id', Auth::id())
                ->orWhere('seller_id', Auth::id())
                ->with(['listing', 'buyer', 'seller'])
                ->latest('updated_at')
                ->paginate(15),
        ]);
    }

    public function store(DeviceListing $listing)
    {
        abort_if($listing->status == 'hidden', 404);

        if ($listing->seller_id == Auth::id()) {
            return back()->with('status', 'This is your own listing.');
        }

        $conversation = Conversation::firstOrCreate(
            ['device_listing_id' => $listing->id, 'buyer_id' => Auth::id()],
            ['seller_id' => $listing->seller_id],
        );

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        return view('conversations.show', [
            'conversation' => $conversation->load(['listing', 'buyer', 'seller']),
            'messages' => $conversation->messages()->with('sender')->oldest('id')->get(),
        ]);
    }
}
