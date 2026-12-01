<?php

namespace App\Http\Middleware;

use App\Services\Rbac\BusinessAuthorizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('permission:sales.create') or 'permission:customers.manage|suppliers.manage' (any of).
 * Runs after `business`. Same check for web pages and the JSON API.
 */
class RequirePermission
{
    public function __construct(private BusinessAuthorizer $authorizer) {}

    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        $any = explode('|', $permissions);

        if (! $user || ! $this->authorizer->allowsAny($user, $any)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Forbidden.'), 'code' => 'permission_denied', 'required_permission' => $any], 403);
            }
            abort(403, __('You do not have permission for this action.'));
        }

        return $next($request);
    }
}
