<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceListing;
use App\Models\ListingReport;
use App\Models\Order;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $users = User::all();
        $orders = Order::all();
        $listings = DeviceListing::with('deviceModel.category')->get();

        return view('admin.dashboard', [
            'userCount' => $users->count(),
            'usersByRole' => $users->countBy('role'),
            'listingCount' => $listings->count(),
            'listingsByStatus' => $listings->countBy('status'),
            'listingsByCategory' => $listings->countBy(fn ($listing) => $listing->deviceModel->category->name)->sortDesc(),
            'ordersByStatus' => $orders->countBy('status'),
            'orderTotal' => $orders->sum('total'),
            'openReportCount' => ListingReport::where('status', 'open')->count(),
        ]);
    }
}
