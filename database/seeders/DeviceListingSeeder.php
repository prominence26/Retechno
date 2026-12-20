<?php

namespace Database\Seeders;

use App\Models\DeviceListing;
use App\Models\DeviceModel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class DeviceListingSeeder extends Seeder
{
    private const PRICES = [
        'Smartphones' => 3500000,
        'Laptops' => 6500000,
        'Tablets' => 2400000,
        'Displays' => 680000,
        'Batteries' => 245000,
        'Cameras' => 385000,
        'Back Covers' => 159000,
        'Other Electronics' => 180000,
    ];

    public function run(): void
    {
        $this->copyPhotos();

        $deviceModels = DeviceModel::with(['category', 'referenceProfile'])->get();
        $sellers = User::where('role', 'seller')->get();

        for ($i = 0; $i < 24; $i++) {
            $deviceModel = $deviceModels[$i % $deviceModels->count()];
            $profile = $deviceModel->referenceProfile;
            $category = $deviceModel->category->name;

            $listing = DeviceListing::create([
                'seller_id' => $sellers[$i % 2]->id,
                'device_model_id' => $deviceModel->id,
                'title' => "{$deviceModel->brand} {$deviceModel->name}",
                'description' => 'Tested and cleaned. '.fake()->randomElement([
                    'Light signs of use, everything works.',
                    'Upgraded to a newer one, so this needs a new owner.',
                    'Spare from our repair bench, ready to install.',
                ]),
                'condition' => fake()->randomElement(array_keys(DeviceListing::CONDITIONS)),
                'price' => self::PRICES[$category] + fake()->numberBetween(-10, 10) * 5000,
                'ram' => fake()->randomElement($profile->ram_options),
                'storage' => fake()->randomElement($profile->storage_options),
                'architecture' => $profile->architecture,
                'battery_health' => fake()->numberBetween(75, 100),
            ]);

            $listing->images()->create(['path' => 'listings/demo/'.str($category)->slug().'.jpg']);
        }
    }

    // The live site gets the same files at the same paths from Dockerfile.vercel.
    private function copyPhotos(): void
    {
        foreach (File::files(database_path('seeders/images')) as $file) {
            Storage::disk('public')->put('listings/demo/'.$file->getFilename(), $file->getContents());
        }
    }
}
