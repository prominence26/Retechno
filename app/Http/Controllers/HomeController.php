<?php

namespace App\Http\Controllers;

use App\Models\DeviceCategory;
use App\Models\DeviceListing;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function welcome()
    {
        return view('welcome', [
            'categories' => DeviceCategory::orderBy('name')->get(),
            'listings' => DeviceListing::available()
                ->with(['images', 'seller', 'deviceModel.referenceProfile'])
                ->latest('id')
                ->take(8)
                ->get(),
        ]);
    }

    public function index()
    {
        $user = Auth::user();

        $orders = Order::where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id)
            ->with('items.listing.deviceModel.referenceProfile')
            ->get();

        // Only completed orders count as real impact.
        $reusedListings = $orders->where('status', 'completed')
            ->flatMap(fn ($order) => $order->items)
            ->map(fn ($item) => $item->listing);

        return view('home', [
            'user' => $user,
            'purchaseCount' => $orders->where('buyer_id', $user->id)->count(),
            'saleCount' => $orders->where('seller_id', $user->id)->count(),
            'wasteKg' => $reusedListings->sum('waste_kg'),
            'co2Kg' => $reusedListings->sum('co2_kg'),
        ]);
    }
}
