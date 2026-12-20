<?php

namespace Database\Seeders;

use App\Models\DeviceCategory;
use App\Models\DeviceModel;
use Illuminate\Database\Seeder;

class DeviceModelSeeder extends Seeder
{
    public function run(): void
    {
        // category, brand, model, RAM options, storage options, architecture, mass (kg), production footprint (kg CO2e)
        // The brands and numbers are made up for the demo.
        $models = [
            ['Smartphones', 'Orbit', 'Phone Pro', [8, 12], [128, 256], 'ARM64', 0.210, 61],
            ['Smartphones', 'Orbit', 'Phone Lite', [4, 6], [64, 128], 'ARM64', 0.180, 48],
            ['Laptops', 'Astra', 'AstraBook Air 13', [8, 16], [256, 512], 'ARM64', 1.280, 155],
            ['Laptops', 'Nusa', 'WorkBook 14', [8, 16, 32], [256, 512, 1024], 'x86-64', 1.650, 210],
            ['Tablets', 'Slate', 'SlatePad Mini 8', [4, 6], [64, 128], 'ARM64', 0.340, 54],
            ['Displays', 'Orbit', 'OLED Display 6', [0], [0], 'None', 0.080, 9],
            ['Batteries', 'VoltCell', 'Battery V5', [0], [0], 'None', 0.060, 6],
            ['Cameras', 'Optix', 'Dual Camera 12', [0], [0], 'None', 0.020, 4],
            ['Back Covers', 'Orbit', 'Pro Back Cover', [0], [0], 'None', 0.030, 3],
            ['Other Electronics', 'CircuitLab', 'Logic Board X', [4], [64], 'ARM64', 0.150, 14],
        ];

        foreach ($models as [$category, $brand, $name, $ram, $storage, $architecture, $mass, $carbon]) {
            $deviceModel = DeviceModel::create([
                'device_category_id' => DeviceCategory::where('name', $category)->value('id'),
                'brand' => $brand,
                'name' => $name,
            ]);

            $deviceModel->referenceProfile()->create([
                'ram_options' => $ram,
                'storage_options' => $storage,
                'architecture' => $architecture,
                'mass_kg' => $mass,
                'carbon_kg' => $carbon,
            ]);
        }
    }
}
