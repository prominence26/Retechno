<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $guarded = [];
    public function listings() { return $this->belongsToMany(DeviceListing::class, 'cart_items'); }
}
