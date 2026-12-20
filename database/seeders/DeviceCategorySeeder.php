<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use Illuminate\Database\Seeder;

class DeviceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Smartphones', 'Laptops', 'Tablets', 'Displays', 'Batteries', 'Cameras', 'Back Covers', 'Other Electronics'];

        foreach ($names as $name) {
            DeviceCategory::create(['name' => $name]);
        }
    }
}
