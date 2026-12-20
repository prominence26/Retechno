<?php

namespace App\Http\Controllers;

use App\Models\DeviceListing;
use Illuminate\Support\Facades\Auth;

class SavedListingController extends Controller
{
    public function index()
    {
        return view('saved-listings.index', [
            'listings' => Auth::user()->savedListings()
                ->available()
                ->with(['images', 'seller', 'deviceModel.referenceProfile'])
                ->get(),
        ]);
    }

    public function store(DeviceListing $listing)
    {
        Auth::user()->savedListings()->syncWithoutDetaching($listing);

        return back()->with('pesan', 'Listing saved.');
    }

    public function destroy(DeviceListing $listing)
    {
        Auth::user()->savedListings()->detach($listing);

        return back()->with('pesan', 'Listing removed from your saved list.');
    }
}
