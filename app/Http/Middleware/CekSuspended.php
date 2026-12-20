<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->suspended_at) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->with('status', 'Your account is suspended. Contact an admin.');
        }

        return $next($request);
    }
}
