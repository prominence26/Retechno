<?php

namespace App\Services;

use App\Models\DeviceListing;

class GreenImpactCalculator
{
    // Share of the device's mass that stays in use instead of becoming e-waste.
    public const DIVERSION_FACTOR = 0.95;

    // Share of the footprint of making a new device that reuse avoids.
    public const CARBON_FACTOR = 0.65;

    public function wasteKg(DeviceListing $listing): float
    {
        $profile = $listing->deviceModel->referenceProfile;

        return $profile->mass_kg * self::DIVERSION_FACTOR;
    }

    public function co2Kg(DeviceListing $listing): float
    {
        $profile = $listing->deviceModel->referenceProfile;

        return $profile->carbon_kg * self::CARBON_FACTOR * ($listing->battery_health / 100);
    }
}
