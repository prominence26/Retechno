<?php
namespace App\Services;

use App\Models\DeviceReferenceProfile;

class GreenImpactCalculator
{
    public const VERSION = 'retecho-v1';
    public const DIVERSION_FACTOR = '0.95';
    public const CARBON_FACTOR = '0.65';

    public function calculate(DeviceReferenceProfile $profile, int $batteryHealth): array
    {
        if ($batteryHealth < 0 || $batteryHealth > 100) {
            throw new \InvalidArgumentException('Battery health must be between 0 and 100.');
        }
        $healthRatio = bcdiv((string) $batteryHealth, '100', 2);
        return [
            'waste_kg' => bcmul($profile->mass_kg, self::DIVERSION_FACTOR, 10),
            'co2_kg' => bcmul(bcmul($profile->carbon_kg, self::CARBON_FACTOR, 8), $healthRatio, 10),
            'formula_version' => self::VERSION,
            'reference_snapshot' => [
                'profile_id' => $profile->id, 'model_identifier' => $profile->device?->identifier,
                'source_url' => $profile->source?->url, 'source_verified_on' => $profile->source?->verified_on?->toDateString(),
                'mass_kg' => $profile->mass_kg, 'production_co2_kg' => $profile->carbon_kg,
                'diversion_factor' => self::DIVERSION_FACTOR, 'carbon_factor' => self::CARBON_FACTOR,
                'battery_health' => $batteryHealth, 'battery_degradation' => bcsub('1.00', $healthRatio, 2),
                'demo' => $profile->demo,
            ],
        ];
    }
}
