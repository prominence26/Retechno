<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceModel extends Model
{
    protected $guarded = [];
    public function brand() { return $this->belongsTo(DeviceBrand::class, 'device_brand_id'); }
    public function category() { return $this->belongsTo(DeviceCategory::class, 'device_category_id'); }
    public function profiles() { return $this->hasMany(DeviceReferenceProfile::class); }
}
