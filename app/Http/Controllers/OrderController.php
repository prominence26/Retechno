<?php

namespace App\Http\Controllers;

use App\Models\DeviceListing;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        return view('orders.index', [
            'title' => 'My orders',
            'orders' => Auth::user()->purchases()->with('items.listing')->latest('id')->paginate(10),
        ]);
    }

    public function sales()
    {
        return view('orders.index', [
            'title' => 'Sales orders',
            'orders' => Auth::user()->sales()->with('items.listing')->latest('id')->paginate(10),
        ]);
    }

    public function create()
    {
        $listings = Auth::user()->cartListings()->available()->with('seller')->get();

        if ($listings->isEmpty()) {
            return redirect()->route('cart-items.index')->with('status', 'Add an available listing to your cart first.');
        }

        return view('orders.create', [
            'listingsBySeller' => $listings->groupBy('seller_id'),
            'total' => $listings->sum('price'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'address' => 'required|string|min:12|max:500',
        ]);

        $buyer = Auth::user();

        // All or nothing: if one step fails, no order is saved and no listing is marked as sold.
        $orderPlaced = DB::transaction(function () use ($buyer, $validated) {
            $cartIds = $buyer->cartListings()->pluck('device_listings.id');

            // The lock makes a second buyer wait here, so one device cannot be sold twice.
            $listings = DeviceListing::available()->whereIn('id', $cartIds)->lockForUpdate()->get();

            if ($listings->isEmpty() || $listings->count() < $cartIds->count()) {
                return false;
            }

            // Each seller ships their own items, so each seller gets their own order.
            foreach ($listings->groupBy('seller_id') as $sellerId => $sellerListings) {
                $order = Order::create([
                    'buyer_id' => $buyer->id,
                    'seller_id' => $sellerId,
                    'status' => 'paid',
                    'total' => $sellerListings->sum('price'),
                    'address' => $validated['address'],
                ]);

                foreach ($sellerListings as $listing) {
                    $order->items()->create(['device_listing_id' => $listing->id, 'price' => $listing->price]);
                    $listing->update(['status' => 'sold']);
                }
            }

            $buyer->cartListings()->detach();

            return true;
        });

        if (! $orderPlaced) {
            return redirect()->route('cart-items.index')
                ->with('status', 'An item in your cart is no longer available. Remove it, then check out again.');
        }

        return redirect()->route('orders.index')->with('pesan', 'Simulated payment received. Your order is placed.');
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);

        return view('orders.show', [
            'order' => $order->load(['items.listing.images', 'buyer', 'seller', 'review']),
            'isBuyer' => $order->buyer_id == Auth::id(),
        ]);
    }

    public function ship(Request $request, Order $order)
    {
        $this->authorize('ship', $order);

        $validated = $request->validate([
            'courier' => 'required|string|max:100',
            'tracking_number' => 'required|string|max:100',
        ]);

        if ($order->status != 'paid') {
            return back()->with('status', 'This order was already shipped.');
        }

        $order->update($validated + ['status' => 'shipped']);

        return back()->with('pesan', 'Order marked as shipped.');
    }

    public function complete(Order $order)
    {
        $this->authorize('complete', $order);

        if ($order->status != 'shipped') {
            return back()->with('status', 'Only a shipped order can be completed.');
        }

        $order->update(['status' => 'completed', 'completed_at' => now()]);

        return back()->with('pesan', 'Order completed. You can now review the seller.');
    }
}
