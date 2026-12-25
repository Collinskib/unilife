<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackSeoVisit;
use App\Http\Middleware\UpdateLastSeen;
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
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', UpdateLastSeen::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->alias(['seo.analytics' => TrackSeoVisit::class]);
        // Apple posts the OAuth callback cross-site — no CSRF token.
        $middleware->validateCsrfTokens(except: ['auth/apple/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
