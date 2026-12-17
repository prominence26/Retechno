<?php
namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return ! $user->suspended_at && in_array($user->id, [$conversation->buyer_id, $conversation->seller_id], true);
    }
}
