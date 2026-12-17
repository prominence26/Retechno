<?php
namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class MarketplaceActivity extends Notification
{
    public function __construct(private string $title, private string $path) {}

    public function via(User $recipient): array
    {
        return $recipient->profile?->notifications === false ? [] : ['database'];
    }

    public function toDatabase(User $recipient): array
    {
        return ['title' => $this->title, 'path' => $this->path];
    }
}
