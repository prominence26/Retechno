<?php

namespace Database\Seeders;

use App\Models\DeviceListing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $buyers = User::where('role', 'buyer')->get();

        // The last listings become sales, so the first ones stay on the marketplace.
        $listings = DeviceListing::latest('id')->take(8)->get();

        foreach ($listings as $i => $listing) {
            $status = ['completed', 'completed', 'shipped', 'paid'][$i % 4];
            $buyer = $buyers[$i % $buyers->count()];

            $order = Order::create([
                'buyer_id' => $buyer->id,
                'seller_id' => $listing->seller_id,
                'status' => $status,
                'total' => $listing->price,
                'address' => fake()->address(),
                'courier' => $status == 'paid' ? null : 'JNE',
                'tracking_number' => $status == 'paid' ? null : fake()->numerify('JNE########'),
                'completed_at' => $status == 'completed' ? now() : null,
            ]);

            $order->items()->create(['device_listing_id' => $listing->id, 'price' => $listing->price]);
            $listing->update(['status' => 'sold']);

            if ($status == 'completed') {
                $order->review()->create([
                    'seller_id' => $order->seller_id,
                    'buyer_id' => $order->buyer_id,
                    'rating' => fake()->numberBetween(4, 5),
                    'body' => fake()->randomElement(['Exactly as described.', 'Fast shipping, works well.', 'Friendly seller, good condition.']),
                ]);
            }
        }
    }
}
