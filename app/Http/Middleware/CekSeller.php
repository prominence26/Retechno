<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user()->role != 'seller') {
            return redirect()->route('home')->with('status', 'Access denied. This page is only for sellers.');
        }

        return $next($request);
    }
}
