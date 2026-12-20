<?php

namespace Database\Seeders;

use App\Models\DeviceListing;
use App\Models\ListingReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class ListingReportSeeder extends Seeder
{
    public function run(): void
    {
        ListingReport::create([
            'device_listing_id' => DeviceListing::where('status', 'active')->latest('id')->value('id'),
            'reporter_id' => User::where('username', 'buyer')->value('id'),
            'reason' => 'description',
            'details' => 'The description says "like new", but the photo shows scratches.',
        ]);
    }
}
