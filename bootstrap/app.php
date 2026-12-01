<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'business' => \App\Http\Middleware\ResolveBusinessContext::class,
            'admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'permission' => \App\Http\Middleware\RequirePermission::class, // Phase 3 (replaces module / business.manager)
            'force.json' => \App\Http\Middleware\ForceJsonResponse::class,
            // Phase 2
            'platform' => \App\Http\Middleware\EnsurePlatformAccess::class,
            'subscription' => \App\Http\Middleware\EnsureSubscriptionAllows::class,
            'plan.feature' => \App\Http\Middleware\EnsurePlanFeature::class,
        ]);
        // Suspended accounts are logged out on their next request.
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureAccountActive::class);
        // Phase 8: language (user → session → Swahili), theme, time zone and formats for every page.
        $middleware->appendToGroup('web', \App\Http\Middleware\ApplyUserPreferences::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The /api/v1 interface always answers in JSON (401/403/404/422), never with login redirects or HTML.
        $exceptions->shouldRenderJsonWhen(fn (\Illuminate\Http\Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
