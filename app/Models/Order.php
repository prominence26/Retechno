<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];
    protected $hidden = ['destination'];
    protected $casts = ['destination' => 'encrypted', 'reservation_expires_at' => 'datetime'];
    public function items() { return $this->hasMany(OrderItem::class); }
    public function payment() { return $this->hasOne(Payment::class); }
}
