<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->append(function (Request $request, $next) {
            if (app()->environment('production')) {
                \Illuminate\Support\Facades\URL::forceScheme('https');
            }

            return $next($request);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
