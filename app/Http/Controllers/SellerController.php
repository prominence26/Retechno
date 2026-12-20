<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SellerController extends Controller
{
    public function store()
    {
        $user = Auth::user();

        if ($user->role != 'buyer') {
            return redirect()->route('home')->with('status', 'Only buyer accounts can become sellers.');
        }

        $user->role = 'seller';
        $user->save();

        return redirect()->route('listings.create')->with('pesan', 'You are now a seller. Create your first listing.');
    }

    public function show(User $seller)
    {
        abort_if($seller->role != 'seller' || $seller->suspended_at, 404);

        return view('sellers.show', [
            'seller' => $seller,
            'listings' => $seller->listings()
                ->available()
                ->with(['images', 'seller', 'deviceModel.referenceProfile'])
                ->latest('id')
                ->paginate(12),
            'reviews' => $seller->reviews()->with('buyer')->latest('id')->get(),
        ]);
    }
}
