<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Order $order)
    {
        $this->authorize('complete', $order);

        $validated = $request->validate([
            'rating' => 'required|integer|between:1,5',
            'body' => 'required|string|max:1000',
        ]);

        if ($order->status != 'completed' || $order->review) {
            return back()->with('status', 'You can review a completed order once.');
        }

        $order->review()->create($validated + [
            'seller_id' => $order->seller_id,
            'buyer_id' => $order->buyer_id,
        ]);

        return back()->with('pesan', 'Thank you for your review.');
    }
}
