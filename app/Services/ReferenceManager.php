<?php
namespace App\Services;

use App\Models\AuditLog;
use App\Models\DeviceBrand;
use App\Models\DeviceModel;
use App\Models\DeviceReferenceProfile;
use App\Models\HardwareReferenceSource;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReferenceManager
{
    public const COLUMNS = ['manufacturer', 'model', 'identifier', 'category', 'max_ram', 'ram_options',
        'storage_options', 'configurations', 'architecture', 'serial_pattern', 'mass_kg', 'carbon_kg', 'source_url', 'verified_on'];

    public function validate(array $input): array
    {
        $rules = [
            'manufacturer' => 'required|string|max:100', 'model' => 'required|string|max:120',
            'identifier' => 'required|regex:/^[A-Za-z0-9_.-]{1,120}$/D', 'category' => 'required|exists:device_categories,slug',
            'max_ram' => 'required|integer|between:0,16384', 'ram_options' => ['required', 'string', 'max:300', 'regex:/^\d+(?:\|\d+)*$/D'],
            'storage_options' => ['required', 'string', 'max:400', 'regex:/^\d+(?:\|\d+)*$/D'],
            'configurations' => ['nullable', 'string', 'max:1200', 'regex:/^\d+:\d+(?:\|\d+:\d+)*$/D'],
            'architecture' => 'required|string|max:60', 'serial_pattern' => ['bail', 'required', 'string', 'max:220',
                function (string $key, mixed $value, Closure $fail) {
                    if (SerialRule::match($value, '') !== 0) $fail('Enter a valid device-family pattern that cannot match an empty serial.');
                }],
            'mass_kg' => 'required|decimal:0,6|gt:0|lt:1000000', 'carbon_kg' => 'required|decimal:0,6|gt:0|lt:1000000',
            'source_url' => 'required|url:https|max:2048', 'verified_on' => 'required|date_format:Y-m-d|before_or_equal:today',
        ];
        $data = Validator::make(array_map(fn ($value) => is_string($value) ? trim($value) : $value, $input), $rules)->validate();
        $data['ram_options'] = array_values(array_unique(array_map('intval', explode('|', $data['ram_options']))));
        $data['storage_options'] = array_values(array_unique(array_map('intval', explode('|', $data['storage_options']))));
        if (max($data['ram_options']) !== (int) $data['max_ram'] || max($data['storage_options']) > 1048576) {
            throw ValidationException::withMessages(['ram_options' => 'RAM maximum must match the supported options. Storage cannot exceed 1048576 GB.']);
        }
        $data['configurations'] = ! empty($data['configurations']) ? array_map(fn ($pair) => array_map('intval', explode(':', $pair)),
            explode('|', $data['configurations'])) : null;
        foreach ($data['configurations'] ?? [] as [$ram, $storage]) {
            if (! in_array($ram, $data['ram_options'], true) || ! in_array($storage, $data['storage_options'], true)) {
                throw ValidationException::withMessages(['configurations' => 'Every configuration must use a listed RAM and storage option.']);
            }
        }
        return $data;
    }

    public function save(User $admin, array $data): DeviceReferenceProfile
    {
        return DB::transaction(function () use ($admin, $data) {
            $brand = DeviceBrand::firstOrCreate(['name' => $data['manufacturer']]);
            $model = DeviceModel::firstOrCreate(['identifier' => strtolower($data['identifier'])], [
                'device_brand_id' => $brand->id, 'device_category_id' => DB::table('device_categories')->where('slug', $data['category'])->value('id'),
                'name' => $data['model'],
            ]);
            $model = DeviceModel::lockForUpdate()->findOrFail($model->id);
            if ($model->device_brand_id !== $brand->id || $model->name !== $data['model'] || $model->category->slug !== $data['category']) {
                throw ValidationException::withMessages(['identifier' => 'Model identifier already belongs to a different brand, model, or category.']);
            }
            $source = HardwareReferenceSource::create(['url' => $data['source_url'], 'verified_on' => $data['verified_on'], 'reviewer_id' => $admin->id]);
            $model->profiles()->where('demo', false)->update(['active' => false]);
            $profile = $model->profiles()->create([...collect($data)->only('max_ram', 'ram_options', 'storage_options', 'configurations',
                'architecture', 'serial_pattern', 'mass_kg', 'carbon_kg')->all(), 'hardware_reference_source_id' => $source->id]);
            AuditLog::record($admin, 'reference.published', $profile);
            return $profile;
        });
    }

    public function preview(UploadedFile $file): array
    {
        if (! mb_check_encoding($file->get() ?: '', 'UTF-8')) {
            throw ValidationException::withMessages(['csv' => 'The reference CSV must use UTF-8 encoding.']);
        }
        $handle = fopen($file->getRealPath(), 'rb');
        if (! $handle) throw ValidationException::withMessages(['csv' => 'The uploaded file could not be read.']);
        try {
            $header = fgetcsv($handle, 0, ',', '"', '');
            if ($header) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0] ?? '');
            if ($header !== self::COLUMNS) throw ValidationException::withMessages(['csv' => 'CSV headers must match the template.']);
            $rows = [];
            $line = 1;
            $seen = [];
            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $line++;
                if ($values === [null]) continue;
                if ($line > 101) throw ValidationException::withMessages(['csv' => 'Import up to 100 rows at a time.']);
                if (count($values) !== count($header)) {
                    $rows[] = ['line' => $line, 'errors' => ['Column count does not match the header.']];
                    continue;
                }
                $row = array_combine($header, $values);
                try {
                    $row = $this->validate($row);
                    $identifier = strtolower($row['identifier']);
                    $existing = DeviceModel::with('brand', 'category')->where('identifier', $identifier)->first();
                    if (isset($seen[$identifier]) || ($existing && ($existing->name !== $row['model']
                        || $existing->brand->name !== $row['manufacturer'] || $existing->category->slug !== $row['category']))) {
                        throw ValidationException::withMessages(['identifier' => 'Identifier conflicts with this CSV or an existing model.']);
                    }
                    $seen[$identifier] = true;
                    $rows[] = ['line' => $line, 'data' => $row, 'errors' => []];
                } catch (ValidationException $error) {
                    $rows[] = ['line' => $line, 'errors' => collect($error->errors())->flatten()->all()];
                }
            }
            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
