<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = [];
    public $timestamps = false;
    protected $casts = ['completed_at' => 'datetime'];
    public function order() { return $this->belongsTo(Order::class); }
    public function listing() { return $this->belongsTo(DeviceListing::class, 'device_listing_id'); }
    public function shipment() { return $this->hasOne(Shipment::class); }
    public function review() { return $this->hasOne(SellerReview::class); }
}
