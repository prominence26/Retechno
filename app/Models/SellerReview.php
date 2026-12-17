<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerReview extends Model
{
    protected $guarded = [];
    public function buyer() { return $this->belongsTo(User::class, 'buyer_id'); }
    public function item() { return $this->belongsTo(OrderItem::class, 'order_item_id'); }
}
