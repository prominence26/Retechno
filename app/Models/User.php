<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    // role is left out on purpose: a crafted form must not be able to set it.
    protected $fillable = ['name', 'username', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(DeviceListing::class, 'seller_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SellerReview::class, 'seller_id');
    }

    public function savedListings(): BelongsToMany
    {
        return $this->belongsToMany(DeviceListing::class, 'saved_listings');
    }

    public function comparedListings(): BelongsToMany
    {
        return $this->belongsToMany(DeviceListing::class, 'product_comparisons');
    }

    public function cartListings(): BelongsToMany
    {
        return $this->belongsToMany(DeviceListing::class, 'cart_items');
    }
}
