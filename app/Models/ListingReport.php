<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingReport extends Model
{
    protected $fillable = ['device_listing_id', 'reporter_id', 'reason', 'details', 'status'];

    public const REASONS = [
        'hardware' => 'Suspicious hardware',
        'description' => 'Misleading description',
        'fraud' => 'Suspected fraud',
        'images' => 'Inappropriate photos',
        'other' => 'Other concern',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(DeviceListing::class, 'device_listing_id')->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
