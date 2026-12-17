<?php
namespace Database\Seeders;

use App\Models\DeviceCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public const CATEGORIES = ['smartphone' => 'Smartphones', 'laptop' => 'Laptops', 'tablet' => 'Tablets',
        'lcd' => 'LCD', 'battery' => 'Batteries', 'camera' => 'Cameras', 'back-cover' => 'Back Covers', 'other-electronics' => 'Other Electronics'];

    public function run(): void
    {
        foreach (self::CATEGORIES as $slug => $name) DeviceCategory::firstOrCreate(['slug' => $slug], ['name' => $name]);
    }
}
