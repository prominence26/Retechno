<?php

namespace App\Services;

use App\Models\DeviceReferenceProfile;

class HardwareValidationService
{
    /**
     * The Validation Engine: compare submitted specs with the reference profile.
     * Returns one message per wrong field. An empty array means the specs are possible.
     */
    public function check(array $specs, DeviceReferenceProfile $profile): array
    {
        $errors = [];

        if (! in_array((int) $specs['ram'], $profile->ram_options)) {
            $errors['ram'] = 'This model only comes with '.implode(', ', $profile->ram_options).' GB of RAM.';
        }

        if (! in_array((int) $specs['storage'], $profile->storage_options)) {
            $errors['storage'] = 'This model only comes with '.implode(', ', $profile->storage_options).' GB of storage.';
        }

        if ($specs['architecture'] !== $profile->architecture) {
            $errors['architecture'] = "The architecture of this model is {$profile->architecture}.";
        }

        return $errors;
    }
}
