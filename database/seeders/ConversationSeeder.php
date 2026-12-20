<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\DeviceListing;
use App\Models\User;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        $buyer = User::where('username', 'buyer')->first();
        $listing = DeviceListing::first();

        $conversation = Conversation::create([
            'device_listing_id' => $listing->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $listing->seller_id,
        ]);

        $conversation->messages()->create(['sender_id' => $buyer->id, 'body' => 'Hi! Is the original charger included?']);
        $conversation->messages()->create(['sender_id' => $listing->seller_id, 'body' => 'Hi Ari! Yes, the charger and the box are included.']);
    }
}
