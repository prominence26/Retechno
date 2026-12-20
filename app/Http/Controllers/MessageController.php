<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function store(Request $request, Conversation $conversation)
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate(['body' => 'required|string|max:2000'], [], ['body' => 'message']);

        $conversation->messages()->create($validated + ['sender_id' => Auth::id()]);
        $conversation->touch(); // moves the conversation to the top of the list

        return redirect()->route('conversations.show', $conversation)->with('pesan', 'Message sent.');
    }
}
