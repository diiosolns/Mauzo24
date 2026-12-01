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
        app(\App\Services\Rbac\BusinessAuthorizer::class)->forget();
        $business = $this->context->resolve();

        if (! $business && ! $this->context->isPlatformAdmin()) {
            abort(403, __('No business is assigned to your account. Please contact the business owner.'));
        }

        // Phase 2: suspended / archived businesses cannot be used by their members.
        if ($business && ! $business->isOperational()) {
            $alternative = $this->context->accessibleBusinesses()->first(fn ($b) => $b->isOperational());
            if ($alternative) {
                $blocked = $business;
                $business = $this->context->switchTo($alternative->businessid);
                session()->flash('error', "{$blocked->name} is ".strtolower($blocked->status)." by the platform; you were switched to {$business->name}.");
            } else {
                $support = app(\App\Services\Platform\PlatformSettings::class);
                abort(403, "This business has been {$business->status} by the platform. Contact support"
                    .($support->get('support.phone') ? ' on '.$support->get('support.phone') : '')
                    .($support->get('support.email') ? ' / '.$support->get('support.email') : '').'.');
            }
        }

        View::share('currentBusiness', $business);

        return $next($request);
    }
}
