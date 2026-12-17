<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];
    protected $casts = ['details' => 'array'];

    public static function record(?User $actor, string $action, ?Model $subject = null, array $details = []): void
    {
        self::create(['actor_id' => $actor?->id, 'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(), 'details' => $details]);
    }
}
