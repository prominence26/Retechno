<?php

namespace App\Policies;

use App\Models\DeviceListing;
use App\Models\User;

class DeviceListingPolicy
{
    // Sellers manage only their own listings, and a sold listing can no longer change.
    public function update(User $user, DeviceListing $listing): bool
    {
        return $user->id === $listing->seller_id && $listing->status !== 'sold';
    }

    public function delete(User $user, DeviceListing $listing): bool
    {
        return $this->update($user, $listing);
    }
}
