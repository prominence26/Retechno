<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Services\GreenImpactCalculator;

class ImpactController extends Controller
{
    public function index()
    {
        // Only completed orders count as real impact.
        $listings = OrderItem::whereHas('order', fn ($order) => $order->where('status', 'completed'))
            ->with(['listing.deviceModel.referenceProfile', 'listing.deviceModel.category'])
            ->get()
            ->map(fn ($item) => $item->listing);

        return view('impacts.index', [
            'deviceCount' => $listings->count(),
            'wasteKg' => $listings->sum('waste_kg'),
            'co2Kg' => $listings->sum('co2_kg'),
            'listingsByCategory' => $listings->groupBy(fn ($listing) => $listing->deviceModel->category->name),
            'diversionFactor' => GreenImpactCalculator::DIVERSION_FACTOR,
            'carbonFactor' => GreenImpactCalculator::CARBON_FACTOR,
        ]);
    }
}
