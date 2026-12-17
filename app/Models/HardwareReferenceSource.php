<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HardwareReferenceSource extends Model
{
    protected $guarded = [];
    protected $casts = ['verified_on' => 'date', 'demo' => 'boolean'];
}
