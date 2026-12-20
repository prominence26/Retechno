<?php

namespace App\Http\Controllers;

use App\Models\DeviceListing;
use App\Models\ListingReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function store(Request $request, DeviceListing $listing)
    {
        $validated = $request->validate([
            'reason' => 'required|in:'.implode(',', array_keys(ListingReport::REASONS)),
            'details' => 'required|string|max:1000',
        ]);

        $report = ListingReport::firstOrCreate(
            ['device_listing_id' => $listing->id, 'reporter_id' => Auth::id()],
            $validated,
        );

        if (! $report->wasRecentlyCreated) {
            return back()->with('status', 'You already reported this listing.');
        }

        return back()->with('pesan', 'Thank you. An admin will check this listing.');
    }
}
