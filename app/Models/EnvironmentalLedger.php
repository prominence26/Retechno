<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnvironmentalLedger extends Model
{
    protected $guarded = [];
    protected $casts = ['reference_snapshot' => 'array', 'waste_kg' => 'decimal:10', 'co2_kg' => 'decimal:10'];
    public function listing() { return $this->belongsTo(DeviceListing::class, 'device_listing_id'); }
}
