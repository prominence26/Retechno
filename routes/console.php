<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('retecho:make-admin {email}', function (string $email) {
    $user = User::where('email', Str::lower($email))->firstOrFail();
    if (! $user->hasVerifiedEmail() || $user->demo || $user->suspended_at) {
        $this->error('Choose a verified, active account.');
        return 1;
    }
    if (! $this->confirm("Grant administrator permissions to {$user->email}?")) return 1;
    DB::transaction(function () use ($user) {
        $user->forceFill(['role' => 'admin'])->save();
        AuditLog::record(null, 'user.promoted_admin', $user);
    });
    return 0;
})->purpose('Promote a verified account from the server console');

Artisan::command('retecho:expire-reservations', function (PaymentService $payments) {
    $payments->expireReservations();
})->purpose('Release expired unpaid marketplace reservations');

Schedule::command('retecho:expire-reservations')->everyMinute()->withoutOverlapping();
