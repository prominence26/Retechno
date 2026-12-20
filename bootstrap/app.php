<?php

use App\Http\Middleware\CekAdmin;
use App\Http\Middleware\CekSeller;
use App\Http\Middleware\CekSuspended;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => CekAdmin::class,
            'seller' => CekSeller::class,
        ]);
        $middleware->web(append: [CekSuspended::class]);

        // Vercel handles HTTPS in front of the app, so without this the live site builds http links.
        if (env('VERCEL')) {
            $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
