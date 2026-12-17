<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePhone
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && config('retecho.require_otp') && ! $request->user()->phone_verified_at) {
            return redirect('/verify-phone');
        }
        return $next($request);
    }
}
