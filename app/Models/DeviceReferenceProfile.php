<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceReferenceProfile extends Model
{
    protected $fillable = [
        'device_model_id',
        'ram_options',
        'storage_options',
        'architecture',
        'mass_kg',
        'carbon_kg',
    ];

    public const ARCHITECTURES = ['ARM64', 'x86-64', 'None'];

    protected $casts = [
        'ram_options' => 'array',
        'storage_options' => 'array',
    ];

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }
}
