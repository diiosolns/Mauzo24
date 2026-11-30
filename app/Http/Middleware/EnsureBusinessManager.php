<?php

namespace App\Http\Middleware;

use App\Services\Audit\AuditLogger;
use App\Services\Tenancy\BusinessContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts business administration (employees, access rights, business
 * profile) to managers (Owners) of the current business.
 */
class EnsureBusinessManager
{
    public function __construct(private BusinessContext $context, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->context->canManage()) {
            $this->audit->log('authz.manager_denied', meta: ['route' => $request->route()?->getName(), 'method' => $request->method()]);
            abort(403, 'Only the business owner can perform this action.');
        }

        return $next($request);
    }
}
