<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceListing;

class ListingController extends Controller
{
    public function index()
    {
        return view('admin.listings.index', [
            'listings' => DeviceListing::with('seller')->latest('id')->paginate(20),
        ]);
    }

    // Hides an active listing, or shows a hidden one again.
    public function update(DeviceListing $listing)
    {
        if ($listing->status == 'sold') {
            return back()->with('status', 'A sold listing cannot be hidden.');
        }

        $listing->update(['status' => $listing->status == 'hidden' ? 'active' : 'hidden']);

        return back()->with('pesan', "{$listing->title} is now {$listing->status}.");
    }

    public function destroy(DeviceListing $listing)
    {
        if ($listing->status == 'sold') {
            return back()->with('status', 'A sold listing cannot be removed.');
        }

        $listing->delete();

        return back()->with('pesan', "{$listing->title} was removed.");
    }
}
