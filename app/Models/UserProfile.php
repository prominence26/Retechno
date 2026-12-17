<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $guarded = [];
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $casts = ['leaderboard' => 'boolean', 'notifications' => 'boolean'];
}
