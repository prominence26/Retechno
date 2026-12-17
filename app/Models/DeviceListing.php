<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceListing extends Model
{
    use SoftDeletes;

    protected $guarded = [];
    protected $hidden = ['serial', 'serial_fingerprint'];
    public const CONDITIONS = ['like_new', 'excellent', 'good', 'fair', 'for_parts'];

    protected function casts(): array
    {
        return ['serial' => 'encrypted', 'demo' => 'boolean', 'featured' => 'boolean', 'price' => 'integer'];
    }

    public function scopePubliclyAvailable(Builder $query): Builder
    {
        $query->where('device_listings.status', 'active')
            ->where('device_listings.verification_status', 'verified')
            ->whereHas('seller', fn (Builder $seller) => $seller->whereNull('suspended_at'))
            ->whereHas('category', fn (Builder $category) => $category->where('enabled', true));
        if (! \App\Services\DeploymentPreview::catalog()) {
            $query->where('device_listings.demo', false);
        }
        return $query;
    }

    public function canBeDeleted(): bool
    {
        return in_array($this->status, ['active', 'archived', 'cancelled'], true) && ! $this->orderItems()->exists();
    }

    public function seller() { return $this->belongsTo(User::class, 'seller_id'); }
    public function reference() { return $this->belongsTo(DeviceReferenceProfile::class, 'device_reference_profile_id'); }
    public function category() { return $this->belongsTo(DeviceCategory::class, 'device_category_id'); }
    public function images() { return $this->hasMany(ListingImage::class)->orderBy('position'); }
    public function ledger() { return $this->hasOne(EnvironmentalLedger::class); }
    public function history() { return $this->hasMany(ListingStatusHistory::class); }
    public function conversations() { return $this->hasMany(Conversation::class); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
    public function recentConversation() { return $this->hasOne(Conversation::class)->latestOfMany('updated_at'); }
}
