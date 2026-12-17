<?php
namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return ! $user->suspended_at && ($user->id === $order->buyer_id || $order->items()->where('seller_id', $user->id)->exists());
    }
}
