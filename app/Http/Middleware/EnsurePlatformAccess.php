<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('platform') or ->middleware('platform:payments.verify').
 * Business owners/workers without a platform role always get 403.
 */
class EnsurePlatformAccess
{
    public function __construct(private PlatformAccess $access, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next, string $ability = 'platform.view'): Response
    {
        if (! $this->access->can($request->user(), $ability)) {
            $this->audit->log('authz.platform_denied', meta: ['ability' => $ability, 'route' => $request->route()?->getName()]);
            abort(403, __('You do not have permission to access this platform area.'));
        }

        return $next($request);
    }
}
