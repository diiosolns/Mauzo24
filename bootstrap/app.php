<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',   // Phase 9: /api/v1 (Sanctum tokens; first-party session requests still work)
        apiPrefix: 'api',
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
            // Phase 9: REST API
            'api.context' => \App\Http\Middleware\Api\ApiContext::class,
            'api.business' => \App\Http\Middleware\Api\ApiBusiness::class,
            'idempotent' => \App\Http\Middleware\Api\Idempotent::class,
        ]);
        // Phase 9: the browser app may call /api/v1 with its session (same-site requests, CSRF-protected);
        // mobile apps use Bearer tokens. Every API request is rate limited.
        $middleware->statefulApi();
        $middleware->throttleApi('api');
        // Phase 10: security headers on every response.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // Suspended accounts are logged out on their next request.
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureAccountActive::class);
        // Phase 8: language (user → session → Swahili), theme, time zone and formats for every page.
        $middleware->appendToGroup('web', \App\Http\Middleware\ApplyUserPreferences::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The /api/v1 interface always answers in JSON (401/403/404/422), never with login redirects or HTML.
        $exceptions->shouldRenderJsonWhen(fn (\Illuminate\Http\Request $request) => $request->is('api/*') || $request->expectsJson());
        // Phase 9: refusals by business rules (insufficient stock, wrong state …) are answers, not errors.
        $exceptions->dontReport(\App\Http\Controllers\Api\V1\ApiDomainException::class);
        // Phase 9: one error envelope {message, code, errors?} for the API, never a stack trace.
        $exceptions->render(fn (\Throwable $e, \Illuminate\Http\Request $request) => $request->is('api/*') ? \App\Support\Api\ApiExceptionRenderer::render($e, $request) : null);
    })->create();
