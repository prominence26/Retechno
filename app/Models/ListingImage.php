<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingImage extends Model
{
    protected $fillable = ['device_listing_id', 'path'];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(DeviceListing::class, 'device_listing_id');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }
}
