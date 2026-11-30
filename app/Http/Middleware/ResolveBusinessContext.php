<?php

namespace App\Http\Middleware;

use App\Services\Tenancy\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies the authenticated user's active business on every tenant route
 * and shares it with the views. Users without any authorised business get a
 * 403 (platform admins are let through without a tenant).
 */
class ResolveBusinessContext
{
    public function __construct(private BusinessContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $this->context->forget();
        $business = $this->context->resolve();

        if (! $business && ! $this->context->isPlatformAdmin()) {
            abort(403, 'No business is assigned to your account. Please contact the business owner.');
        }

        View::share('currentBusiness', $business);

        return $next($request);
    }
}
