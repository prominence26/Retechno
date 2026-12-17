<?php
namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $fillable = ['name', 'username', 'email', 'password', 'phone'];
    protected $hidden = ['password', 'remember_token', 'phone'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'phone_verified_at' => 'datetime',
            'suspended_at' => 'datetime', 'password' => 'hashed', 'demo' => 'boolean'];
    }

    public function profile() { return $this->hasOne(UserProfile::class); }
    public function listings() { return $this->hasMany(DeviceListing::class, 'seller_id'); }
    public function reviews() { return $this->hasMany(SellerReview::class, 'seller_id'); }
    public function cart() { return $this->hasOne(Cart::class); }
    public function wallet() { return $this->hasOne(WalletAccount::class); }
    public function favorites() { return $this->belongsToMany(DeviceListing::class, 'saved_listings')->withTimestamps(); }
    public function comparisons() { return $this->belongsToMany(DeviceListing::class, 'product_comparisons')->withTimestamps(); }
}
