<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingReport extends Model
{
    protected $guarded = [];
    public function listing() { return $this->belongsTo(DeviceListing::class, 'device_listing_id')->withTrashed(); }
}
