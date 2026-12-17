<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['simulated' => 'boolean', 'resolved_at' => 'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
}
