<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Parents first: a listing needs a seller and a device model, an order needs a listing.
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DeviceCategorySeeder::class,
            DeviceModelSeeder::class,
            DeviceListingSeeder::class,
            ConversationSeeder::class,
            OrderSeeder::class,
            ListingReportSeeder::class,
        ]);
    }
}
