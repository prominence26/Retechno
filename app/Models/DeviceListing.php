<?php

namespace App\Models;

use App\Services\GreenImpactCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceListing extends Model
{
    use SoftDeletes;

    public const CONDITIONS = [
        'like_new' => 'Like new',
        'excellent' => 'Excellent',
        'good' => 'Good',
        'fair' => 'Fair',
        'for_parts' => 'For parts',
    ];

    protected $fillable = [
        'seller_id',
        'device_model_id',
        'title',
        'description',
        'condition',
        'price',
        'ram',
        'storage',
        'architecture',
        'battery_health',
        'status',
    ];

    // Listings that buyers can see: active, and the seller is not suspended.
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->whereHas('seller', fn ($seller) => $seller->whereNull('suspended_at'));
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class);
    }

    public function orderItem(): HasOne
    {
        return $this->hasOne(OrderItem::class);
    }

    // Used as $listing->waste_kg and $listings->sum('waste_kg')
    public function getWasteKgAttribute(): float
    {
        return (new GreenImpactCalculator)->wasteKg($this);
    }

    public function getCo2KgAttribute(): float
    {
        return (new GreenImpactCalculator)->co2Kg($this);
    }
}
