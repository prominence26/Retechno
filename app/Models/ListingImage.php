<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingImage extends Model
{
    protected $guarded = [];
    public $timestamps = false;
    public function getUrlAttribute(): string
    {
        return str_starts_with($this->path, 'demo/') ? '/images/'.$this->path : '/listing-images/'.$this->id;
    }
    public function listing() { return $this->belongsTo(DeviceListing::class, 'device_listing_id'); }
}
