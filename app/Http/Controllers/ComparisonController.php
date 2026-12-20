<?php

namespace App\Http\Controllers;

use App\Models\DeviceListing;
use Illuminate\Support\Facades\Auth;

class ComparisonController extends Controller
{
    private const MAX_LISTINGS = 4;

    public function index()
    {
        return view('comparisons.index', [
            'listings' => Auth::user()->comparedListings()
                ->available()
                ->with(['images', 'deviceModel.referenceProfile'])
                ->get(),
            'maxListings' => self::MAX_LISTINGS,
        ]);
    }

    public function store(DeviceListing $listing)
    {
        if (Auth::user()->comparedListings()->available()->count() >= self::MAX_LISTINGS) {
            return back()->with('status', 'You can compare up to '.self::MAX_LISTINGS.' listings. Remove one first.');
        }

        Auth::user()->comparedListings()->syncWithoutDetaching($listing);

        return back()->with('pesan', 'Listing added to your comparison.');
    }

    public function destroy(DeviceListing $listing)
    {
        Auth::user()->comparedListings()->detach($listing);

        return back()->with('pesan', 'Listing removed from your comparison.');
    }
}
