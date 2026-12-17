<?php
namespace App\Policies;

use App\Models\DeviceListing;
use App\Models\User;

class DeviceListingPolicy
{
    public function update(User $user, DeviceListing $listing): bool
    {
        return $user->role === 'seller' && $user->id === $listing->seller_id && ! $user->suspended_at;
    }

    public function delete(User $user, DeviceListing $listing): bool
    {
        return $this->update($user, $listing);
    }

    public function moderate(User $user, DeviceListing $listing): bool
    {
        return $user->role === 'admin' && ! $user->suspended_at;
    }
}
