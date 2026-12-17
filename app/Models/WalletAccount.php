<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletAccount extends Model
{
    protected $guarded = [];
    public function transactions() { return $this->hasMany(WalletTransaction::class); }
    public function simulatedBalance(): int { return (int) $this->transactions()->where('simulated', true)->where('status', 'posted')->sum('amount'); }
}
