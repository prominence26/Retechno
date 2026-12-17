<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceCategory extends Model
{
    protected $guarded = [];
    protected $casts = ['enabled' => 'boolean'];
}
