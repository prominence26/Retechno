<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeviceModel extends Model
{
    protected $fillable = ['device_category_id', 'brand', 'name'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(DeviceCategory::class, 'device_category_id');
    }

    public function referenceProfile(): HasOne
    {
        return $this->hasOne(DeviceReferenceProfile::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(DeviceListing::class);
    }
}
