<?php
namespace App\Services;

use App\Models\DeviceModel;
use App\Models\DeviceReferenceProfile;
use Illuminate\Validation\ValidationException;

class HardwareValidationService
{
    public function validate(array $submission, bool $demo = false): DeviceReferenceProfile
    {
        $model = DeviceModel::query()->whereRaw('lower(identifier) = ?', [strtolower(trim($submission['model_identifier']))])
            ->whereHas('brand', fn ($query) => $query->whereRaw('lower(name) = ?', [strtolower(trim($submission['manufacturer']))]))
            ->lockForUpdate()->first();
        if (! $model) $this->reject(['UNKNOWN_DEVICE_MODEL']);

        $profile = $model->profiles()->with('device.brand', 'source')
            ->where('active', true)->where('demo', $demo)->latest('id')->first();
        if (! $profile || ! $profile->source?->verified_on || ! $profile->source?->url
            || $profile->source->demo !== $demo || ! $profile->ram_options || ! $profile->storage_options
            || ! $profile->architecture || ! $profile->serial_pattern
            || bccomp((string) $profile->mass_kg, '0', 6) <= 0 || bccomp((string) $profile->carbon_kg, '0', 6) <= 0
            || SerialRule::match($profile->serial_pattern, '') === false) {
            $this->reject(['REFERENCE_DATA_INCOMPLETE']);
        }

        $issues = [];
        $ram = (int) $submission['ram'];
        $storage = (int) $submission['storage'];
        if ($ram > $profile->max_ram) $issues[] = 'RAM_EXCEEDS_DEVICE_LIMIT';
        elseif (! in_array($ram, $profile->ram_options, true)) $issues[] = 'RAM_NOT_SUPPORTED';
        if (! in_array($storage, $profile->storage_options, true)) $issues[] = 'STORAGE_NOT_SUPPORTED';
        if ($profile->configurations && ! $issues && ! in_array([$ram, $storage], $profile->configurations, true)) {
            $issues[] = 'CONFIGURATION_NOT_SUPPORTED';
        }
        if (SerialRule::match($profile->serial_pattern, trim($submission['serial'])) !== 1) $issues[] = 'INVALID_SERIAL_FORMAT';
        if (strcasecmp(trim($submission['architecture']), $profile->architecture) !== 0) $issues[] = 'ARCHITECTURE_MISMATCH';
        if (filter_var($submission['battery_health'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]) === false) {
            $issues[] = 'INVALID_BATTERY_HEALTH';
        }
        if ($issues) $this->reject($issues);
        return $profile;
    }

    private function reject(array $issues): never
    {
        throw ValidationException::withMessages(['hardware' => implode(' · ', $issues)]);
    }
}
