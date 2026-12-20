<?php

namespace App\Http\Controllers;

use App\Models\DeviceListing;
use Illuminate\Support\Facades\Auth;

class CartItemController extends Controller
{
    public function index()
    {
        $listings = Auth::user()->cartListings()->with(['images', 'seller'])->get();

        return view('cart-items.index', [
            'listings' => $listings,
            'availableIds' => Auth::user()->cartListings()->available()->pluck('device_listings.id'),
            'total' => $listings->sum('price'),
        ]);
    }

    public function store(DeviceListing $listing)
    {
        if ($listing->seller_id == Auth::id()) {
            return back()->with('status', 'You cannot buy your own listing.');
        }

        if ($listing->status != 'active') {
            return back()->with('status', 'This listing is no longer available.');
        }

        Auth::user()->cartListings()->syncWithoutDetaching($listing);

        return redirect()->route('cart-items.index')->with('pesan', "{$listing->title} was added to your cart.");
    }

    public function destroy(DeviceListing $listing)
    {
        Auth::user()->cartListings()->detach($listing);

        return back()->with('pesan', "{$listing->title} was removed from your cart.");
    }
}
