<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceReferenceProfile extends Model
{
    protected $guarded = [];
    protected $hidden = ['serial_pattern'];
    protected $casts = ['ram_options' => 'array', 'storage_options' => 'array', 'configurations' => 'array',
        'mass_kg' => 'decimal:6', 'carbon_kg' => 'decimal:6', 'active' => 'boolean', 'demo' => 'boolean'];
    public function device() { return $this->belongsTo(DeviceModel::class, 'device_model_id'); }
    public function source() { return $this->belongsTo(HardwareReferenceSource::class, 'hardware_reference_source_id'); }
}
