<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render runs behind a reverse proxy — trust all proxies so Laravel
        // detects HTTPS correctly and session cookies work.
        $middleware->trustProxies(at: '*');

        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\UpdateLastSeen::class,
            \App\Http\Middleware\RejectUnsafeUploads::class,
        ]);
        $middleware->api(append: [\App\Http\Middleware\RejectUnsafeUploads::class]);

        $middleware->alias([
            'actif'        => \App\Http\Middleware\EnsureUserIsActive::class,
            'role'         => \App\Http\Middleware\CheckRole::class,
            'subscription' => \App\Http\Middleware\CheckAtelierSubscription::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
